<?php

declare(strict_types=1);

// Copiar fuera de public_html y del repositorio, con permisos 0600.
// CONTACT_SMTP_CONFIG debe apuntar a la ruta absoluta de esa copia privada.
// La contraseña vacía mantiene el envío deshabilitado.
return [
    'host' => 'mail.oclockservicios.cl',
    'port' => 465,
    'username' => 'info@oclockservicios.cl',
    'password' => '',
    'from' => 'info@oclockservicios.cl',
    'to' => 'info@oclockservicios.cl',
];
