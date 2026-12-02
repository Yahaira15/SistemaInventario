CREATE TABLE IF NOT EXISTS caja_productos (
    id_caja_producto INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_caja INT UNSIGNED NOT NULL,
    id_producto INT NOT NULL,
    estado_fisico ENUM('BUENO','MAL_ESTADO') NOT NULL,
    observaciones VARCHAR(500) NOT NULL DEFAULT '',
    fecha_ingreso DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_retiro DATETIME NULL,
    motivo_retiro VARCHAR(500) NULL,
    producto_vigente INT GENERATED ALWAYS AS (CASE WHEN fecha_retiro IS NULL THEN id_producto ELSE NULL END) STORED,
    PRIMARY KEY (id_caja_producto),
    UNIQUE KEY uq_producto_en_caja (producto_vigente),
    KEY idx_contenido_caja (id_caja,fecha_retiro),
    CONSTRAINT fk_contenido_caja FOREIGN KEY (id_caja) REFERENCES cajas(id_caja),
    CONSTRAINT fk_contenido_producto FOREIGN KEY (id_producto) REFERENCES productos(id_producto),
    CONSTRAINT ck_retiro_caja CHECK (fecha_retiro IS NULL OR (fecha_retiro>=fecha_ingreso AND motivo_retiro IS NOT NULL AND CHAR_LENGTH(TRIM(motivo_retiro))>0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;
