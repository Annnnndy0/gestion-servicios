<?php
/**
 * API de empleados
 *   GET     ?q=&especialidad=&estado=     listado (administrador)
 *   GET     ?opciones=1                   empleados asignables, disponibles primero
 *   GET     ?especialidades=1             lista de especialidades existentes
 *   GET     ?id=N                         detalle + solicitudes asignadas
 *   GET     ?yo=1                         ficha del empleado en sesión
 *   POST                                  crear (crea también su usuario)
 *   PUT     ?id=N                         actualizar
 *   PATCH   ?id=N  { estado }             cambiar disponibilidad (admin o el propio empleado)
 *   DELETE  ?id=N                         desactivar
 */
require __DIR__ . '/_init.php';

$user = Auth::requireApi(Auth::ADMIN, Auth::EMPLEADO);
$empleados = new Empleado();
$id = Request::int('id');
$esAdmin = Auth::is(Auth::ADMIN);
$esPropio = $id !== null && $id === ($user['empleado_id'] ?? null);

function empleadoOr404(Empleado $empleados, ?int $id): array
{
    $e = $id ? $empleados->find($id) : null;
    if (!$e) {
        Response::error('Empleado no encontrado.', 404);
    }
    return $e;
}

function validarEmpleado(array $body, ?array $actual = null): array
{
    $rules = [
        'nombre'        => 'required|name|max:100',
        'correo'        => 'required|email|max:150',
        'especialidad'  => 'required|max:80',
        'telefono'      => 'phone',
        'estado'        => 'required|in:' . implode(',', Empleado::ESTADOS),
        'fecha_ingreso' => 'date',
        // Al crear la contraseña es obligatoria; al editar es opcional.
        'password'      => ($actual ? '' : 'required|') . 'password|max:100',
    ];
    $v = Validator::make($body, $rules, [
        'nombre' => 'El nombre', 'correo' => 'El correo', 'especialidad' => 'La especialidad',
        'telefono' => 'El teléfono', 'estado' => 'El estado', 'fecha_ingreso' => 'La fecha de ingreso',
        'password' => 'La contraseña',
    ]);
    $errors = $v->errors();
    $d = $v->validated();
    if (!isset($errors['correo']) && (new Usuario())->emailExists($d['correo'], $actual ? (int) $actual['usuario_id'] : null)) {
        $errors['correo'] = 'Este correo ya está en uso por otro usuario.';
    }
    if ($errors) {
        Response::validation($errors);
    }
    $d['password'] = $d['password'] !== null ? (string) $body['password'] : null;
    return $d;
}

switch (Request::method()) {
    case 'GET':
        if (Request::query('opciones')) {
            Auth::requireApi(Auth::ADMIN);
            Response::ok($empleados->options());
        }
        if (Request::query('especialidades')) {
            Response::ok($empleados->especialidades());
        }
        if (Request::query('yo')) {
            if (!$user['empleado_id']) {
                Response::error('Tu usuario no tiene ficha de empleado.', 404);
            }
            Response::ok($empleados->find((int) $user['empleado_id']));
        }
        if ($id) {
            if (!$esAdmin && !$esPropio) {
                Response::error('No tienes permisos para ver este empleado.', 403);
            }
            $e = empleadoOr404($empleados, $id);
            $e['solicitudes'] = (new Solicitud())->list(['empleado_id' => $id]);
            Response::ok($e);
        }
        Auth::requireApi(Auth::ADMIN);
        Response::ok($empleados->list(Request::query('q'), Request::query('especialidad'), Request::query('estado')));

    case 'POST':
        Auth::requireApi(Auth::ADMIN);
        $d = validarEmpleado(Request::body());
        $newId = $empleados->create($d);
        Response::ok($empleados->find($newId), 'Empleado registrado. Ya puede iniciar sesión con su correo.', 201);

    case 'PUT':
        Auth::requireApi(Auth::ADMIN);
        $actual = empleadoOr404($empleados, $id);
        $d = validarEmpleado(Request::body(), $actual);
        $empleados->update($id, $d);
        Response::ok($empleados->find($id), 'Empleado actualizado.');

    case 'PATCH':
        if (!$esAdmin && !$esPropio) {
            Response::error('Solo puedes cambiar tu propia disponibilidad.', 403);
        }
        empleadoOr404($empleados, $id);
        $permitidos = $esAdmin ? Empleado::ESTADOS : ['Disponible', 'Ocupado'];
        $v = Validator::make(Request::body(), ['estado' => 'required|in:' . implode(',', $permitidos)], ['estado' => 'El estado']);
        if ($v->fails()) {
            Response::validation($v->errors());
        }
        $empleados->setEstado($id, $v->validated()['estado']);
        Response::ok($empleados->find($id), 'Disponibilidad actualizada.');

    case 'DELETE':
        Auth::requireApi(Auth::ADMIN);
        empleadoOr404($empleados, $id);
        $empleados->setEstado($id, 'Inactivo');
        Response::ok(null, 'Empleado desactivado. Su historial de solicitudes se conserva.');

    default:
        Response::error('Método no permitido.', 405);
}
