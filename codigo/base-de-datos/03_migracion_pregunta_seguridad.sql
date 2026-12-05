-- =====================================================================
--  MIGRACION 03: pregunta de seguridad para recuperar la contrasena
--  Solo para bases de datos YA CREADAS con un 01_esquema_y_datos.sql antiguo.
--  (Si ejecutas el 01 actualizado, estas columnas ya existen: no hace falta.)
--  NO borra datos. Los usuarios existentes configuran su pregunta en Ajustes.
--
--    docker exec -i mysql-db mysql -uroot -pTuClave123 < codigo/base-de-datos/03_migracion_pregunta_seguridad.sql
-- =====================================================================
USE mibd;

ALTER TABLE usuarios
    ADD COLUMN pregunta_seguridad VARCHAR(150) NULL
        COMMENT 'Pregunta elegida (ver Dominio/PreguntasSeguridad.php)' AFTER tema_modo,
    ADD COLUMN respuesta_seguridad_hash VARCHAR(255) NULL
        COMMENT 'Hash de la respuesta normalizada (nunca texto plano)' AFTER pregunta_seguridad,
    ADD COLUMN intentos_recuperacion TINYINT UNSIGNED NOT NULL DEFAULT 0
        COMMENT 'Respuestas fallidas seguidas al recuperar la contrasena' AFTER respuesta_seguridad_hash,
    ADD COLUMN recuperacion_bloqueada_hasta DATETIME NULL
        COMMENT 'Hasta cuando no se puede intentar recuperar la contrasena' AFTER intentos_recuperacion;
