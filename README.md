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

El formulario está habilitado mediante `data-submission-enabled="true"` y conserva la ruta relativa `/api/contact.php`. El correo definitivo es `info@oclockservicios.cl`.

El backend contiene únicamente `backend/contact.php`. El envío utiliza la función nativa `mail()` y requiere PHP 8.4 con esa función habilitada por el alojamiento, sin dependencias adicionales.

Los correos se envían en texto plano UTF-8, con el asunto «Nueva solicitud de cotización - Oclock Servicios». El remitente es `Oclock Servicios <info@oclockservicios.cl>` y el destinatario es `info@oclockservicios.cl`. El correo validado del visitante se utiliza exclusivamente como Reply-To; se rechazan valores con CR o LF.

`success: true` indica que `mail()` aceptó el correo para su entrega; no garantiza su recepción definitiva. Si el envío falla o el control antispam no está disponible, el endpoint responde HTTP 503 sin detalles internos.

Verificación local:

```sh
php -l backend/contact.php
npm run build
```

### Control antispam privado

- Mantener un directorio privado `contact-rate-limit` junto a `public_html`, fuera del repositorio, con permisos `0700` y escritura para el usuario que ejecuta PHP. Debe existir previamente; el endpoint no lo crea.
- Si `CONTACT_RATE_LIMIT_DIR` no está definida, el endpoint resuelve `DOCUMENT_ROOT` mediante `realpath` y busca `contact-rate-limit` en su directorio padre. Esta disposición no requiere configurar una variable de entorno.
- Opcionalmente, definir `CONTACT_RATE_LIMIT_DIR` con otra ruta absoluta privada. Tiene prioridad sobre la ruta automática; ambas se resuelven con `realpath` y conservan las comprobaciones de ubicación y permisos. Una configuración inválida devuelve HTTP 503.
- El archivo `contact-rate-limit.json` se crea con permisos `0600`. Solo guarda hashes de IP y marcas de tiempo, nunca el contenido del formulario.
- Si `open_basedir` está activo, permitir el acceso al directorio de control.
- Configurar `post_max_size=32K`, `display_errors=Off` y el límite equivalente en el servidor web. Las solicitudes deben declarar `Content-Length`.

Se conservan el honeypot, la validación de campos y servicios, el límite de 32 KB y el máximo de cinco intentos por IP en cualquier ventana de diez minutos. El archivo se lee y actualiza bajo un bloqueo exclusivo; los registros vencidos se eliminan al procesar nuevas solicitudes.

### Instalación y pruebas en HostingPlus

El backend PHP ya fue instalado y probado satisfactoriamente en HostingPlus, incluyendo el envío y recepción de correos, la validación de datos y la protección antispam. Queda pendiente publicar el frontend habilitado y realizar la prueba integral del formulario desde HostingPlus.

Procedimiento de referencia para la instalación y las pruebas:

1. Seleccionar PHP 8.4 para el dominio y confirmar que `mail()` esté habilitada. Configurar el directorio antispam y los límites anteriores.
2. Compilar el sitio y copiar el contenido de `dist/` a `public_html/`. Copiar manualmente `backend/contact.php` a `public_html/api/contact.php`, con permisos `0644` y lectura para PHP.
3. Comprobar que `/api/contact.php` se ejecute como PHP en el mismo origen del formulario. Verificar respuestas JSON: 405 para GET, 422 para campos inválidos o honeypot ocupado, 413 para más de 32 KB y 429 al superar cinco intentos. Un cuerpo sin longitud declarada recibe 411.
4. Tras esperar la ventana del control antispam, realizar un POST válido autorizado. Comprobar el JSON, la recepción en `info@oclockservicios.cl`, las tildes, los nombres de servicios, el teléfono vacío como «No indicado» y la dirección de respuesta.
5. El frontend ya tiene `data-submission-enabled="true"` en `Contact.astro`. Tras su publicación autorizada, realizar la prueba integral desde el formulario en HostingPlus: comprobar el envío, la recepción en `info@oclockservicios.cl` y los estados de carga, éxito y error que mantiene el script existente.

En el repositorio, el archivo PHP debe permanecer fuera de `public/`. La compilación de Astro no lo incluye en `dist/`: Cloudflare Pages solo debe publicar esos recursos estáticos y no ejecuta este backend PHP. La copia a HostingPlus es un paso separado.

## Referencia visual

https://ug-transportation.com/

## Repositorio

https://github.com/ssalinascalibar/oclock-servicios

## Metodología

Desarrollo incremental mediante VS Code, Codex y GitHub.

Las convenciones de código, restricciones y reglas de desarrollo se encuentran en `AGENTS.md`.

## Estado

En desarrollo.
