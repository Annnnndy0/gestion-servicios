<?php
declare(strict_types=1);

final class Solicitud extends Model
{
    public const ESTADOS = ['Pendiente', 'En proceso', 'En espera', 'Finalizada'];
    public const PRIORIDADES = ['Baja', 'Media', 'Alta', 'Urgente'];
    public const CANALES = ['Llamada', 'Mensaje', 'Presencial', 'Web'];

    private const SELECT = 'SELECT s.*, c.nombre AS cliente, c.identificacion AS cliente_identificacion,
        c.telefono AS cliente_telefono, c.correo AS cliente_correo, sv.nombre AS servicio, sv.precio,
        u.nombre AS empleado, e.especialidad AS empleado_especialidad
        FROM solicitudes s
        JOIN clientes c ON c.id = s.cliente_id
        JOIN servicios sv ON sv.id = s.servicio_id
        LEFT JOIN empleados e ON e.id = s.empleado_id
        LEFT JOIN usuarios u ON u.id = e.usuario_id';

    /**
     * Filtros: q, estado, prioridad, servicio_id, empleado_id, cliente_id,
     * desde, hasta, sin_asignar
     */
    public function list(array $f = []): array
    {
        $sql = self::SELECT . ' WHERE 1 = 1';
        $p = [];
        if (!empty($f['q'])) {
            $sql .= ' AND (c.nombre LIKE :q1 OR sv.nombre LIKE :q2 OR s.descripcion LIKE :q3 OR u.nombre LIKE :q4 OR s.id = :qid)';
            $like = self::like($f['q']);
            $p += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'qid' => (int) ltrim($f['q'], '#')];
        }
        foreach (['estado' => 's.estado', 'prioridad' => 's.prioridad'] as $key => $col) {
            if (!empty($f[$key])) {
                $sql .= " AND {$col} = :{$key}";
                $p[$key] = $f[$key];
            }
        }
        foreach (['servicio_id', 'empleado_id', 'cliente_id'] as $key) {
            if (!empty($f[$key])) {
                $sql .= " AND s.{$key} = :{$key}";
                $p[$key] = (int) $f[$key];
            }
        }
        if (!empty($f['sin_asignar'])) {
            $sql .= ' AND s.empleado_id IS NULL';
        }
        if (!empty($f['desde'])) {
            $sql .= ' AND s.fecha >= :desde';
            $p['desde'] = $f['desde'] . ' 00:00:00';
        }
        if (!empty($f['hasta'])) {
            $sql .= ' AND s.fecha <= :hasta';
            $p['hasta'] = $f['hasta'] . ' 23:59:59';
        }
        $sql .= " ORDER BY s.estado = 'Finalizada', FIELD(s.prioridad, 'Urgente', 'Alta', 'Media', 'Baja'), s.fecha DESC";
        if (!empty($f['limit'])) {
            $sql .= ' LIMIT ' . (int) $f['limit'];
        }
        return $this->all($sql, $p);
    }

    public function find(int $id): ?array
    {
        return $this->one(self::SELECT . ' WHERE s.id = ?', [$id]);
    }

    public function historial(int $id): array
    {
        return $this->all(
            'SELECT h.*, u.nombre AS usuario, u.rol FROM historial h
             LEFT JOIN usuarios u ON u.id = h.usuario_id
             WHERE h.solicitud_id = ? ORDER BY h.fecha, h.id',
            [$id]
        );
    }

    public function create(array $d, int $usuarioId): int
    {
        return $this->transaction(function () use ($d, $usuarioId) {
            $this->run(
                'INSERT INTO solicitudes (cliente_id, servicio_id, empleado_id, descripcion, prioridad, canal) VALUES (?, ?, ?, ?, ?, ?)',
                [$d['cliente_id'], $d['servicio_id'], $d['empleado_id'] ?: null, $d['descripcion'], $d['prioridad'], $d['canal']]
            );
            $id = (int) $this->db->lastInsertId();
            $this->log($id, $usuarioId, null, 'Pendiente', 'Solicitud registrada vía ' . mb_strtolower($d['canal']) . '.');
            if (!empty($d['empleado_id'])) {
                $this->log($id, $usuarioId, 'Pendiente', 'Pendiente', 'Asignada a ' . $this->nombreEmpleado((int) $d['empleado_id']) . '.');
            }
            return $id;
        });
    }

    public function update(int $id, array $d): void
    {
        $this->run(
            'UPDATE solicitudes SET cliente_id = ?, servicio_id = ?, descripcion = ?, prioridad = ?, canal = ? WHERE id = ?',
            [$d['cliente_id'], $d['servicio_id'], $d['descripcion'], $d['prioridad'], $d['canal'], $id]
        );
    }

    /** Asigna o reasigna el empleado responsable y lo deja en el historial. */
    public function assign(int $id, ?int $empleadoId, int $usuarioId): void
    {
        $this->transaction(function () use ($id, $empleadoId, $usuarioId) {
            $actual = $this->one('SELECT estado FROM solicitudes WHERE id = ? FOR UPDATE', [$id]);
            $this->run('UPDATE solicitudes SET empleado_id = ? WHERE id = ?', [$empleadoId, $id]);
            $msg = $empleadoId ? 'Asignada a ' . $this->nombreEmpleado($empleadoId) . '.' : 'Se retiró el empleado asignado.';
            $this->log($id, $usuarioId, $actual['estado'], $actual['estado'], $msg);
        });
    }

    /** Cambia el estado y registra el movimiento en el historial. */
    public function changeEstado(int $id, string $nuevo, int $usuarioId, ?string $comentario): bool
    {
        return $this->transaction(function () use ($id, $nuevo, $usuarioId, $comentario) {
            $actual = $this->one('SELECT estado FROM solicitudes WHERE id = ? FOR UPDATE', [$id]);
            if ($actual['estado'] === $nuevo) {
                return false;
            }
            $this->run(
                'UPDATE solicitudes SET estado = ?, fecha_finalizacion = IF(? = \'Finalizada\', NOW(), NULL) WHERE id = ?',
                [$nuevo, $nuevo, $id]
            );
            $this->log($id, $usuarioId, $actual['estado'], $nuevo, $comentario);
            return true;
        });
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM solicitudes WHERE id = ?', [$id]);
    }

    private function log(int $id, int $usuarioId, ?string $anterior, string $nuevo, ?string $comentario): void
    {
        $this->run(
            'INSERT INTO historial (solicitud_id, usuario_id, estado_anterior, estado_nuevo, comentario) VALUES (?, ?, ?, ?, ?)',
            [$id, $usuarioId, $anterior, $nuevo, $comentario]
        );
    }

    private function nombreEmpleado(int $empleadoId): string
    {
        return (string) $this->scalar(
            'SELECT u.nombre FROM empleados e JOIN usuarios u ON u.id = e.usuario_id WHERE e.id = ?',
            [$empleadoId]
        );
    }
}
