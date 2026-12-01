<?php
/**
 * API del catálogo de servicios
 *   GET                         listado (clientes y empleados ven solo los activos)
 *   POST / PUT ?id / PATCH ?id / DELETE ?id   (administrador)
 */
require __DIR__ . '/_init.php';

$user = Auth::requireApi();
$servicios = new Servicio();
$id = Request::int('id');

function validarServicio(array $body, Servicio $servicios, ?int $id = null): array
{
    $v = Validator::make($body, [
        'nombre'      => 'required|max:100',
        'descripcion' => 'max:255',
        'precio'      => 'required|decimal',
    ], ['nombre' => 'El nombre', 'descripcion' => 'La descripción', 'precio' => 'El precio']);
    $errors = $v->errors();
    $d = $v->validated();
    if (!isset($errors['nombre']) && $servicios->nombreExists($d['nombre'], $id)) {
        $errors['nombre'] = 'Ya existe un servicio con este nombre.';
    }
    if ($errors) {
        Response::validation($errors);
    }
    $d['precio'] = round((float) $d['precio'], 2);
    return $d;
}

if (Request::method() !== 'GET') {
    Auth::requireApi(Auth::ADMIN);
}
if ($id && !$servicios->find($id)) {
    Response::error('Servicio no encontrado.', 404);
}

switch (Request::method()) {
    case 'GET':
        Response::ok($servicios->list(!Auth::is(Auth::ADMIN) || Request::query('activos') === '1'));

    case 'POST':
        $newId = $servicios->create(validarServicio(Request::body(), $servicios));
        Response::ok($servicios->find($newId), 'Servicio creado.', 201);

    case 'PUT':
        $id ?? Response::error('Falta el identificador.', 400);
        $servicios->update($id, validarServicio(Request::body(), $servicios, $id));
        Response::ok($servicios->find($id), 'Servicio actualizado.');

    case 'PATCH':
        $id ?? Response::error('Falta el identificador.', 400);
        $activo = filter_var(Request::body()['activo'] ?? null, FILTER_VALIDATE_BOOLEAN);
        $servicios->setActivo($id, $activo);
        Response::ok($servicios->find($id), $activo ? 'Servicio activado.' : 'Servicio desactivado.');

    case 'DELETE':
        $id ?? Response::error('Falta el identificador.', 400);
        $r = $servicios->delete($id);
        Response::ok(['resultado' => $r], $r === 'eliminado'
            ? 'Servicio eliminado.'
            : 'El servicio tiene solicitudes asociadas: se desactivó en lugar de eliminarse.');

    default:
        Response::error('Método no permitido.', 405);
}
