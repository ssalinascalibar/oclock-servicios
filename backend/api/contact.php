<?php

declare(strict_types=1);

function sendJsonResponse(int $statusCode, string $message): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => false,
        'message' => $message,
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    sendJsonResponse(405, 'Método no permitido.');
}

$invalidDataMessage = 'Revisa los datos del formulario e inténtalo nuevamente.';

if (!empty($_FILES)) {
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

sendJsonResponse(503, 'El servicio de envío todavía no está disponible. Inténtalo nuevamente más tarde.');
