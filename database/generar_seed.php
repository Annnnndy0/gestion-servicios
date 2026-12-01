<?php
/**
 * Genera database/seed.sql con datos de demostración.
 * Uso:  php database/generar_seed.php > database/seed.sql
 *
 * Las fechas se expresan relativas a NOW() para que los gráficos
 * siempre muestren actividad reciente, sin importar cuándo se importe.
 */
declare(strict_types=1);

mt_srand(2026);

function q(?string $v): string
{
    return $v === null ? 'NULL' : "'" . str_replace("'", "''", $v) . "'";
}
function hace(int $horas): string
{
    return "DATE_SUB(NOW(), INTERVAL {$horas} HOUR)";
}
function pick(array $a)
{
    return $a[mt_rand(0, count($a) - 1)];
}

$out = [];
$out[] = "-- Datos de demostración generados por database/generar_seed.php";
$out[] = "";
$out[] = "USE gestion_servicios;";
$out[] = "";
// DELETE en orden hijo → padre (en lugar de TRUNCATE) para no tener que
// desactivar la revisión de claves foráneas.
$tablas = ['historial', 'solicitudes', 'empleados', 'clientes', 'servicios', 'usuarios'];
$out[] = "-- Eliminar datos respetando las relaciones entre tablas";
foreach ($tablas as $t) {
    $out[] = "DELETE FROM {$t};";
}
$out[] = "";
$out[] = "-- Reiniciar los contadores autoincrementales";
foreach ($tablas as $t) {
    $out[] = "ALTER TABLE {$t} AUTO_INCREMENT = 1;";
}
$out[] = "";
$out[] = "";

// ---------------------------------------------------------------- usuarios
$hAdmin = password_hash('Admin123*', PASSWORD_DEFAULT);
$hEmp   = password_hash('Empleado123*', PASSWORD_DEFAULT);
$hCli   = password_hash('Cliente123*', PASSWORD_DEFAULT);

$usuarios = [
    [1, 'Andrea Salazar',  'admin@tecnoserv.test',    $hAdmin, 'administrador'],
    [2, 'Carlos Rivera',   'carlos@tecnoserv.test',   $hEmp,   'empleado'],
    [3, 'Laura Gómez',     'laura@tecnoserv.test',    $hEmp,   'empleado'],
    [4, 'Miguel Torres',   'miguel@tecnoserv.test',   $hEmp,   'empleado'],
    [5, 'Sofía Herrera',   'sofia@tecnoserv.test',    $hEmp,   'empleado'],
    [6, 'Daniel Castro',   'daniel@tecnoserv.test',   $hEmp,   'empleado'],
    [7, 'Valentina Ruiz',  'cliente@tecnoserv.test',  $hCli,   'cliente'],
    [8, 'Jorge Méndez',    'jorge.mendez@correo.test', $hCli,  'cliente'],
];
$rows = [];
foreach ($usuarios as [$id, $n, $c, $h, $r]) {
    $rows[] = "({$id}, " . q($n) . ", " . q($c) . ", " . q($h) . ", " . q($r) . ", " . hace(24 * 200) . ")";
}
$out[] = "INSERT INTO usuarios (id, nombre, correo, contrasena, rol, creado_en) VALUES\n  " . implode(",\n  ", $rows) . ";\n";

// --------------------------------------------------------------- empleados
$empleados = [
    [1, 2, 'Redes y conectividad',      '3001234501', 'Disponible', '2023-02-13'],
    [2, 3, 'Soporte técnico',           '3001234502', 'Ocupado',    '2022-08-01'],
    [3, 4, 'Desarrollo web',            '3001234503', 'Disponible', '2024-01-15'],
    [4, 5, 'Ciberseguridad',            '3001234504', 'Disponible', '2023-06-05'],
    [5, 6, 'Mantenimiento de equipos',  '3001234505', 'Ocupado',    '2021-11-22'],
];
$rows = [];
foreach ($empleados as [$id, $u, $esp, $tel, $est, $f]) {
    $rows[] = "({$id}, {$u}, " . q($esp) . ", " . q($tel) . ", " . q($est) . ", " . q($f) . ")";
}
$out[] = "INSERT INTO empleados (id, usuario_id, especialidad, telefono, estado, fecha_ingreso) VALUES\n  " . implode(",\n  ", $rows) . ";\n";

// --------------------------------------------------------------- servicios
$servicios = [
    [1, 'Soporte técnico remoto',          'Diagnóstico y solución de fallas por acceso remoto.',            25.00],
    [2, 'Mantenimiento preventivo',        'Limpieza, revisión de hardware y optimización de equipos.',      45.00],
    [3, 'Instalación de redes',            'Cableado estructurado, routers y puntos de acceso Wi-Fi.',       120.00],
    [4, 'Desarrollo de sitio web',         'Diseño y desarrollo de sitios web corporativos.',                650.00],
    [5, 'Recuperación de datos',           'Recuperación de información en discos dañados o borrados.',     90.00],
    [6, 'Instalación de software',         'Instalación y licenciamiento de programas de oficina.',          20.00],
    [7, 'Auditoría de ciberseguridad',     'Análisis de vulnerabilidades y recomendaciones de seguridad.',   300.00],
    [8, 'Configuración de servidores',     'Puesta en marcha de servidores, copias de seguridad y correo.',  180.00],
];
$rows = [];
foreach ($servicios as [$id, $n, $d, $p]) {
    $rows[] = "({$id}, " . q($n) . ", " . q($d) . ", " . number_format($p, 2, '.', '') . ")";
}
$out[] = "INSERT INTO servicios (id, nombre, descripcion, precio) VALUES\n  " . implode(",\n  ", $rows) . ";\n";

