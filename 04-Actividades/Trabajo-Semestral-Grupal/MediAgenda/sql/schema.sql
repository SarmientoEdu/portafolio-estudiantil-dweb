DROP DATABASE IF EXISTS mediaagenda;
CREATE DATABASE mediaagenda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
Use mediaagenda;


-- ==========================================
-- TABLA ROL
-- ==========================================
CREATE TABLE rol (
    id_rol INT AUTO_INCREMENT,
    descripcion VARCHAR(30) UNIQUE NOT NULL,
    PRIMARY KEY (id_rol)
) ENGINE=InnoDB;

-- ==========================================
-- TABLA USUARIO
-- ==========================================
CREATE TABLE usuario (
    id_usuario INT AUTO_INCREMENT,
    correo VARCHAR(120) UNIQUE NOT NULL,
    clave_hash VARCHAR(255) NOT NULL,
    id_rol INT NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    nombre VARCHAR(60) NOT NULL,
    apellido VARCHAR(60) NOT NULL,
    PRIMARY KEY (id_usuario),
    CONSTRAINT fk_usuario_rol
        FOREIGN KEY (id_rol)
        REFERENCES rol(id_rol)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- TABLA PACIENTE
-- ==========================================
CREATE TABLE paciente (
    id_paciente INT AUTO_INCREMENT,
    id_usuario INT,
    numero_expediente VARCHAR(6) UNIQUE NOT NULL,
    nombre VARCHAR(60) NOT NULL,
    apellido VARCHAR(60) NOT NULL,
    tipo_documento VARCHAR(10) NOT NULL,
    documento VARCHAR(15) UNIQUE NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    sexo VARCHAR(1) NOT NULL DEFAULT 'N',
    telefono VARCHAR(14) NOT NULL,
    telefono_emergencia VARCHAR(14) NOT NULL,
    CONSTRAINT ck_paciente_sexo CHECK ( sexo IN ( 'M', 'F', 'N' ) ),
    CONSTRAINT ck_paciente_tipo_doc CHECK ( tipo_documento IN ( 'cedula', 'pasaporte' ) ),
    CONSTRAINT ck_paciente_expediente CHECK ( numero_expediente REGEXP '^[0-9]{6}$' ),
    PRIMARY KEY (id_paciente),
    CONSTRAINT fk_paciente_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario(id_usuario)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- TABLA MEDICO
-- ==========================================
CREATE TABLE medico (
    id_medico INT AUTO_INCREMENT,
    id_usuario INT UNIQUE NOT NULL,
    titulo VARCHAR(4) NOT NULL,
    CONSTRAINT ck_medico_titulo CHECK ( titulo IN ( 'Dr.', 'Dra.' ) ),
    PRIMARY KEY (id_medico),
    CONSTRAINT fk_medico_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario(id_usuario)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- TABLA ESPECIALIDAD
-- ==========================================
CREATE TABLE especialidad (
    id_especialidad INT AUTO_INCREMENT,
    nombre VARCHAR(60) UNIQUE NOT NULL,
    activa TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id_especialidad)
) ENGINE=InnoDB;

-- ==========================================
-- TABLA MEDICO_ESPECIALIDAD
-- ==========================================
CREATE TABLE medico_especialidad (
    id_medico INT NOT NULL,
    id_especialidad INT NOT NULL,
    PRIMARY KEY (id_medico, id_especialidad),
    CONSTRAINT fk_me_medico
        FOREIGN KEY (id_medico)
        REFERENCES medico(id_medico)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_me_especialidad
        FOREIGN KEY (id_especialidad)
        REFERENCES especialidad(id_especialidad)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- TABLA SERVICIOS
-- ==========================================
CREATE TABLE servicios (
    id_servicio INT AUTO_INCREMENT,
    nombre VARCHAR(60) UNIQUE NOT NULL,
    minutos INT NOT NULL,
    activa TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT ck_servicios_minutos CHECK ( minutos >= 15 ),
    PRIMARY KEY (id_servicio)
) ENGINE=InnoDB;

-- ==========================================
-- TABLA HORARIO
-- ==========================================
CREATE TABLE horario (
    id_horario INT AUTO_INCREMENT,
    id_medico INT UNIQUE NOT NULL,
    duracion INT NOT NULL,
    vigente_desde DATE NOT NULL,
    CONSTRAINT ck_horario_duracion CHECK ( duracion BETWEEN 10 AND 120 ),
    PRIMARY KEY (id_horario),
    CONSTRAINT fk_horario_medico
        FOREIGN KEY (id_medico)
        REFERENCES medico(id_medico)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- TABLA HORARIO_DIAS
-- ==========================================
CREATE TABLE horario_dias (
    id_horario INT NOT NULL,
    dia VARCHAR(3) NOT NULL,
    desde TIME NOT NULL,
    hasta TIME NOT NULL,
    CONSTRAINT ck_hd_horas CHECK ( hasta > desde ),
    CONSTRAINT ck_hd_inicio CHECK ( desde >= '08:00:00' ),
    CONSTRAINT ck_hd_fin CHECK ( hasta <= '18:00:00' ),
    CONSTRAINT ck_hd_dia CHECK ( dia IN ( 'lun', 'mar', 'mie','jue','vie','sab' ) ),
    consultorio VARCHAR(15) NOT NULL,
    PRIMARY KEY (id_horario, dia),
    CONSTRAINT fk_hd_horario
        FOREIGN KEY (id_horario)
        REFERENCES horario(id_horario)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- TABLA AUSENCIAS
-- ==========================================
CREATE TABLE ausencias (
    id_ausencia INT AUTO_INCREMENT,
    id_medico INT NOT NULL,
    desde DATE NOT NULL,
    hasta DATE NOT NULL,
    motivo VARCHAR(60) NOT NULL,
    nota VARCHAR(200),
    CONSTRAINT ck_ausencias_fechas CHECK ( hasta >= desde ),
    CONSTRAINT ck_ausencias_motivo CHECK ( motivo IN ( 'congreso', 'vacaciones', 'incapacidad','otro' ) ),
    PRIMARY KEY (id_ausencia),
    CONSTRAINT fk_ausencia_medico
        FOREIGN KEY (id_medico)
        REFERENCES medico(id_medico)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- TABLA CITAS
-- ==========================================
CREATE TABLE citas (
    id_cita INT AUTO_INCREMENT,
    id_paciente INT NOT NULL,
    id_medico INT NOT NULL,
    id_especialidad INT NOT NULL,
    id_servicio INT NOT NULL,
    id_estado INT NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    motivo VARCHAR(300),
    PRIMARY KEY (id_cita),

    CONSTRAINT fk_cita_paciente
        FOREIGN KEY (id_paciente)
        REFERENCES paciente(id_paciente)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_cita_medico
        FOREIGN KEY (id_medico)
        REFERENCES medico(id_medico)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_cita_especialidad
        FOREIGN KEY (id_especialidad)
        REFERENCES especialidad(id_especialidad)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_cita_servicio
        FOREIGN KEY (id_servicio)
        REFERENCES servicios(id_servicio)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- TABLA ESTADO_CITA
-- ==========================================
CREATE TABLE estado_cita (
    id_estado INT AUTO_INCREMENT,
    descripcion VARCHAR(30) UNIQUE NOT NULL,
    clave varchar(15) UNIQUE NOT NULL,
    activa TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY(id_estado)
)ENGINE=InnoDB;

-- ==========================================
-- TABLA NOTA_DE_CONSULTA
-- ==========================================
CREATE TABLE nota_de_consulta (
    id_nota INT AUTO_INCREMENT,
    id_cita INT UNIQUE NOT NULL,
    observaciones VARCHAR(2000) NOT NULL,
    indicaciones VARCHAR(1000),
    requiere_control TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id_nota),
    CONSTRAINT fk_nota_cita
        FOREIGN KEY (id_cita)
        REFERENCES citas(id_cita)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- TABLA FERIADOS
-- ==========================================
CREATE TABLE feriados (
    id_feriado INT AUTO_INCREMENT,
    fecha DATE UNIQUE NOT NULL,
    descripcion VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_feriado)
) ENGINE=InnoDB;

-- ==========================================
-- TABLA AUDITORIA
-- ==========================================
CREATE TABLE auditoria (
    id_auditoria INT AUTO_INCREMENT,
    id_usuario INT,
    rol VARCHAR(20),
    accion VARCHAR(120) NOT NULL,
    tabla_afectada VARCHAR(120),
    id_registro INT,
    ruta VARCHAR(120) NOT NULL,
    fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
    PRIMARY KEY (id_auditoria),
    CONSTRAINT fk_auditoria_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario(id_usuario)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- ALTER TABLE CITAS
-- ==========================================
ALTER TABLE citas
ADD CONSTRAINT fk_cita_estado
FOREIGN KEY (id_estado)
REFERENCES estado_cita(id_estado)
ON DELETE RESTRICT ON UPDATE CASCADE;