-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 01-11-2025 a las 20:19:15
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `consultoriodb`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citas`
--

CREATE TABLE `citas` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `odontologo_id` int(11) DEFAULT NULL,
  `plan_tratamiento_id` int(11) DEFAULT NULL,
  `tratamiento_sesion_id` int(11) DEFAULT NULL,
  `fecha` datetime NOT NULL,
  `duracion_min` int(11) DEFAULT 30,
  `monto_sesion` decimal(10,2) DEFAULT 0.00 COMMENT 'Costo a descontar del saldo del plan',
  `estado` enum('pendiente','confirmado','cancelado','atendido','facturado') DEFAULT 'pendiente',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notas` text DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `convenios_empresariales`
--

CREATE TABLE `convenios_empresariales` (
  `id` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `rif` varchar(50) DEFAULT NULL COMMENT 'Registro de Información Fiscal o NIF',
  `contacto_nombre` varchar(150) DEFAULT NULL,
  `contacto_telefono` varchar(50) DEFAULT NULL,
  `descuento_general` decimal(5,2) DEFAULT 0.00 COMMENT 'Porcentaje de descuento aplicado',
  `activo` enum('si','no') DEFAULT 'si',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `odontologos`
--

CREATE TABLE `odontologos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `apellido` varchar(150) DEFAULT '',
  `licencia` varchar(100) DEFAULT NULL,
  `especialidad` varchar(150) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `activo` enum('si','no') DEFAULT 'si',
  `perfil` text DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pacientes`
--

CREATE TABLE `pacientes` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `documento` varchar(50) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sexo` varchar(20) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `telefono_movil` varchar(50) DEFAULT NULL,
  `telefono_fijo` varchar(50) DEFAULT NULL,
  `ocupacion` varchar(150) DEFAULT NULL,
  `contacto_nombre` varchar(150) DEFAULT NULL,
  `contacto_telefono` varchar(50) DEFAULT NULL,
  `motivo_consulta` varchar(255) DEFAULT NULL,
  `antecedentes_dentales` text DEFAULT NULL,
  `habitos_higiene` text DEFAULT NULL,
  `habitos_nocivos` text DEFAULT NULL,
  `estado_salud_general` text DEFAULT NULL,
  `enfermedades` text DEFAULT NULL,
  `medicamentos` text DEFAULT NULL,
  `embarazo` enum('no','si','desconocido') DEFAULT 'no',
  `odontograma` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `paciente_alergias`
--

CREATE TABLE `paciente_alergias` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `tipo` varchar(100) NOT NULL COMMENT 'Ej: Medicamento, Alimento',
  `sustancia` varchar(150) NOT NULL COMMENT 'Ej: Penicilina, Amoxicilina',
  `reaccion` text DEFAULT NULL COMMENT 'Descripción de la reacción',
  `severidad` enum('leve','moderada','grave') DEFAULT 'leve',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `paciente_convenio`
--

CREATE TABLE `paciente_convenio` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `convenio_id` int(11) NOT NULL,
  `numero_poliza` varchar(100) DEFAULT NULL,
  `cobertura_detalle` text DEFAULT NULL,
  `fecha_afiliacion` date DEFAULT NULL,
  `fecha_expiracion` date DEFAULT NULL,
  `activo` enum('si','no') DEFAULT 'si'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `plan_tratamiento_id` int(11) DEFAULT NULL,
  `convenio_id` int(11) DEFAULT NULL,
  `cita_id` int(11) DEFAULT NULL,
  `monto` decimal(10,2) NOT NULL COMMENT 'Monto total de la transacción registrada (monto_copago + monto_convenio)',
  `monto_copago` decimal(10,2) DEFAULT 0.00 COMMENT 'Monto pagado por el paciente (efectivo, tarjeta, etc.)',
  `monto_convenio` decimal(10,2) DEFAULT 0.00 COMMENT 'Monto que paga el convenio/empresa (facturado)',
  `tipo_pago` enum('fianza','pago_sesion','copago_seguro','pago_convenio','abono_saldo') DEFAULT 'pago_sesion' COMMENT 'Clasificación del tipo de abono',
  `metodo` enum('efectivo','tarjeta_debito','tarjeta_credito','transferencia','cheque','convenio_factura') DEFAULT 'efectivo' COMMENT 'Metodología real de la transacción',
  `fecha_pago` datetime DEFAULT current_timestamp(),
  `odontologo_id` int(11) DEFAULT NULL,
  `estado_general` enum('completo','pendiente_total','pendiente_convenio','rechazado') DEFAULT 'completo' COMMENT 'Estado general del cobro al consultorio',
  `estado_convenio_pago` enum('pendiente_factura','facturado_cobrar','pagado_convenio','rechazado_convenio') DEFAULT 'pendiente_factura' COMMENT 'Estado del monto a cobrar al convenio (si aplica)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `plan_tratamiento`
--

CREATE TABLE `plan_tratamiento` (
  `id` int(11) NOT NULL,
  `presupuesto_id` int(11) DEFAULT NULL,
  `paciente_id` int(11) NOT NULL,
  `odontologo_id` int(11) DEFAULT NULL,
  `nombre_plan` varchar(255) NOT NULL,
  `costo_total_plan` decimal(10,2) NOT NULL DEFAULT 0.00,
  `monto_pagado` decimal(10,2) DEFAULT 0.00,
  `saldo_pendiente` decimal(10,2) DEFAULT 0.00,
  `estado_plan` enum('activo','pausado','completado','cancelado') DEFAULT 'activo',
  `fecha_inicio` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `presupuestos`
--

CREATE TABLE `presupuestos` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `odontologo_id` int(11) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT 0.00,
  `estado` enum('emitido','aceptado','rechazado') DEFAULT 'emitido',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tratamientos`
--

CREATE TABLE `tratamientos` (
  `id` int(11) NOT NULL,
  `codigo` varchar(50) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `precio` decimal(10,2) DEFAULT 0.00,
  `descripcion` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL COMMENT 'Almacenar contraseñas hasheadas',
  `email` varchar(150) DEFAULT NULL,
  `rol` enum('developer','odontologo','recepcionista') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `activo` enum('si','no') DEFAULT 'si'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `citas`
--
ALTER TABLE `citas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paciente_id` (`paciente_id`),
  ADD KEY `odontologo_id` (`odontologo_id`),
  ADD KEY `plan_tratamiento_id` (`plan_tratamiento_id`),
  ADD KEY `tratamiento_sesion_id` (`tratamiento_sesion_id`);

--
-- Indices de la tabla `convenios_empresariales`
--
ALTER TABLE `convenios_empresariales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`),
  ADD UNIQUE KEY `rif` (`rif`);

--
-- Indices de la tabla `odontologos`
--
ALTER TABLE `odontologos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `licencia` (`licencia`),
  ADD KEY `user_id` (`user_id`);

--
-- Indices de la tabla `pacientes`
--
ALTER TABLE `pacientes`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `paciente_alergias`
--
ALTER TABLE `paciente_alergias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paciente_id` (`paciente_id`);

--
-- Indices de la tabla `paciente_convenio`
--
ALTER TABLE `paciente_convenio`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `paciente_convenio_unique` (`paciente_id`,`convenio_id`),
  ADD KEY `convenio_id` (`convenio_id`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paciente_id` (`paciente_id`),
  ADD KEY `odontologo_id` (`odontologo_id`),
  ADD KEY `plan_tratamiento_id` (`plan_tratamiento_id`),
  ADD KEY `cita_id` (`cita_id`),
  ADD KEY `convenio_id` (`convenio_id`);

--
-- Indices de la tabla `plan_tratamiento`
--
ALTER TABLE `plan_tratamiento`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paciente_id` (`paciente_id`),
  ADD KEY `odontologo_id` (`odontologo_id`),
  ADD KEY `presupuesto_id` (`presupuesto_id`);

--
-- Indices de la tabla `presupuestos`
--
ALTER TABLE `presupuestos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paciente_id` (`paciente_id`),
  ADD KEY `odontologo_id` (`odontologo_id`);

--
-- Indices de la tabla `tratamientos`
--
ALTER TABLE `tratamientos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `citas`
--
ALTER TABLE `citas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `convenios_empresariales`
--
ALTER TABLE `convenios_empresariales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `odontologos`
--
ALTER TABLE `odontologos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pacientes`
--
ALTER TABLE `pacientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `paciente_alergias`
--
ALTER TABLE `paciente_alergias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `paciente_convenio`
--
ALTER TABLE `paciente_convenio`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `plan_tratamiento`
--
ALTER TABLE `plan_tratamiento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `presupuestos`
--
ALTER TABLE `presupuestos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tratamientos`
--
ALTER TABLE `tratamientos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `citas`
--
ALTER TABLE `citas`
  ADD CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`odontologo_id`) REFERENCES `odontologos` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `citas_ibfk_3` FOREIGN KEY (`plan_tratamiento_id`) REFERENCES `plan_tratamiento` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `citas_ibfk_4` FOREIGN KEY (`tratamiento_sesion_id`) REFERENCES `tratamientos` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `odontologos`
