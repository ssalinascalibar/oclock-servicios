<?php

declare(strict_types=1);

ini_set('display_errors', '0');

function sendJsonResponse(int $statusCode, string $message): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    echo json_encode([
        'success' => false,
        'message' => $message,
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

function getRateLimitDirectory(): string
{
    // Usar un directorio existente con permisos 0700, fuera del sitio público y del repositorio.
    $configuredDirectory = getenv('CONTACT_RATE_LIMIT_DIR');

    if (!is_string($configuredDirectory) || !str_starts_with($configuredDirectory, '/')) {
        throw new RuntimeException('Invalid rate limit directory.');
    }

    $directory = @realpath($configuredDirectory);
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $documentRoot = $documentRoot !== '' ? @realpath($documentRoot) : false;

    if ($directory === false || !is_dir($directory) || $documentRoot === false) {
        throw new RuntimeException('Rate limit directory unavailable.');
    }

    $blockedRoots = [$documentRoot];
    $repositoryRoot = dirname(__DIR__, 2);

    if (is_file($repositoryRoot . '/package.json') || file_exists($repositoryRoot . '/.git')) {
        $blockedRoots[] = $repositoryRoot;
    }

    foreach ($blockedRoots as $root) {
        if ($directory === $root || str_starts_with($directory, rtrim($root, '/') . '/')) {
            throw new RuntimeException('Private storage required.');
        }
    }

    $permissions = @fileperms($directory);

    if (str_contains($directory . '/', '/public_html/') || $permissions === false || ($permissions & 0077) !== 0) {
        throw new RuntimeException('Private storage required.');
    }

    return $directory;
}

function applyRateLimit(string $ipAddress): int
{
    $directory = getRateLimitDirectory();
    $filePath = $directory . '/contact-rate-limit.json';

    if (is_link($filePath)) {
        throw new RuntimeException('Private storage required.');
    }

    $previousMask = umask(0077);
    $handle = @fopen($filePath, 'c+');
    umask($previousMask);

    if ($handle === false) {
        throw new RuntimeException('Rate limit file unavailable.');
    }

    try {
        if (!@flock($handle, LOCK_EX)) {
            throw new RuntimeException('Cannot lock rate limit file.');
        }

        $fileInfo = fstat($handle);

        if ($fileInfo === false || ($fileInfo['mode'] & 0077) !== 0) {
            throw new RuntimeException('Private storage required.');
        }

        $contents = @stream_get_contents($handle);

        if ($contents === false) {
            throw new RuntimeException('Cannot read rate limit file.');
        }

        $records = $contents === '' ? [] : json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($records)) {
            throw new RuntimeException('Invalid rate limit data.');
        }

        $now = time();
        $windowSeconds = 600;
        $requestLimit = 5;

        // Depura los registros vencidos de todas las IP bajo el mismo bloqueo.
        foreach ($records as $key => $timestamps) {
            $activeTimestamps = array_values(array_filter(
                $timestamps,
                static fn (int $timestamp): bool => $timestamp > $now - $windowSeconds
            ));

            if ($activeTimestamps === []) {
                unset($records[$key]);
            } else {
                $records[$key] = $activeTimestamps;
            }
        }

        // Solo se guardan hashes de IP normalizadas y marcas de tiempo.
        $ipHash = hash('sha256', inet_pton($ipAddress));
        $timestamps = $records[$ipHash] ?? [];
        $retryAfter = 0;

        if (count($timestamps) >= $requestLimit) {
            $retryAfter = max(1, min($timestamps) + $windowSeconds - $now);
        } else {
            $timestamps[] = $now;
            $records[$ipHash] = $timestamps;
        }

        $payload = json_encode($records, JSON_THROW_ON_ERROR);

        if (
            !@rewind($handle)
            || !@ftruncate($handle, 0)
            || @fwrite($handle, $payload) !== strlen($payload)
            || !@fflush($handle)
        ) {
            throw new RuntimeException('Cannot update rate limit file.');
        }

        return $retryAfter;
    } finally {
        // Cerrar el archivo también libera el bloqueo exclusivo.
        fclose($handle);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    sendJsonResponse(405, 'Método no permitido.');
}

// Exigir una longitud conocida evita omitir el límite en cuerpos multipart sin tamaño.
$requestSize = filter_var($_SERVER['CONTENT_LENGTH'] ?? null, FILTER_VALIDATE_INT);

if ($requestSize === false || $requestSize < 0) {
    sendJsonResponse(411, 'No se pudo determinar el tamaño de la solicitud.');
}

if ($requestSize > 32 * 1024) {
    sendJsonResponse(413, 'La solicitud supera el tamaño permitido.');
}

$serviceUnavailableMessage = 'El servicio de envío todavía no está disponible. Inténtalo nuevamente más tarde.';
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';

if (!is_string($ipAddress) || filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
    sendJsonResponse(503, $serviceUnavailableMessage);
}

try {
    // Contabiliza también los intentos con datos inválidos o con el honeypot ocupado.
    $retryAfter = applyRateLimit($ipAddress);
} catch (Throwable) {
    sendJsonResponse(503, $serviceUnavailableMessage);
}

if ($retryAfter > 0) {
    header('Retry-After: ' . $retryAfter);
    sendJsonResponse(429, 'Has realizado demasiadas solicitudes. Inténtalo nuevamente en unos minutos.');
}

$invalidDataMessage = 'Revisa los datos del formulario e inténtalo nuevamente.';
$website = array_key_exists('website', $_POST) ? $_POST['website'] : '';

if (!empty($_FILES) || !is_string($website) || $website !== '') {
    sendJsonResponse(422, $invalidDataMessage);
}

// Mantener estos identificadores sincronizados con src/data/services.js.
$allowedServices = [
    'mensajeria-y-despachos-express',
    'fletes-y-despachos-express',
    'transporte-de-pasajeros',
    'catering',
    'produccion-de-eventos',
];

$fieldLimits = [
    'fullName' => 100,
    'company' => 150,
    'email' => 254,
    'phone' => 25,
    'service' => null,
    'message' => 2000,
];

$data = [];

foreach ($fieldLimits as $field => $maxLength) {
    $value = array_key_exists($field, $_POST) ? $_POST[$field] : '';

    if (!is_string($value)) {
        sendJsonResponse(422, $invalidDataMessage);
    }

    $value = trim($value);

    // Cuenta caracteres UTF-8, incluidos saltos de línea; rechaza UTF-8 inválido.
    $length = preg_match_all('/./us', $value);

    if (
        $length === false
        || ($field !== 'phone' && $value === '')
        || ($maxLength !== null && $length > $maxLength)
    ) {
        sendJsonResponse(422, $invalidDataMessage);
    }

    $data[$field] = $value;
}

if (
    filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false
    || !in_array($data['service'], $allowedServices, true)
) {
    sendJsonResponse(422, $invalidDataMessage);
}

sendJsonResponse(503, $serviceUnavailableMessage);
