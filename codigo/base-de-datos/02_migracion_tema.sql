-- =====================================================================
--  MIGRACION 02: preferencias de apariencia del usuario
--  Solo para bases de datos YA CREADAS con 01_esquema_y_datos.sql antiguo.
--  (Si ejecutas el 01 actualizado, estas columnas ya existen: no hace falta.)
--  NO borra datos.
--
--    docker exec -i mysql-db mysql -uroot -pTuClave123 < codigo/base-de-datos/02_migracion_tema.sql
-- =====================================================================
USE mibd;

ALTER TABLE usuarios
    ADD COLUMN tema_paleta VARCHAR(30) NOT NULL DEFAULT 'esmeralda'
        COMMENT 'Paleta de colores elegida (ver Dominio/Temas.php)' AFTER contrasena_hash,
    ADD COLUMN tema_modo ENUM('claro','oscuro','sistema') NOT NULL DEFAULT 'sistema'
        COMMENT 'Modo claro, oscuro o el del sistema' AFTER tema_paleta;
