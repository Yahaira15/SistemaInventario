-- NULL permite varios usuarios sin correo y conserva la unicidad de correos registrados.
ALTER TABLE usuarios MODIFY COLUMN correo VARCHAR(255) NULL DEFAULT NULL;
UPDATE usuarios SET correo = NULL WHERE TRIM(correo) = '';