--
ALTER TABLE `odontologos`
  ADD CONSTRAINT `odontologos_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `paciente_alergias`
--
ALTER TABLE `paciente_alergias`
  ADD CONSTRAINT `paciente_alergias_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `paciente_convenio`
--
ALTER TABLE `paciente_convenio`
  ADD CONSTRAINT `paciente_convenio_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `paciente_convenio_ibfk_2` FOREIGN KEY (`convenio_id`) REFERENCES `convenios_empresariales` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `pagos_ibfk_2` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pagos_ibfk_3` FOREIGN KEY (`odontologo_id`) REFERENCES `odontologos` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pagos_ibfk_4` FOREIGN KEY (`plan_tratamiento_id`) REFERENCES `plan_tratamiento` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pagos_ibfk_5` FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pagos_ibfk_6` FOREIGN KEY (`convenio_id`) REFERENCES `convenios_empresariales` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `plan_tratamiento`
--
ALTER TABLE `plan_tratamiento`
  ADD CONSTRAINT `plan_tratamiento_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `plan_tratamiento_ibfk_2` FOREIGN KEY (`odontologo_id`) REFERENCES `odontologos` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `plan_tratamiento_ibfk_3` FOREIGN KEY (`presupuesto_id`) REFERENCES `presupuestos` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `presupuestos`
--
ALTER TABLE `presupuestos`
  ADD CONSTRAINT `presupuestos_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `presupuestos_ibfk_2` FOREIGN KEY (`odontologo_id`) REFERENCES `odontologos` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
