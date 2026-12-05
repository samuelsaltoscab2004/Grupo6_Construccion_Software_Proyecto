-- =====================================================================
--  CUENTAS CLARAS - Control de gastos y ahorro mensual
--  Script de base de datos (MySQL 8.4)  ·  Solo ejecutar, no editar.
--
--  Uso con Docker (desde la raiz del repositorio):
--    docker exec -i mysql-db mysql -uroot -pTuClave123 < codigo/base-de-datos/01_esquema_y_datos.sql
--
--  Convenciones: nombres en espanol, snake_case, tablas en plural,
--  dinero en DECIMAL(12,2) (nunca FLOAT), InnoDB + utf8mb4.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS mibd
    CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE mibd;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS aportes_meta;
DROP TABLE IF EXISTS metas_ahorro;
DROP TABLE IF EXISTS gastos;
DROP TABLE IF EXISTS secciones_presupuesto;
DROP TABLE IF EXISTS presupuestos_mensuales;
DROP TABLE IF EXISTS catalogo_secciones;
DROP TABLE IF EXISTS suscripciones;
DROP TABLE IF EXISTS planes;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- usuarios: personas registradas en la aplicacion.
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre           VARCHAR(100) NOT NULL COMMENT 'Nombre para mostrar',
    correo           VARCHAR(150) NOT NULL COMMENT 'Correo unico, se usa para iniciar sesion',
    contrasena_hash  VARCHAR(255) NOT NULL COMMENT 'Hash generado con password_hash (nunca texto plano)',
    tema_paleta      VARCHAR(30)  NOT NULL DEFAULT 'esmeralda' COMMENT 'Paleta de colores elegida (ver Dominio/Temas.php)',
    tema_modo        ENUM('claro','oscuro','sistema') NOT NULL DEFAULT 'sistema' COMMENT 'Modo claro, oscuro o el del sistema',
    pregunta_seguridad           VARCHAR(150) NULL COMMENT 'Pregunta elegida (ver Dominio/PreguntasSeguridad.php)',
    respuesta_seguridad_hash     VARCHAR(255) NULL COMMENT 'Hash de la respuesta normalizada (nunca texto plano)',
    intentos_recuperacion        TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Respuestas fallidas seguidas al recuperar la contrasena',
    recuperacion_bloqueada_hasta DATETIME NULL COMMENT 'Hasta cuando no se puede intentar recuperar la contrasena',
    creado_en       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_correo (correo)
) ENGINE=InnoDB COMMENT='Usuarios de la aplicacion';

-- ---------------------------------------------------------------------
-- planes: gratuito, mensual y anual (el pago es simulado).
-- max_secciones NULL = ilimitado.
-- ---------------------------------------------------------------------
CREATE TABLE planes (
    id             TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo         VARCHAR(20)  NOT NULL COMMENT 'gratuito | mensual | anual',
    nombre         VARCHAR(50)  NOT NULL,
    descripcion    VARCHAR(255) NOT NULL,
    precio         DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    duracion_dias  SMALLINT UNSIGNED NULL COMMENT 'NULL = sin vencimiento',
    max_secciones  TINYINT UNSIGNED NULL COMMENT 'Secciones de gasto por mes. NULL = ilimitadas',
    PRIMARY KEY (id),
    UNIQUE KEY uq_planes_codigo (codigo)
) ENGINE=InnoDB COMMENT='Planes de suscripcion';

-- ---------------------------------------------------------------------
-- suscripciones: historial de planes contratados por cada usuario.
-- Si no hay una activa y vigente, el usuario usa el plan gratuito.
-- ---------------------------------------------------------------------
CREATE TABLE suscripciones (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id    INT UNSIGNED NOT NULL,
    plan_id       TINYINT UNSIGNED NOT NULL,
    fecha_inicio  DATE NOT NULL,
    fecha_fin     DATE NOT NULL,
    estado        ENUM('activa','vencida','cancelada') NOT NULL DEFAULT 'activa',
    monto_pagado  DECIMAL(8,2) NOT NULL,
    creado_en     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_suscripciones_usuario (usuario_id, estado, fecha_fin),
    CONSTRAINT fk_suscripciones_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_suscripciones_plan    FOREIGN KEY (plan_id)    REFERENCES planes (id)
) ENGINE=InnoDB COMMENT='Suscripciones contratadas';

