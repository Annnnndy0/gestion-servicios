<?php
/**
 * API de clientes
 *   GET     ?q=&estado=activos|inactivos     listado / búsqueda
 *   GET     ?opciones=1                       lista corta para selectores
 *   GET     ?id=N                             detalle + historial de solicitudes
 *   POST                                      crear
 *   PUT     ?id=N                             actualizar
 *   PATCH   ?id=N  { activo: true|false }     activar / desactivar
 *   DELETE  ?id=N                             eliminar (o desactivar si tiene historial)
 */
require __DIR__ . '/_init.php';

$user = Auth::requireApi(Auth::ADMIN, Auth::EMPLEADO);
$clientes = new Cliente();
$id = Request::int('id');

function validarCliente(array $body, Cliente $clientes, ?int $id = null): array
{
    $v = Validator::make($body, [
        'nombre'         => 'required|name|max:100',
        'identificacion' => 'required|ident',
        'telefono'       => 'required|phone',
        'correo'         => 'email|max:150',
        'direccion'      => 'max:200',
    ], [
        'nombre' => 'El nombre', 'identificacion' => 'La identificación', 'telefono' => 'El teléfono',
        'correo' => 'El correo', 'direccion' => 'La dirección',
    ]);
    $errors = $v->errors();
    $d = $v->validated();
    if (!isset($errors['identificacion']) && $clientes->identificacionExists($d['identificacion'], $id)) {
        $errors['identificacion'] = 'Ya existe un cliente con esta identificación.';
    }
    if ($errors) {
        Response::validation($errors);
    }
    return $d;
}

function clienteOr404(Cliente $clientes, ?int $id): array
{
    $c = $id ? $clientes->find($id) : null;
    if (!$c) {
        Response::error('Cliente no encontrado.', 404);
    }
    return $c;
}

switch (Request::method()) {
    case 'GET':
        if (Request::query('opciones')) {
            Response::ok($clientes->options());
        }
        if ($id) {
            $c = clienteOr404($clientes, $id);
            $c['solicitudes'] = (new Solicitud())->list(['cliente_id' => $id]);
            Response::ok($c);
        }
        Response::ok($clientes->list(Request::query('q'), Request::query('estado')));

    case 'POST':
        $d = validarCliente(Request::body(), $clientes);
        $newId = $clientes->create($d);
        Response::ok($clientes->find($newId), 'Cliente registrado correctamente.', 201);

    case 'PUT':
        clienteOr404($clientes, $id);
        $d = validarCliente(Request::body(), $clientes, $id);
        $clientes->update($id, $d);
        Response::ok($clientes->find($id), 'Cliente actualizado.');

    case 'PATCH':
        Auth::requireApi(Auth::ADMIN);
        clienteOr404($clientes, $id);
        $activo = filter_var(Request::body()['activo'] ?? null, FILTER_VALIDATE_BOOLEAN);
        $clientes->setActivo($id, $activo);
        Response::ok($clientes->find($id), $activo ? 'Cliente activado.' : 'Cliente desactivado.');

    case 'DELETE':
        Auth::requireApi(Auth::ADMIN);
        clienteOr404($clientes, $id);
        $r = $clientes->delete($id);
        Response::ok(['resultado' => $r], $r === 'eliminado'
            ? 'Cliente eliminado.'
            : 'El cliente tiene solicitudes registradas: se desactivó para conservar su historial.');

    default:
        Response::error('Método no permitido.', 405);
}
