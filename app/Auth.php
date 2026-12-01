<?php
declare(strict_types=1);

/**
 * Autenticación, autorización por roles y protección CSRF.
 */
final class Auth
{
    public const ADMIN = 'administrador';
    public const EMPLEADO = 'empleado';
    public const CLIENTE = 'cliente';
    public const ROLES = [self::ADMIN, self::EMPLEADO, self::CLIENTE];

    private const MAX_INTENTOS = 5;
    private const BLOQUEO_SEG = 60;

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function role(): ?string
    {
        return self::user()['rol'] ?? null;
    }

    public static function is(string ...$roles): bool
    {
        $rol = self::role();
        return $rol !== null && in_array($rol, $roles, true);
    }

    /**
     * Valida credenciales. Devuelve el usuario o un mensaje de error.
     * @return array{0:?array,1:?string}
     */
    public static function attempt(string $correo, string $password): array
    {
        $bloqueo = $_SESSION['login_bloqueo'] ?? 0;
        if ($bloqueo > time()) {
            return [null, 'Demasiados intentos fallidos. Espera ' . ($bloqueo - time()) . ' segundos.'];
        }

        $usuarios = new Usuario();
        $u = $usuarios->findByEmail($correo);

        // password_verify se ejecuta aunque el usuario no exista para no revelar
        // por tiempo de respuesta qué correos están registrados.
        $hash = $u['contrasena'] ?? password_hash('usuario-inexistente', PASSWORD_DEFAULT);
        $valido = password_verify($password, $hash) && $u !== null;

        if (!$valido) {
            $_SESSION['login_intentos'] = ($_SESSION['login_intentos'] ?? 0) + 1;
            if ($_SESSION['login_intentos'] >= self::MAX_INTENTOS) {
                $_SESSION['login_bloqueo'] = time() + self::BLOQUEO_SEG;
                $_SESSION['login_intentos'] = 0;
            }
            return [null, 'Correo o contraseña incorrectos.'];
        }
        if (!(int) $u['activo']) {
            return [null, 'Tu cuenta está desactivada. Contacta al administrador.'];
        }

        if (password_needs_rehash($u['contrasena'], PASSWORD_DEFAULT)) {
            $usuarios->setPassword((int) $u['id'], $password);
        }
        unset($_SESSION['login_intentos'], $_SESSION['login_bloqueo']);
        return [$u, null];
    }

    public static function login(array $usuario): void
    {
        session_regenerate_id(true); // evita fijación de sesión
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        $user = [
            'id'          => (int) $usuario['id'],
            'nombre'      => $usuario['nombre'],
            'correo'      => $usuario['correo'],
            'rol'         => $usuario['rol'],
            'cliente_id'  => null,
            'empleado_id' => null,
        ];
        if ($usuario['rol'] === self::CLIENTE) {
            $user['cliente_id'] = (new Cliente())->findByUsuario($user['id'])['id'] ?? null;
        } elseif ($usuario['rol'] === self::EMPLEADO) {
            $user['empleado_id'] = (new Empleado())->findByUsuario($user['id'])['id'] ?? null;
        }
        $_SESSION['user'] = $user;
        (new Usuario())->touchLogin($user['id']);
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    /** Protege una página: redirige al login o muestra 403. */
    public static function requirePage(string ...$roles): array
    {
        $user = self::user();
        if ($user === null) {
            header('Location: login.php');
            exit;
        }
        if ($roles && !self::is(...$roles)) {
            http_response_code(403);
            require APP_ROOT . '/includes/403.php';
            exit;
        }
        return $user;
    }

    /** Protege un endpoint de la API: responde 401/403 en JSON. */
    public static function requireApi(string ...$roles): array
    {
        $user = self::user();
        if ($user === null) {
            Response::error('Tu sesión no es válida. Inicia sesión nuevamente.', 401);
        }
        if ($roles && !self::is(...$roles)) {
            Response::error('No tienes permisos para realizar esta acción.', 403);
        }
        return $user;
    }

    public static function csrfToken(): string
    {
        return $_SESSION['csrf'];
    }

    public static function verifyCsrf(): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
        if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
            Response::error('El token de seguridad no es válido. Recarga la página.', 419);
        }
    }
}
