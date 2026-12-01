<?php
/**
 * API de reportes y estadísticas
 *   GET ?tipo=dashboard                 datos del panel según el rol en sesión
 *   GET ?tipo=completo&desde=&hasta=    reporte general (administrador)
 */
require __DIR__ . '/_init.php';

$user = Auth::requireApi();
$reportes = new Reporte();
$tipo = Request::query('tipo', 'dashboard');

$scope = match ($user['rol']) {
    // -1 si la cuenta no tiene ficha: así no se filtra nada por error
    Auth::EMPLEADO => ['empleado_id' => (int) $user['empleado_id'] ?: -1],
    Auth::CLIENTE  => ['cliente_id' => (int) $user['cliente_id'] ?: -1],
    default        => [],
};

if ($tipo === 'dashboard') {
    $data = [
        'rol'       => $user['rol'],
        'resumen'   => $reportes->resumen($scope),
        'porEstado' => $reportes->porEstado($scope),
        'porPrioridad' => $reportes->porPrioridad($scope),
        'actividad' => $reportes->actividad($scope),
        'servicios' => $reportes->serviciosMasSolicitados($scope, 6),
        'recientes' => (new Solicitud())->list($scope + ['limit' => 6]),
    ];
    if ($user['rol'] === Auth::ADMIN) {
        $data['empleados'] = (new Empleado())->list();
    }
    if ($user['rol'] === Auth::EMPLEADO) {
        $data['empleado'] = (new Empleado())->find((int) $user['empleado_id']);
    }
    Response::ok($data);
}

if ($tipo === 'completo') {
    Auth::requireApi(Auth::ADMIN);
    $v = Validator::make($_GET, ['desde' => 'date', 'hasta' => 'date'], ['desde' => 'La fecha inicial', 'hasta' => 'La fecha final']);
    if ($v->fails()) {
        Response::validation($v->errors());
    }
    $rango = array_filter($v->validated());
    if (isset($rango['desde'], $rango['hasta']) && $rango['desde'] > $rango['hasta']) {
        Response::validation(['hasta' => 'La fecha final debe ser posterior a la inicial.']);
    }
    Response::ok([
        'rango'        => $rango,
        'resumen'      => $reportes->resumen($rango),
        'porEstado'    => $reportes->porEstado($rango),
        'porPrioridad' => $reportes->porPrioridad($rango),
        'porCanal'     => $reportes->porCanal($rango),
        'porMes'       => $reportes->porMes($rango, 12),
        'actividad'    => $reportes->actividad(),
        'servicios'    => $reportes->serviciosMasSolicitados($rango, 10),
        'empleados'    => $reportes->rendimientoEmpleados($rango),
        'clientes'     => $reportes->clientesFrecuentes($rango),
        'generado'     => date('Y-m-d H:i'),
    ]);
}

Response::error('Tipo de reporte no válido.', 400);
