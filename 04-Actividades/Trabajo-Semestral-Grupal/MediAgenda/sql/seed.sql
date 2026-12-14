USE mediaagenda;

-- Roles (ids: 1 paciente, 2 medico, 3 recepcion, 4 admin)
INSERT INTO rol (descripcion) VALUES
('paciente'),
('medico'),
('recepcion'),
('admin');

-- Especialidades (líneas 16-23 de datos_demo.php)
INSERT INTO especialidad (nombre) VALUES
('Medicina general'),
('Dermatología'),
('Ginecología & Obstetricia'),
('Cardiología'),
('Pediatría'),
('Ortopedia');

-- Servicios (líneas 26-30)
INSERT INTO servicios (nombre, minutos) VALUES
('Consulta de primera vez', 30),
('Control', 20),
('Lectura de resultados', 15)
;

-- Estados de cita (líneas 42-51): clave, texto, activa 1/0
INSERT INTO estado_cita (clave, descripcion, activa) VALUES
('pendiente', 'Pendiente', 1),
('confirmada', 'Confirmada', 1),
('programada','Programada',1),
('reagendada','Reagendada',1),
('sala','En Sala',1),
('atendida','Atendida',0),
('cancelada','Cancelada',0),
('ausente','Ausente',0)
;

-- Feriados (líneas 54-68): fecha y el comentario como descripción
INSERT INTO feriados (fecha, descripcion) VALUES
('2026-11-03', 'Separación de Panamá de Colombia'),
('2026-11-04', 'Día de la Bandera'),
('2026-11-05', 'Consolidación de la Separación (Colón)'),
('2026-11-10', 'Primer Grito de Independencia (Villa de Los Santos)'),
('2026-11-28', 'Independencia de Panamá de España'),
('2026-12-08', 'Día de las Madres'),
('2026-12-20', 'Día de Duelo Nacional'),
('2026-12-21', 'Puente del dia 20-12-2026'),
('2026-12-25', 'Navidad'),
('2027-01-01', 'Año Nuevo'),
('2027-01-09', 'Día de los Mártires'),
('2027-02-08', 'Lunes de Carnaval'),
('2027-02-09', 'Martes de Carnaval'),
('2027-03-26', 'Viernes Santo')
;

-- Usuarios del sistema
-- Contraseña de todos: Medi2026 (solo se guarda su hash, generado con password_hash)
INSERT INTO usuario (correo, clave_hash, id_rol, nombre, apellido) VALUES
('ana.perez@mediagenda.test','$2y$10$LzvJg8Am6yvss5kGt8sr1.dg1LGt49/XGxI5Hxid2usxPAzgMOQHG',1,'Ana','Pérez'),
('luisa.gomez@mediagenda.test','$2y$10$LzvJg8Am6yvss5kGt8sr1.dg1LGt49/XGxI5Hxid2usxPAzgMOQHG',3,'Luisa','Gómez'),
('ignacio.valdelomar@mediagenda.test','$2y$10$LzvJg8Am6yvss5kGt8sr1.dg1LGt49/XGxI5Hxid2usxPAzgMOQHG',2,'Ignacio','Valdelomar'),
('admin@mediagenda.test','$2y$10$LzvJg8Am6yvss5kGt8sr1.dg1LGt49/XGxI5Hxid2usxPAzgMOQHG',4,'Rosa','Mendieta') ,
('jose.arias@mediagenda.test','$2y$10$LzvJg8Am6yvss5kGt8sr1.dg1LGt49/XGxI5Hxid2usxPAzgMOQHG',2,	'José','Arias'),
('carmen.rios@mediagenda.test', '$2y$10$LzvJg8Am6yvss5kGt8sr1.dg1LGt49/XGxI5Hxid2usxPAzgMOQHG',2, 'Carmen', 'Ríos'),
('laura.vega@mediagenda.test', '$2y$10$LzvJg8Am6yvss5kGt8sr1.dg1LGt49/XGxI5Hxid2usxPAzgMOQHG',2, 'Laura', 'Vega'),
('pilar.zamudio@mediagenda.test', '$2y$10$LzvJg8Am6yvss5kGt8sr1.dg1LGt49/XGxI5Hxid2usxPAzgMOQHG',2,	'Pilar','Zamudio'),
('ximena.abrego@mediagenda.test', '$2y$10$LzvJg8Am6yvss5kGt8sr1.dg1LGt49/XGxI5Hxid2usxPAzgMOQHG',2,	'Ximena','Ábrego'),
('mateo.zarate@mediagenda.test', '$2y$10$LzvJg8Am6yvss5kGt8sr1.dg1LGt49/XGxI5Hxid2usxPAzgMOQHG',2,	'Mateo', 'Zárate')
;

INSERT INTO medico (id_usuario, titulo) VALUES
(3, 'Dr.'),
(5, 'Dr.'),
(6, 'Dra.'),
(7, 'Dra.'),
(8, 'Dra.'),
(9, 'Dra.'),
(10, 'Dr.')
;

INSERT INTO medico_especialidad (id_medico, id_especialidad) VALUES
(1, 5),
(2, 1),
(3, 4),
(4, 5),
(5, 2),
(6, 3),
(7, 4)
;

