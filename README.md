# Oclock Servicios

Web corporativa B2B desarrollada con Astro para presentar los servicios de Oclock mediante una landing page estática, profesional y responsive.

## Objetivo

Presentar las líneas de negocio de la empresa, fortalecer su presencia digital y facilitar el contacto con potenciales clientes corporativos.

## Stack tecnológico

- Astro
- HTML5
- CSS puro
- Flexbox y CSS Grid
- JavaScript puro
- Node.js y npm
- Git y GitHub

## Requisitos

- Node.js >= 22.23.4, según package.json.
- npm.

## Arquitectura

El proyecto utiliza una arquitectura sencilla basada en carpetas por componente, manteniendo separados el HTML, CSS y JavaScript.

```text
src/
├── components/
│   ├── Header/
│   │   ├── Header.astro
│   │   ├── header.css
│   │   └── header.js
│   └── Hero/
│       ├── Hero.astro
│       └── hero.css
├── pages/
│   └── index.astro
└── styles/
    └── global.css
```

Cada componente contiene sus propios estilos y, cuando necesita interactividad, un archivo JavaScript independiente.

Los estilos compartidos se centralizan en `src/styles/global.css`.

La navegación se realiza mediante anclas HTML dentro de la misma página.

Las carpetas y componentes se incorporarán progresivamente según las necesidades del proyecto.

## Desarrollo local

| Comando | Descripción |
|---|---|
| `npm install` | Instalar dependencias |
| `npm run dev` | Iniciar servidor de desarrollo |
| `npm run build` | Compilar para producción |
| `npm run preview` | Visualizar la compilación |

Servidor local: http://localhost:4321/

## Producción

- Hosting: HostingPlus.
- Compilación estática.
- Directorio de salida: `dist/`.
- No requiere Node.js en producción.

## Formulario de contacto

El frontend conserva el endpoint `/api/contact.php` y mantiene el envío deshabilitado mediante `data-submission-enabled="false"`.

El backend requiere PHP 8.4 con OpenSSL y mbstring. PHPMailer es la única dependencia de Composer. Desde `backend/`:

```sh
composer install --no-dev --prefer-dist --no-scripts --no-plugins
composer audit
php -l contact.php
php -l smtp.example.php
```

Mantener `composer.json` y `composer.lock` en el repositorio. `vendor/` se genera con Composer y está excluido de Git.

### Configuración privada

- Copiar `backend/smtp.example.php` a un archivo fuera del repositorio y del directorio público, con permisos `0600`. Completar la contraseña únicamente en esa copia privada.
- Configurar `CONTACT_SMTP_CONFIG` con la ruta absoluta del archivo privado, disponible para el proceso PHP. El ejemplo usa `mail.oclockservicios.cl`, puerto `465` y `info@oclockservicios.cl` como usuario, remitente y destinatario.
- Configurar `CONTACT_RATE_LIMIT_DIR` con la ruta absoluta de un directorio privado existente, fuera del repositorio y de `public_html`, con permisos `0700` y escritura para PHP. El archivo de control se crea con permisos `0600`.
- Si `open_basedir` está activo, permitir el acceso al backend, a la configuración SMTP y al directorio de control.
- Configurar `post_max_size=32K`, `display_errors=Off` y el límite equivalente en el servidor web. Las solicitudes deben declarar `Content-Length`.

Sin configuración válida, el endpoint responde HTTP 503. El control antispam conserva el honeypot, el límite de cinco intentos por IP en diez minutos y la depuración de registros vencidos al recibir solicitudes. Solo guarda hashes y marcas de tiempo.

### Ubicación en el alojamiento

Mantener todo el backend, incluido `vendor/`, fuera del directorio público. Ejemplo de distribución para una futura publicación:

```text
directorio-de-la-cuenta/
├── oclock-backend/
│   ├── contact.php
│   ├── smtp.example.php
│   ├── composer.json
│   ├── composer.lock
│   └── vendor/
├── private/
│   ├── smtp.php
│   └── contact-rate-limit/
└── public_html/
    └── api/
        └── contact.php
```

Para esa distribución, el archivo público `public_html/api/contact.php` solo cargaría el manejador privado:

```php
<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/oclock-backend/contact.php';
```

Este archivo público es una instrucción de despliegue; no se genera en `public/` ni en la compilación de Astro. La publicación y la habilitación del frontend quedan pendientes de autorización.

## Referencia visual

https://ug-transportation.com/

## Repositorio

https://github.com/ssalinascalibar/oclock-servicios

## Metodología

Desarrollo incremental mediante VS Code, Codex y GitHub.

Las convenciones de código, restricciones y reglas de desarrollo se encuentran en `AGENTS.md`.

## Estado

En desarrollo.
