# Análisis del problema y requisitos — TecnoServ

## 1. Identificación del problema

Una empresa de servicios tecnológicos recibe solicitudes por **llamadas, mensajes y visitas presenciales**. La información queda dispersa (cuadernos, chats, memoria del personal) y esto provoca:

| # | Dificultad | Consecuencia |
|---|---|---|
| 1 | No hay un registro único de clientes | Datos duplicados o incompletos; no se sabe a quién llamar |
| 2 | Las solicitudes no tienen seguimiento | Solicitudes olvidadas o atendidas dos veces |
| 3 | La asignación a técnicos es verbal | Carga de trabajo desigual, nadie se hace responsable |
| 4 | No se sabe qué está pendiente o finalizado | El cliente pregunta y nadie puede responder |
| 5 | No existe historial por cliente | Imposible ver qué se le hizo antes a un equipo |
| 6 | No hay estadísticas | La gerencia decide sin datos (qué servicio vende más, quién rinde mejor) |

**Problema que resuelve la aplicación:** centralizar en una plataforma web el registro de clientes, empleados y solicitudes, con estados, responsables, historial y reportes, accesible desde computador, tableta o celular.

## 2. Usuarios del sistema

| Rol | Quién es | Qué necesita |
|---|---|---|
| **Administrador** | Gerente / coordinador | Gestionar clientes, empleados, servicios y solicitudes; asignar técnicos; ver reportes |
| **Empleado** | Técnico | Ver sus solicitudes asignadas, cambiar su estado, registrar comentarios, indicar su disponibilidad, registrar clientes que llaman |
| **Cliente** | Persona o empresa | Registrarse, crear solicitudes y consultar su estado e historial |

## 3. Requisitos funcionales

| Código | Requisito | Rol | Módulo |
|---|---|---|---|
| RF01 | El sistema permitirá iniciar y cerrar sesión con correo y contraseña. | Todos | Autenticación |
| RF02 | Un cliente podrá registrarse creando su cuenta y su ficha de cliente. | Público | Autenticación |
| RF03 | El usuario podrá recuperar su contraseña mediante un enlace temporal (envío de correo simulado). | Todos | Autenticación |
| RF04 | El sistema controlará el acceso a páginas y operaciones según el rol (administrador, empleado, cliente). | Todos | Autenticación |
| RF05 | El sistema permitirá registrar clientes (nombre, identificación, teléfono, correo, dirección). | Admin, Empleado | Clientes |
| RF06 | El sistema permitirá consultar y buscar clientes por nombre, identificación o teléfono. | Admin, Empleado | Clientes |
| RF07 | El sistema permitirá actualizar la información de un cliente. | Admin, Empleado | Clientes |
| RF08 | El administrador podrá desactivar o eliminar clientes (si tienen solicitudes solo se desactivan). | Admin | Clientes |
| RF09 | El sistema mostrará el historial de servicios de cada cliente. | Admin, Empleado | Clientes |
| RF10 | El administrador podrá registrar empleados creando su usuario de acceso. | Admin | Empleados |
| RF11 | El administrador podrá asignar y modificar la especialidad de cada empleado. | Admin | Empleados |
| RF12 | El sistema permitirá consultar la disponibilidad (Disponible / Ocupado / Inactivo); el empleado puede cambiar la suya. | Admin, Empleado | Empleados |
| RF13 | El sistema mostrará las solicitudes asignadas a cada empleado. | Admin, Empleado | Empleados |
| RF14 | El sistema permitirá crear solicitudes con cliente, servicio, descripción, prioridad y canal. | Todos | Solicitudes |
| RF15 | El administrador podrá asignar o reasignar el empleado responsable. | Admin | Solicitudes |
| RF16 | Los empleados podrán actualizar el estado de sus solicitudes (Pendiente, En proceso, En espera, Finalizada). | Admin, Empleado | Solicitudes |
| RF17 | Cada cambio de estado o asignación quedará en el historial con usuario, fecha y comentario. | Sistema | Solicitudes |
| RF18 | El sistema permitirá filtrar solicitudes por estado, prioridad, servicio, técnico y rango de fechas. | Todos | Solicitudes |
| RF19 | El administrador podrá gestionar el catálogo de servicios (nombre, descripción, precio). | Admin | Servicios |
| RF20 | El administrador podrá generar reportes: clientes, total de solicitudes, pendientes/finalizadas, servicios más solicitados y rendimiento por empleado, con gráficos. | Admin | Reportes |
| RF21 | Los reportes podrán exportarse a CSV e imprimirse; un script en Python genera un informe HTML responsivo. | Admin | Reportes |

## 4. Requisitos no funcionales

| Código | Requisito | Cómo se cumple |
|---|---|---|
| RNF01 | La aplicación deberá ser responsiva. | CSS *mobile-first*, menú lateral deslizable, tablas que se convierten en tarjetas en el celular |
| RNF02 | Las contraseñas se almacenarán de forma segura. | `password_hash()` (bcrypt) y `password_verify()`; rehash automático |
| RNF03 | El sistema protegerá las rutas según los permisos. | `Auth::requirePage()` en páginas y `Auth::requireApi()` en cada endpoint |
| RNF04 | Se prevendrá la inyección SQL. | PDO con consultas preparadas reales (`ATTR_EMULATE_PREPARES = false`) |
| RNF05 | Se prevendrá XSS. | `htmlspecialchars()` en PHP, función `esc()` en JS, cabecera Content-Security-Policy |
| RNF06 | Los datos se validarán en cliente y servidor. | `validation.js` (reglas `data-rules`) y `app/Validator.php` con las mismas reglas |
| RNF07 | Las sesiones estarán protegidas. | Cookie HttpOnly + SameSite, regeneración de ID al iniciar sesión, expiración por 30 min de inactividad, token CSRF |
| RNF08 | Interfaz accesible. | Etiquetas en todos los campos, foco visible, `aria-live` en notificaciones, enlace "saltar al contenido", contraste AA |
| RNF09 | Código modular y mantenible. | Separación en `app/` (clases), `api/` (endpoints), `assets/js/pages/` (lógica por página) |
| RNF10 | Tiempo de respuesta < 1 s en operaciones comunes. | Índices en columnas de búsqueda y filtros |