// ---------------------------------------------------------------- clientes
$clientes = [
    [1,  7,    'Valentina Ruiz',            '1020304050', '3104567890', 'cliente@tecnoserv.test',     'Calle 45 #12-30'],
    [2,  8,    'Jorge Méndez',              '79856321',   '3157894561', 'jorge.mendez@correo.test',   'Carrera 7 #80-15'],
    [3,  null, 'Papelería El Estudiante',   '900123456-1', '6014567788', 'ventas@elestudiante.test',  'Av. Boyacá #64-20'],
    [4,  null, 'María Fernanda López',      '1032456789', '3209876543', 'mafe.lopez@correo.test',     'Calle 100 #15-40'],
    [5,  null, 'Clínica Dental Sonrisas',   '901987654-3', '6017001122', 'admin@sonrisas.test',       'Calle 72 #10-05'],
    [6,  null, 'Andrés Felipe Cárdenas',    '80123987',   '3012223344', null,                         'Diagonal 40 #22-11'],
    [7,  null, 'Restaurante La Sazón',      '900555777-2', '6013339911', 'contacto@lasazon.test',     'Carrera 15 #93-60'],
    [8,  null, 'Camila Ortiz',              '1019876543', '3176665544', 'camila.ortiz@correo.test',   'Transversal 5 #3-21'],
    [9,  null, 'Colegio Nuevo Horizonte',   '860444222-9', '6018884455', 'sistemas@nuevohorizonte.test', 'Calle 134 #19-80'],
    [10, null, 'Ricardo Peña',              '19456123',   '3005551212', null,                         'Carrera 50 #26-30'],
    [11, null, 'Ferretería Don Pedro',      '900888111-4', '6012227788', 'ferreteria@donpedro.test',  'Av. 68 #45-12'],
    [12, null, 'Natalia Vargas',            '1015678234', '3128889900', 'nati.vargas@correo.test',    'Calle 26 #68-91'],
    [13, null, 'Estudio Contable Aliados',  '901222333-5', '6014443322', 'info@aliados.test',         'Carrera 11 #82-71'],
    [14, null, 'Felipe Guerrero',           '1001234567', '3184445566', 'felipe.g@correo.test',       'Calle 9 #4-50'],
];
$rows = [];
foreach ($clientes as [$id, $u, $n, $ident, $tel, $c, $dir]) {
    $creado = hace(24 * mt_rand(170, 200));
    $rows[] = "({$id}, " . ($u ?? 'NULL') . ", " . q($n) . ", " . q($ident) . ", " . q($tel) . ", " . q($c) . ", " . q($dir) . ", {$creado})";
}
// Un cliente inactivo para demostrar la desactivación
$out[] = "INSERT INTO clientes (id, usuario_id, nombre, identificacion, telefono, correo, direccion, creado_en) VALUES\n  " . implode(",\n  ", $rows) . ";\n";
$out[] = "UPDATE clientes SET activo = 0 WHERE id = 10;\n";

// ------------------------------------------------------------- solicitudes
$descripciones = [
    1 => ['El computador no enciende después de una actualización.', 'Correo electrónico no sincroniza en el celular.', 'Impresora de red no aparece en los equipos.'],
    2 => ['Mantenimiento anual de 6 equipos de escritorio.', 'Portátil se calienta y se apaga solo.', 'Limpieza y cambio de pasta térmica.'],
    3 => ['Ampliar cobertura Wi-Fi a la segunda planta.', 'Cableado de 10 puntos de red para la oficina nueva.', 'Internet intermitente en la sala de reuniones.'],
    4 => ['Página web corporativa con formulario de contacto.', 'Tienda en línea para catálogo de productos.', 'Rediseño del sitio web actual.'],
    5 => ['Disco externo no es reconocido, contiene facturas.', 'Se borraron fotos de la tarjeta SD por error.'],
    6 => ['Instalar paquete de ofimática en 4 equipos.', 'Instalar software contable y configurar usuarios.'],
    7 => ['Revisión de seguridad tras correo sospechoso.', 'Auditoría de contraseñas y accesos de empleados.'],
    8 => ['Configurar servidor de archivos compartidos.', 'Programar copias de seguridad automáticas.'],
];
// Peso de cada servicio (para que haya "más solicitados")
$pesoServicio = [1 => 9, 2 => 7, 3 => 5, 4 => 2, 5 => 3, 6 => 6, 7 => 2, 8 => 3];
$especialidadServicio = [1 => 2, 2 => 5, 3 => 1, 4 => 3, 5 => 5, 6 => 2, 7 => 4, 8 => 1];
$bolsa = [];
foreach ($pesoServicio as $s => $p) {
    for ($i = 0; $i < $p; $i++) $bolsa[] = $s;
}
$empleadoUsuario = [1 => 2, 2 => 3, 3 => 4, 4 => 5, 5 => 6];
$clienteUsuario  = [1 => 7, 2 => 8];

