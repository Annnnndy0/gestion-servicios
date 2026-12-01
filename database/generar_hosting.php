<?php
/**
 * Genera database/hosting.sql: estructura + datos de demostración en un solo
 * archivo, SIN "CREATE DATABASE" ni "USE", para importarlo en hostings
 * compartidos donde el nombre de la base de datos lo asigna el proveedor.
 *
 * Uso:  php database/generar_hosting.php
 */
declare(strict_types=1);

$quitar = static function (string $sql): string {
    // Elimina CREATE DATABASE (multilínea) y USE ...;
    $sql = preg_replace('/^CREATE DATABASE.*?;\s*$/ms', '', $sql);
    $sql = preg_replace('/^USE\s+\w+;\s*$/m', '', $sql);
    return trim($sql) . "\n";
};

$schema = $quitar(file_get_contents(__DIR__ . '/schema.sql'));
// Las tablas se acaban de crear vacías: el borrado previo de datos sobra
// (y los TRUNCATE de versiones anteriores fallaban en phpMyAdmin).
$seed = $quitar(file_get_contents(__DIR__ . '/seed.sql'));
$seed = preg_replace('/^(TRUNCATE TABLE \w+;|SET FOREIGN_KEY_CHECKS = [01];|DELETE FROM \w+;'
    . '|ALTER TABLE \w+ AUTO_INCREMENT = 1;|-- Eliminar datos.*|-- Reiniciar los contadores.*)\s*$\n?/m', '', $seed);
$seed = preg_replace('/\A(--[^\n]*\n)\s+/', "$1\n", $seed);

$out = "-- TecnoServ · Script para hosting (estructura + datos de demostración)\n"
    . "-- Selecciona primero la base de datos creada en el panel del hosting y luego importa este archivo.\n"
    . "SET NAMES utf8mb4;\n\n"
    . $schema . "\n" . $seed;

file_put_contents(__DIR__ . '/hosting.sql', $out);
echo "Generado database/hosting.sql (" . number_format(strlen($out)) . " bytes)\n";
