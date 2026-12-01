<?php
/**
 * API de solicitudes
 *   GET     ?q=&estado=&prioridad=&servicio_id=&empleado_id=&desde=&hasta=&sin_asignar=1
 *   GET     ?id=N                                  detalle + historial
 *   POST                                           crear
 *   PUT     ?id=N                                  editar datos (administrador)
 *   PATCH   ?id=N&accion=estado  { estado, comentario }
 *   PATCH   ?id=N&accion=asignar { empleado_id }   (administrador)
 *   DELETE  ?id=N                                  (administrador)
 *
 * Alcance por rol:
 *   administrador → todas · empleado → asignadas a él · cliente → las propias
 */
require __DIR__ . '/_init.php';

$user = Auth::requireApi();
$solicitudes = new Solicitud();
$id = Request::int('id');
$rol = $user['rol'];

/** Verifica que el usuario pueda ver / modificar la solicitud. */
function solicitudVisible(Solicitud $solicitudes, ?int $id, array $user): array
{
    $s = $id ? $solicitudes->find($id) : null;
    if (!$s) {
        Response::error('Solicitud no encontrada.', 404);
    }
    $permitido = match ($user['rol']) {
        Auth::ADMIN    => true,
        Auth::EMPLEADO => (int) $s['empleado_id'] === (int) $user['empleado_id'],
        Auth::CLIENTE  => (int) $s['cliente_id'] === (int) $user['cliente_id'],
        default        => false,
    };
    if (!$permitido) {
        Response::error('No tienes acceso a esta solicitud.', 403);
    }
    return $s;
}

function validarSolicitud(array $body, string $rol): array
{
    $rules = [
        'servicio_id' => 'required|int',
        'descripcion' => 'required|min:10|max:1000',
        'prioridad'   => 'required|in:' . implode(',', Solicitud::PRIORIDADES),
        // El cliente siempre registra por la web: el canal lo fija el servidor.
        'canal'       => ($rol === Auth::CLIENTE ? '' : 'required|') . 'in:' . implode(',', Solicitud::CANALES),
    ];
    if ($rol !== Auth::CLIENTE) {
        $rules['cliente_id'] = 'required|int';
        $rules['empleado_id'] = 'int';
    }
    $v = Validator::make($body, $rules, [
        'cliente_id' => 'El cliente', 'servicio_id' => 'El servicio', 'empleado_id' => 'El empleado',
        'descripcion' => 'La descripción', 'prioridad' => 'La prioridad', 'canal' => 'El canal',
    ]);
    $errors = $v->errors();
    $d = $v->validated();

    if (!isset($errors['servicio_id'])) {
        $sv = (new Servicio())->find((int) $d['servicio_id']);
        if (!$sv || !(int) $sv['activo']) {
            $errors['servicio_id'] = 'El servicio seleccionado no está disponible.';
        }
    }
    if (isset($d['cliente_id']) && !isset($errors['cliente_id'])) {
        $c = (new Cliente())->find((int) $d['cliente_id']);
        if (!$c || !(int) $c['activo']) {
            $errors['cliente_id'] = 'El cliente no existe o está inactivo.';
        }
    }
    if (!empty($d['empleado_id']) && !isset($errors['empleado_id'])) {
        $e = (new Empleado())->find((int) $d['empleado_id']);
        if (!$e || $e['estado'] === 'Inactivo') {
            $errors['empleado_id'] = 'El empleado no está activo.';
        }
    }
    if ($errors) {
        Response::validation($errors);
    }
    return $d;
}

