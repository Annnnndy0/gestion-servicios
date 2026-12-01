<?php
declare(strict_types=1);

final class Cliente extends Model
{
    private const SELECT = 'SELECT c.*,
        (SELECT COUNT(*) FROM solicitudes s WHERE s.cliente_id = c.id) AS total_solicitudes,
        (SELECT COUNT(*) FROM solicitudes s WHERE s.cliente_id = c.id AND s.estado <> \'Finalizada\') AS solicitudes_abiertas,
        (SELECT MAX(s.fecha) FROM solicitudes s WHERE s.cliente_id = c.id) AS ultima_solicitud
        FROM clientes c';

    /** Lista con búsqueda por nombre, identificación o teléfono. */
    public function list(string $q = '', string $estado = ''): array
    {
        $sql = self::SELECT . ' WHERE 1 = 1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (c.nombre LIKE :q1 OR c.identificacion LIKE :q2 OR c.telefono LIKE :q3 OR c.correo LIKE :q4)';
            $like = self::like($q);
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        if ($estado === 'activos') {
            $sql .= ' AND c.activo = 1';
        } elseif ($estado === 'inactivos') {
            $sql .= ' AND c.activo = 0';
        }
        return $this->all($sql . ' ORDER BY c.nombre', $params);
    }

    /** Lista corta para selectores. */
    public function options(): array
    {
        return $this->all('SELECT id, nombre, identificacion FROM clientes WHERE activo = 1 ORDER BY nombre');
    }

    public function find(int $id): ?array
    {
        return $this->one(self::SELECT . ' WHERE c.id = ?', [$id]);
    }

    public function findByUsuario(int $usuarioId): ?array
    {
        return $this->one('SELECT * FROM clientes WHERE usuario_id = ?', [$usuarioId]);
    }

    public function identificacionExists(string $ident, ?int $exceptId = null): bool
    {
        return (bool) $this->scalar(
            'SELECT COUNT(*) FROM clientes WHERE identificacion = ? AND id <> ?',
            [$ident, $exceptId ?? 0]
        );
    }

    public function create(array $d, ?int $usuarioId = null): int
    {
        $this->run(
            'INSERT INTO clientes (usuario_id, nombre, identificacion, telefono, correo, direccion) VALUES (?, ?, ?, ?, ?, ?)',
            [$usuarioId, $d['nombre'], $d['identificacion'], $d['telefono'], $d['correo'], $d['direccion']]
        );
        return (int) $this->db->lastInsertId();
    }

    /** Registro público: crea la cuenta de usuario y la ficha de cliente juntas. */
    public function register(array $d): int
    {
        return $this->transaction(function () use ($d) {
            $usuarioId = (new Usuario())->create($d['nombre'], $d['correo'], $d['password'], Auth::CLIENTE);
            $this->create($d, $usuarioId);
            return $usuarioId;
        });
    }

    public function update(int $id, array $d): void
    {
        $this->run(
            'UPDATE clientes SET nombre = ?, identificacion = ?, telefono = ?, correo = ?, direccion = ? WHERE id = ?',
            [$d['nombre'], $d['identificacion'], $d['telefono'], $d['correo'], $d['direccion'], $id]
        );
    }

    public function setActivo(int $id, bool $activo): void
    {
        $this->transaction(function () use ($id, $activo) {
            $this->run('UPDATE clientes SET activo = ? WHERE id = ?', [(int) $activo, $id]);
            // Si el cliente tiene cuenta, también se bloquea / desbloquea su acceso.
            $this->run('UPDATE usuarios u JOIN clientes c ON c.usuario_id = u.id SET u.activo = ? WHERE c.id = ?', [(int) $activo, $id]);
        });
    }

    /**
     * Elimina solo si no tiene solicitudes; si las tiene se conserva el
     * historial y se desactiva. Devuelve 'eliminado' o 'desactivado'.
     */
    public function delete(int $id): string
    {
        $tiene = (int) $this->scalar('SELECT COUNT(*) FROM solicitudes WHERE cliente_id = ?', [$id]);
        if ($tiene > 0) {
            $this->setActivo($id, false);
            return 'desactivado';
        }
        $this->run('DELETE FROM clientes WHERE id = ?', [$id]);
        return 'eliminado';
    }
}
