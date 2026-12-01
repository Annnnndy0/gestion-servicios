<?php
/**
 * API de autenticación
 *   POST ?action=login        { correo, password }
 *   POST ?action=registro     { nombre, identificacion, telefono, correo, direccion, password, password_confirm }
 *   POST ?action=recuperar    { correo }
 *   POST ?action=restablecer  { token, password, password_confirm }
 *   POST ?action=logout
 *   GET  ?action=me
 */
require __DIR__ . '/_init.php';

$action = Request::query('action');
$body = Request::body();

switch (Request::method() . ' ' . $action) {

    case 'POST login':
        $v = Validator::make($body, [
            'correo'   => 'required|email|max:150',
            'password' => 'required|max:100',
        ], ['correo' => 'El correo', 'password' => 'La contraseña']);
        if ($v->fails()) {
            Response::validation($v->errors());
        }
        [$usuario, $error] = Auth::attempt($v->validated()['correo'], (string) $body['password']);
        if ($error) {
            Response::error($error, 401);
        }
        Auth::login($usuario);
        Response::ok(['user' => Auth::user(), 'csrf' => Auth::csrfToken(), 'redirect' => 'dashboard.php'], 'Bienvenido, ' . $usuario['nombre']);

    case 'POST registro':
        $v = Validator::make($body, [
            'nombre'           => 'required|name|max:100',
            'identificacion'   => 'required|ident',
            'telefono'         => 'required|phone',
            'correo'           => 'required|email|max:150',
            'direccion'        => 'max:200',
            'password'         => 'required|password|max:100',
            'password_confirm' => 'required|same:password',
        ], [
            'nombre' => 'El nombre', 'identificacion' => 'La identificación', 'telefono' => 'El teléfono',
            'correo' => 'El correo', 'direccion' => 'La dirección', 'password' => 'La contraseña',
            'password_confirm' => 'La confirmación',
        ]);
        $errors = $v->errors();
        $d = $v->validated();
        $usuarios = new Usuario();
        $clientes = new Cliente();
        if (!isset($errors['correo']) && $usuarios->emailExists($d['correo'])) {
            $errors['correo'] = 'Ya existe una cuenta con este correo.';
        }
        if (!isset($errors['identificacion']) && $clientes->identificacionExists($d['identificacion'])) {
            $errors['identificacion'] = 'Esta identificación ya está registrada. Contacta a la empresa para vincular tu cuenta.';
        }
        if ($errors) {
            Response::validation($errors);
        }
        $d['password'] = (string) $body['password'];
        $usuarioId = $clientes->register($d);
        Auth::login($usuarios->findByEmail($d['correo']));
        Response::ok(['id' => $usuarioId, 'csrf' => Auth::csrfToken(), 'redirect' => 'dashboard.php'], 'Cuenta creada correctamente.', 201);

    case 'POST recuperar':
        $v = Validator::make($body, ['correo' => 'required|email|max:150'], ['correo' => 'El correo']);
        if ($v->fails()) {
            Response::validation($v->errors());
        }
        $usuarios = new Usuario();
        $u = $usuarios->findByEmail($v->validated()['correo']);
        $data = null;
        if ($u && (int) $u['activo']) {
            $token = $usuarios->createResetToken((int) $u['id']);
            // Simulación de envío de correo: en producción se enviaría con mail()/SMTP.
            if (config('recovery_demo')) {
                $data = ['enlace' => 'recuperar.php?token=' . $token];
            }
        }
        // Mismo mensaje exista o no el correo (no se revela qué cuentas existen).
        Response::ok($data, 'Si el correo está registrado, recibirás un enlace para restablecer la contraseña (válido por 1 hora).');

    case 'POST restablecer':
        $v = Validator::make($body, [
            'token'            => 'required|max:64',
            'password'         => 'required|password|max:100',
            'password_confirm' => 'required|same:password',
        ], ['password' => 'La contraseña', 'password_confirm' => 'La confirmación']);
        if ($v->fails()) {
            Response::validation($v->errors());
        }
        $usuarios = new Usuario();
        $u = $usuarios->findByResetToken($v->validated()['token']);
        if (!$u) {
            Response::error('El enlace no es válido o ya expiró. Solicita uno nuevo.', 400);
        }
        $usuarios->setPassword((int) $u['id'], (string) $body['password']);
        Response::ok(['redirect' => 'login.php?restablecida=1'], 'Contraseña actualizada. Ya puedes iniciar sesión.');

    case 'POST logout':
        Auth::logout();
        Response::ok(['redirect' => 'login.php'], 'Sesión cerrada.');

    case 'GET me':
        Response::ok(Auth::requireApi());

    default:
        Response::error('Acción no válida.', 404);
}
