<?php
declare(strict_types=1);

/**
 * Manejo seguro de la sesión:
 * cookie HttpOnly + SameSite, modo estricto, expiración por inactividad
 * y huella del navegador para dificultar el secuestro de sesión.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('TECNOSERV');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $timeout = (int) config('session_timeout') * 60;
        $fingerprint = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');

        $expired = isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout;
        $hijacked = isset($_SESSION['fingerprint']) && !hash_equals($_SESSION['fingerprint'], $fingerprint);
        if ($expired || $hijacked) {
            self::destroy();
            session_start();
            $_SESSION['flash'] = $expired
                ? 'Tu sesión expiró por inactividad. Inicia sesión nuevamente.'
                : 'Tu sesión se cerró por seguridad. Inicia sesión nuevamente.';
        }

        $_SESSION['last_activity'] = time();
        $_SESSION['fingerprint'] = $fingerprint;
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 3600,
                'path'     => $p['path'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'],
            ]);
        }
        session_destroy();
    }

    /** Devuelve y elimina un mensaje de un solo uso. */
    public static function flash(): ?string
    {
        $msg = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $msg;
    }
}
