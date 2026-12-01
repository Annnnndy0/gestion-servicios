<?php
/**
 * Pruebas automáticas de la API (funcionales y de seguridad).
 *
 * Uso (con el servidor encendido y los datos de demostración cargados):
 *   php tests/prueba_api.php                      -> http://127.0.0.1:8080
 *   php tests/prueba_api.php http://localhost/gestion-servicios
 *
 * Importante: crea y modifica registros. Al terminar vuelve a importar
 * database/seed.sql para restaurar los datos de demostración.
 */
declare(strict_types=1);

$BASE = rtrim($argv[1] ?? 'http://127.0.0.1:8080', '/');
$ok = 0;
$fail = 0;

final class Cliente
{
    private string $jar;
    public string $csrf = '';

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'ts');
        $html = $this->raw('GET', '/login.php')['body'];
        preg_match('/name="csrf-token" content="([a-f0-9]+)"/', $html, $m);
        $this->csrf = $m[1] ?? '';
    }

    public function raw(string $method, string $path, ?array $body = null, ?string $csrf = null): array
    {
        $ch = curl_init($this->base . $path);
        $headers = ['Accept: application/json', 'X-CSRF-Token: ' . ($csrf ?? $this->csrf)];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_FOLLOWLOCATION => false,
        ]);
        $resp = (string) curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return ['code' => $code, 'body' => $resp, 'json' => json_decode($resp, true)];
    }

    public function api(string $method, string $path, ?array $body = null, ?string $csrf = null): array
    {
        return $this->raw($method, '/api/' . $path, $body, $csrf);
    }

    public static function login(string $base, string $correo, string $pass): self
    {
        $c = new self($base);
        $r = $c->api('POST', 'auth.php?action=login', ['correo' => $correo, 'password' => $pass]);
        if (($r['json']['ok'] ?? false) !== true) {
            throw new RuntimeException("No se pudo iniciar sesión como {$correo}: " . ($r['json']['message'] ?? $r['code']));
        }
        $c->csrf = $r['json']['data']['csrf'];
        return $c;
    }
}

function check(string $nombre, bool $cond, string $detalle = ''): void
{
    global $ok, $fail;
    if ($cond) {
        $ok++;
        echo "  \u{2713} {$nombre}\n";
    } else {
        $fail++;
        echo "  \u{2717} {$nombre}" . ($detalle ? "  -> {$detalle}" : '') . "\n";
    }
}

echo "TecnoServ · pruebas de la API en {$BASE}\n\n";

// ------------------------------------------------------------ Autenticación
echo "Autenticación\n";
$anon = new Cliente($BASE);
check('API sin sesión responde 401', $anon->api('GET', 'clientes.php')['code'] === 401);
$r = $anon->api('POST', 'auth.php?action=login', ['correo' => 'admin@tecnoserv.test', 'password' => 'incorrecta']);
check('Contraseña incorrecta es rechazada', $r['code'] === 401);
$r = $anon->api('POST', 'auth.php?action=login', ['correo' => 'no-es-correo', 'password' => '']);
check('Login valida campos (422)', $r['code'] === 422 && isset($r['json']['errors']['correo'], $r['json']['errors']['password']));
check('Token CSRF falso es rechazado (419)', $anon->api('POST', 'auth.php?action=login', ['correo' => 'a@b.co', 'password' => 'x'], 'falso')['code'] === 419);

$nuevo = new Cliente($BASE);
$correoNuevo = 'prueba' . time() . '@correo.test';
$r = $nuevo->api('POST', 'auth.php?action=registro', [
    'nombre' => 'Cliente de Prueba', 'identificacion' => 'T' . substr((string) time(), -8), 'telefono' => '8095551234',
    'correo' => $correoNuevo, 'password' => 'Prueba123', 'password_confirm' => 'Prueba123',
]);
check('Registro de cliente crea la cuenta (201)', $r['code'] === 201);
$r = (new Cliente($BASE))->api('POST', 'auth.php?action=registro', [
    'nombre' => 'Otro', 'identificacion' => '1020304050', 'telefono' => '8095551234',
    'correo' => 'cliente@tecnoserv.test', 'password' => 'debil', 'password_confirm' => 'otra',
]);
check('Registro rechaza correo/identificación duplicados y clave débil', $r['code'] === 422
    && isset($r['json']['errors']['correo'], $r['json']['errors']['identificacion'], $r['json']['errors']['password']));
$r = $anon->api('POST', 'auth.php?action=recuperar', ['correo' => 'sofia@tecnoserv.test']);
check('Recuperación genera enlace temporal (simulado)', ($r['json']['data']['enlace'] ?? '') !== '');
$tok = explode('token=', $r['json']['data']['enlace'] ?? 'token=')[1];
$r = $anon->api('POST', 'auth.php?action=restablecer', ['token' => $tok, 'password' => 'Empleado123*', 'password_confirm' => 'Empleado123*']);
check('Restablecer contraseña con el token', $r['code'] === 200);
check('El token no se puede reutilizar', $anon->api('POST', 'auth.php?action=restablecer', ['token' => $tok, 'password' => 'Empleado123*', 'password_confirm' => 'Empleado123*'])['code'] === 400);