INSERT INTO paciente (id_usuario, numero_expediente, nombre, apellido, tipo_documento, documento, fecha_nacimiento, telefono, telefono_emergencia) VALUES
(NULL, '530121', 'Lucía', 'Montenegro-Ríos', 'cedula', '8-1012-334', '2019-04-17', '+507 6611-2040', '+507 6611-0000'),
(NULL,'530122', 'Teresa', 'D''Alessio', 'cedula', 'E-8-154320',  '1988-09-02', '+507 6620-7781','+507 6620-7781'),
(NULL, '530123', 'Hernán', 'Quijada', 'cedula', '4-778-1203', '2020-01-30','+507 6703-1150', '+507 6703-1150' ),
(1, '482918', 'Ana', 'Pérez', 'cedula', '8-912-4410', '1995-06-11', '+507 6123-4567', '+507 6123-4567'),
(NULL,'482919', 'Pedro', 'Sánchez', 'cedula', '4-221-908', '1980-03-15', '+507 6612-3344','+507 6612-3344'),
(NULL, '482920', 'María','Castillo','cedula', '8-745-2210', '1972-11-20','+507 6640-1188','+507 6640-1188'),
(NULL, '482921', 'Mateo', 'Herrera','cedula', '8-1101-201',  '2018-02-03','+507 6650-0101','+507 6650-0101'),
(NULL, '482922', 'Valentina','Ruiz', 'cedula', '8-1102-202', '2019-07-21','+507 6650-0102','+507 6650-0102'),
(NULL, '482923','Santiago','Pinto', 'cedula', '8-1103-203', '2020-05-09', '+507 6650-0103', '+507 6650-0103'),
(NULL, '482924', 'Camila','Ortega', 'cedula', '8-1104-204', '2021-10-14', '+507 6650-0104','+507 6650-0104'),
(NULL, '482925', 'Diego', 'Navarro', 'cedula', '8-1105-205', '2017-12-01', '+507 6650-0105','+507 6650-0105'),
(NULL, '482926', 'Isabella', 'Castro', 'cedula', '8-1106-206', '2022-03-25', '+507 6650-0106','+507 6650-0106'),
(NULL, '482927', 'Gabriel', 'Mora', 'cedula', '8-1107-207', '2018-08-30', '+507 6650-0107', '+507 6650-0107'),
(NULL, '482928', 'Sofía', 'Batista', 'cedula', '8-1108-208', '2020-11-11', '+507 6650-0108', '+507 6650-0108'),
(NULL, '482929', 'Emma', 'Quintero','cedula', '8-1109-209', '2021-06-05', '+507 6650-0109','+507 6650-0109'),
(NULL,'530124', 'Josefina', 'Núñez-O''Hara','cedula','4-703-781','1976-12-13','+507 6200-7144', '+507-6588-4148'),
(NULL,'530125', 'Gabriel','Ibáñez','cedula','8-933-1169','1998-06-30','+507 6479-6129','+507 6993-5996')
;

-- Horarios (uno por médico; id_horario = id_medico)
INSERT INTO horario (id_medico, duracion, vigente_desde) VALUES
(1, 30, '2026-12-01'),
(2, 30, '2026-12-01'),
(3, 30, '2026-12-01'),
(4, 30, '2026-12-01'),
(5, 30, '2026-12-01'),
(6, 30, '2026-12-01'),
(7, 30, '2026-12-01')
;

INSERT INTO horario_dias (id_horario, dia, desde, hasta, consultorio) VALUES
(1, 'lun', '08:00', '18:00', '204'),
(1, 'mar', '08:00', '12:00', '204'),
(1, 'mie', '08:00', '15:00', '204'),
(1, 'jue', '08:00', '16:00', '204'),
(1, 'vie', '08:00', '18:00', '204'),
(1, 'sab', '08:00', '12:00', '204'),
(2, 'lun', '08:00', '12:00', '101'),
(2, 'mar', '08:00', '12:00', '101'),
(2, 'mie', '08:00', '12:00', '101'),
(2, 'jue', '08:00', '12:00', '101'),
(2, 'vie', '08:00', '12:00', '101'),
(2, 'sab', '08:00', '12:00', '101'),
(3, 'lun', '08:00', '12:00', '206'),
(3, 'mar', '08:00', '12:00', '206'),
(3, 'mie', '08:00', '12:00', '206'),
(3, 'jue', '08:00', '12:00', '206'),
(3, 'vie', '08:00', '12:00', '206'),
(3, 'sab', '08:00', '12:00', '206'),
(4, 'lun', '13:00', '17:00', '206'),
(4, 'mie', '13:00', '17:00', '206'),
(4, 'vie', '13:00', '17:00', '206'),
(5, 'mar', '13:00', '17:00', '101'),
(5, 'jue', '13:00', '17:00', '101'),
(5, 'vie', '13:00', '17:00', '101'),
(6, 'lun', '08:30', '17:00', '107'),
(6, 'mie', '08:30', '17:00', '107'),
(6, 'vie', '08:30', '17:00', '107'),
(7, 'lun', '13:00', '17:00', '207'),
(7, 'mie', '13:00', '17:00', '207'),
(7, 'vie', '13:00', '17:00', '207'),
(7, 'sab', '08:00', '16:00', '207')
;

-- Ausencias
INSERT INTO ausencias (id_medico, desde, hasta, motivo, nota) VALUES
(1, '2026-12-22', '2026-12-26', 'vacaciones', null)
;

-- Citas semilla del profesor
INSERT INTO citas (id_paciente, id_medico, id_especialidad, id_servicio, id_estado, fecha, hora, motivo) VALUES
(1, 1, 5, 1, 2, '2026-12-02', '09:30', NULL),
(2, 5, 2, 1, 1, '2026-12-03', '14:00', NULL),
(3, 1, 5, 1, 7, '2026-12-02', '10:00', NULL),
(16, 6, 3, 1, 2, '2026-12-04', '08:30', NULL),
(17, 7, 4, 1, 1, '2026-12-05', '11:00', NULL)
;