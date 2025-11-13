-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 12-11-2025 a las 22:29:27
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
-- Base de datos: `quibdo_fitness`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clases`
--

CREATE TABLE `clases` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `entrenador_id` int(11) DEFAULT NULL,
  `capacidad_max` int(11) DEFAULT NULL,
  `duracion_min` int(11) DEFAULT NULL,
  `nivel_dificultad` enum('principiante','intermedio','avanzado') DEFAULT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `clases`
--

INSERT INTO `clases` (`id`, `nombre`, `descripcion`, `entrenador_id`, `capacidad_max`, `duracion_min`, `nivel_dificultad`, `estado`, `created_at`, `updated_at`) VALUES
(8, 'Yoga Flow', 'Secuencia dinámica de posturas de yoga', 1, 20, 60, 'intermedio', 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34'),
(10, 'Pilates Reformer', 'Pilates con máquinas especializadas', 3, 10, 55, 'intermedio', 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34'),
(11, 'Boxing Basics', 'Introducción al boxeo y técnicas básicas', 4, 12, 50, 'principiante', 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34'),
(12, 'Zumba Fitness', 'Baile cardiovascular divertido', 5, 25, 60, 'principiante', 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34'),
(13, 'Yoga Inicial', 'Clase de yoga para principiantes', 1, 15, 60, 'principiante', 'activo', '2025-11-12 17:42:26', '2025-11-12 17:42:26'),
(15, 'Spinning Intermedio', 'Clase de ciclismo indoor', 3, 20, 50, 'intermedio', 'activo', '2025-11-12 17:42:26', '2025-11-12 17:42:26'),
(16, 'Pilates Mat', 'Pilates en colchoneta', 1, 12, 55, 'intermedio', 'activo', '2025-11-12 17:42:26', '2025-11-12 17:42:26'),
(17, 'Zumba Energética', 'Clase divertida con ritmos latinos', 1, 20, 60, 'principiante', 'activo', '2025-11-12 17:48:31', '2025-11-12 17:48:31'),
(18, 'CrossFit Avanzado', 'Entrenamiento funcional de alta intensidad', 2, 15, 45, 'avanzado', 'activo', '2025-11-12 17:48:31', '2025-11-12 17:48:31'),
(19, 'Yoga Relajante', 'Clase de yoga enfocada en respiración y flexibilidad', 3, 12, 50, 'intermedio', 'activo', '2025-11-12 17:48:31', '2025-11-12 17:48:31'),
(20, 'Cardio Power', 'Sesión de cardio intensa para quemar grasa', 4, 18, 40, 'intermedio', 'activo', '2025-11-12 17:48:31', '2025-11-12 17:48:31'),
(21, 'Entrenamiento Funcional', 'Rutina que mejora fuerza y coordinación', 2, 10, 55, 'intermedio', 'activo', '2025-11-12 17:48:31', '2025-11-12 17:48:31'),
(22, 'Rutina de pierna', '2 horas de pierna', 1, 15, 60, 'intermedio', 'activo', '2025-11-12 20:51:37', '2025-11-12 20:51:37');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `contenido_entrenamiento`
--

CREATE TABLE `contenido_entrenamiento` (
  `id` int(11) NOT NULL,
  `entrenador_id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `tipo` enum('rutina','video','articulo','plan') NOT NULL,
  `contenido` text DEFAULT NULL,
  `nivel` enum('principiante','intermedio','avanzado') DEFAULT NULL,
  `objetivo` varchar(100) DEFAULT NULL,
  `duracion_min` int(11) DEFAULT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `contenido_entrenamiento`
--

INSERT INTO `contenido_entrenamiento` (`id`, `entrenador_id`, `titulo`, `descripcion`, `tipo`, `contenido`, `nivel`, `objetivo`, `duracion_min`, `estado`, `created_at`, `updated_at`) VALUES
(12, 1, 'Dia de pierna', 'Rutina de pierna', 'rutina', 'https://www.youtube.com/watch?v=Z2X5w4_eiH8', 'principiante', 'Ganar masa muscular', 30, 'activo', '2025-06-02 15:46:03', '2025-06-02 15:46:03');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `entrenadores`
--

CREATE TABLE `entrenadores` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `especialidad` varchar(100) DEFAULT NULL,
  `certificaciones` text DEFAULT NULL,
  `experiencia` text DEFAULT NULL,
  `biografia` text DEFAULT NULL,
  `foto_perfil` varchar(255) DEFAULT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `intentos_fallidos` int(11) DEFAULT 0,
  `bloqueado_hasta` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `entrenadores`