$admin = Cliente::login($BASE, 'admin@tecnoserv.test', 'Admin123*');
$emp = Cliente::login($BASE, 'laura@tecnoserv.test', 'Empleado123*');
$cli = Cliente::login($BASE, 'cliente@tecnoserv.test', 'Cliente123*');
check('Login de los tres roles', true);

// ----------------------------------------------------------------- Clientes
echo "\nClientes\n";
$ident = 'P' . substr((string) time(), -7);
$r = $admin->api('POST', 'clientes.php', ['nombre' => 'Ferretería Prueba', 'identificacion' => $ident, 'telefono' => '8095550000', 'correo' => 'f@prueba.test', 'direccion' => 'Calle 1']);
check('Registrar cliente (201)', $r['code'] === 201);
$idCli = (int) ($r['json']['data']['id'] ?? 0);
$r = $admin->api('PUT', "clientes.php?id={$idCli}", ['nombre' => 'Ferretería Prueba SRL', 'identificacion' => $ident, 'telefono' => '8095559999']);
check('Actualizar cliente', ($r['json']['data']['telefono'] ?? '') === '8095559999');
$r = $admin->api('GET', 'clientes.php?q=' . urlencode($ident));
check('Buscar por identificación', count($r['json']['data'] ?? []) === 1);
$r = $admin->api('GET', 'clientes.php?q=' . urlencode('8095559999'));
check('Buscar por teléfono', count($r['json']['data'] ?? []) >= 1);
$r = $admin->api('GET', 'clientes.php?q=' . urlencode("' OR 1=1 --"));
check('Inyección SQL en la búsqueda devuelve 0 resultados', ($r['json']['data'] ?? null) === []);
$r = $admin->api('GET', 'clientes.php?id=1');
check('Historial de servicios del cliente', count($r['json']['data']['solicitudes'] ?? []) > 0);
check('Empleado no puede eliminar clientes (403)', $emp->api('DELETE', "clientes.php?id={$idCli}")['code'] === 403);
check('Cliente no accede al módulo de clientes (403)', $cli->api('GET', 'clientes.php')['code'] === 403);
$r = $admin->api('DELETE', "clientes.php?id={$idCli}");
check('Eliminar cliente sin solicitudes', ($r['json']['data']['resultado'] ?? '') === 'eliminado');
$r = $admin->api('DELETE', 'clientes.php?id=6');
check('Cliente con historial se desactiva en lugar de borrarse', ($r['json']['data']['resultado'] ?? '') === 'desactivado');

// ---------------------------------------------------------------- Empleados
echo "\nEmpleados\n";
$correoEmp = 'tecnico' . time() . '@tecnoserv.test';
$r = $admin->api('POST', 'empleados.php', ['nombre' => 'Técnico de Prueba', 'correo' => $correoEmp, 'especialidad' => 'Redes y conectividad', 'estado' => 'Disponible', 'password' => 'Tecnico123']);
check('Registrar empleado con su usuario (201)', $r['code'] === 201);
$idEmp = (int) ($r['json']['data']['id'] ?? 0);
check('El empleado nuevo puede iniciar sesión', (bool) Cliente::login($BASE, $correoEmp, 'Tecnico123'));
$r = $admin->api('PUT', "empleados.php?id={$idEmp}", ['nombre' => 'Técnico de Prueba', 'correo' => $correoEmp, 'especialidad' => 'Ciberseguridad', 'estado' => 'Ocupado']);
check('Modificar especialidad y disponibilidad', ($r['json']['data']['especialidad'] ?? '') === 'Ciberseguridad');
$r = $admin->api('GET', 'empleados.php?estado=Disponible');
check('Consultar disponibilidad (filtro)', !in_array(false, array_map(fn ($e) => $e['estado'] === 'Disponible', $r['json']['data'] ?? [false]), true));
$r = $admin->api('GET', 'empleados.php?id=2');
check('Consultar solicitudes asignadas', count($r['json']['data']['solicitudes'] ?? []) > 0);
check('Empleado cambia su propia disponibilidad', $emp->api('PATCH', 'empleados.php?id=2', ['estado' => 'Disponible'])['code'] === 200);
check('Empleado no cambia la de otro (403)', $emp->api('PATCH', 'empleados.php?id=1', ['estado' => 'Ocupado'])['code'] === 403);

