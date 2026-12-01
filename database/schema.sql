-- =====================================================================
--  TecnoServ · Plataforma de gestión de servicios tecnológicos
--  Script de creación de la base de datos (MySQL 8 / MariaDB 10.4+)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS gestion_servicios
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE gestion_servicios;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS historial;
DROP TABLE IF EXISTS solicitudes;
DROP TABLE IF EXISTS servicios;
DROP TABLE IF EXISTS empleados;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- USUARIOS: cuentas de acceso al sistema (los tres roles)
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
  id                  INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  nombre              VARCHAR(100)     NOT NULL,
  correo              VARCHAR(150)     NOT NULL,
  contrasena          VARCHAR(255)     NOT NULL COMMENT 'Hash generado con password_hash()',
  rol                 ENUM('administrador','empleado','cliente') NOT NULL DEFAULT 'cliente',
  activo              TINYINT(1)       NOT NULL DEFAULT 1,
  token_recuperacion  CHAR(64)         NULL COMMENT 'SHA-256 del token de recuperación',
  token_expira        DATETIME         NULL,
  ultimo_acceso       DATETIME         NULL,
  creado_en           DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_correo (correo),
  KEY idx_usuarios_rol (rol)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- CLIENTES: personas o empresas que solicitan servicios.
-- usuario_id es opcional: un cliente registrado por teléfono o de forma
-- presencial puede no tener cuenta en el sistema.
-- ---------------------------------------------------------------------
CREATE TABLE clientes (
  id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  usuario_id      INT UNSIGNED  NULL,
  nombre          VARCHAR(100)  NOT NULL,
  identificacion  VARCHAR(20)   NOT NULL,
  telefono        VARCHAR(20)   NOT NULL,
  correo          VARCHAR(150)  NULL,
  direccion       VARCHAR(200)  NULL,
  activo          TINYINT(1)    NOT NULL DEFAULT 1,
  creado_en       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_clientes_identificacion (identificacion),
  UNIQUE KEY uq_clientes_usuario (usuario_id),
  KEY idx_clientes_nombre (nombre),
  KEY idx_clientes_telefono (telefono),
  CONSTRAINT fk_clientes_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- EMPLEADOS: técnicos de la empresa (1:1 con usuarios)
-- ---------------------------------------------------------------------
CREATE TABLE empleados (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  usuario_id     INT UNSIGNED  NOT NULL,
  especialidad   VARCHAR(80)   NOT NULL,
  telefono       VARCHAR(20)   NULL,
  estado         ENUM('Disponible','Ocupado','Inactivo') NOT NULL DEFAULT 'Disponible',
  fecha_ingreso  DATE          NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_empleados_usuario (usuario_id),
  KEY idx_empleados_especialidad (especialidad),
  CONSTRAINT fk_empleados_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- SERVICIOS: catálogo de servicios que ofrece la empresa
-- ---------------------------------------------------------------------
CREATE TABLE servicios (
  id           INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  nombre       VARCHAR(100)   NOT NULL,
  descripcion  VARCHAR(255)   NULL,
  precio       DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  activo       TINYINT(1)     NOT NULL DEFAULT 1,
  creado_en    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_servicios_nombre (nombre)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- SOLICITUDES: pedidos de servicio de un cliente
-- ---------------------------------------------------------------------
CREATE TABLE solicitudes (
  id                  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  cliente_id          INT UNSIGNED  NOT NULL,
  servicio_id         INT UNSIGNED  NOT NULL,
  empleado_id         INT UNSIGNED  NULL,
  descripcion         TEXT          NOT NULL,
  prioridad           ENUM('Baja','Media','Alta','Urgente') NOT NULL DEFAULT 'Media',
  estado              ENUM('Pendiente','En proceso','En espera','Finalizada') NOT NULL DEFAULT 'Pendiente',
  canal               ENUM('Llamada','Mensaje','Presencial','Web') NOT NULL DEFAULT 'Web',
  fecha               DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_finalizacion  DATETIME      NULL,
  actualizado_en      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_solicitudes_estado (estado),
  KEY idx_solicitudes_fecha (fecha),
  KEY idx_solicitudes_cliente (cliente_id),
  KEY idx_solicitudes_empleado (empleado_id),
  CONSTRAINT fk_solicitudes_cliente FOREIGN KEY (cliente_id)
    REFERENCES clientes (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_solicitudes_servicio FOREIGN KEY (servicio_id)
    REFERENCES servicios (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_solicitudes_empleado FOREIGN KEY (empleado_id)
    REFERENCES empleados (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- HISTORIAL: bitácora de cambios de estado de cada solicitud
-- ---------------------------------------------------------------------
CREATE TABLE historial (
  id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  solicitud_id     INT UNSIGNED  NOT NULL,
  usuario_id       INT UNSIGNED  NULL,
  estado_anterior  VARCHAR(20)   NULL,
  estado_nuevo     VARCHAR(20)   NOT NULL,
  comentario       VARCHAR(255)  NULL,
  fecha            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_historial_solicitud (solicitud_id, fecha),
  CONSTRAINT fk_historial_solicitud FOREIGN KEY (solicitud_id)
    REFERENCES solicitudes (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_historial_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;
