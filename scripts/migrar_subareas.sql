-- Las áreas existentes conservan sus identificadores y asignaciones.
ALTER TABLE areas
    ADD COLUMN id_area_padre INT NULL,
    ADD COLUMN ambito_nombre INT AS (IFNULL(id_area_padre, 0)) PERSISTENT,
    DROP INDEX uq_areas_nombre,
    ADD UNIQUE KEY uq_areas_ambito_nombre (ambito_nombre, nombre),
    ADD CONSTRAINT fk_areas_padre FOREIGN KEY (id_area_padre)
        REFERENCES areas(id_area) ON DELETE RESTRICT ON UPDATE RESTRICT;

CREATE VIEW areas_catalogo AS
SELECT a.id_area,
       CASE WHEN p.id_area IS NULL THEN a.nombre
            ELSE CONCAT(p.nombre, ' ', CHAR(0xE28692 USING utf8mb4), ' ', a.nombre) END AS nombre,
       a.nombre AS nombre_corto, a.id_area_padre, a.estado,
       a.fecha_creacion, a.fecha_actualizacion
FROM areas a LEFT JOIN areas p ON p.id_area = a.id_area_padre;
