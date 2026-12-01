<?php
declare(strict_types=1);

/**
 * Conexión única (patrón Singleton) a MySQL mediante PDO.
 * - Excepciones en errores.
 * - Consultas preparadas reales (sin emulación) para prevenir inyección SQL.
 */
final class Database
{
    private static ?PDO $pdo = null;

    private function __construct()
    {
    }

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                config('db_host'),
                config('db_port'),
                config('db_name')
            );
            try {
                self::$pdo = new PDO($dsn, config('db_user'), config('db_pass'), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
                ]);
            } catch (PDOException $e) {
                error_log('[DB] ' . $e->getMessage());
                throw new RuntimeException('No hay conexión con la base de datos. Verifica que MySQL esté iniciado.', 503);
            }
            self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        }
        return self::$pdo;
    }
}