-- ---------------------------------------------------------------------
-- catalogo_secciones: sugerencias de secciones (Comida, Estudio...).
-- El usuario puede elegir una o escribir un nombre propio.
-- ---------------------------------------------------------------------
CREATE TABLE catalogo_secciones (
    id           SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(60)  NOT NULL,
    descripcion  VARCHAR(200) NOT NULL,
    icono        VARCHAR(40)  NOT NULL COMMENT 'Nombre de icono para el frontend',
    PRIMARY KEY (id),
    UNIQUE KEY uq_catalogo_nombre (nombre)
) ENGINE=InnoDB COMMENT='Catalogo de secciones sugeridas';

-- ---------------------------------------------------------------------
-- presupuestos_mensuales: un registro por usuario y mes.
--   ingreso_total : lo que el usuario recibe ese mes.
--   limite_gasto  : maximo que decide gastar ese mes.
-- ---------------------------------------------------------------------
CREATE TABLE presupuestos_mensuales (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id     INT UNSIGNED NOT NULL,
    anio           SMALLINT UNSIGNED NOT NULL,
    mes            TINYINT UNSIGNED NOT NULL,
    ingreso_total  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    limite_gasto   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    creado_en      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_presupuesto_usuario_mes (usuario_id, anio, mes),
    CONSTRAINT ck_presupuesto_mes     CHECK (mes BETWEEN 1 AND 12),
    CONSTRAINT ck_presupuesto_montos  CHECK (ingreso_total >= 0 AND limite_gasto >= 0),
    CONSTRAINT fk_presupuesto_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='Ingreso y limite de gasto por mes';

-- ---------------------------------------------------------------------
-- secciones_presupuesto: grupos de gasto dentro de un mes
-- (ej. "Servicios basicos" con limite 150). Plan gratuito: maximo 5.
-- ---------------------------------------------------------------------
CREATE TABLE secciones_presupuesto (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    presupuesto_id       INT UNSIGNED NOT NULL,
    catalogo_seccion_id  SMALLINT UNSIGNED NULL COMMENT 'NULL si el nombre es personalizado',
    nombre               VARCHAR(60) NOT NULL,
    monto_limite         DECIMAL(12,2) NOT NULL,
    creado_en            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_seccion_nombre_mes (presupuesto_id, nombre),
    CONSTRAINT ck_seccion_monto CHECK (monto_limite > 0),
    CONSTRAINT fk_seccion_presupuesto FOREIGN KEY (presupuesto_id)      REFERENCES presupuestos_mensuales (id) ON DELETE CASCADE,
    CONSTRAINT fk_seccion_catalogo    FOREIGN KEY (catalogo_seccion_id) REFERENCES catalogo_secciones (id) ON DELETE SET NULL
) ENGINE=InnoDB COMMENT='Secciones de gasto del mes';

-- ---------------------------------------------------------------------
-- gastos: cada gasto concreto dentro de una seccion
-- (ej. "Luz" 45.00, "Agua" 20.00 dentro de "Servicios basicos").
-- ---------------------------------------------------------------------
CREATE TABLE gastos (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    seccion_id   INT UNSIGNED NOT NULL,
    descripcion  VARCHAR(150) NOT NULL,
    monto        DECIMAL(12,2) NOT NULL,
    fecha        DATE NOT NULL,
    creado_en    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_gastos_seccion_fecha (seccion_id, fecha),
    CONSTRAINT ck_gasto_monto CHECK (monto > 0),
    CONSTRAINT fk_gasto_seccion FOREIGN KEY (seccion_id) REFERENCES secciones_presupuesto (id) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='Gastos registrados';

-- ---------------------------------------------------------------------
-- metas_ahorro: ahorro a largo plazo. Maximo 3 metas activas por usuario.
-- cuota_mensual la calcula el sistema al pulsar "Empezar a ahorrar".
-- ---------------------------------------------------------------------
CREATE TABLE metas_ahorro (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id       INT UNSIGNED NOT NULL,
    nombre           VARCHAR(100) NOT NULL,
    descripcion      VARCHAR(500) NOT NULL COMMENT 'En que consiste la meta',
    motivacion       VARCHAR(500) NOT NULL COMMENT 'Por que quiere lograrla',
    monto_objetivo   DECIMAL(12,2) NOT NULL,
    monto_inicial    DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Lo que ya tiene ahorrado al empezar',
    fecha_inicio     DATE NOT NULL,
    fecha_objetivo   DATE NOT NULL,
    meses_plazo      SMALLINT UNSIGNED NOT NULL,
    cuota_mensual    DECIMAL(12,2) NOT NULL COMMENT 'Lo que debe ahorrar cada mes',
    estado           ENUM('activa','completada','cancelada') NOT NULL DEFAULT 'activa',
    creado_en        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_metas_usuario_estado (usuario_id, estado),
    CONSTRAINT ck_meta_montos CHECK (monto_objetivo > 0 AND monto_inicial >= 0 AND monto_inicial < monto_objetivo),
    CONSTRAINT ck_meta_fechas CHECK (fecha_objetivo > fecha_inicio),
    CONSTRAINT fk_meta_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='Metas de ahorro a largo plazo';

-- ---------------------------------------------------------------------
-- aportes_meta: dinero que el usuario va depositando en una meta.
-- ---------------------------------------------------------------------
CREATE TABLE aportes_meta (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    meta_id    INT UNSIGNED NOT NULL,
    monto      DECIMAL(12,2) NOT NULL,
    fecha      DATE NOT NULL,
    creado_en  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_aportes_meta (meta_id, fecha),
    CONSTRAINT ck_aporte_monto CHECK (monto > 0),
    CONSTRAINT fk_aporte_meta FOREIGN KEY (meta_id) REFERENCES metas_ahorro (id) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='Aportes a metas de ahorro';

-- =====================================================================
--  DATOS INICIALES
-- =====================================================================
INSERT INTO planes (codigo, nombre, descripcion, precio, duracion_dias, max_secciones) VALUES
 ('gratuito', 'Gratuito', 'Hasta 5 secciones de gasto por mes.',                        0.00,   NULL, 5),
 ('mensual',  'Mensual',  'Secciones ilimitadas. Se renueva cada mes.',                 4.99,   30,   NULL),
 ('anual',    'Anual',    'Secciones ilimitadas por un año. Ahorra 2 meses de pago.',   49.90,  365,  NULL);

INSERT INTO catalogo_secciones (nombre, descripcion, icono) VALUES
 ('Estudio',            'Matriculas, libros, cursos y materiales.',          'libro'),
 ('Comida',             'Supermercado, restaurantes y almuerzos.',           'comida'),
 ('Servicios básicos',  'Luz, agua, internet, telefono y gas.',              'servicios'),
 ('Transporte',         'Pasajes, gasolina y mantenimiento.',                'transporte'),
 ('Diversión',          'Salidas con amigos, cine y fines de semana.',       'diversion'),
 ('Salud',              'Medicinas, consultas y seguro medico.',             'salud'),
 ('Hogar',              'Alquiler, muebles y reparaciones.',                 'hogar'),
 ('Ropa y cuidado',     'Vestimenta y cuidado personal.',                    'ropa'),
 ('Suscripciones',      'Streaming, musica y aplicaciones.',                 'suscripcion'),
 ('Imprevistos',        'Colchon para gastos inesperados.',                  'imprevisto');