--

INSERT INTO `entrenadores` (`id`, `nombre`, `apellidos`, `email`, `password`, `telefono`, `especialidad`, `certificaciones`, `experiencia`, `biografia`, `foto_perfil`, `estado`, `created_at`, `updated_at`, `intentos_fallidos`, `bloqueado_hasta`) VALUES
(1, 'Jilmar', 'Moreno', 'jilmar1@gmail.com', '$2y$10$3RkoNVNsZbW/vF7yfc3cp.64pe2LkrNlvKSCuEzcTcH.hTOHJGgX6', '3114093456', 'Yoga', 'Especialista en yoga y fitness personal', '4 años de experiencia', NULL, NULL, 'activo', '2025-05-31 04:52:23', '2025-11-12 20:45:11', 0, NULL),
(2, 'Mario', 'Gonzales', 'mariogonza1@gmail.com', '$2y$10$Xpr8AoqYdB/1cZhu39ximuMOB6VzCR0yWB4lTUMRTOtv36lK5srvW', '3115552222', 'Yoga', 'Certificado en yoga', '4 años de experiencias', NULL, NULL, 'activo', '2025-06-25 03:53:36', '2025-06-25 03:53:36', 0, NULL),
(3, 'Camilo', 'Moren', 'camilomoreno1@gmail.com', '$2y$10$5Oxqxqhm8ohD9QRcZt7Kce7Uk.mNqzCTtKDbG2VJP4/grr.Eh4opG', '3157443900', 'Yoga', 'Certificado en yoga', '5 años de experiencias', NULL, NULL, 'activo', '2025-06-25 04:23:38', '2025-06-25 04:24:01', 0, NULL),
(4, 'David Santiago', 'Torres Casas', 'davidcasas1@gmail.com', '$2y$10$YxocapEXtuVQ84FuKqBzA.K2jUqHuS3M2/gA4nQ6X45NbJS64VYG6', '3117992765', 'Entrenador Personal', 'Especialista en fuerza', '3', 'Solo le gusta trabajar con mujeres y blancas', NULL, 'activo', '2025-11-11 20:12:18', '2025-11-11 20:33:05', 3, '2025-11-11 21:35:05'),
(5, 'Pedro', 'Santos Mendoza', 'pedro.santos@email.com', '$2y$10$hashedpassword6', '3016667788', 'Fuerza y Conditioning', 'NSCA-CPT, CrossFit L2', '6 años en entrenamiento funcional', NULL, NULL, 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34', 0, NULL),
(6, 'Laura', 'Vargas Castro', 'laura.vargas@email.com', '$2y$10$hashedpassword7', '3017778899', 'Pilates y Yoga', 'Pilates Certified, RYT-200', '8 años en mind-body exercises', NULL, NULL, 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34', 0, NULL),
(7, 'Javier', 'Ortega Ruiz', 'javier.ortega@email.com', '$2y$10$hashedpassword8', '3018889900', 'Boxeo y Artes Marciales', 'Boxing Coach L2, Krav Maga Instructor', '10 años en deportes de combate', NULL, NULL, 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34', 0, NULL),
(8, 'Isabel', 'Castillo Mora', 'isabel.castillo@email.com', '$2y$10$hashedpassword9', '3019990011', 'Rehabilitación Deportiva', 'Fisioterapeuta, Corrective Exercise', '7 años en rehabilitación', NULL, NULL, 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34', 0, NULL),
(9, 'Ricardo', 'Navarro Jiménez', 'ricardo.navarro@email.com', '$2y$10$hashedpassword10', '3020001122', 'Calistenia y Street Workout', 'Calisthenics Coach, Movement Specialist', '5 años en entrenamiento corporal', NULL, NULL, 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34', 0, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `entrenador_clientes`
--

CREATE TABLE `entrenador_clientes` (
  `id` int(11) NOT NULL,
  `entrenador_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `fecha_asignacion` date NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `entrenador_clientes`
--

INSERT INTO `entrenador_clientes` (`id`, `entrenador_id`, `usuario_id`, `fecha_asignacion`, `estado`, `created_at`, `updated_at`) VALUES
(1, 1, 9, '2025-11-01', 'activo', '2025-11-12 17:50:58', '2025-11-12 17:50:58'),
(2, 2, 9, '2025-11-02', 'activo', '2025-11-12 17:50:58', '2025-11-12 17:50:58'),
(3, 3, 1, '2025-11-03', 'activo', '2025-11-12 17:50:58', '2025-11-12 17:50:58'),
(4, 4, 1, '2025-11-04', 'inactivo', '2025-11-12 17:50:58', '2025-11-12 17:50:58'),
(5, 2, 1, '2025-11-05', 'activo', '2025-11-12 17:50:58', '2025-11-12 17:50:58');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horarios_clases`
--

CREATE TABLE `horarios_clases` (
  `id` int(11) NOT NULL,
  `clase_id` int(11) NOT NULL,
  `dia_semana` enum('lunes','martes','miercoles','jueves','viernes','sabado','domingo') DEFAULT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `sala` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `horarios_clases`
--

INSERT INTO `horarios_clases` (`id`, `clase_id`, `dia_semana`, `hora_inicio`, `hora_fin`, `sala`, `created_at`, `updated_at`) VALUES
(19, 22, 'jueves', '07:30:00', '09:00:00', '1', '2025-11-12 20:52:11', '2025-11-12 20:52:11');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logs`
--

CREATE TABLE `logs` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `accion` varchar(100) NOT NULL,
  `detalles` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `logs`
--

INSERT INTO `logs` (`id`, `usuario_id`, `accion`, `detalles`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'registro', 'Nuevo usuario registrado', NULL, NULL, '2025-05-31 04:07:55'),
(2, 1, 'registro', 'Nuevo entrenador registrado', NULL, NULL, '2025-05-31 04:52:23'),
(3, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-05-31 04:52:45'),
(6, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-01 02:40:02'),
(7, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-01 02:40:42'),
(8, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-01 03:11:40'),
(9, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-01 04:20:23'),
(10, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-01 04:30:21'),
(11, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-01 17:05:20'),
(12, 1, 'creacion', 'Nuevo usuario creado por administrador', NULL, NULL, '2025-06-01 18:07:40'),
(14, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-01 20:49:43'),
(16, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 02:28:41'),
(19, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 03:24:37'),
(20, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-02 05:56:49'),
(22, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-02 07:32:20'),
(23, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 14:48:52'),
(24, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-02 14:51:55'),
(27, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 18:16:41'),
(28, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-03 04:37:06'),
(32, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-03 16:28:10'),
(33, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-03 19:32:05'),
(44, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-06 12:42:09'),
(46, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-06 12:46:00'),
(47, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-06 12:46:49'),
(50, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-11 20:10:06'),
(53, 9, 'registro', 'Nuevo usuario registrado', NULL, NULL, '2025-11-11 20:52:51'),
(54, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-11 20:53:12'),
(55, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-11 21:26:28'),
(56, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-11 21:35:01'),
(57, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-11 22:26:39'),
(58, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-11 23:01:52'),
(59, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-12 00:05:34'),
(60, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-12 00:06:05'),
(61, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 00:14:03'),
(62, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-12 00:27:11'),
(63, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-12 03:51:17'),
(64, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-12 03:51:31'),
(65, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-12 03:52:06'),
(66, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 05:25:42'),
(67, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-12 05:28:13'),
(68, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 05:30:28'),
(69, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 05:32:51'),
(70, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-12 05:33:41'),
(71, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 05:34:23'),
(72, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 05:36:24'),
(73, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 05:53:36'),
(74, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 16:28:54'),
(75, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 17:34:29'),
(76, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-12 18:16:17'),
(77, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 19:30:44'),
(78, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-12 20:20:12'),
(79, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 20:44:10'),
(80, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-11-12 20:45:11'),
(81, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 20:45:25'),
(82, 9, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 20:54:54'),
(83, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-11-12 21:11:52');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `membresias`
--

CREATE TABLE `membresias` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL,
  `duracion_dias` int(11) NOT NULL,
  `clases_incluidas` int(11) DEFAULT NULL,
  `entrenamientos_personales` int(11) DEFAULT NULL,
  `acceso_24h` tinyint(1) DEFAULT 0,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `membresias`
--

INSERT INTO `membresias` (`id`, `nombre`, `descripcion`, `precio`, `duracion_dias`, `clases_incluidas`, `entrenamientos_personales`, `acceso_24h`, `estado`, `created_at`, `updated_at`) VALUES
(1, 'Básica Mensual', 'Acceso a zona de cardio y pesas', 60.00, 30, 4, 1, 0, 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34'),
(2, 'Premium Gold', 'Acceso completo + clases grupales', 90.00, 30, 12, 2, 1, 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34'),
(3, 'Platino Anual', 'Membresía anual con todos los beneficios', 900.00, 365, 50, 12, 1, 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34'),
(4, 'Estudiante', 'Descuento especial para estudiantes', 40.00, 30, 4, 0, 0, 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34'),
(5, 'Familia', 'Plan familiar para 3 personas', 200.00, 30, 20, 4, 1, 'activo', '2025-11-12 17:41:34', '2025-11-12 17:41:34'),
(6, 'Básica', 'Membresía básica con acceso a áreas comunes', 50.00, 30, 8, 2, 0, 'activo', '2025-11-12 17:42:26', '2025-11-12 17:42:26'),
(7, 'Premium', 'Membresía premium con acceso ilimitado', 80.00, 30, 20, 4, 1, 'activo', '2025-11-12 17:42:26', '2025-11-12 17:42:26'),
(8, 'VIP', 'Membresía VIP con todos los beneficios', 120.00, 30, 30, 8, 1, 'activo', '2025-11-12 17:42:26', '2025-11-12 17:42:26');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensajes_tickets`
--

CREATE TABLE `mensajes_tickets` (
  `id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `mensaje` text NOT NULL,
  `adjunto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones`
--

CREATE TABLE `notificaciones` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `mensaje` text NOT NULL,
  `tipo` enum('sistema','clase','pago','soporte') NOT NULL,
  `leida` tinyint(1) DEFAULT 0,
  `enlace` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `membresia_id` int(11) DEFAULT NULL,
  `monto` decimal(10,2) NOT NULL,
  `metodo_pago` enum('efectivo','tarjeta','transferencia','otro') DEFAULT NULL,
  `referencia` varchar(100) DEFAULT NULL,
  `estado` enum('pendiente','completado','fallido','reembolsado') DEFAULT 'pendiente',
  `fecha_pago` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pagos`
--

INSERT INTO `pagos` (`id`, `usuario_id`, `membresia_id`, `monto`, `metodo_pago`, `referencia`, `estado`, `fecha_pago`, `created_at`, `updated_at`) VALUES
(8, 9, 1, 80000.00, 'efectivo', 'REF001', 'completado', '2025-11-01 10:30:00', '2025-11-12 17:50:47', '2025-11-12 17:50:47'),
(9, 1, 2, 150000.00, 'tarjeta', 'REF002', 'completado', '2025-11-05 12:00:00', '2025-11-12 17:50:47', '2025-11-12 17:50:47'),
(10, 9, 3, 1000000.00, 'transferencia', 'REF003', 'completado', '2025-10-01 08:45:00', '2025-11-12 17:50:47', '2025-11-12 17:50:47'),
(11, 1, 4, 60000.00, 'efectivo', 'REF004', 'completado', '2025-09-15 09:15:00', '2025-11-12 17:50:47', '2025-11-12 17:50:47'),
(12, 9, 5, 40000.00, 'tarjeta', 'REF005', 'pendiente', '2025-11-10 16:20:00', '2025-11-12 17:50:47', '2025-11-12 17:50:47'),
(13, 9, 6, 50.00, 'efectivo', 'MEM1762976836528', 'completado', '2025-11-12 14:47:16', '2025-11-12 19:47:16', '2025-11-12 19:47:16'),
(14, 9, 8, 120.00, 'efectivo', 'REN1762977447394', 'completado', '2025-11-12 14:57:27', '2025-11-12 19:57:27', '2025-11-12 19:57:27');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `progreso_usuarios`
--

CREATE TABLE `progreso_usuarios` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `peso` decimal(5,2) DEFAULT NULL,
  `altura` decimal(5,2) DEFAULT NULL,
  `grasa_corporal` decimal(5,2) DEFAULT NULL,
  `musculo` decimal(5,2) DEFAULT NULL,
  `medidas` text DEFAULT NULL COMMENT 'JSON con medidas corporales',
  `notas` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `progreso_usuarios`
--

INSERT INTO `progreso_usuarios` (`id`, `usuario_id`, `fecha`, `peso`, `altura`, `grasa_corporal`, `musculo`, `medidas`, `notas`, `created_at`, `updated_at`) VALUES
(1, 9, '2025-11-12', 74.00, 181.00, 16.00, 18.00, 'Brazo 30cm Cintura 45cm', 'Hizo todo los ejercicios a la perfecion', '2025-11-12 05:29:44', '2025-11-12 05:29:44');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservas`
--

CREATE TABLE `reservas` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `horario_clase_id` int(11) NOT NULL,
  `fecha_reserva` date NOT NULL,
  `estado` enum('confirmada','cancelada','completada','no_show') DEFAULT 'confirmada',
  `asistencia` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `reservas`
--

INSERT INTO `reservas` (`id`, `usuario_id`, `horario_clase_id`, `fecha_reserva`, `estado`, `asistencia`, `created_at`, `updated_at`) VALUES
(11, 9, 19, '2025-11-12', 'confirmada', 0, '2025-11-12 21:09:53', '2025-11-12 21:09:53');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `nombre`, `descripcion`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'Administrador del sistema con acceso completo', '2025-05-31 01:40:26', '2025-05-31 01:40:26'),
(2, 'entrenador', 'Personal entrenador que gestiona sesiones', '2025-05-31 01:40:26', '2025-05-31 01:40:26'),
(3, 'usuario', 'Cliente regular del gimnasio', '2025-05-31 01:40:26', '2025-05-31 01:40:26'),
(4, 'soporte', 'Personal de soporte técnico', '2025-05-31 01:40:26', '2025-05-31 01:40:26');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesiones_entrenamiento`
--

CREATE TABLE `sesiones_entrenamiento` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `entrenador_id` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `estado` enum('programada','completada','cancelada','no_show') DEFAULT 'programada',
  `notas` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `sesiones_entrenamiento`
--

INSERT INTO `sesiones_entrenamiento` (`id`, `usuario_id`, `entrenador_id`, `fecha`, `hora_inicio`, `hora_fin`, `estado`, `notas`, `created_at`, `updated_at`) VALUES
(1, 9, 1, '2025-11-10', '08:00:00', '09:00:00', 'completada', 'Excelente rendimiento', '2025-11-12 17:51:17', '2025-11-12 17:51:17'),
(2, 1, 2, '2025-11-11', '10:00:00', '11:00:00', 'programada', 'Sesión enfocada en fuerza', '2025-11-12 17:51:17', '2025-11-12 17:51:17'),
(3, 9, 3, '2025-11-12', '07:00:00', '08:00:00', 'completada', 'Se mejoró técnica', '2025-11-12 17:51:17', '2025-11-12 17:51:17'),
(4, 1, 4, '2025-11-13', '18:00:00', '19:00:00', 'cancelada', 'Usuario no asistió', '2025-11-12 17:51:17', '2025-11-12 17:51:17'),
(5, 9, 2, '2025-11-14', '06:00:00', '07:00:00', 'programada', 'Cardio y resistencia', '2025-11-12 17:51:17', '2025-11-12 17:51:17'),
(6, 9, 1, '2025-11-12', '17:30:00', '21:30:00', 'programada', 'Sesion de piernas', '2025-11-12 18:18:09', '2025-11-12 18:18:09'),
(7, 9, 1, '2025-11-11', '10:40:00', '17:40:00', 'completada', 'Hizo el recorrido muy bien', '2025-11-12 20:43:32', '2025-11-12 20:43:32');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tickets`
--

CREATE TABLE `tickets` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `descripcion` text NOT NULL,
  `estado` enum('abierto','en_proceso','resuelto','cerrado') DEFAULT 'abierto',
  `prioridad` enum('baja','media','alta','critica') DEFAULT 'media',
  `soporte_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `genero` enum('masculino','femenino','otro') DEFAULT NULL,
  `rol_id` int(11) NOT NULL DEFAULT 3,
  `estado` enum('activo','inactivo','suspendido') DEFAULT 'activo',
  `foto_perfil` varchar(255) DEFAULT NULL,
  `ultimo_acceso` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `intentos_fallidos` int(11) DEFAULT 0,
  `bloqueado_hasta` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `apellidos`, `email`, `password`, `telefono`, `direccion`, `fecha_nacimiento`, `genero`, `rol_id`, `estado`, `foto_perfil`, `ultimo_acceso`, `created_at`, `updated_at`, `intentos_fallidos`, `bloqueado_hasta`) VALUES
(1, 'Yeiner', 'Palacios', 'yeiner10jr20@gmail.com', '$2y$10$SKny7duJ4CdGsvK1i6gExuRaoA5WgA5I3iP7wKbXJ3oFH4ffFC4jG', '3235099959', NULL, '2005-01-01', 'masculino', 1, 'activo', NULL, '2025-11-12 16:11:52', '2025-05-31 04:07:54', '2025-11-12 21:11:52', 0, NULL),
(9, 'Daniel', 'Henao', 'dani1@gmail.com', '$2y$10$/zBB7j716YYQfugj5IugLOxJ1wSl4CbRP6bcpNVeu51nehMtU7eNK', '3105283300', NULL, '2001-02-01', 'masculino', 3, 'activo', NULL, '2025-11-12 15:54:54', '2025-11-11 20:52:51', '2025-11-12 20:54:54', 0, NULL),
(10, 'María', 'García López', 'maria.garcia@email.com', '$2y$10$hashedpassword1', '3001112233', 'Calle 123 #45-67', '1990-05-15', 'femenino', 3, 'activo', NULL, NULL, '2025-11-12 17:41:34', '2025-11-12 17:41:34', 0, NULL),
(11, 'Carlos', 'Rodríguez Pérez', 'carlos.rodriguez@email.com', '$2y$10$hashedpassword2', '3002223344', 'Av Principal #78-90', '1985-08-22', 'masculino', 3, 'activo', NULL, NULL, '2025-11-12 17:41:34', '2025-11-12 17:41:34', 0, NULL),
(12, 'Ana', 'Martínez Silva', 'ana.martinez@email.com', '$2y$10$hashedpassword3', '3003334455', 'Carrera 56 #12-34', '1992-12-10', 'femenino', 3, 'activo', NULL, NULL, '2025-11-12 17:41:34', '2025-11-12 17:41:34', 0, NULL),
(13, 'Luis A', 'Hernández Díaz', 'luis.hernandez@email.com', '$2y$10$hashedpassword4', '3004445566', 'Diagonal 89 #23-45', '1988-03-30', 'masculino', 3, 'activo', NULL, NULL, '2025-11-12 17:41:34', '2025-11-12 20:48:01', 0, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_contenido`
--

CREATE TABLE `usuario_contenido` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `contenido_id` int(11) NOT NULL,
  `asignado_por` int(11) DEFAULT NULL COMMENT 'ID del entrenador que asignó',
  `fecha_asignacion` date NOT NULL,
  `fecha_completado` date DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `estado` enum('pendiente','en_progreso','completado') DEFAULT 'pendiente',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_membresias`
--

CREATE TABLE `usuario_membresias` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `membresia_id` int(11) NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `estado` enum('activa','expirada','cancelada') DEFAULT 'activa',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuario_membresias`
--

INSERT INTO `usuario_membresias` (`id`, `usuario_id`, `membresia_id`, `fecha_inicio`, `fecha_fin`, `estado`, `created_at`, `updated_at`) VALUES
(1, 9, 6, '2025-11-12', '2025-12-12', 'expirada', '2025-11-12 19:47:16', '2025-11-12 19:57:27'),
(2, 9, 8, '2025-12-12', '2026-01-11', 'activa', '2025-11-12 19:57:27', '2025-11-12 19:57:27');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `clases`
--
ALTER TABLE `clases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `entrenador_id` (`entrenador_id`);

--
-- Indices de la tabla `contenido_entrenamiento`
--
ALTER TABLE `contenido_entrenamiento`
  ADD PRIMARY KEY (`id`),
  ADD KEY `entrenador_id` (`entrenador_id`);

--
-- Indices de la tabla `entrenadores`
--
ALTER TABLE `entrenadores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indices de la tabla `entrenador_clientes`
--
ALTER TABLE `entrenador_clientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `entrenador_id` (`entrenador_id`,`usuario_id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `horarios_clases`
--
ALTER TABLE `horarios_clases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `clase_id` (`clase_id`);

--
-- Indices de la tabla `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `logs_ibfk_1` (`usuario_id`);

--
-- Indices de la tabla `membresias`
--
ALTER TABLE `membresias`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `mensajes_tickets`
--
ALTER TABLE `mensajes_tickets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_id` (`ticket_id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `membresia_id` (`membresia_id`);

--
-- Indices de la tabla `progreso_usuarios`
--
ALTER TABLE `progreso_usuarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `horario_clase_id` (`horario_clase_id`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `sesiones_entrenamiento`
--
ALTER TABLE `sesiones_entrenamiento`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `entrenador_id` (`entrenador_id`);

--
-- Indices de la tabla `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `soporte_id` (`soporte_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `rol_id` (`rol_id`);

--
-- Indices de la tabla `usuario_contenido`
--
ALTER TABLE `usuario_contenido`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `contenido_id` (`contenido_id`),
  ADD KEY `asignado_por` (`asignado_por`);

--
-- Indices de la tabla `usuario_membresias`
--
ALTER TABLE `usuario_membresias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `membresia_id` (`membresia_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `clases`
--
ALTER TABLE `clases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de la tabla `contenido_entrenamiento`
--
ALTER TABLE `contenido_entrenamiento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `entrenadores`
--
ALTER TABLE `entrenadores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `entrenador_clientes`
--
ALTER TABLE `entrenador_clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `horarios_clases`
--
ALTER TABLE `horarios_clases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT de la tabla `membresias`
--
ALTER TABLE `membresias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `mensajes_tickets`
--
ALTER TABLE `mensajes_tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de la tabla `progreso_usuarios`
--
ALTER TABLE `progreso_usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `reservas`
--
ALTER TABLE `reservas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `sesiones_entrenamiento`
--
ALTER TABLE `sesiones_entrenamiento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de la tabla `usuario_contenido`
--
ALTER TABLE `usuario_contenido`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuario_membresias`
--
ALTER TABLE `usuario_membresias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `clases`
--
ALTER TABLE `clases`
  ADD CONSTRAINT `clases_ibfk_1` FOREIGN KEY (`entrenador_id`) REFERENCES `entrenadores` (`id`);

--
-- Filtros para la tabla `contenido_entrenamiento`
--
ALTER TABLE `contenido_entrenamiento`
  ADD CONSTRAINT `contenido_entrenamiento_ibfk_1` FOREIGN KEY (`entrenador_id`) REFERENCES `entrenadores` (`id`);

--
-- Filtros para la tabla `entrenador_clientes`
--
ALTER TABLE `entrenador_clientes`
  ADD CONSTRAINT `entrenador_clientes_ibfk_1` FOREIGN KEY (`entrenador_id`) REFERENCES `entrenadores` (`id`),
  ADD CONSTRAINT `entrenador_clientes_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `horarios_clases`
--
ALTER TABLE `horarios_clases`
  ADD CONSTRAINT `horarios_clases_ibfk_1` FOREIGN KEY (`clase_id`) REFERENCES `clases` (`id`);

--
-- Filtros para la tabla `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `mensajes_tickets`
--
ALTER TABLE `mensajes_tickets`
  ADD CONSTRAINT `mensajes_tickets_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`),
  ADD CONSTRAINT `mensajes_tickets_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD CONSTRAINT `notificaciones_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `pagos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `pagos_ibfk_2` FOREIGN KEY (`membresia_id`) REFERENCES `membresias` (`id`);

--
-- Filtros para la tabla `progreso_usuarios`
--
ALTER TABLE `progreso_usuarios`
  ADD CONSTRAINT `progreso_usuarios_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD CONSTRAINT `reservas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `reservas_ibfk_2` FOREIGN KEY (`horario_clase_id`) REFERENCES `horarios_clases` (`id`);

--
-- Filtros para la tabla `sesiones_entrenamiento`
--
ALTER TABLE `sesiones_entrenamiento`
  ADD CONSTRAINT `sesiones_entrenamiento_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `sesiones_entrenamiento_ibfk_2` FOREIGN KEY (`entrenador_id`) REFERENCES `entrenadores` (`id`);

--
-- Filtros para la tabla `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`soporte_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`);

--
-- Filtros para la tabla `usuario_contenido`
--
ALTER TABLE `usuario_contenido`
  ADD CONSTRAINT `usuario_contenido_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `usuario_contenido_ibfk_2` FOREIGN KEY (`contenido_id`) REFERENCES `contenido_entrenamiento` (`id`),
  ADD CONSTRAINT `usuario_contenido_ibfk_3` FOREIGN KEY (`asignado_por`) REFERENCES `entrenadores` (`id`);

--
-- Filtros para la tabla `usuario_membresias`
--
ALTER TABLE `usuario_membresias`
  ADD CONSTRAINT `usuario_membresias_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `usuario_membresias_ibfk_2` FOREIGN KEY (`membresia_id`) REFERENCES `membresias` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
