<?php
/**
 * Punto de arranque común para páginas y API:
 * configuración, autocarga de clases, sesión segura y cabeceras.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$GLOBALS['config'] = require APP_ROOT . '/config/config.php';

date_default_timezone_set('America/Bogota');
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');

// Autocarga: app/Clase.php y app/models/Clase.php
spl_autoload_register(static function (string $class): void {
    foreach (['/app/', '/app/models/'] as $dir) {
        $file = APP_ROOT . $dir . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

/** Lee un valor de configuración. */
function config(string $key): mixed
{
    return $GLOBALS['config'][$key] ?? null;
}

/**
 * URL de un recurso estático con versión (?v=fecha de modificación) para que
 * el navegador descargue de nuevo el archivo cada vez que cambia.
 */
function asset(string $path): string
{
    $file = APP_ROOT . '/' . ltrim($path, '/');
    return e($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Escapa texto para imprimirlo en HTML (prevención de XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Cabeceras de seguridad básicas
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
    . "img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

Session::start();
