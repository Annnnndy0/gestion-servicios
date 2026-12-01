# Pruebas realizadas

Entorno: Windows 11 · XAMPP (PHP 8.2.12, MariaDB 10.4.32) · servidor `php -S` y Apache · navegador Chromium (escritorio 1280 px y móvil 375 px).

## Pruebas automáticas

El script [`tests/prueba_api.php`](../tests/prueba_api.php) ejecuta **50 verificaciones** sobre la API (autenticación, los cinco módulos, permisos por rol y seguridad). Resultado de la última ejecución: **50 correctas, 0 fallidas**.

```powershell
php tests/prueba_api.php
```

Crea y modifica registros, así que después se vuelve a importar `database/seed.sql`.

## Pruebas funcionales

| # | Caso de prueba | Pasos | Resultado esperado | Resultado |
|---|---|---|---|---|
| P01 | Registro de usuario cliente | Llenar `registro.php` con datos válidos | Se crea usuario + ficha de cliente y entra al panel | ✅ |
| P02 | Registro con correo repetido | Registrar `cliente@tecnoserv.test` | Mensaje "Ya existe una cuenta con este correo" | ✅ |
| P03 | Inicio de sesión correcto | Entrar con cada rol de prueba | Redirige al panel con menú según el rol | ✅ |
| P04 | Inicio de sesión incorrecto | Contraseña errada | "Correo o contraseña incorrectos" | ✅ |
| P05 | Bloqueo por intentos | 5 intentos fallidos seguidos | "Demasiados intentos fallidos. Espera 60 segundos" | ✅ |
| P06 | Cierre de sesión | Botón salir → confirmar | Sesión destruida, vuelve al login | ✅ |
| P07 | Recuperar contraseña | Pedir enlace → abrirlo → nueva clave | Enlace (simulado) válido 1 h; la clave cambia | ✅ |
| P08 | Registrar cliente | Clientes → Nuevo cliente | Aparece en la lista, mensaje de éxito | ✅ |
| P09 | Identificación duplicada | Crear cliente con identificación existente | Error 422 en el campo identificación | ✅ |
| P10 | Modificar cliente | Editar teléfono | Se actualiza en la tabla | ✅ |
| P11 | Buscar cliente | Escribir nombre / cédula / teléfono | La tabla se filtra mientras se escribe | ✅ |
| P12 | Eliminar cliente con historial | Eliminar un cliente con solicitudes | Pide confirmación y lo desactiva | ✅ |
| P13 | Registrar empleado | Empleados → Nuevo | Crea usuario rol empleado; puede iniciar sesión | ✅ |
| P14 | Disponibilidad | Empleado cambia a "Ocupado" en su panel | Se guarda; no puede cambiar la de otro (403) | ✅ |
| P15 | Crear solicitud (admin) | Nueva solicitud con cliente, servicio, prioridad | Se crea en "Pendiente" con historial inicial | ✅ |
| P16 | Crear solicitud (cliente) | Portal cliente → Nueva | Se asocia automáticamente a su ficha, canal Web | ✅ |
| P17 | Asignar empleado | Detalle → Asignar | Cambia el técnico y queda en el historial | ✅ |
| P18 | Cambio de estado | Pendiente → En proceso con comentario | Badge actualizado y entrada en historial | ✅ |
| P19 | Avanzar sin técnico | Cambiar estado de solicitud sin asignar | "Asigna un empleado antes de avanzar" | ✅ |
| P20 | Filtros de solicitudes | Chips de estado, prioridad, fechas | La lista y los contadores se actualizan | ✅ |
| P21 | Reportes | Reportes con periodos rápidos y rango de fechas | Indicadores, 3 gráficos, 3 rankings con pestañas y tabla de rendimiento | ✅ |
| P22 | Rango de fechas inválido | Desde > hasta | "La fecha final debe ser posterior a la inicial" | ✅ |
| P23 | Exportar CSV | Botón CSV en reportes y solicitudes | Archivo abre en Excel con tildes correctas | ✅ |
| P24 | Reporte Python | `python python/generar_reporte.py` | HTML responsivo + 2 CSV en `reportes/` | ✅ |
| P25 | Campos obligatorios | Enviar formularios vacíos | Mensajes bajo cada campo (cliente) y 422 (servidor) | ✅ |
| P26 | Atajos de teclado | Pulsar P, S, C, E, V, R y N fuera de un campo de texto | Navega al módulo o abre el formulario de nuevo registro; no actúa mientras se escribe o hay un diálogo abierto | ✅ |
| P27 | Panel por rol | Entrar como administrador, empleado y cliente | Cada rol ve sus propios indicadores, actividad de 30 días y desglose | ✅ |

## Pruebas de seguridad

| # | Prueba | Resultado esperado | Resultado |
|---|---|---|---|
| S01 | Llamar a la API sin sesión | 401 | ✅ |
| S02 | Cliente consulta `api/clientes.php` | 403 | ✅ |
| S03 | Cliente pide `solicitudes.php?cliente_id=3` (otro cliente) | Solo recibe las suyas (el alcance lo fija el servidor) | ✅ |
| S04 | Cliente abre la solicitud de otro (`?id=3`) | 403 | ✅ |
| S05 | Cliente intenta cambiar un estado | 403 | ✅ |
| S06 | Empleado intenta eliminar un cliente | 403 | ✅ |
| S07 | Petición POST con token CSRF falso | 419 | ✅ |
| S08 | Búsqueda con `' OR 1=1 --` | Se trata como texto: 0 resultados | ✅ |
| S09 | Descripción con `<script>alert(1)</script>` | Se guarda como texto y se muestra escapado, no se ejecuta | ✅ |
| S10 | Acceso a `empleados.php` como cliente | Página 403 "No tienes permisos" | ✅ |
| S11 | Cambio de navegador (User-Agent) con la misma cookie | La sesión se cierra por seguridad | ✅ |
| S12 | Contraseñas en la base de datos | Solo hashes `$2y$…` | ✅ |

## Pruebas de diseño responsivo

| Dispositivo | Ancho | Comprobación | Resultado |
|---|---|---|---|
| Celular | 375 px | Menú hamburguesa, tablas como tarjetas, filtros en 2 columnas | ✅ |
| Tableta | 768 px | Formularios en 2 columnas, gráficos legibles | ✅ |
| Computador | 1280 px | Menú lateral fijo, panel con 4 indicadores por fila | ✅ |
