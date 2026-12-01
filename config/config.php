<?php
/**
 * Configuración general.
 * Para el servidor de producción copia config/config.local.example.php como
 * config/config.local.php y coloca allí las credenciales reales
 * (ese archivo está excluido de Git). También se aceptan variables de entorno.
 */
$config = [
    'app_name' => 'TecnoServ',
    'db_host'  => getenv('DB_HOST') ?: '127.0.0.1',
    'db_port'  => getenv('DB_PORT') ?: '3306',
    'db_name'  => getenv('DB_NAME') ?: 'gestion_servicios',
    'db_user'  => getenv('DB_USER') ?: 'root',
    'db_pass'  => getenv('DB_PASS') ?: '',
    'debug'    => (bool) (getenv('APP_DEBUG') ?: false),
    // Minutos de inactividad antes de cerrar la sesión automáticamente
    'session_timeout' => 30,
    // Recuperación de contraseña simulada: muestra el enlace en pantalla
    // en lugar de enviarlo por correo.
    'recovery_demo' => true,
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_merge($config, require $local);
}

return $config;
