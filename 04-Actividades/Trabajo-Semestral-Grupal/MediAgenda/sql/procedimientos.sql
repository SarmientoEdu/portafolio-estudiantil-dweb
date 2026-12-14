USE mediaagenda;

DROP PROCEDURE IF EXISTS sp_cancelar_cita;
DROP PROCEDURE IF EXISTS sp_reporte_cancelaciones;

DELIMITER //

-- Procedimiento 1 (con transacción): cancela una cita y la registra en auditoría.
-- Si algo falla, ROLLBACK deshace los dos cambios: o se hacen ambos o ninguno.
CREATE PROCEDURE sp_cancelar_cita(IN p_id_cita INT, IN p_motivo VARCHAR(10), IN p_id_usuario INT, IN p_rol VARCHAR(20))
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    UPDATE citas
       SET id_estado = (SELECT id_estado FROM estado_cita WHERE clave = 'cancelada'),
           motivo_cancelacion = p_motivo
     WHERE id_cita = p_id_cita;

    INSERT INTO auditoria (id_usuario, rol, accion, tabla_afectada, id_registro, ruta)
    VALUES (p_id_usuario, p_rol, 'update', 'citas', p_id_cita, 'sp_cancelar_cita');

    COMMIT;
END //

-- Procedimiento 2 (reporte): canceladas por motivo y especialidad en un mes
CREATE PROCEDURE sp_reporte_cancelaciones(IN p_anio INT, IN p_mes INT)
BEGIN
    SELECT c.motivo_cancelacion AS motivo, e.nombre AS especialidad, COUNT(*) AS canceladas
    FROM citas c
    JOIN especialidad e ON e.id_especialidad = c.id_especialidad
    JOIN estado_cita ec ON ec.id_estado = c.id_estado
    WHERE ec.clave = 'cancelada'
      AND YEAR(c.fecha) = p_anio
      AND MONTH(c.fecha) = p_mes
    GROUP BY c.motivo_cancelacion, e.nombre
    ORDER BY canceladas DESC;
END //

DELIMITER ;