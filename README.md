# TecnoServ · Plataforma de gestión de servicios

**UCATECI** · Programación Web — Proyecto final · Docente: Mariela García
Equipo: Andrius Delgado (2023-0202) y Jean Carlo García (2020-0091)

**Aplicación en línea:** https://tecnoserv.infinityfreeapp.com  
**Repositorio:** https://github.com/Annnnndy0/gestion-servicios

Aplicación web para una empresa de servicios tecnológicos: registro de clientes, administración de empleados, gestión de solicitudes con estados e historial, y reportes estadísticos.

**Tecnologías:** HTML5 · CSS3 · JavaScript (Fetch API) · PHP 8 (PDO, POO) · MySQL/MariaDB · Chart.js · Python 3 (reportes) · Git

## Módulos

| Módulo | Funcionalidades |
|---|---|
| Autenticación | Login/logout, registro de clientes, recuperación de contraseña (simulada), roles administrador · empleado · cliente, control de acceso |
| Clientes | Registrar, consultar, actualizar, desactivar/eliminar, búsqueda por nombre, identificación o teléfono, historial |
| Empleados | Registrar (crea su usuario), especialidades, disponibilidad, solicitudes asignadas |
| Solicitudes | Crear, asignar responsable, descripción y prioridad, estados *Pendiente · En proceso · En espera · Finalizada*, historial |
| Reportes | Clientes, total de solicitudes, pendientes/finalizadas, servicios más solicitados, rendimiento por empleado, gráficos, CSV |

## Instalación local (XAMPP)

1. Copia la carpeta `gestion-servicios` dentro de `C:\xampp\htdocs\`.
2. Inicia **Apache** y **MySQL** desde el panel de XAMPP.
3. En phpMyAdmin (`http://localhost/phpmyadmin`) → *Importar*:
   1. `database/schema.sql` (crea la base `gestion_servicios` y las tablas)
   2. `database/seed.sql` (datos de demostración)

   O desde la terminal:
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
   ```
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\seed.sql
   ```
4. Abre `http://localhost/gestion-servicios/`.

Si tu MySQL tiene otra clave o puerto, copia `config/config.local.example.php` como `config/config.local.php` y edítalo.

> Sin XAMPP/Apache también funciona con el servidor integrado de PHP: `php -S localhost:8080` dentro de la carpeta.

## Publicación en hosting

1. Crea la base de datos en el panel del hosting y, en su phpMyAdmin, importa `database/hosting.sql` (no contiene `CREATE DATABASE` ni `USE`).
2. Copia `config/config.local.example.php` como `config/config.local.php` con el host, nombre, usuario y clave que te dio el hosting.
3. Sube todos los archivos (excepto `reportes/`) a la carpeta pública (`htdocs` o `public_html`).

## Cuentas de prueba

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@tecnoserv.test | Admin123* |
| Empleado | laura@tecnoserv.test (también carlos, miguel, sofia, daniel) | Empleado123* |
| Cliente | cliente@tecnoserv.test | Cliente123* |

En la pantalla de inicio de sesión hay botones que entran directamente con cada rol.

## Reporte con Python

```powershell
pip install -r python/requirements.txt
```
```powershell
python python/generar_reporte.py --desde 2026-10-01 --hasta 2026-11-30
```

Genera en `reportes/` un informe HTML responsivo con gráficos y dos archivos CSV.

## Pruebas automáticas

```powershell
php tests/prueba_api.php
```

51 verificaciones de la API (módulos, permisos por rol y seguridad). Después vuelve a importar `database/seed.sql` para restaurar los datos de demostración.

## Estructura

```
api/         Endpoints JSON (auth, clientes, empleados, servicios, solicitudes, reportes)
app/         Clases PHP: Database (PDO), Auth, Session, Validator, Request, Response y modelos
assets/      CSS, JavaScript (core, validación, gráficos, una página por módulo), imágenes
database/    schema.sql, seed.sql, hosting.sql y sus generadores
docs/        Requisitos, base de datos (diagrama ER), documento técnico y pruebas
includes/    Plantillas compartidas
python/      Generador de reportes
tests/       Pruebas automáticas de la API
```

## Documentación

**Entregables en PDF:** [Análisis del problema y requisitos](docs/pdf/Analisis-del-problema.pdf) · [Documento técnico](docs/pdf/Documento-tecnico.pdf)

- [Análisis del problema y requisitos](docs/01-analisis-requisitos.md)
- [Diseño de la base de datos y diagrama ER](docs/02-base-de-datos.md)
- [Documento técnico](docs/03-documentacion-tecnica.md)
- [Pruebas realizadas](docs/04-pruebas.md)

## Seguridad implementada

`password_hash()`/`password_verify()` · consultas preparadas PDO · token CSRF · escape de salida (XSS) y Content-Security-Policy · sesiones HttpOnly/SameSite con regeneración de ID y expiración · validación en cliente y servidor · control de permisos por rol en cada página y endpoint · bloqueo por intentos fallidos.
