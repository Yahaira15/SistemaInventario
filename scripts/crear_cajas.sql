-- Primera etapa: registro de cajas independientes de productos y responsables.
CREATE TABLE IF NOT EXISTS cajas (
    id_caja INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo VARCHAR(30) NULL,
    descripcion VARCHAR(255) NOT NULL,
    ubicacion VARCHAR(255) NULL COMMENT 'Ubicación anterior pendiente de asociar a un área',
    id_area INT NULL,
    token_creacion CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_caja),
    UNIQUE KEY uq_caja_codigo (codigo),
    UNIQUE KEY uq_caja_token (token_creacion),
    CONSTRAINT fk_caja_area FOREIGN KEY (id_area) REFERENCES areas(id_area) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;
