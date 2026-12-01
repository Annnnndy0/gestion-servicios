<?php
declare(strict_types=1);

final class Usuario extends Model
{
    public function find(int $id): ?array
    {
        return $this->one('SELECT id, nombre, correo, rol, activo, ultimo_acceso, creado_en FROM usuarios WHERE id = ?', [$id]);
    }

    public function findByEmail(string $correo): ?array
    {
        return $this->one('SELECT * FROM usuarios WHERE correo = ? LIMIT 1', [$correo]);
    }

    public function emailExists(string $correo, ?int $exceptId = null): bool
    {
        return (bool) $this->scalar(
            'SELECT COUNT(*) FROM usuarios WHERE correo = ? AND id <> ?',
            [$correo, $exceptId ?? 0]
        );
    }

    public function create(string $nombre, string $correo, string $password, string $rol): int
    {
        $this->run(
            'INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES (?, ?, ?, ?)',
            [$nombre, $correo, password_hash($password, PASSWORD_DEFAULT), $rol]
        );
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $nombre, string $correo): void
    {
        $this->run('UPDATE usuarios SET nombre = ?, correo = ? WHERE id = ?', [$nombre, $correo, $id]);
    }

    public function setPassword(int $id, string $password): void
    {
        $this->run(
            'UPDATE usuarios SET contrasena = ?, token_recuperacion = NULL, token_expira = NULL WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $id]
        );
    }

    public function setActivo(int $id, bool $activo): void
    {
        $this->run('UPDATE usuarios SET activo = ? WHERE id = ?', [(int) $activo, $id]);
    }

    public function touchLogin(int $id): void
    {
        $this->run('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?', [$id]);
    }

    /** Genera un token de recuperación (se guarda solo su hash SHA-256). */
    public function createResetToken(int $id): string
    {
        $token = bin2hex(random_bytes(32));
        $this->run(
            'UPDATE usuarios SET token_recuperacion = ?, token_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?',
            [hash('sha256', $token), $id]
        );
        return $token;
    }

    public function findByResetToken(string $token): ?array
    {
        return $this->one(
            'SELECT id, nombre, correo FROM usuarios WHERE token_recuperacion = ? AND token_expira > NOW() AND activo = 1',
            [hash('sha256', $token)]
        );
    }
}
