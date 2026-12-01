# Diseño de la base de datos — `gestion_servicios`

Motor: MySQL 8 / MariaDB 10.4+ (XAMPP) · Juego de caracteres `utf8mb4` · Tablas InnoDB con integridad referencial.

Script de creación: [`database/schema.sql`](../database/schema.sql) · Datos de prueba: [`database/seed.sql`](../database/seed.sql)

## Diagrama entidad-relación

![Diagrama entidad-relación](diagrama-er.png)

Versión editable (Mermaid, se dibuja automáticamente en GitHub):

```mermaid
erDiagram
    USUARIOS ||--o| CLIENTES : "tiene cuenta (opcional)"
    USUARIOS ||--o| EMPLEADOS : "es"
    CLIENTES ||--o{ SOLICITUDES : "realiza"
    SERVICIOS ||--o{ SOLICITUDES : "se solicita en"
    EMPLEADOS |o--o{ SOLICITUDES : "atiende"
    SOLICITUDES ||--|{ HISTORIAL : "registra"
    USUARIOS |o--o{ HISTORIAL : "realiza el cambio"

    USUARIOS {
        int id PK
        varchar nombre
        varchar correo UK
        varchar contrasena "hash bcrypt"
        enum rol "administrador|empleado|cliente"
        tinyint activo
        char token_recuperacion "SHA-256"
        datetime token_expira
        datetime ultimo_acceso
        datetime creado_en
    }
    CLIENTES {
        int id PK
        int usuario_id FK,UK "NULL si no tiene cuenta"
        varchar nombre
        varchar identificacion UK
        varchar telefono
        varchar correo
        varchar direccion
        tinyint activo
        datetime creado_en
    }
    EMPLEADOS {
        int id PK
        int usuario_id FK,UK
        varchar especialidad
        varchar telefono
        enum estado "Disponible|Ocupado|Inactivo"
        date fecha_ingreso
    }
    SERVICIOS {
        int id PK
        varchar nombre UK
        varchar descripcion
        decimal precio
        tinyint activo
        datetime creado_en
    }
    SOLICITUDES {
        int id PK
        int cliente_id FK
        int servicio_id FK
        int empleado_id FK "NULL = sin asignar"
        text descripcion
        enum prioridad "Baja|Media|Alta|Urgente"
        enum estado "Pendiente|En proceso|En espera|Finalizada"
        enum canal "Llamada|Mensaje|Presencial|Web"
        datetime fecha
        datetime fecha_finalizacion
        datetime actualizado_en
    }
    HISTORIAL {
        int id PK
        int solicitud_id FK
        int usuario_id FK
        varchar estado_anterior
        varchar estado_nuevo
        varchar comentario
        datetime fecha
    }
```

## Claves y relaciones

| Tabla | Clave primaria | Claves foráneas | Regla al borrar |
|---|---|---|---|
| usuarios | `id` | — | — |
| clientes | `id` | `usuario_id → usuarios.id` (1:1 opcional) | `SET NULL` |
| empleados | `id` | `usuario_id → usuarios.id` (1:1) | `CASCADE` |
| servicios | `id` | — | — |
| solicitudes | `id` | `cliente_id → clientes.id`, `servicio_id → servicios.id`, `empleado_id → empleados.id` | `RESTRICT`, `RESTRICT`, `SET NULL` |
| historial | `id` | `solicitud_id → solicitudes.id`, `usuario_id → usuarios.id` | `CASCADE`, `SET NULL` |

**Cardinalidades**

- Un **usuario** puede ser como máximo un cliente o un empleado (1:0..1). Los clientes registrados por teléfono no necesitan cuenta, por eso `clientes.usuario_id` admite `NULL`.
- Un **cliente** realiza muchas solicitudes (1:N). Un **servicio** aparece en muchas solicitudes (1:N).
- Un **empleado** atiende muchas solicitudes; una solicitud puede no estar asignada todavía (0..1:N).
- Cada **solicitud** tiene uno o más registros de **historial** (1:N) — el primero se crea al registrarla.

## Decisiones de diseño

- **Borrado lógico**: clientes y servicios con solicitudes se *desactivan* (`activo = 0`) en lugar de eliminarse, para no perder el historial (`ON DELETE RESTRICT` lo garantiza en la base de datos).
- **Restricciones `UNIQUE`** en `usuarios.correo`, `clientes.identificacion` y `servicios.nombre` evitan duplicados aunque falle la validación de la aplicación.
- **`ENUM`** para estados, prioridades, canales y roles: la base de datos rechaza valores no válidos.
- **Índices** en `solicitudes(estado)`, `solicitudes(fecha)`, `clientes(nombre)` y `clientes(telefono)` para búsquedas y reportes rápidos.
- El token de recuperación se guarda como **hash SHA-256**: si alguien lee la base de datos no puede usarlo.
