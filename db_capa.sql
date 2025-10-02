-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS `db_capa` DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci;
USE `db_capa`;

-- Tabla de usuarios
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dni` varchar(8) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `rol` enum('admin','user') DEFAULT 'user',
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `dni` (`dni`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Tabla de personal policial
CREATE TABLE `personal_policial` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dni` varchar(8) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `jerarquia` varchar(100) NOT NULL,
  `unidad` varchar(50) NOT NULL,
  `estado` enum('activo','inactivo','licencia') DEFAULT 'activo',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `dni` (`dni`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Tabla de modalidades de cursos
CREATE TABLE `modalidades` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `descripcion` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Tabla de cursos
CREATE TABLE `cursos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `modalidad_id` int(11) DEFAULT NULL,
  `cupo_maximo` int(11) DEFAULT 30,
  `instructor` varchar(100) DEFAULT NULL,
  `lugar` varchar(255) DEFAULT NULL,
  `estado` enum('activo','proximo','finalizado','cancelado') DEFAULT 'proximo',
  `imagen_url` varchar(255) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `modalidad_id` (`modalidad_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Tabla de inscripciones
CREATE TABLE `inscripciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `personal_id` int(11) NOT NULL,
  `curso_id` int(11) NOT NULL,
  `estado` enum('inscripto','en_progreso','completado','abandonado') DEFAULT 'inscripto',
  `calificacion` decimal(4,2) DEFAULT NULL,
  `fecha_inscripcion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_completado` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `personal_id` (`personal_id`),
  KEY `curso_id` (`curso_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Tabla de materiales de cursos
CREATE TABLE `materiales_curso` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `curso_id` int(11) NOT NULL,
  `nombre_archivo` varchar(255) NOT NULL,
  `ruta_archivo` varchar(255) NOT NULL,
  `tipo_archivo` varchar(50) DEFAULT NULL,
  `fecha_subida` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `curso_id` (`curso_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Restricciones de clave foránea
ALTER TABLE `cursos`
  ADD CONSTRAINT `cursos_ibfk_1` FOREIGN KEY (`modalidad_id`) REFERENCES `modalidades` (`id`);

ALTER TABLE `inscripciones`
  ADD CONSTRAINT `inscripciones_ibfk_1` FOREIGN KEY (`personal_id`) REFERENCES `personal_policial` (`id`),
  ADD CONSTRAINT `inscripciones_ibfk_2` FOREIGN KEY (`curso_id`) REFERENCES `cursos` (`id`);

ALTER TABLE `materiales_curso`
  ADD CONSTRAINT `materiales_curso_ibfk_1` FOREIGN KEY (`curso_id`) REFERENCES `cursos` (`id`);

-- Insertar datos iniciales de modalidades
INSERT INTO `modalidades` (`nombre`, `descripcion`) VALUES
('Presencial', 'Curso impartido de forma presencial'),
('Online', 'Curso impartido de forma virtual'),
('Presencial - Online', 'Combinación de modalidad presencial y virtual');

-- Insertar usuario administrador
INSERT INTO `usuarios` (`dni`, `password`, `nombre`, `apellido`, `rol`, `estado`) VALUES
('42350592', '42350592', 'Admin', 'Sistema', 'admin', 'activo');

-- Insertar personal policial correspondiente al admin
INSERT INTO `personal_policial` (`dni`, `nombre`, `apellido`, `jerarquia`, `unidad`, `estado`) VALUES
('42350592', 'Admin', 'Sistema', 'Administrador', 'URC', 'activo');

-- Insertar usuarios cursantes de ejemplo
INSERT INTO `usuarios` (`dni`, `password`, `nombre`, `apellido`, `rol`, `estado`) VALUES
('35678901', '35678901', 'Juan', 'Pérez', 'user', 'activo'),
('36789012', '36789012', 'María', 'Gómez', 'user', 'activo'),
('37890123', '37890123', 'Carlos', 'López', 'user', 'activo'),
('38901234', '38901234', 'Ana', 'Martínez', 'user', 'activo');

-- Insertar personal policial correspondiente a los usuarios cursantes
INSERT INTO `personal_policial` (`dni`, `nombre`, `apellido`, `jerarquia`, `unidad`, `estado`) VALUES
('35678901', 'Juan', 'Pérez', 'Oficial Principal', 'URC', 'activo'),
('36789012', 'María', 'Gómez', 'Suboficial Mayor', 'URS', 'activo'),
('37890123', 'Carlos', 'López', 'Oficial Inspector', 'URN', 'activo'),
('38901234', 'Ana', 'Martínez', 'Suboficial', 'URE', 'activo');

-- Insertar algunos cursos de ejemplo
INSERT INTO `cursos` (`titulo`, `descripcion`, `fecha_inicio`, `fecha_fin`, `modalidad_id`, `cupo_maximo`, `instructor`, `lugar`, `estado`) VALUES
('Primeros Auxilios Básicos', 'Curso de primeros auxilios para personal policial', '2024-03-01', '2024-03-05', 1, 25, 'Dr. Carlos Méndez', 'Comisaría Central', 'activo'),
('Manejo Defensivo', 'Técnicas de manejo defensivo para vehículos policiales', '2024-03-10', '2024-03-12', 2, 30, 'Inspector García', 'Pista de entrenamiento', 'proximo'),
('Derechos Humanos y Policía', 'Actualización en protocolos de derechos humanos', '2024-02-15', '2024-02-16', 3, 20, 'Abogada Martínez', 'Aula magna', 'finalizado'),
('Técnicas de Intervención Policial', 'Métodos y técnicas de intervención policial', '2024-03-20', '2024-03-22', 1, 15, 'Comisario Rodríguez', 'Polígono de tiro', 'activo'),
('Ciberdelincuencia', 'Introducción a la investigación de ciberdelitos', '2024-04-01', '2024-04-05', 2, 20, 'Ing. Sistemas Fernández', 'Aula virtual', 'proximo');

-- Insertar algunas inscripciones de ejemplo
INSERT INTO `inscripciones` (`personal_id`, `curso_id`, `estado`, `calificacion`, `fecha_inscripcion`, `fecha_completado`) VALUES
(1, 3, 'completado', 8.50, '2024-02-10 09:00:00', '2024-02-16 17:00:00'),
(2, 1, 'inscripto', NULL, '2024-02-25 10:30:00', NULL),
(2, 4, 'en_progreso', NULL, '2024-02-20 11:15:00', NULL),
(3, 1, 'inscripto', NULL, '2024-02-26 14:20:00', NULL),
(3, 5, 'inscripto', NULL, '2024-02-27 16:45:00', NULL),
(4, 1, 'inscripto', NULL, '2024-02-24 08:50:00', NULL),
(4, 4, 'en_progreso', NULL, '2024-02-21 13:10:00', NULL),
(5, 2, 'inscripto', NULL, '2024-02-28 09:30:00', NULL);