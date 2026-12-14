-- Cambio de requerimiento (dictado en clase):
-- al cancelar una cita se registra el motivo (paciente, médico o clínica)
-- y se pide el número de canceladas por motivo y especialidad en un mes.
USE mediaagenda;

-- 1. Nueva columna (NULL: las citas que no están canceladas no tienen motivo)
ALTER TABLE citas
    ADD COLUMN motivo_cancelacion VARCHAR(10) NULL AFTER motivo,
    ADD CONSTRAINT ck_citas_motivo_cancelacion CHECK ( motivo_cancelacion IN ( 'paciente', 'medico', 'clinica' ) );

-- 2. La cita cancelada de los datos semilla (expediente 530123) registra su motivo
UPDATE citas c
JOIN paciente p ON p.id_paciente = c.id_paciente
SET c.motivo_cancelacion = 'paciente'
WHERE p.numero_expediente = '530123';

-- 3. Consulta: canceladas por motivo y especialidad en diciembre de 2026
SELECT c.motivo_cancelacion, e.nombre AS especialidad, COUNT(*) AS canceladas
FROM citas c
JOIN especialidad e ON e.id_especialidad = c.id_especialidad
JOIN estado_cita ec ON ec.id_estado = c.id_estado
WHERE ec.clave = 'cancelada'
  AND YEAR(c.fecha) = 2026 AND MONTH(c.fecha) = 12
GROUP BY c.motivo_cancelacion, e.nombre;