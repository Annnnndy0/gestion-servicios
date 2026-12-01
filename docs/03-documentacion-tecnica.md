# Documento técnico — TecnoServ

---

## Portada

**Plataforma web de gestión de servicios tecnológicos "TecnoServ"**

| | |
|---|---|
| Institución | Universidad Católica Tecnológica del Cibao (UCATECI) |
| Asignatura | Programación Web — Proyecto final |
| Integrantes | Andrius Delgado — matrícula 2023-0202 · Jean Carlo García — matrícula 2020-0091 |
| Docente | Mariela García |
| Fecha | Diciembre de 2026 |

---

## 1. Introducción

TecnoServ es una aplicación web dinámica que centraliza los procesos de una empresa de servicios tecnológicos: registro de clientes, administración de empleados, gestión de solicitudes de servicio con estados y responsables, y generación de reportes estadísticos. Está construida con HTML5, CSS3 y JavaScript en el cliente; PHP 8 con PDO en el servidor; MySQL como base de datos; y Python para la generación de informes.

## 2. Planteamiento del problema

La empresa recibe solicitudes por llamadas, mensajes y visitas presenciales sin un registro común. Esto impide organizar los datos de los clientes, dar seguimiento a las solicitudes, asignarlas a los técnicos, saber cuáles están pendientes o finalizadas, consultar el historial de cada cliente y obtener estadísticas del funcionamiento. El análisis detallado está en [01-analisis-requisitos.md](01-analisis-requisitos.md).

## 3. Justificación

Un sistema centralizado reduce las solicitudes perdidas, reparte la carga de trabajo de forma visible, permite responder al cliente en segundos sobre el estado de su servicio y da a la gerencia datos para decidir (servicios más demandados, tiempos de atención, rendimiento por técnico). Al ser web y responsivo, los técnicos pueden actualizar el estado desde el celular en el lugar del servicio, y los clientes pueden registrar solicitudes sin llamar.

## 4. Objetivos

### Objetivo general
Desarrollar una aplicación web dinámica que gestione de manera eficiente el registro de clientes, la administración de usuarios, las solicitudes de servicio y la generación de reportes, aplicando programación estructurada y orientada a objetos, validación de datos, seguridad y gestión de bases de datos.

### Objetivos específicos
1. Implementar autenticación con tres roles (administrador, empleado, cliente) y control de acceso por rol.
2. Desarrollar operaciones CRUD para clientes, empleados, servicios y solicitudes conectadas a MySQL mediante PDO.
3. Registrar el historial de cada cambio de estado y asignación de las solicitudes.
4. Validar los datos en el navegador (JavaScript) y en el servidor (PHP).
5. Aplicar medidas de seguridad contra inyección SQL, XSS, CSRF y secuestro de sesión.
6. Generar reportes con indicadores y gráficos, exportables a CSV, y un informe automático con Python.
7. Diseñar una interfaz moderna, responsiva y accesible.

## 5. Requisitos funcionales y no funcionales

Ver la tabla completa (RF01–RF21, RNF01–RNF10) en [01-analisis-requisitos.md](01-analisis-requisitos.md).

## 6. Diseño de interfaces

El diseño toma como referencia el estilo de los paneles de analítica minimalistas (Seline: sitio público y panel compartido): fondo color piedra, tarjetas blancas planas con borde fino y sombra muy suave, números grandes con indicador de tendencia, barras sólidas sin cuadrícula, listas tipo ranking con barra proporcional, controles segmentados y menú lateral con atajos de teclado. Se adaptó a TecnoServ con su propia marca, textos y datos. Pantallas implementadas:

| Pantalla | Archivo | Descripción |
|---|---|---|
| Inicio de sesión | `login.php` | Formulario + panel visual con vista previa del producto; accesos de demostración |
| Registro / recuperación | `registro.php`, `recuperar.php` | Alta de clientes y restablecimiento de contraseña |
| Panel principal (dashboard) | `dashboard.php` | Franja de 4 indicadores, actividad de los últimos 30 días (recibidas y finalizadas, con tendencia vs. 30 días anteriores), desglose por estado/prioridad/servicio, equipo técnico y solicitudes recientes; contenido distinto por rol |
| Registro y listado de clientes | `clientes.php` | Tabla con búsqueda en vivo, formulario modal, ficha con historial |
| Registro de empleados | `empleados.php` | Filtro por especialidad y disponibilidad, solicitudes asignadas |
| Gestión de solicitudes | `solicitudes.php` | Filtros, chips por estado, detalle con asignación, cambio de estado e historial |
| Reportes estadísticos | `reportes.php` | Periodos rápidos (30/90 días/todo) y rango de fechas, 4 indicadores, 3 gráficos (recibidas, finalizadas, estado), 3 rankings con pestañas (servicios, origen, efectividad), rendimiento por empleado, CSV e impresión |