$solRows = [];
$hisRows = [];
$total = 72;
for ($id = 1; $id <= $total; $id++) {
    // Más antiguas primero: de ~175 días hasta pocas horas atrás
    $creadaHace = (int) round(24 * 175 * (1 - ($id - 1) / $total) ** 1.8) + mt_rand(2, 20);
    $servicio = pick($bolsa);
    $clientePool = [1, 1, 2, 3, 4, 5, 5, 6, 7, 8, 9, 9, 11, 12, 13, 14];
    $cliente = pick($clientePool);
    $prioridad = pick(['Baja', 'Media', 'Media', 'Media', 'Alta', 'Alta', 'Urgente']);
    $canal = isset($clienteUsuario[$cliente]) && mt_rand(0, 1) ? 'Web' : pick(['Llamada', 'Llamada', 'Mensaje', 'Presencial']);
    $desc = pick($descripciones[$servicio]);
    $empleado = mt_rand(1, 100) <= 80 ? $especialidadServicio[$servicio] : mt_rand(1, 5);

    // Estado según antigüedad
    $dias = $creadaHace / 24;
    $r = mt_rand(1, 100);
    if ($dias > 30)      $estado = $r <= 92 ? 'Finalizada' : 'En espera';
    elseif ($dias > 10)  $estado = $r <= 60 ? 'Finalizada' : ($r <= 85 ? 'En proceso' : 'En espera');
    else                 $estado = $r <= 20 ? 'Finalizada' : ($r <= 50 ? 'En proceso' : ($r <= 62 ? 'En espera' : 'Pendiente'));
    if ($estado === 'Pendiente' && mt_rand(0, 1)) $empleado = null;

    $creador = isset($clienteUsuario[$cliente]) && $canal === 'Web' ? $clienteUsuario[$cliente] : 1;
    $tec = $empleado ? $empleadoUsuario[$empleado] : 1;

    $finHace = null; $asig = null;
    $hisRows[] = "({$id}, {$creador}, NULL, 'Pendiente', 'Solicitud registrada vía " . strtolower($canal) . ".', " . hace($creadaHace) . ")";
    if ($empleado) {
        $asig = max(1, $creadaHace - mt_rand(1, 6));
        $hisRows[] = "({$id}, 1, 'Pendiente', 'Pendiente', 'Asignada a un técnico.', " . hace($asig) . ")";
    }
    if (in_array($estado, ['En proceso', 'En espera', 'Finalizada'], true)) {
        $t1 = max(1, ($asig ?? $creadaHace) - mt_rand(1, 18));
        $hisRows[] = "({$id}, {$tec}, 'Pendiente', 'En proceso', 'Inicio de la atención.', " . hace($t1) . ")";
        $actual = 'En proceso';
        if ($estado === 'En espera' || ($estado === 'Finalizada' && mt_rand(1, 100) <= 25)) {
            $t2 = max(1, $t1 - mt_rand(2, 30));
            $hisRows[] = "({$id}, {$tec}, 'En proceso', 'En espera', 'En espera de repuesto o respuesta del cliente.', " . hace($t2) . ")";
            $actual = 'En espera';
            $t1 = $t2;
        }
        if ($estado === 'Finalizada') {
            if ($actual === 'En espera') {
                $t1 = max(1, $t1 - mt_rand(4, 40));
                $hisRows[] = "({$id}, {$tec}, 'En espera', 'En proceso', 'Se reanuda la atención.', " . hace($t1) . ")";
            }
            $finHace = max(1, $t1 - mt_rand(3, 72));
            $hisRows[] = "({$id}, {$tec}, 'En proceso', 'Finalizada', 'Servicio completado y verificado con el cliente.', " . hace($finHace) . ")";
        }
    }

    $solRows[] = "({$id}, {$cliente}, {$servicio}, " . ($empleado ?? 'NULL') . ", " . q($desc) . ", " . q($prioridad) . ", " . q($estado)
        . ", " . q($canal) . ", " . hace($creadaHace) . ", " . ($finHace !== null ? hace($finHace) : 'NULL') . ")";
}
$out[] = "INSERT INTO solicitudes (id, cliente_id, servicio_id, empleado_id, descripcion, prioridad, estado, canal, fecha, fecha_finalizacion) VALUES\n  " . implode(",\n  ", $solRows) . ";\n";
$out[] = "INSERT INTO historial (solicitud_id, usuario_id, estado_anterior, estado_nuevo, comentario, fecha) VALUES\n  " . implode(",\n  ", $hisRows) . ";\n";

echo implode("\n", $out), "\n";