// -------------------------------------------------------------- Solicitudes
echo "\nSolicitudes\n";
$r = $admin->api('POST', 'solicitudes.php', ['cliente_id' => 2, 'servicio_id' => 1, 'descripcion' => 'Prueba automática: equipo no enciende.', 'prioridad' => 'Alta', 'canal' => 'Llamada']);
check('Crear solicitud (201, estado Pendiente)', $r['code'] === 201 && ($r['json']['data']['estado'] ?? '') === 'Pendiente');
$idSol = (int) ($r['json']['data']['id'] ?? 0);
$r = $admin->api('PATCH', "solicitudes.php?id={$idSol}&accion=estado", ['estado' => 'En proceso']);
check('No se avanza sin empleado asignado (422)', $r['code'] === 422);
check('Asignar empleado responsable', $admin->api('PATCH', "solicitudes.php?id={$idSol}&accion=asignar", ['empleado_id' => 2])['code'] === 200);
check('Empleado asignado cambia el estado', $emp->api('PATCH', "solicitudes.php?id={$idSol}&accion=estado", ['estado' => 'En proceso', 'comentario' => 'En camino'])['code'] === 200);
check('Empleado finaliza la solicitud', $emp->api('PATCH', "solicitudes.php?id={$idSol}&accion=estado", ['estado' => 'Finalizada'])['code'] === 200);
$r = $admin->api('GET', "solicitudes.php?id={$idSol}");
check('Historial registra cada cambio (4 entradas)', count($r['json']['data']['historial'] ?? []) === 4);
check('Fecha de finalización registrada', !empty($r['json']['data']['fecha_finalizacion']));
$r = $admin->api('GET', 'solicitudes.php?estado=Pendiente&prioridad=Urgente');
check('Filtros por estado y prioridad', !in_array(false, array_map(fn ($s) => $s['estado'] === 'Pendiente' && $s['prioridad'] === 'Urgente', $r['json']['data'] ?? []), true));
$r = $cli->api('POST', 'solicitudes.php', ['servicio_id' => 2, 'descripcion' => '<script>alert(1)</script> laptop lenta', 'prioridad' => 'Media', 'canal' => 'Llamada', 'cliente_id' => 5]);
check('Cliente crea solicitud propia (se ignora cliente_id ajeno)', ($r['json']['data']['cliente_id'] ?? 0) === 1 && ($r['json']['data']['canal'] ?? '') === 'Web');
$r = $cli->api('POST', 'solicitudes.php', ['servicio_id' => 1, 'descripcion' => 'Sin canal: el servidor debe usar Web.', 'prioridad' => 'Baja']);
check('Cliente crea solicitud sin enviar canal (canal Web)', $r['code'] === 201 && ($r['json']['data']['canal'] ?? '') === 'Web');
$r = $cli->api('GET', 'solicitudes.php?cliente_id=3');
check('Cliente solo ve sus solicitudes', !in_array(false, array_map(fn ($s) => (int) $s['cliente_id'] === 1, $r['json']['data'] ?? [false]), true));
check('Cliente no abre solicitudes ajenas (403)', $cli->api('GET', 'solicitudes.php?id=3')['code'] === 403);
check('Cliente no cambia estados (403)', $cli->api('PATCH', 'solicitudes.php?id=72&accion=estado', ['estado' => 'Finalizada'])['code'] === 403);
$r = $emp->api('GET', 'solicitudes.php?empleado_id=1');
check('Empleado solo ve sus asignaciones', !in_array(false, array_map(fn ($s) => (int) $s['empleado_id'] === 2, $r['json']['data'] ?? [false]), true));
check('Empleado no puede eliminar solicitudes (403)', $emp->api('DELETE', "solicitudes.php?id={$idSol}")['code'] === 403);
check('Admin elimina la solicitud de prueba', $admin->api('DELETE', "solicitudes.php?id={$idSol}")['code'] === 200);

// ----------------------------------------------------------------- Reportes
echo "\nReportes\n";
$r = $admin->api('GET', 'reportes.php?tipo=completo');
$d = $r['json']['data'] ?? [];
check('Reporte completo con todas las métricas', isset($d['resumen']['clientes'], $d['resumen']['total'], $d['porEstado'], $d['servicios'], $d['empleados'], $d['porMes'], $d['actividad']));
check('Rango de fechas inválido (422)', $admin->api('GET', 'reportes.php?tipo=completo&desde=2026-12-31&hasta=2026-01-01')['code'] === 422);
check('Empleado no accede al reporte completo (403)', $emp->api('GET', 'reportes.php?tipo=completo')['code'] === 403);
$r = $cli->api('GET', 'reportes.php?tipo=dashboard');
check('Panel del cliente limitado a sus datos', ($r['json']['data']['rol'] ?? '') === 'cliente' && !isset($r['json']['data']['empleados']));

// --------------------------------------------------------------- Seguridad
echo "\nSeguridad\n";
$r = $cli->raw('GET', '/empleados.php');
check('Página de empleados prohibida para cliente (403)', $r['code'] === 403);
$r = $anon->raw('GET', '/dashboard.php');
check('Página protegida redirige al login sin sesión', $r['code'] === 302);
$cabeceras = get_headers($BASE . '/login.php', true) ?: [];
check('Cabecera Content-Security-Policy presente', isset($cabeceras['Content-Security-Policy']));
check('Cierre de sesión', $cli->api('POST', 'auth.php?action=logout')['code'] === 200 && $cli->api('GET', 'clientes.php')['code'] === 401);

echo "\nResultado: {$ok} correctas, {$fail} fallidas\n";
exit($fail > 0 ? 1 : 0);