**Sistema visual:** tipografías *Inter* (texto) y *Onest* (títulos y cifras); fondo `#FAFAF9`, texto `#0C0A09`, gris `#78726D`; azul cielo `#3BA6F1` como acento (botones tipo píldora, barras, resaltados de texto). Cada estado tiene un color fijo (Pendiente ámbar, En proceso azul, En espera violeta, Finalizada verde) usado igual en insignias, rankings y gráficos. Atajos de teclado: **P** panel, **S** solicitudes, **C** clientes, **E** empleados, **V** servicios, **R** reportes y **N** nuevo registro. Las capturas de pantalla están en `docs/capturas/`.

## 7. Diagrama entidad-relación y 8. Estructura de la base de datos

Ver [02-base-de-datos.md](02-base-de-datos.md) (diagrama, claves primarias y foráneas, cardinalidades y decisiones de diseño). Script: `database/schema.sql`.

## 9. Arquitectura y explicación de las funcionalidades

### 9.1 Estructura del proyecto

```
gestion-servicios/
├── index.php, login.php, registro.php, recuperar.php     Páginas públicas
├── dashboard.php, clientes.php, empleados.php,
│   servicios.php, solicitudes.php, reportes.php          Páginas protegidas (vistas)
├── api/                 Endpoints JSON (controladores)
│   ├── _init.php        Arranque, manejo de errores, verificación CSRF
│   ├── auth.php  clientes.php  empleados.php  servicios.php  solicitudes.php  reportes.php
├── app/                 Clases PHP (POO)
│   ├── bootstrap.php    Configuración, autocarga, cabeceras de seguridad
│   ├── Database.php     Conexión PDO (Singleton)
│   ├── Session.php  Auth.php  Request.php  Response.php  Validator.php  Model.php
│   └── models/          Usuario, Cliente, Empleado, Servicio, Solicitud, Reporte
├── includes/            Plantillas compartidas (header, footer, íconos, 403)
├── assets/css/styles.css
├── assets/js/           core.js (Fetch, modales, utilidades) · validation.js · charts.js
│   └── pages/           Lógica de cada pantalla
├── database/            schema.sql · seed.sql · hosting.sql y sus generadores
├── python/              generar_reporte.py · requirements.txt
├── tests/               prueba_api.php (51 verificaciones automáticas)
└── docs/                Documentación, diagrama ER, capturas y PDF
```

### 9.2 Flujo de una operación

1. El usuario envía un formulario. `validation.js` valida con las reglas `data-rules` y muestra los errores bajo cada campo.
2. `App.api()` (Fetch API) envía JSON con la cabecera `X-CSRF-Token`.
3. `api/_init.php` verifica el token; el endpoint verifica la sesión y el rol con `Auth::requireApi()`.
4. `Validator::make()` valida de nuevo en el servidor; si falla responde **422** con los errores por campo.
5. El modelo ejecuta consultas preparadas con PDO (transacciones donde hay varias tablas).
6. La respuesta JSON `{ ok, data, message }` actualiza el DOM y muestra una notificación.

### 9.3 Módulos

**Módulo 1 · Autenticación.** Inicio de sesión con `password_verify()`, bloqueo de 60 s tras 5 intentos fallidos, `session_regenerate_id()` al entrar, cierre de sesión con confirmación, registro de clientes (crea `usuarios` + `clientes` en una transacción) y recuperación de contraseña con token aleatorio de 64 caracteres, guardado como SHA-256 y válido 1 hora (el envío del correo está simulado mostrando el enlace). Control de acceso: `Auth::requirePage()` en las páginas y `Auth::requireApi()` en la API; además el alcance de los datos lo fija el servidor (un empleado solo recibe sus solicitudes, un cliente solo las suyas, aunque manipule la URL).

**Módulo 2 · Clientes.** CRUD completo; búsqueda en vivo (con *debounce*) por nombre, identificación, teléfono o correo; filtro activos/inactivos; desactivación (bloquea también su cuenta); eliminación solo si no tiene solicitudes; ficha con el historial de servicios.

**Módulo 3 · Empleados.** Al registrar un empleado se crea su usuario con rol empleado. Especialidad con sugerencias (`datalist`), disponibilidad Disponible/Ocupado/Inactivo (el empleado cambia la suya desde el panel), conteo de solicitudes activas y finalizadas y detalle con las solicitudes asignadas.

**Módulo 4 · Solicitudes.** Creación con cliente, servicio, descripción, prioridad y canal de recepción. Asignación/reasignación del responsable (la lista muestra primero a los disponibles con menos carga). Cambio de estado entre Pendiente, En proceso, En espera y Finalizada con comentario; no se puede avanzar sin responsable. Cada evento se guarda en `historial`, mostrado como línea de tiempo. Filtros combinables y exportación a CSV.

