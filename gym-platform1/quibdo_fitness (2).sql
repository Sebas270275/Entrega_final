-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3307
-- Tiempo de generación: 25-06-2025 a las 06:35:49
-- Versión del servidor: 10.4.28-MariaDB
-- Versión de PHP: 8.0.28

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
(2, 'Rutina de brazo', 'Hoy trabajaremos 2 horas brazo', 1, 15, 60, 'principiante', 'activo', '2025-06-02 18:19:26', '2025-06-02 18:19:26'),
(3, 'Rutina pierna y brazo', 'rutina de pierna y brazo', 1, 15, 60, 'principiante', 'activo', '2025-06-02 18:22:09', '2025-06-02 18:22:09');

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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `entrenadores`
--

INSERT INTO `entrenadores` (`id`, `nombre`, `apellidos`, `email`, `password`, `telefono`, `especialidad`, `certificaciones`, `experiencia`, `biografia`, `foto_perfil`, `estado`, `created_at`, `updated_at`) VALUES
(1, 'Jilmar', 'Moreno', 'jilmar1@gmail.com', '$2y$10$3RkoNVNsZbW/vF7yfc3cp.64pe2LkrNlvKSCuEzcTcH.hTOHJGgX6', '3114093456', 'Yoga', 'Especialista en yoga y fitness personal', '4 años de experiencia', NULL, NULL, 'activo', '2025-05-31 04:52:23', '2025-06-02 14:51:55'),
(2, 'Mario', 'Gonzales', 'mariogonza1@gmail.com', '$2y$10$Xpr8AoqYdB/1cZhu39ximuMOB6VzCR0yWB4lTUMRTOtv36lK5srvW', '3115552222', 'Yoga', 'Certificado en yoga', '4 años de experiencias', NULL, NULL, 'activo', '2025-06-25 03:53:36', '2025-06-25 03:53:36'),
(3, 'Camilo', 'Moren', 'camilomoreno1@gmail.com', '$2y$10$5Oxqxqhm8ohD9QRcZt7Kce7Uk.mNqzCTtKDbG2VJP4/grr.Eh4opG', '3157443900', 'Yoga', 'Certificado en yoga', '5 años de experiencias', NULL, NULL, 'activo', '2025-06-25 04:23:38', '2025-06-25 04:24:01');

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
(1, 2, 'martes', '22:00:00', '12:20:00', 'Sala 1', '2025-06-02 18:31:37', '2025-06-02 18:31:37');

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
(4, 2, 'registro', 'Nuevo usuario registrado', NULL, NULL, '2025-06-01 02:38:38'),
(5, 2, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-01 02:39:27'),
(6, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-01 02:40:02'),
(7, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-01 02:40:42'),
(8, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-01 03:11:40'),
(9, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-01 04:20:23'),
(10, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-01 04:30:21'),
(11, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-01 17:05:20'),
(12, 1, 'creacion', 'Nuevo usuario creado por administrador', NULL, NULL, '2025-06-01 18:07:40'),
(13, 2, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-01 19:21:46'),
(14, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-01 20:49:43'),
(15, 3, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 02:27:47'),
(16, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 02:28:41'),
(19, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 03:24:37'),
(20, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-02 05:56:49'),
(21, 3, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 07:31:45'),
(22, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-02 07:32:20'),
(23, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 14:48:52'),
(24, 1, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-02 14:51:55'),
(25, 3, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 17:10:49'),
(26, 2, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 17:20:49'),
(27, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-02 18:16:41'),
(28, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-03 04:37:06'),
(29, 5, 'registro', 'Nuevo usuario registrado', NULL, NULL, '2025-06-03 16:21:26'),
(30, 5, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-03 16:21:40'),
(31, 6, 'registro', 'Nuevo usuario registrado', NULL, NULL, '2025-06-03 16:26:33'),
(32, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-03 16:28:10'),
(33, 1, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-03 19:32:05'),
(34, 3, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-03 19:40:19'),
(35, 7, 'registro', 'Nuevo usuario registrado', NULL, NULL, '2025-06-25 03:32:25'),
(36, 7, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-25 03:33:03'),
(37, 2, 'registro', 'Nuevo entrenador registrado', NULL, NULL, '2025-06-25 03:53:36'),
(38, 8, 'registro', 'Nuevo usuario registrado', NULL, NULL, '2025-06-25 04:19:30'),
(39, 8, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-25 04:19:50'),
(40, 3, 'registro', 'Nuevo entrenador registrado', NULL, NULL, '2025-06-25 04:23:38'),
(41, 3, 'login', 'Entrenador inició sesión', NULL, NULL, '2025-06-25 04:24:01'),
(42, 8, 'login', 'Usuario inició sesión', NULL, NULL, '2025-06-25 04:33:15');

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
(7, 2, NULL, 0.10, 'efectivo', '1722921', 'completado', '2025-06-02 06:36:00', '2025-06-02 05:22:49', '2025-06-02 05:22:49');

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
(1, 2, 1, '2025-06-17', 'cancelada', 0, '2025-06-02 18:40:25', '2025-06-02 18:52:44'),
(2, 2, 1, '2025-06-17', 'confirmada', 0, '2025-06-02 18:40:37', '2025-06-02 18:40:37'),
(3, 2, 1, '2025-06-03', 'confirmada', 0, '2025-06-02 18:42:40', '2025-06-02 18:42:40'),
(4, 2, 1, '2025-06-03', 'confirmada', 0, '2025-06-02 18:48:30', '2025-06-02 18:48:30'),
(5, 2, 1, '2025-06-03', 'confirmada', 0, '2025-06-02 18:52:16', '2025-06-02 18:52:16');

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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `apellidos`, `email`, `password`, `telefono`, `direccion`, `fecha_nacimiento`, `genero`, `rol_id`, `estado`, `foto_perfil`, `ultimo_acceso`, `created_at`, `updated_at`) VALUES
(1, 'Yeiner', 'Palacios', 'yeiner10jr20@gmail.com', '$2y$10$SKny7duJ4CdGsvK1i6gExuRaoA5WgA5I3iP7wKbXJ3oFH4ffFC4jG', '3235099959', NULL, '2005-01-01', 'masculino', 1, 'activo', NULL, '2025-06-03 14:32:06', '2025-05-31 04:07:54', '2025-06-03 19:32:06'),
(2, 'Juan Sebastian', 'Palacios Encarnacion', 'juansebastian@gmail.com', '$2y$10$0G2qQMQ1fGmSfeCOLZplWOlSZ9K3wFHZCn0k/aFZFTNPVikwZ7Aym', '3102238989', NULL, '2005-01-01', 'masculino', 3, 'activo', NULL, '2025-06-02 12:20:49', '2025-06-01 02:38:37', '2025-06-02 17:20:49'),
(3, 'Julian', 'Murillo Cordoba', 'julian1@gmail.com', '$2y$10$HHnpj25JmUiYHICrIxZXEuNktKCGUR.09GRjne09dI7gZgIbYTpnO', '3102253344', NULL, '2001-01-01', 'masculino', 2, 'activo', NULL, '2025-06-03 14:40:19', '2025-06-01 18:07:39', '2025-06-03 19:40:19'),
(5, 'Margoth', 'Blandon', 'margoth@gmail.com', '$2y$10$IFyEcFRc4veSVF3HzjGQ/ediMH1oaXDwYvap6cgod.NuisAQT3tH.', '3101114444', NULL, '2000-01-01', 'femenino', 3, 'activo', NULL, '2025-06-03 11:21:40', '2025-06-03 16:21:26', '2025-06-03 16:21:40'),
(6, 'Yeiner1', 'Palacios', 'yeinermena@gmail.com', '$2y$10$QF18rUL3lNUsixnO6/nSBu/TfHo/CywWEHS77aGMZq0bl5GNCHqu2', '3205283399', NULL, '2003-01-01', 'masculino', 3, 'activo', NULL, NULL, '2025-06-03 16:26:33', '2025-06-03 16:26:33'),
(7, 'Junior', 'Murillo', 'juniormurillo1@gmail.com', '$2y$10$yDTs6vKX5/C3qclkVlqyKOjm0ekzxgrw0wxXrjIlEaFRd1bRzRc9O', '3105283309', NULL, '2004-11-29', 'masculino', 3, 'activo', NULL, '2025-06-24 22:33:03', '2025-06-25 03:32:24', '2025-06-25 03:33:03'),
(8, 'juan andres', 'murillo palacios', 'juandres1@gmail.com', '$2y$10$BCVHwDS1DF8sJgFtVPwaguHdwnyoq1.OHwlQ57y8qw5alkoaOec1q', '3104445566', NULL, '2004-11-29', 'masculino', 1, 'activo', NULL, '2025-06-24 23:33:16', '2025-06-25 04:19:29', '2025-06-25 04:33:16');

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `contenido_entrenamiento`
--
ALTER TABLE `contenido_entrenamiento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `entrenadores`
--
ALTER TABLE `entrenadores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `entrenador_clientes`
--
ALTER TABLE `entrenador_clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `horarios_clases`
--
ALTER TABLE `horarios_clases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT de la tabla `membresias`
--
ALTER TABLE `membresias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `progreso_usuarios`
--
ALTER TABLE `progreso_usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reservas`
--
ALTER TABLE `reservas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `sesiones_entrenamiento`
--
ALTER TABLE `sesiones_entrenamiento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `usuario_contenido`
--
ALTER TABLE `usuario_contenido`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuario_membresias`
--
ALTER TABLE `usuario_membresias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
