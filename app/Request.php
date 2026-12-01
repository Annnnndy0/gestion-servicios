<?php
declare(strict_types=1);

/** Acceso uniforme a los datos de la petición HTTP. */
final class Request
{
    private static ?array $body = null;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /** Cuerpo de la petición (JSON o formulario). */
    public static function body(): array
    {
        if (self::$body === null) {
            $type = $_SERVER['CONTENT_TYPE'] ?? '';
            if (str_contains($type, 'application/json')) {
                $data = json_decode(file_get_contents('php://input') ?: '[]', true, 32, JSON_INVALID_UTF8_SUBSTITUTE);
                self::$body = is_array($data) ? $data : [];
            } else {
                self::$body = $_POST;
            }
        }
        return self::$body;
    }

    public static function query(string $key, string $default = ''): string
    {
        $v = $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    /** Entero positivo desde la query string (o null). */
    public static function int(string $key): ?int
    {
        $v = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $v === false || $v === null ? null : $v;
    }
}