**Módulo 5 · Reportes.** Clientes registrados, total de solicitudes, pendientes y finalizadas, tasa de finalización, tiempo promedio de resolución, servicios más solicitados, rendimiento por empleado (asignadas, finalizadas, horas promedio, efectividad), solicitudes por mes, prioridad y canal, y clientes frecuentes; filtro por rango de fechas; gráficos con Chart.js; exportación CSV e impresión.

**Python.** `python/generar_reporte.py` se conecta a la misma base de datos (PyMySQL, consultas parametrizadas), y genera un informe HTML **responsivo** con gráficos SVG propios (dona y barras) más dos archivos CSV. Acepta `--desde` y `--hasta`.

### 9.4 Medidas de seguridad

| Amenaza | Medida | Dónde |
|---|---|---|
| Robo de contraseñas | `password_hash()` / `password_verify()`, rehash automático | `Usuario.php`, `Auth.php` |
| Inyección SQL | PDO con consultas preparadas reales, `LIKE` con comodines escapados | `Database.php`, `Model.php` |
| XSS | `e()` = `htmlspecialchars()` en PHP, `App.esc()` en JS, `textContent`, CSP | `bootstrap.php`, `core.js` |
| CSRF | Token por sesión verificado en toda petición que modifica datos | `Auth::verifyCsrf()` |
| Secuestro / fijación de sesión | Cookie HttpOnly + SameSite, modo estricto, regeneración de ID, huella del navegador, expiración por inactividad | `Session.php` |
| Acceso indebido | Verificación de rol en cada página y endpoint; alcance de datos por rol | `Auth.php`, `api/*.php` |
| Fuerza bruta | Bloqueo temporal tras 5 intentos | `Auth::attempt()` |
| Enumeración de cuentas | Mismo mensaje en login y recuperación exista o no el correo | `api/auth.php` |
| Exposición de archivos | `.htaccess` deniega `app/`, `config/`, `database/`, `python/`; credenciales en `config.local.php` fuera de Git | `.htaccess`, `.gitignore` |

## 10. Pruebas realizadas

27 pruebas funcionales, 12 de seguridad y 3 de diseño responsivo, más un script con 51 verificaciones automáticas de la API (`tests/prueba_api.php`); todas superadas. Detalle en [04-pruebas.md](04-pruebas.md).

## 11. Publicación

1. Crear la base de datos en el panel del hosting (por ejemplo InfinityFree, AwardSpace o un VPS con Apache/PHP 8 + MySQL), seleccionarla en phpMyAdmin e importar `database/hosting.sql` (estructura + datos de demostración, sin `CREATE DATABASE` ni `USE`; se regenera con `php database/generar_hosting.php`).
2. Copiar `config/config.local.example.php` como `config/config.local.php` con las credenciales del hosting.
3. Subir los archivos por FTP o con el administrador de archivos (sin la carpeta `reportes/`).
4. Verificar el inicio de sesión con las cuentas de prueba y cambiar sus contraseñas.

## 12. Conclusiones

- La separación en vistas (PHP), API (JSON) y modelos (clases) permitió que cada módulo se desarrollara y probara por separado y que el frontend se actualizara sin recargar la página gracias a Fetch.
- Validar en el cliente mejora la experiencia, pero la seguridad depende de validar y autorizar **en el servidor**: las pruebas S03 y S04 demuestran que manipular la URL no da acceso a datos ajenos.
- Las restricciones de la base de datos (claves foráneas, `UNIQUE`, `ENUM`) son una segunda línea de defensa que garantiza la integridad aun ante errores de la aplicación.
- El historial de estados convierte cada solicitud en un registro auditable y alimenta los reportes de tiempos y rendimiento.

## 13. Bibliografía

- The PHP Group. (2026). *PHP Manual: PDO, password_hash, sessions*. https://www.php.net/manual/es/
- Oracle. (2026). *MySQL 8.0 Reference Manual*. https://dev.mysql.com/doc/refman/8.0/en/
- MDN Web Docs. (2026). *Fetch API, `<dialog>`, CSS Grid, Media queries*. https://developer.mozilla.org/es/
- OWASP Foundation. (2021). *OWASP Top 10* y *Cheat Sheet Series* (SQL Injection, XSS, CSRF, Session Management). https://cheatsheetseries.owasp.org/
- Chart.js. (2024). *Chart.js Documentation v4*. https://www.chartjs.org/docs/latest/
- W3C. (2023). *Web Content Accessibility Guidelines (WCAG) 2.2*. https://www.w3.org/TR/WCAG22/
- Python Software Foundation. (2026). *Python 3 Documentation* · PyMySQL. https://docs.python.org/3/ · https://pymysql.readthedocs.io/

## 14. Enlaces

| | |
|---|---|
| Aplicación publicada | https://tecnoserv.infinityfreeapp.com (InfinityFree · PHP + MySQL) |
| Repositorio GitHub | https://github.com/Annnnndy0/gestion-servicios |
