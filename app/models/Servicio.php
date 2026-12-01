<?php
declare(strict_types=1);

final class Servicio extends Model
{
    public function list(bool $soloActivos = false): array
    {
        $sql = 'SELECT sv.*, (SELECT COUNT(*) FROM solicitudes s WHERE s.servicio_id = sv.id) AS total_solicitudes FROM servicios sv';
        if ($soloActivos) {
            $sql .= ' WHERE sv.activo = 1';
        }
        return $this->all($sql . ' ORDER BY sv.nombre');
    }

    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM servicios WHERE id = ?', [$id]);
    }

    public function nombreExists(string $nombre, ?int $exceptId = null): bool
    {
        return (bool) $this->scalar('SELECT COUNT(*) FROM servicios WHERE nombre = ? AND id <> ?', [$nombre, $exceptId ?? 0]);
    }

    public function create(array $d): int
    {
        $this->run('INSERT INTO servicios (nombre, descripcion, precio) VALUES (?, ?, ?)', [$d['nombre'], $d['descripcion'], $d['precio']]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->run('UPDATE servicios SET nombre = ?, descripcion = ?, precio = ? WHERE id = ?', [$d['nombre'], $d['descripcion'], $d['precio'], $id]);
    }

    public function setActivo(int $id, bool $activo): void
    {
        $this->run('UPDATE servicios SET activo = ? WHERE id = ?', [(int) $activo, $id]);
    }

    /** Igual que con clientes: si tiene solicitudes solo se desactiva. */
    public function delete(int $id): string
    {
        if ((int) $this->scalar('SELECT COUNT(*) FROM solicitudes WHERE servicio_id = ?', [$id]) > 0) {
            $this->setActivo($id, false);
            return 'desactivado';
        }
        $this->run('DELETE FROM servicios WHERE id = ?', [$id]);
        return 'eliminado';
    }
}
