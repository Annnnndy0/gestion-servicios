<?php
/**
 * Inicialización común de todos los endpoints de la API.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

set_exception_handler(static function (Throwable $e): void {
    error_log('[API] ' . $e);
    if ($e instanceof PDOException && $e->getCode() === '23000') {
        Response::error('La operación entra en conflicto con datos existentes (registro duplicado o en uso).', 409);
    }
    if ($e->getCode() === 503) {
        Response::error($e->getMessage(), 503);
    }
    Response::error(config('debug') ? $e->getMessage() : 'Ocurrió un error interno. Intenta de nuevo.', 500);
});

// Toda petición que modifica datos debe traer el token CSRF.
if (Request::method() !== 'GET') {
    Auth::verifyCsrf();
}
