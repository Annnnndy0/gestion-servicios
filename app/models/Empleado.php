<?php
declare(strict_types=1);

final class Empleado extends Model
{
    public const ESTADOS = ['Disponible', 'Ocupado', 'Inactivo'];

    private const SELECT = "SELECT e.*, u.nombre, u.correo, u.activo, u.ultimo_acceso,
        (SELECT COUNT(*) FROM solicitudes s WHERE s.empleado_id = e.id AND s.estado <> 'Finalizada') AS activas,
        (SELECT COUNT(*) FROM solicitudes s WHERE s.empleado_id = e.id AND s.estado = 'Finalizada') AS finalizadas
        FROM empleados e JOIN usuarios u ON u.id = e.usuario_id";

    public function list(string $q = '', string $especialidad = '', string $estado = ''): array
    {
        $sql = self::SELECT . ' WHERE 1 = 1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (u.nombre LIKE :q1 OR u.correo LIKE :q2 OR e.especialidad LIKE :q3)';
            $like = self::like($q);
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        if ($especialidad !== '') {
            $sql .= ' AND e.especialidad = :esp';
            $params['esp'] = $especialidad;
        }
        if ($estado !== '') {
            $sql .= ' AND e.estado = :estado';
            $params['estado'] = $estado;
        }
        return $this->all($sql . ' ORDER BY u.nombre', $params);
    }

    /** Empleados que pueden recibir asignaciones (no inactivos), disponibles primero. */
    public function options(): array
    {
        return $this->all("SELECT e.id, u.nombre, e.especialidad, e.estado,
            (SELECT COUNT(*) FROM solicitudes s WHERE s.empleado_id = e.id AND s.estado <> 'Finalizada') AS activas
            FROM empleados e JOIN usuarios u ON u.id = e.usuario_id
            WHERE e.estado <> 'Inactivo' AND u.activo = 1
            ORDER BY e.estado = 'Disponible' DESC, activas, u.nombre");
    }

    public function especialidades(): array
    {
        return array_column($this->all('SELECT DISTINCT especialidad FROM empleados ORDER BY especialidad'), 'especialidad');
    }

    public function find(int $id): ?array
    {
        return $this->one(self::SELECT . ' WHERE e.id = ?', [$id]);
    }

    public function findByUsuario(int $usuarioId): ?array
    {
        return $this->one('SELECT * FROM empleados WHERE usuario_id = ?', [$usuarioId]);
    }

    /** Crea el usuario (rol empleado) y su ficha de empleado. */
    public function create(array $d): int
    {
        return $this->transaction(function () use ($d) {
            $usuarioId = (new Usuario())->create($d['nombre'], $d['correo'], $d['password'], Auth::EMPLEADO);
            $this->run(
                'INSERT INTO empleados (usuario_id, especialidad, telefono, estado, fecha_ingreso) VALUES (?, ?, ?, ?, ?)',
                [$usuarioId, $d['especialidad'], $d['telefono'], $d['estado'] ?? 'Disponible', $d['fecha_ingreso']]
            );
            return (int) $this->db->lastInsertId();
        });
    }

    public function update(int $id, array $d): void
    {
        $this->transaction(function () use ($id, $d) {
            $emp = $this->find($id);
            $usuarios = new Usuario();
            $usuarios->update((int) $emp['usuario_id'], $d['nombre'], $d['correo']);
            if (!empty($d['password'])) {
                $usuarios->setPassword((int) $emp['usuario_id'], $d['password']);
            }
            $this->run(
                'UPDATE empleados SET especialidad = ?, telefono = ?, estado = ?, fecha_ingreso = ? WHERE id = ?',
                [$d['especialidad'], $d['telefono'], $d['estado'], $d['fecha_ingreso'], $id]
            );
            $usuarios->setActivo((int) $emp['usuario_id'], $d['estado'] !== 'Inactivo');
        });
    }

    public function setEstado(int $id, string $estado): void
    {
        $this->transaction(function () use ($id, $estado) {
            $this->run('UPDATE empleados SET estado = ? WHERE id = ?', [$estado, $id]);
            $this->run(
                'UPDATE usuarios u JOIN empleados e ON e.usuario_id = u.id SET u.activo = ? WHERE e.id = ?',
                [(int) ($estado !== 'Inactivo'), $id]
            );
        });
    }
}
