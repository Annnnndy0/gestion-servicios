<?php
declare(strict_types=1);

/** Respuestas JSON con un formato común: { ok, data, message, errors }. */
final class Response
{
    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public static function ok(mixed $data = null, ?string $message = null, int $status = 200): never
    {
        self::json(['ok' => true, 'data' => $data, 'message' => $message], $status);
    }

    public static function error(string $message, int $status = 400, array $errors = []): never
    {
        self::json(['ok' => false, 'message' => $message, 'errors' => (object) $errors], $status);
    }

    public static function validation(array $errors): never
    {
        self::error('Revisa los campos marcados.', 422, $errors);
    }
}
