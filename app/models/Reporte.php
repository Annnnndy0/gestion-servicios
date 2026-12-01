<?php
declare(strict_types=1);

/**
 * Consultas estadísticas. Todas aceptan un "alcance" para que cada rol
 * solo vea sus datos:  ['empleado_id' => 3]  o  ['cliente_id' => 7].
 * También aceptan un rango de fechas: ['desde' => 'Y-m-d', 'hasta' => 'Y-m-d'].
 */
final class Reporte extends Model
{
    private function where(array $scope, string $alias = 's'): array
    {
        $sql = ' WHERE 1 = 1';
        $p = [];
        foreach (['empleado_id', 'cliente_id'] as $k) {
            if (!empty($scope[$k])) {
                $sql .= " AND {$alias}.{$k} = :{$k}";
                $p[$k] = (int) $scope[$k];
            }
        }
        if (!empty($scope['desde'])) {
            $sql .= " AND {$alias}.fecha >= :desde";
            $p['desde'] = $scope['desde'] . ' 00:00:00';
        }
        if (!empty($scope['hasta'])) {
            $sql .= " AND {$alias}.fecha <= :hasta";
            $p['hasta'] = $scope['hasta'] . ' 23:59:59';
        }
        return [$sql, $p];
    }

    public function resumen(array $scope = []): array
    {
        [$w, $p] = $this->where($scope);
        $r = $this->one("SELECT COUNT(*) AS total,
            SUM(s.estado = 'Pendiente') AS pendientes,
            SUM(s.estado = 'En proceso') AS en_proceso,
            SUM(s.estado = 'En espera') AS en_espera,
            SUM(s.estado = 'Finalizada') AS finalizadas,
            SUM(s.empleado_id IS NULL AND s.estado <> 'Finalizada') AS sin_asignar,
            SUM(s.prioridad = 'Urgente' AND s.estado <> 'Finalizada') AS urgentes_abiertas,
            ROUND(AVG(CASE WHEN s.estado = 'Finalizada' THEN TIMESTAMPDIFF(HOUR, s.fecha, s.fecha_finalizacion) END), 1) AS horas_promedio,
            COALESCE(SUM(CASE WHEN s.estado = 'Finalizada' THEN sv.precio END), 0) AS ingresos
            FROM solicitudes s JOIN servicios sv ON sv.id = s.servicio_id {$w}", $p);

        $r = array_map(static fn ($v) => $v === null ? 0 : $v + 0, $r);
        $r['clientes'] = (int) $this->scalar('SELECT COUNT(*) FROM clientes WHERE activo = 1');
        $r['clientes_nuevos_mes'] = (int) $this->scalar('SELECT COUNT(*) FROM clientes WHERE creado_en >= DATE_SUB(NOW(), INTERVAL 30 DAY)');
        $r['empleados'] = (int) $this->scalar("SELECT COUNT(*) FROM empleados WHERE estado <> 'Inactivo'");
        $r['empleados_disponibles'] = (int) $this->scalar("SELECT COUNT(*) FROM empleados WHERE estado = 'Disponible'");
        $r['tasa_finalizacion'] = $r['total'] > 0 ? round($r['finalizadas'] * 100 / $r['total'], 1) : 0;
        return $r;
    }

    public function porEstado(array $scope = []): array
    {
        [$w, $p] = $this->where($scope);
        $rows = $this->all("SELECT s.estado, COUNT(*) AS total FROM solicitudes s {$w} GROUP BY s.estado", $p);
        $map = array_fill_keys(Solicitud::ESTADOS, 0);
        foreach ($rows as $r) {
            $map[$r['estado']] = (int) $r['total'];
        }
        return $map;
    }

    public function porPrioridad(array $scope = []): array
    {
        [$w, $p] = $this->where($scope);
        $rows = $this->all("SELECT s.prioridad, COUNT(*) AS total FROM solicitudes s {$w} GROUP BY s.prioridad", $p);
        $map = array_fill_keys(Solicitud::PRIORIDADES, 0);
        foreach ($rows as $r) {
            $map[$r['prioridad']] = (int) $r['total'];
        }
        return $map;
    }

    public function porCanal(array $scope = []): array
    {
        [$w, $p] = $this->where($scope);
        $rows = $this->all("SELECT s.canal, COUNT(*) AS total FROM solicitudes s {$w} GROUP BY s.canal", $p);
        $map = array_fill_keys(Solicitud::CANALES, 0);
        foreach ($rows as $r) {
            $map[$r['canal']] = (int) $r['total'];
        }
        return $map;
    }

    /** Solicitudes recibidas y finalizadas por mes (últimos N meses). */
    public function porMes(array $scope = [], int $meses = 6): array
    {
        [$w, $p] = $this->where($scope);
        $p['inicio'] = date('Y-m-01', strtotime('-' . ($meses - 1) . ' months'));
        $rows = $this->all("SELECT DATE_FORMAT(s.fecha, '%Y-%m') AS mes, COUNT(*) AS recibidas,
            SUM(s.estado = 'Finalizada') AS finalizadas
            FROM solicitudes s {$w} AND s.fecha >= :inicio GROUP BY mes ORDER BY mes", $p);
        $byMonth = array_column($rows, null, 'mes');

        $out = [];
        for ($i = $meses - 1; $i >= 0; $i--) {
            $m = date('Y-m', strtotime("first day of -{$i} months"));
            $out[] = [
                'mes'         => $m,
                'recibidas'   => (int) ($byMonth[$m]['recibidas'] ?? 0),
                'finalizadas' => (int) ($byMonth[$m]['finalizadas'] ?? 0),
            ];
        }
        return $out;
    }

    /**
     * Actividad diaria de los últimos N días y totales del periodo anterior
     * (para mostrar "vs. 30 días anteriores").
     */
    public function actividad(array $scope = [], int $dias = 30): array
    {
        unset($scope['desde'], $scope['hasta']);
        [$w, $p] = $this->where($scope);
        $inicio = date('Y-m-d', strtotime('-' . ($dias - 1) . ' days'));
        $inicioPrev = date('Y-m-d', strtotime('-' . (2 * $dias - 1) . ' days'));

        $rec = $this->all("SELECT DATE(s.fecha) AS dia, COUNT(*) AS n FROM solicitudes s {$w} AND s.fecha >= :ini GROUP BY dia", $p + ['ini' => $inicio]);
        $fin = $this->all("SELECT DATE(s.fecha_finalizacion) AS dia, COUNT(*) AS n FROM solicitudes s {$w} AND s.fecha_finalizacion >= :ini GROUP BY dia", $p + ['ini' => $inicio]);
        $rec = array_column($rec, 'n', 'dia');
        $fin = array_column($fin, 'n', 'dia');

        $serie = [];
        for ($i = $dias - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $serie[] = ['dia' => $d, 'recibidas' => (int) ($rec[$d] ?? 0), 'finalizadas' => (int) ($fin[$d] ?? 0)];
        }

        $prev = $this->one("SELECT
            SUM(s.fecha >= :a1 AND s.fecha < :b1) AS recibidas,
            SUM(s.fecha_finalizacion >= :a2 AND s.fecha_finalizacion < :b2) AS finalizadas
            FROM solicitudes s {$w}", $p + ['a1' => $inicioPrev, 'b1' => $inicio, 'a2' => $inicioPrev, 'b2' => $inicio]);

        return [
            'dias'     => $serie,
            'actual'   => [
                'recibidas'   => array_sum(array_column($serie, 'recibidas')),
                'finalizadas' => array_sum(array_column($serie, 'finalizadas')),
            ],
            'anterior' => ['recibidas' => (int) $prev['recibidas'], 'finalizadas' => (int) $prev['finalizadas']],
        ];
    }

    public function serviciosMasSolicitados(array $scope = [], int $limit = 8): array
    {
        [$w, $p] = $this->where($scope);
        return array_map(static fn ($r) => [
            'servicio'    => $r['servicio'],
            'total'       => (int) $r['total'],
            'finalizadas' => (int) $r['finalizadas'],
            'ingresos'    => (float) $r['ingresos'],
        ], $this->all("SELECT sv.nombre AS servicio, COUNT(*) AS total,
            SUM(s.estado = 'Finalizada') AS finalizadas,
            COALESCE(SUM(CASE WHEN s.estado = 'Finalizada' THEN sv.precio END), 0) AS ingresos
            FROM solicitudes s JOIN servicios sv ON sv.id = s.servicio_id {$w}
            GROUP BY sv.id, sv.nombre ORDER BY total DESC LIMIT " . (int) $limit, $p));
    }

    /** Rendimiento por empleado: asignadas, finalizadas, tiempo medio, efectividad. */
    public function rendimientoEmpleados(array $scope = []): array
    {
        [$w, $p] = $this->where($scope);
        $cond = substr($w, strlen(' WHERE 1 = 1'));
        $rows = $this->all("SELECT e.id, u.nombre, e.especialidad, e.estado AS disponibilidad,
            COUNT(s.id) AS asignadas,
            COALESCE(SUM(s.estado = 'Finalizada'), 0) AS finalizadas,
            COALESCE(SUM(s.estado IN ('Pendiente','En proceso','En espera')), 0) AS abiertas,
            ROUND(AVG(CASE WHEN s.estado = 'Finalizada' THEN TIMESTAMPDIFF(HOUR, s.fecha, s.fecha_finalizacion) END), 1) AS horas_promedio
            FROM empleados e
            JOIN usuarios u ON u.id = e.usuario_id
            LEFT JOIN solicitudes s ON s.empleado_id = e.id {$cond}
            GROUP BY e.id, u.nombre, e.especialidad, e.estado
            ORDER BY finalizadas DESC, u.nombre", $p);
        return array_map(static function ($r) {
            $r['asignadas'] = (int) $r['asignadas'];
            $r['finalizadas'] = (int) $r['finalizadas'];
            $r['abiertas'] = (int) $r['abiertas'];
            $r['horas_promedio'] = $r['horas_promedio'] !== null ? (float) $r['horas_promedio'] : null;
            $r['efectividad'] = $r['asignadas'] > 0 ? round($r['finalizadas'] * 100 / $r['asignadas'], 1) : 0;
            return $r;
        }, $rows);
    }

    public function clientesFrecuentes(array $scope = [], int $limit = 5): array
    {
        [$w, $p] = $this->where($scope);
        return $this->all("SELECT c.nombre, COUNT(*) AS total FROM solicitudes s
            JOIN clientes c ON c.id = s.cliente_id {$w}
            GROUP BY c.id, c.nombre ORDER BY total DESC LIMIT " . (int) $limit, $p);
    }
}