switch (Request::method()) {
    case 'GET':
        if ($id) {
            $s = solicitudVisible($solicitudes, $id, $user);
            $s['historial'] = $solicitudes->historial($id);
            Response::ok($s);
        }
        $f = [
            'q'           => Request::query('q'),
            'estado'      => Request::query('estado'),
            'prioridad'   => Request::query('prioridad'),
            'servicio_id' => Request::int('servicio_id'),
            'empleado_id' => Request::int('empleado_id'),
            'cliente_id'  => Request::int('cliente_id'),
            'desde'       => Request::query('desde'),
            'hasta'       => Request::query('hasta'),
            'sin_asignar' => Request::query('sin_asignar') === '1',
            'limit'       => Request::int('limit'),
        ];
        foreach (['desde', 'hasta'] as $k) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$k])) {
                $f[$k] = '';
            }
        }
        // Alcance según rol (no se puede saltar con parámetros de la URL)
        if ($rol === Auth::EMPLEADO) {
            $f['empleado_id'] = (int) $user['empleado_id'] ?: -1;
        } elseif ($rol === Auth::CLIENTE) {
            $f['cliente_id'] = (int) $user['cliente_id'] ?: -1;
        }
        Response::ok($solicitudes->list($f));

    case 'POST':
        $d = validarSolicitud(Request::body(), $rol);
        if ($rol === Auth::CLIENTE) {
            if (!$user['cliente_id']) {
                Response::error('Tu cuenta no tiene ficha de cliente asociada.', 400);
            }
            $d['cliente_id'] = (int) $user['cliente_id'];
            $d['empleado_id'] = null;
            $d['canal'] = 'Web';
        } elseif ($rol === Auth::EMPLEADO) {
            // Lo que registra un empleado (llamada, visita) queda asignado a él.
            $d['empleado_id'] = (int) $user['empleado_id'] ?: null;
        }
        $newId = $solicitudes->create($d, (int) $user['id']);
        Response::ok($solicitudes->find($newId), 'Solicitud #' . $newId . ' registrada.', 201);

    case 'PUT':
        Auth::requireApi(Auth::ADMIN);
        solicitudVisible($solicitudes, $id, $user);
        $d = validarSolicitud(Request::body(), $rol);
        $solicitudes->update($id, $d);
        Response::ok($solicitudes->find($id), 'Solicitud actualizada.');

    case 'PATCH':
        $s = solicitudVisible($solicitudes, $id, $user);
        $accion = Request::query('accion');
        $body = Request::body();

        if ($accion === 'asignar') {
            Auth::requireApi(Auth::ADMIN);
            $v = Validator::make($body, ['empleado_id' => 'int'], ['empleado_id' => 'El empleado']);
            if ($v->fails()) {
                Response::validation($v->errors());
            }
            $empId = $v->validated()['empleado_id'] ? (int) $v->validated()['empleado_id'] : null;
            if ($empId) {
                $e = (new Empleado())->find($empId);
                if (!$e || $e['estado'] === 'Inactivo') {
                    Response::validation(['empleado_id' => 'El empleado no está activo.']);
                }
            }
            $solicitudes->assign($id, $empId, (int) $user['id']);
            Response::ok($solicitudes->find($id), $empId ? 'Empleado asignado.' : 'Asignación retirada.');
        }

        if ($accion === 'estado') {
            if ($rol === Auth::CLIENTE) {
                Response::error('Los clientes no pueden cambiar el estado.', 403);
            }
            $v = Validator::make($body, [
                'estado'     => 'required|in:' . implode(',', Solicitud::ESTADOS),
                'comentario' => 'max:255',
            ], ['estado' => 'El estado', 'comentario' => 'El comentario']);
            if ($v->fails()) {
                Response::validation($v->errors());
            }
            $d = $v->validated();
            if ($d['estado'] !== 'Pendiente' && !$s['empleado_id']) {
                Response::validation(['estado' => 'Asigna un empleado antes de avanzar la solicitud.']);
            }
            if (!$solicitudes->changeEstado($id, $d['estado'], (int) $user['id'], $d['comentario'])) {
                Response::validation(['estado' => 'La solicitud ya tiene ese estado.']);
            }
            Response::ok($solicitudes->find($id), 'Estado actualizado a "' . $d['estado'] . '".');
        }
        Response::error('Acción no válida.', 400);

    case 'DELETE':
        Auth::requireApi(Auth::ADMIN);
        solicitudVisible($solicitudes, $id, $user);
        $solicitudes->delete($id);
        Response::ok(null, 'Solicitud eliminada.');

    default:
        Response::error('Método no permitido.', 405);
}
