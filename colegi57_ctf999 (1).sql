-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost
-- Tiempo de generación: 10-12-2025 a las 06:46:22
-- Versión del servidor: 10.11.13-MariaDB-cll-lve
-- Versión de PHP: 8.4.15

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `colegi57_ctf999`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`wepanel_colegi57`@`localhost` PROCEDURE `sp_calcular_resultado_final` (IN `p_alumno_id` INT UNSIGNED)   BEGIN
  DECLARE v_nota_test DECIMAL(5,2)$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `admin_audit_log`
--

CREATE TABLE `admin_audit_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `admin_user` varchar(100) NOT NULL,
  `accion` varchar(255) NOT NULL,
  `tabla_afectada` varchar(100) DEFAULT NULL,
  `registro_id` bigint(20) UNSIGNED DEFAULT NULL,
  `alumno_id` int(10) UNSIGNED DEFAULT NULL,
  `datos_anteriores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos_anteriores`)),
  `datos_nuevos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos_nuevos`)),
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alumnos`
--

CREATE TABLE `alumnos` (
  `id` int(10) UNSIGNED NOT NULL,
  `edicion_id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellidos` varchar(150) NOT NULL,
  `dni` varchar(20) NOT NULL,
  `email` varchar(190) NOT NULL,
  `pin_hash` varchar(255) NOT NULL COMMENT 'Hash Argon2id del PIN de 4 dígitos',
  `telefono` varchar(30) DEFAULT NULL,
  `centro` varchar(120) DEFAULT NULL,
  `ip_registro` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `fase_actual` enum('bienvenida','test','ctf','informe','finalizado') DEFAULT 'bienvenida',
  `test_iniciado_at` datetime DEFAULT NULL,
  `test_finalizado_at` datetime DEFAULT NULL,
  `ctf_iniciado_at` datetime DEFAULT NULL,
  `ctf_finalizado_at` datetime DEFAULT NULL,
  `informe_iniciado_at` datetime DEFAULT NULL,
  `informe_finalizado_at` datetime DEFAULT NULL,
  `nota_test` decimal(5,2) DEFAULT 0.00 COMMENT 'Sobre 80 (60 test + 20 cortas)',
  `nota_ctf` decimal(5,2) DEFAULT 0.00 COMMENT 'Sobre 75 (15 submisiones × 5)',
  `nota_informe` enum('pendiente','aprobado','suspenso') DEFAULT 'pendiente',
  `nota_final` decimal(5,2) DEFAULT 0.00,
  `resultado_final` enum('pendiente','apto','no_apto') DEFAULT 'pendiente',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `alumnos`
--

INSERT INTO `alumnos` (`id`, `edicion_id`, `nombre`, `apellidos`, `dni`, `email`, `pin_hash`, `telefono`, `centro`, `ip_registro`, `user_agent`, `fase_actual`, `test_iniciado_at`, `test_finalizado_at`, `ctf_iniciado_at`, `ctf_finalizado_at`, `informe_iniciado_at`, `informe_finalizado_at`, `nota_test`, `nota_ctf`, `nota_informe`, `nota_final`, `resultado_final`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'javi', 'test', '6666666666', 'jsanzsierra666@gmail.com', '$argon2id$v=19$m=65536,t=4,p=1$TDlMZmVGZlcyQUs5Z2ZFcQ$75v1W9fXDijXHu5vRwHcBkzdKWr/GI6XEe9TG8eA8yo', NULL, NULL, '2.138.84.14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', 'test', '2025-12-09 23:45:50', NULL, NULL, NULL, NULL, NULL, 6.00, 0.00, 'pendiente', 6.00, 'pendiente', '2025-12-09 22:37:33', '2025-12-09 22:54:52', NULL),
(2, 1, 'javi', 'test', '53622800W', 'jsanzsierra555@gmail.com', '$argon2id$v=19$m=65536,t=4,p=1$ODhWTTJJYnEvcVRQYjNVNQ$upk3uKjE0rzgGzugK1APkqBIH57Wj0MVdBl6TsyZYXs', NULL, NULL, '2.138.84.14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', 'test', '2025-12-10 00:01:07', NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, 'pendiente', 0.00, 'pendiente', '2025-12-09 23:01:02', '2025-12-09 23:01:07', NULL),
(3, 1, 'javi', 'test', '3333333', 'jsanzsierra333@gmail.com', '$argon2id$v=19$m=65536,t=4,p=1$NkNVWGJCTkhDYzAzZGNnMA$ASjKrtoL5ACK/wVbmCdLUnuEIWRTKzOGzR6/4GPTbX4', NULL, NULL, '2.138.84.14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', 'test', '2025-12-10 00:22:35', NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, 'pendiente', 0.00, 'pendiente', '2025-12-09 23:22:30', '2025-12-09 23:22:35', NULL),
(4, 1, 'test', 'test', '4634634634634663', '333@gmail.com', '$argon2id$v=19$m=65536,t=4,p=1$eThQMm9peUlDanhuUC5pLg$QhMrOLoFTFmXi3pkYldE8M2wmmmM+pEFJCi86WOckSo', NULL, NULL, '2.138.84.14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', 'test', '2025-12-10 00:25:35', NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, 'pendiente', 0.00, 'pendiente', '2025-12-09 23:25:16', '2025-12-09 23:25:35', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `archivos_entregas`
--

CREATE TABLE `archivos_entregas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `alumno_id` int(10) UNSIGNED NOT NULL,
  `tipo` enum('mision1','informe') NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `nombre_servidor` varchar(255) NOT NULL COMMENT 'NombreApellido_Edicion_Tipo.ext',
  `ruta_archivo` varchar(512) NOT NULL,
  `tamanio_bytes` bigint(20) UNSIGNED NOT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `hash_sha256` varchar(64) DEFAULT NULL COMMENT 'Para verificar integridad',
  `ip_subida` varchar(45) DEFAULT NULL,
  `fecha_subida` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ctf_progreso`
--

CREATE TABLE `ctf_progreso` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `alumno_id` int(10) UNSIGNED NOT NULL,
  `mision_id` tinyint(3) UNSIGNED NOT NULL COMMENT '1, 2 o 3',
  `submision_id` tinyint(3) UNSIGNED NOT NULL COMMENT '1-5 (cada misión tiene 5 submisiones)',
  `archivo_subido` tinyint(1) DEFAULT 0,
  `archivo_ruta` varchar(512) DEFAULT NULL,
  `flag_enviado` varchar(255) DEFAULT NULL,
  `intentos_usados` tinyint(3) UNSIGNED DEFAULT 0 COMMENT 'Máximo 5',
  `pista_usada` tinyint(1) DEFAULT 0,
  `flag_correcto` tinyint(1) DEFAULT 0,
  `estado` enum('pendiente','completado','bloqueado') DEFAULT 'pendiente',
  `texto_explicacion` text DEFAULT NULL COMMENT 'Explicación del alumno si agota intentos',
  `explicacion_enviada_at` datetime DEFAULT NULL,
  `puntaje_asignado` decimal(5,2) DEFAULT 0.00 COMMENT '0, 2.5 o 5',
  `revision_manual` tinyint(1) DEFAULT NULL COMMENT 'NULL=pendiente, 0=rechazado, 1=aprobado',
  `revisada_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Disparadores `ctf_progreso`
--
DELIMITER $$
CREATE TRIGGER `trg_actualizar_nota_ctf` AFTER UPDATE ON `ctf_progreso` FOR EACH ROW BEGIN
  UPDATE alumnos
  SET nota_ctf = (
    SELECT COALESCE(SUM(puntaje_asignado), 0)
    FROM ctf_progreso
    WHERE alumno_id = NEW.alumno_id
  )
  WHERE id = NEW.alumno_idDELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ediciones`
--

CREATE TABLE `ediciones` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(255) NOT NULL COMMENT 'Ej: 13 Diciembre, 20 Diciembre',
  `codigo_acceso_test` varchar(50) DEFAULT NULL COMMENT 'Código para acceder al test',
  `codigo_acceso_ctf` varchar(50) DEFAULT NULL COMMENT 'Código para acceder al CTF',
  `codigo_acceso_informe` varchar(50) DEFAULT NULL COMMENT 'Código para acceder al informe',
  `fecha_inicio` datetime DEFAULT NULL,
  `fecha_fin` datetime DEFAULT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=activa, 0=inactiva',
  `umbral_test` decimal(5,2) DEFAULT 60.00 COMMENT 'Puntos mínimos para aprobar test',
  `umbral_ctf` decimal(5,2) DEFAULT 50.00 COMMENT 'Puntos mínimos para aprobar CTF',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ediciones`
--

INSERT INTO `ediciones` (`id`, `nombre`, `codigo_acceso_test`, `codigo_acceso_ctf`, `codigo_acceso_informe`, `fecha_inicio`, `fecha_fin`, `activa`, `umbral_test`, `umbral_ctf`, `created_at`, `updated_at`) VALUES
(1, 'Sesión de Prueba', 'ABCD', 'ABCD', 'ABCD', '2025-12-05 09:00:00', '2025-12-05 18:00:00', 1, 60.00, 50.00, '2025-12-09 22:33:21', '2025-12-09 22:45:45'),
(2, 'Sesión del 13 de diciembre', 'TEST_DIC13', 'CTF_DIC13', 'INFORME_DIC13', '2025-12-13 09:00:00', '2025-12-13 18:00:00', 0, 60.00, 50.00, '2025-12-09 22:33:21', '2025-12-09 22:33:21'),
(3, 'Sesión del 20 de diciembre', 'TEST_DIC20', 'CTF_DIC20', 'INFORME_DIC20', '2025-12-20 09:00:00', '2025-12-20 18:00:00', 0, 60.00, 50.00, '2025-12-09 22:33:21', '2025-12-09 22:33:21');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `preguntas_test`
--

CREATE TABLE `preguntas_test` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `edicion_id` int(10) UNSIGNED NOT NULL,
  `tipo` enum('test','corta') NOT NULL DEFAULT 'test',
  `enunciado` text NOT NULL,
  `opciones` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Array de opciones para tipo test: [{texto, correcta}]' CHECK (json_valid(`opciones`)),
  `respuesta_correcta` text DEFAULT NULL COMMENT 'Para tipo test: IDs de opciones correctas separados por coma',
  `respuesta_modelo` text DEFAULT NULL COMMENT 'Respuesta modelo para preguntas cortas',
  `puntos` decimal(5,2) NOT NULL DEFAULT 1.00,
  `orden_importacion` int(11) NOT NULL DEFAULT 0 COMMENT 'CRÍTICO: Orden de inserción desde GIFT',
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `preguntas_test`
--

INSERT INTO `preguntas_test` (`id`, `edicion_id`, `tipo`, `enunciado`, `opciones`, `respuesta_correcta`, `respuesta_modelo`, `puntos`, `orden_importacion`, `activa`, `created_at`, `updated_at`) VALUES
(1, 1, 'test', 'La criminología empresarial se centra en analizar delitos cometidos…', '[{\"texto\":\"En, por y contra las organizaciones\",\"correcta\":true},{\"texto\":\"Solo por empleados individuales\",\"correcta\":false},{\"texto\":\"Exclusivamente en mercados financieros\",\"correcta\":false}]', '0', NULL, 1.00, 1, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(2, 1, 'test', '¿Qué modelo incluye presión, oportunidad y racionalización?', '[{\"texto\":\"Triángulo del fraude\",\"correcta\":true},{\"texto\":\"Modelo ERM financiero\",\"correcta\":false},{\"texto\":\"Teoría de la anomia institucional\",\"correcta\":false}]', '0', NULL, 1.00, 2, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(3, 1, 'test', '¿Cuál es un ejemplo de fraude interno?', '[{\"texto\":\"Manipulación contable\",\"correcta\":true},{\"texto\":\"Phishing externo\",\"correcta\":false},{\"texto\":\"Greenwashing\",\"correcta\":false}]', '0', NULL, 1.00, 3, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(4, 1, 'test', 'En la ciberdelincuencia corporativa, ¿qué factor criminógeno destaca?', '[{\"texto\":\"Alta digitalización sin seguridad proporcional\",\"correcta\":true},{\"texto\":\"Exceso de formación en ciberseguridad\",\"correcta\":false},{\"texto\":\"Prohibición de servicios cloud\",\"correcta\":false}]', '0', NULL, 1.00, 4, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(5, 1, 'test', '¿Qué teoría explica cómo prácticas ilícitas se vuelven normales en la empresa?', '[{\"texto\":\"Normalización de la desviación\",\"correcta\":true},{\"texto\":\"Teoría del etiquetado\",\"correcta\":false},{\"texto\":\"Interaccionismo simbólico\",\"correcta\":false}]', '0', NULL, 1.00, 5, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(6, 1, 'test', '¿Qué es la inteligencia empresarial (IE)?', '[{\"texto\":\"Transformación de datos en conocimiento para mejorar decisiones\",\"correcta\":true},{\"texto\":\"Sustitución total del análisis humano\",\"correcta\":false},{\"texto\":\"Un sistema exclusivo de IA\",\"correcta\":false}]', '0', NULL, 1.00, 6, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(7, 1, 'test', '¿A qué se refiere el principio “garbage in, garbage out”?', '[{\"texto\":\"A que datos de mala calidad producen decisiones erróneas\",\"correcta\":true},{\"texto\":\"A que la IA siempre corrige automáticamente los errores\",\"correcta\":false},{\"texto\":\"A la imposibilidad de automatizar procesos\",\"correcta\":false}]', '0', NULL, 1.00, 7, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(8, 1, 'test', '¿Qué riesgo criminológico afecta a empresas tecnológicas?', '[{\"texto\":\"Ciberespionaje industrial\",\"correcta\":true},{\"texto\":\"Falta de inversión en innovación\",\"correcta\":false},{\"texto\":\"Desinterés por la seguridad\",\"correcta\":false}]', '0', NULL, 1.00, 8, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(9, 1, 'test', '¿Para qué sirve un Data Warehouse?', '[{\"texto\":\"Integrar grandes volúmenes de datos en un repositorio centralizado\",\"correcta\":true},{\"texto\":\"Eliminar la supervisión humana\",\"correcta\":false},{\"texto\":\"Reducir la calidad del dato\",\"correcta\":false}]', '0', NULL, 1.00, 9, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(10, 1, 'test', '¿Cuál es el propósito central del ciclo de inteligencia?', '[{\"texto\":\"Transformar información dispersa en conocimiento útil para la toma de decisiones\",\"correcta\":true},{\"texto\":\"Acumular la mayor cantidad de datos posible\",\"correcta\":false},{\"texto\":\"Eliminar la intervención humana en el análisis\",\"correcta\":false}]', '0', NULL, 1.00, 10, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(11, 1, 'test', '¿Qué fase del ciclo define objetivos y prioridades?', '[{\"texto\":\"Dirección y planificación\",\"correcta\":true},{\"texto\":\"Procesamiento y análisis\",\"correcta\":false},{\"texto\":\"Difusión y retroalimentación\",\"correcta\":false}]', '0', NULL, 1.00, 11, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(12, 1, 'test', '¿Qué representa la retroalimentación en el ciclo?', '[{\"texto\":\"La evaluación de utilidad del producto de inteligencia para mejorar el siguiente ciclo\",\"correcta\":true},{\"texto\":\"El descarte de informes antiguos\",\"correcta\":false},{\"texto\":\"Una fase opcional sin impacto real\",\"correcta\":false}]', '0', NULL, 1.00, 12, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(13, 1, 'test', 'La inteligencia apoya al compliance porque…', '[{\"texto\":\"Permite anticipar riesgos legales y detectar amenazas emergentes\",\"correcta\":true},{\"texto\":\"Reduce la necesidad de auditorías internas\",\"correcta\":false},{\"texto\":\"Sustituye completamente a los controles normativos\",\"correcta\":false}]', '0', NULL, 1.00, 13, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(14, 1, 'test', 'El entorno VUCA se caracteriza por…', '[{\"texto\":\"Volatilidad, incertidumbre, complejidad y ambigüedad\",\"correcta\":true},{\"texto\":\"Visibilidad, unicidad, control y automatización\",\"correcta\":false},{\"texto\":\"Variabilidad, uniformidad, claridad y armonía\",\"correcta\":false}]', '0', NULL, 1.00, 14, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(15, 1, 'test', 'La resiliencia organizacional implica…', '[{\"texto\":\"Anticipar, resistir y recuperarse de incidentes\",\"correcta\":true},{\"texto\":\"Evitar cualquier tipo de incidente\",\"correcta\":false},{\"texto\":\"Reducir únicamente riesgos financieros\",\"correcta\":false}]', '0', NULL, 1.00, 15, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(16, 1, 'test', 'La principal característica del Espacio-Red es…', '[{\"texto\":\"La interconexión global de nodos mediante redes digitales\",\"correcta\":true},{\"texto\":\"La comunicación exclusivamente física entre personas\",\"correcta\":false},{\"texto\":\"La descentralización total de infraestructuras estatales\",\"correcta\":false}]', '0', NULL, 1.00, 16, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(17, 1, 'test', 'La hiperconectividad implica…', '[{\"texto\":\"Un aumento exponencial de interacciones digitales entre actores\",\"correcta\":true},{\"texto\":\"La desaparición de redes privadas\",\"correcta\":false},{\"texto\":\"Una reducción del flujo de información global\",\"correcta\":false}]', '0', NULL, 1.00, 17, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(18, 1, 'test', 'Un riesgo del Espacio-Red es…', '[{\"texto\":\"La propagación rápida de información falsa\",\"correcta\":true},{\"texto\":\"La desaparición del anonimato en línea\",\"correcta\":false},{\"texto\":\"La imposibilidad de ataques cibernéticos coordinados\",\"correcta\":false}]', '0', NULL, 1.00, 18, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(19, 1, 'test', 'La ciberinteligencia se diferencia de la ciberseguridad porque…', '[{\"texto\":\"Transforma información en conocimiento para la toma de decisiones\",\"correcta\":true},{\"texto\":\"Se centra solo en proteger dispositivos técnicos\",\"correcta\":false},{\"texto\":\"No utiliza análisis estratégico\",\"correcta\":false}]', '0', NULL, 1.00, 19, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(20, 1, 'test', 'El nivel estratégico se enfoca en…', '[{\"texto\":\"Anticipar riesgos y orientar decisiones a largo plazo\",\"correcta\":true},{\"texto\":\"Bloquear direcciones IP en tiempo real\",\"correcta\":false},{\"texto\":\"Analizar malware específico de un incidente\",\"correcta\":false}]', '0', NULL, 1.00, 20, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(21, 1, 'test', 'Una función del nivel operacional es…', '[{\"texto\":\"Identificar campañas y atribuir actores preliminarmente\",\"correcta\":true},{\"texto\":\"Aplicar medidas legales inmediatas contra usuarios\",\"correcta\":false},{\"texto\":\"Definir políticas nacionales de ciberseguridad\",\"correcta\":false}]', '0', NULL, 1.00, 21, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(22, 1, 'test', 'La fase de dirección y planificación se centra en…', '[{\"texto\":\"Definir objetivos estratégicos y operativos que guiarán todo el ciclo\",\"correcta\":true},{\"texto\":\"Recolectar datos brutos sin orden\",\"correcta\":false},{\"texto\":\"Redactar el informe para decisores\",\"correcta\":false}]', '0', NULL, 1.00, 22, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(23, 1, 'test', 'En la planificación frente a Anonymous, el objetivo debe centrarse en…', '[{\"texto\":\"Identificar patrones y tácticas, no líderes jerárquicos inexistentes\",\"correcta\":true},{\"texto\":\"Buscar jefaturas internas estructuradas\",\"correcta\":false},{\"texto\":\"Clasificar únicamente su ideología política\",\"correcta\":false}]', '0', NULL, 1.00, 23, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(24, 1, 'test', 'El HUMINT digital permite…', '[{\"texto\":\"Acceder a comunidades criminales cerradas en línea\",\"correcta\":true},{\"texto\":\"Monitorear tráfico de red automáticamente\",\"correcta\":false},{\"texto\":\"Evitar riesgos éticos y legales\",\"correcta\":false}]', '0', NULL, 1.00, 24, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(25, 1, 'test', 'La Kill Chain permite…', '[{\"texto\":\"Descomponer un ataque en fases para interrumpirlo\",\"correcta\":true},{\"texto\":\"Atribuir automáticamente a los atacantes\",\"correcta\":false},{\"texto\":\"Detectar exclusivamente malware sin analizar contexto\",\"correcta\":false}]', '0', NULL, 1.00, 25, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(26, 1, 'test', 'MITRE ATT&CK destaca por…', '[{\"texto\":\"Proporcionar un catálogo detallado de tácticas y técnicas adversarias\",\"correcta\":true},{\"texto\":\"Ser un modelo lineal y rígido\",\"correcta\":false},{\"texto\":\"No actualizarse con nuevas amenazas\",\"correcta\":false}]', '0', NULL, 1.00, 26, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(27, 1, 'test', 'El análisis prospectivo busca…', '[{\"texto\":\"Explorar múltiples futuros posibles\",\"correcta\":true},{\"texto\":\"Predecir un único futuro exacto\",\"correcta\":false},{\"texto\":\"Eliminar incertidumbres tecnológicas\",\"correcta\":false}]', '0', NULL, 1.00, 27, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(28, 1, 'test', 'El principal desafío del OSINT es…', '[{\"texto\":\"Equilibrar la tecnología con los límites jurídicos y éticos\",\"correcta\":true},{\"texto\":\"Aumentar la capacidad de intrusión digital\",\"correcta\":false},{\"texto\":\"Eliminar la necesidad de comprobación legal\",\"correcta\":false}]', '0', NULL, 1.00, 28, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(29, 1, 'test', 'Según el RGPD, la minimización de datos implica…', '[{\"texto\":\"Recopilar solo los datos estrictamente necesarios\",\"correcta\":true},{\"texto\":\"Almacenar ilimitadamente la información\",\"correcta\":false},{\"texto\":\"Evitar la anonimización y pseudonimización\",\"correcta\":false}]', '0', NULL, 1.00, 29, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(30, 1, 'test', 'El principio de proporcionalidad exige…', '[{\"texto\":\"Limitar la investigación a lo estrictamente necesario\",\"correcta\":true},{\"texto\":\"Recopilar todos los datos posibles para evitar sesgos\",\"correcta\":false},{\"texto\":\"Acceder siempre a fuentes cerradas\",\"correcta\":false}]', '0', NULL, 1.00, 30, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(31, 1, 'test', 'El analista es considerado un activo crítico porque…', '[{\"texto\":\"Transforma información fragmentada en conocimiento útil\",\"correcta\":true},{\"texto\":\"Puede reemplazar completamente a la IA\",\"correcta\":false},{\"texto\":\"Solo ejecuta tareas técnicas automatizadas\",\"correcta\":false}]', '0', NULL, 1.00, 31, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(32, 1, 'test', 'El sesgo de confirmación implica…', '[{\"texto\":\"Buscar solo información que confirme hipótesis previas\",\"correcta\":true},{\"texto\":\"Cambiar de opinión ante cualquier evidencia nueva\",\"correcta\":false},{\"texto\":\"Inferir datos sin evidencia alguna\",\"correcta\":false}]', '0', NULL, 1.00, 32, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(33, 1, 'test', 'El Análisis de Hipótesis Competitivas (ACH)…', '[{\"texto\":\"Contrasta hipótesis alternativas con la evidencia disponible\",\"correcta\":true},{\"texto\":\"Selecciona siempre la hipótesis más simple\",\"correcta\":false},{\"texto\":\"Evita el análisis interdisciplinario\",\"correcta\":false}]', '0', NULL, 1.00, 33, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(34, 1, 'test', 'El entorno VUCA se caracteriza por…', '[{\"texto\":\"Volatilidad, incertidumbre, complejidad y ambigüedad\",\"correcta\":true},{\"texto\":\"Visibilidad, unicidad, control y armonía\",\"correcta\":false},{\"texto\":\"Variabilidad, utilidad, coherencia y automatización\",\"correcta\":false}]', '0', NULL, 1.00, 34, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(35, 1, 'test', 'Los insiders son especialmente peligrosos porque…', '[{\"texto\":\"Poseen acceso autorizado y difícil detección\",\"correcta\":true},{\"texto\":\"Carecen de motivaciones ideológicas\",\"correcta\":false},{\"texto\":\"No pueden filtrar información deliberadamente\",\"correcta\":false}]', '0', NULL, 1.00, 35, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(36, 1, 'test', '¿Qué ruta del Modelo de Probabilidad de Elaboración (ELM) se basa en señales superficiales y atajos mentales?', '[{\"texto\":\"Ruta central\",\"correcta\":false},{\"texto\":\"Ruta periférica\",\"correcta\":true},{\"texto\":\"Ruta crítica\",\"correcta\":false}]', '1', NULL, 1.00, 36, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(37, 1, 'test', '¿Cuál de los principios de Cialdini aumenta la probabilidad de cooperación cuando un perfil parece prestigioso?', '[{\"texto\":\"Autoridad\",\"correcta\":true},{\"texto\":\"Simpatía\",\"correcta\":false},{\"texto\":\"Escasez\",\"correcta\":false}]', '0', NULL, 1.00, 37, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(38, 1, 'test', '¿Qué emoción se explota con mayor frecuencia para provocar decisiones impulsivas en ingeniería social OSINT?', '[{\"texto\":\"Urgencia\",\"correcta\":true},{\"texto\":\"Alegría\",\"correcta\":false},{\"texto\":\"Neutralidad\",\"correcta\":false}]', '0', NULL, 1.00, 38, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(39, 1, 'test', '¿Qué técnica de ingeniería social se basa en inducir que la víctima corrija información errónea?', '[{\"texto\":\"Declaración falsa (False Statement)\",\"correcta\":true},{\"texto\":\"Pretexting directo\",\"correcta\":false},{\"texto\":\"Anclaje forzado\",\"correcta\":false}]', '0', NULL, 1.00, 39, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(40, 1, 'test', '¿Cuál es una motivación humana clave explotada para que usuarios cooperen buscando aceptación grupal?', '[{\"texto\":\"Pertenencia\",\"correcta\":true},{\"texto\":\"Neutralidad perceptiva\",\"correcta\":false},{\"texto\":\"Aislamiento cognitivo\",\"correcta\":false}]', '0', NULL, 1.00, 40, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(41, 1, 'test', '¿De qué provienen las siglas APT en el ámbito de la ciberinteligencia?', '[{\"texto\":\"Amenazas Persistentes Avanzadas\",\"correcta\":true},{\"texto\":\"Acceso Prioritario Temporal\",\"correcta\":false},{\"texto\":\"Amenazas Proactivas y Técnicas\",\"correcta\":false}]', '0', NULL, 1.00, 41, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(42, 1, 'test', '¿Cuál es el objetivo principal de una APT frente a una víctima?', '[{\"texto\":\"Mantener un acceso prolongado para espionaje, robo de información o sabotaje\",\"correcta\":true},{\"texto\":\"Realizar un único ataque visible y mediático\",\"correcta\":false},{\"texto\":\"Instalar ransomware y exigir un rescate inmediato\",\"correcta\":false}]', '0', NULL, 1.00, 42, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(43, 1, 'test', '¿Qué país se asocia de forma recurrente con las operaciones de APT28 y APT29?', '[{\"texto\":\"Rusia\",\"correcta\":true},{\"texto\":\"China\",\"correcta\":false},{\"texto\":\"Irán\",\"correcta\":false}]', '0', NULL, 1.00, 43, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(44, 1, 'test', '¿Qué técnica se utiliza habitualmente en el movimiento lateral?', '[{\"texto\":\"Explotar credenciales robadas para acceder a otros sistemas internos\",\"correcta\":true},{\"texto\":\"Enviar spam masivo\",\"correcta\":false},{\"texto\":\"Lanzar campañas de desinformación externa\",\"correcta\":false}]', '0', NULL, 1.00, 44, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(45, 1, 'test', '¿Qué marco de referencia se utiliza habitualmente para describir TTPs de APT?', '[{\"texto\":\"MITRE ATT&CK\",\"correcta\":true},{\"texto\":\"ISO 27001\",\"correcta\":false},{\"texto\":\"OWASP Top Ten\",\"correcta\":false}]', '0', NULL, 1.00, 45, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(46, 1, 'test', '¿Qué representa la TA0001 en la matriz MITRE ATT&CK Enterprise?', '[{\"texto\":\"Initial Access\",\"correcta\":true},{\"texto\":\"Execution\",\"correcta\":false},{\"texto\":\"Exfiltration\",\"correcta\":false}]', '0', NULL, 1.00, 46, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(47, 1, 'test', '¿Qué representa la TA0009 en la matriz MITRE ATT&CK Enterprise?', '[{\"texto\":\"Exfiltration\",\"correcta\":true},{\"texto\":\"Command and Control\",\"correcta\":false},{\"texto\":\"Impact\",\"correcta\":false}]', '0', NULL, 1.00, 47, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(48, 1, 'test', '¿Cuál es la fase de “recopilación de información” (reconnaissance)?', '[{\"texto\":\"Obtener información sobre la organización objetivo, como su estructura y entorno informático\",\"correcta\":true},{\"texto\":\"Iniciar la transferencia de archivos FTP\",\"correcta\":false},{\"texto\":\"Establecer la puerta trasera (backdoor)\",\"correcta\":false}]', '0', NULL, 1.00, 48, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(49, 1, 'test', '¿Qué herramienta o formato estándar se utiliza habitualmente para intercambiar información estructurada sobre amenazas?', '[{\"texto\":\"STIX\\/TAXII\",\"correcta\":true},{\"texto\":\"PDF plano\",\"correcta\":false},{\"texto\":\"Imágenes sin texto\",\"correcta\":false}]', '0', NULL, 1.00, 49, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(50, 1, 'test', '¿Cuál es el objetivo de los informes de inteligencia a nivel táctico-operacional sobre APT?', '[{\"texto\":\"Describir TTPs y campañas para ayudar a equipos de seguridad a ajustar sus defensas\",\"correcta\":true},{\"texto\":\"Definir únicamente el contexto internacional\",\"correcta\":false},{\"texto\":\"Tratar únicamente la reputación pública de la organización\",\"correcta\":false}]', '0', NULL, 1.00, 50, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(51, 1, 'test', '¿Qué es un \"deepfake\"?', '[{\"texto\":\"Vídeos manipulados creados con inteligencia artificial para engañar a los espectadores\",\"correcta\":true},{\"texto\":\"Un tipo de noticia falsa sensacionalista\",\"correcta\":false},{\"texto\":\"Una historia falsa que promueve teorías sin fundamento\",\"correcta\":false}]', '0', NULL, 1.00, 51, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(52, 1, 'test', '¿Qué describe el acrónimo FIMI (Foreign Information Manipulation and Interference)?', '[{\"texto\":\"Un patrón de comportamiento manipulador e intencional que busca generar un impacto negativo en los valores democráticos\",\"correcta\":true},{\"texto\":\"Un tipo de deepfake centrado en el audio\",\"correcta\":false},{\"texto\":\"La fase de Evaluación del marco DISARM\",\"correcta\":false}]', '0', NULL, 1.00, 52, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(53, 1, 'test', '¿Cuántas fases clave tiene el marco DISARM?', '[{\"texto\":\"Cuatro: Planificación, Preparación, Ejecución y Evaluación\",\"correcta\":true},{\"texto\":\"Tres: Reconocimiento, Militarización y Explotación\",\"correcta\":false},{\"texto\":\"Seis: Plan, Prepare, Acquire Bots, Execute, Assess y Post-Incident Response\",\"correcta\":false}]', '0', NULL, 1.00, 53, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(54, 1, 'test', '¿A qué hacen referencia las siglas TTP en el contexto de la manipulación informativa?', '[{\"texto\":\"Tácticas, Técnicas y Procedimientos\",\"correcta\":true},{\"texto\":\"Tareas, Tipos y Plataformas\",\"correcta\":false},{\"texto\":\"Transparencia, Tecnología y Persistencia\",\"correcta\":false}]', '0', NULL, 1.00, 54, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(55, 1, 'test', '¿Cuál es el estándar de modelado de ciberseguridad en el que se basa la estructura de DISARM?', '[{\"texto\":\"MITRE ATT&CK\",\"correcta\":true},{\"texto\":\"ABCDE\",\"correcta\":false},{\"texto\":\"SCOTCH\",\"correcta\":false}]', '0', NULL, 1.00, 55, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(56, 1, 'test', '¿Qué técnica de mitigación consiste en \"inocular\" al público explicando y refutando contenidos antes de que se expongan a la campaña real?', '[{\"texto\":\"Prebunking\",\"correcta\":true},{\"texto\":\"Debunking\",\"correcta\":false},{\"texto\":\"Verificación de datos (fact-checking)\",\"correcta\":false}]', '0', NULL, 1.00, 56, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(57, 1, 'test', '¿Cuál es la designación de actor de DISARM que se corresponde con la persona o grupo atacado por la campaña?', '[{\"texto\":\"Target (A002)\",\"correcta\":true},{\"texto\":\"Content Creator (A013)\",\"correcta\":false},{\"texto\":\"Data Scientist (A001)\",\"correcta\":false}]', '0', NULL, 1.00, 57, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(58, 1, 'test', '¿Qué técnica de DISARM busca generar un discurso que explote emociones y sesgos?', '[{\"texto\":\"Conduct Pump Priming (TA08)\",\"correcta\":true},{\"texto\":\"Maximizar la exposición (TA17)\",\"correcta\":false},{\"texto\":\"Impulsar la actividad offline (TA10)\",\"correcta\":false}]', '0', NULL, 1.00, 58, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(59, 1, 'test', '¿Qué legislación europea exige que las VLOPs evalúen y mitiguen riesgos sistémicos derivados de la desinformación?', '[{\"texto\":\"Ley de Servicios Digitales (LSD)\",\"correcta\":true},{\"texto\":\"Ley Europea de Libertad de los Medios de Comunicación (EMFA)\",\"correcta\":false},{\"texto\":\"Reglamento (UE) 2024\\/900 sobre publicidad política\",\"correcta\":false}]', '0', NULL, 1.00, 59, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(60, 1, 'test', '¿Qué órgano del Sistema de Seguridad Nacional es la máxima autoridad en el Procedimiento de actuación contra la desinformación en España?', '[{\"texto\":\"El Consejo de Seguridad Nacional\",\"correcta\":true},{\"texto\":\"La Comisión Permanente contra la desinformación\",\"correcta\":false},{\"texto\":\"El Departamento de Seguridad Nacional (DSN)\",\"correcta\":false}]', '0', NULL, 1.00, 60, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(61, 1, 'corta', '¿Quién introdujo el término Business Intelligence (BI) por primera vez en 1958 y cómo se definía inicialmente?', NULL, NULL, '', 1.00, 61, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(62, 1, 'corta', 'Mencione dos formas específicas en las que la Inteligencia Empresarial (IE) ayuda al sector financiero a prevenir delitos o gestionar riesgos.', NULL, NULL, '', 1.00, 62, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(63, 1, 'corta', '¿Cuáles son las cinco fases interconectadas que componen la metodología del Ciclo de Inteligencia en su versión más extendida?', NULL, NULL, '', 1.00, 63, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(64, 1, 'corta', '¿Cuál es la diferencia fundamental entre Criminalidad Corporativa y Criminalidad Ocupacional, según la distinción utilizada en la criminología empresarial?', NULL, NULL, '', 1.00, 64, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(65, 1, 'corta', 'Mencione los tres elementos esenciales que, según Donald Cressey (1953), deben converger para que se produzca el fraude (Triángulo del Fraude).', NULL, NULL, '', 1.00, 65, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(66, 1, 'corta', 'Explique la diferencia fundamental entre el concepto de Prevención tradicional y la Resiliencia estratégica en la gestión de riesgos corporativos.', NULL, NULL, '', 1.00, 66, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(67, 1, 'corta', '¿Cuál es la distinción fundamental entre el ciberespacio y el espacio red, y por qué este último es considerado una categoría más útil para el análisis criminológico?', NULL, NULL, '', 1.00, 67, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(68, 1, 'corta', 'Explique, utilizando la Teoría de las Actividades Rutinarias, cómo el espacio red maximiza la oportunidad para el delito.', NULL, NULL, '', 1.00, 68, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(69, 1, 'corta', 'Mencione dos usos legítimos y dos usos ilícitos que caracterizan a la Deep Web, según las fuentes.', NULL, NULL, '', 1.00, 69, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(70, 1, 'corta', '¿Cuál es la diferencia fundamental entre la Ciberseguridad y la Ciberinteligencia, y cuál es el objetivo más amplio de esta última en la gestión de riesgos?', NULL, NULL, '', 1.00, 70, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(71, 1, 'corta', 'Describa el horizonte temporal y el objetivo principal del nivel operacional de la ciberinteligencia.', NULL, NULL, '', 1.00, 71, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(72, 1, 'corta', 'En el nivel estratégico de la ciberinteligencia, ¿cuál es el rol clave que aporta el criminólogo?', NULL, NULL, '', 1.00, 72, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(73, 1, 'corta', '¿Por qué la fase de Dirección y planificación es considerada la \"columna vertebral\" del ciclo de inteligencia?', NULL, NULL, '', 1.00, 73, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(74, 1, 'corta', 'Explique qué significa el \"mosaico de inteligencia\" en la fase de obtención y por qué es necesaria la triangulación de fuentes.', NULL, NULL, '', 1.00, 74, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(75, 1, 'corta', '¿Qué son los sesgos cognitivos y cómo pueden el sesgo de confirmación y el anclaje distorsionar la interpretación?', NULL, NULL, '', 1.00, 75, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(76, 1, 'corta', '¿Cuál es la diferencia estructural principal entre el modelo Kill Chain de Lockheed Martin y el framework MITRE ATT&CK?', NULL, NULL, '', 1.00, 76, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(77, 1, 'corta', '¿Cuál es el objetivo principal del Análisis Prospectivo en la Ciberinteligencia?', NULL, NULL, '', 1.00, 77, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(78, 1, 'corta', 'Explique la diferencia crucial que los textos establecen entre \"información pública\" e \"información accesible\" en el contexto de OSINT.', NULL, NULL, '', 1.00, 78, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(79, 1, 'corta', 'Defina el Principio de Proporcionalidad aplicado al OSINT.', NULL, NULL, '', 1.00, 79, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08'),
(80, 1, 'corta', '¿Por qué el analista humano sigue siendo considerado un \"activo crítico\" insustituible frente a la IA y la automatización?', NULL, NULL, '', 1.00, 80, 1, '2025-12-09 22:50:08', '2025-12-09 22:50:08');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `respuestas_test`
--

CREATE TABLE `respuestas_test` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `alumno_id` int(10) UNSIGNED NOT NULL,
  `pregunta_id` bigint(20) UNSIGNED NOT NULL,
  `respuesta_alumno` text DEFAULT NULL COMMENT 'Para test: ID opción; Para corta: texto',
  `es_correcta` tinyint(1) DEFAULT 0,
  `puntaje` decimal(5,2) DEFAULT 0.00,
  `requiere_revision` tinyint(1) DEFAULT 0 COMMENT '1 si es pregunta corta',
  `revisada` tinyint(1) DEFAULT 0,
  `correccion_manual` tinyint(1) DEFAULT NULL COMMENT 'NULL=no revisada, 0=incorrecta, 1=correcta',
  `feedback_profesor` text DEFAULT NULL,
  `revisada_at` datetime DEFAULT NULL,
  `answered_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `respuestas_test`
--

INSERT INTO `respuestas_test` (`id`, `alumno_id`, `pregunta_id`, `respuesta_alumno`, `es_correcta`, `puntaje`, `requiere_revision`, `revisada`, `correccion_manual`, `feedback_profesor`, `revisada_at`, `answered_at`) VALUES
(1, 1, 1, '0', 1, 1.00, 0, 0, NULL, NULL, NULL, '2025-12-09 22:50:26'),
(2, 1, 2, '1', 0, 0.00, 0, 0, NULL, NULL, NULL, '2025-12-09 22:50:28'),
(3, 1, 3, '0', 1, 1.00, 0, 0, NULL, NULL, NULL, '2025-12-09 22:50:29'),
(4, 1, 4, '0', 1, 1.00, 0, 0, NULL, NULL, NULL, '2025-12-09 22:50:31'),
(5, 1, 9, '0', 1, 1.00, 0, 0, NULL, NULL, NULL, '2025-12-09 22:50:33'),
(6, 1, 18, '0', 1, 1.00, 0, 0, NULL, NULL, NULL, '2025-12-09 22:50:35'),
(7, 1, 32, '0', 1, 1.00, 0, 0, NULL, NULL, NULL, '2025-12-09 22:54:40'),
(8, 1, 62, 'sdfgdfgdsfgdfg', 0, 0.00, 1, 0, NULL, NULL, NULL, '2025-12-09 22:54:50'),
(9, 1, 64, 'sdgfdf gdsf g dfgdsgf', 0, 0.00, 1, 0, NULL, NULL, NULL, '2025-12-09 22:54:52');

--
-- Disparadores `respuestas_test`
--
DELIMITER $$
CREATE TRIGGER `trg_actualizar_nota_test` AFTER INSERT ON `respuestas_test` FOR EACH ROW BEGIN
  UPDATE alumnos
  SET nota_test = (
    SELECT COALESCE(SUM(puntaje), 0)
    FROM respuestas_test
    WHERE alumno_id = NEW.alumno_id
  )
  WHERE id = NEW.alumno_idDELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesiones_recuperacion`
--

CREATE TABLE `sesiones_recuperacion` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `alumno_id` int(10) UNSIGNED NOT NULL,
  `token_hash` varchar(255) NOT NULL COMMENT 'Hash del token de recuperación',
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `sesiones_recuperacion`
--

INSERT INTO `sesiones_recuperacion` (`id`, `alumno_id`, `token_hash`, `ip`, `user_agent`, `expires_at`, `last_used_at`, `created_at`) VALUES
(1, 1, 'd7e008f82117a5b12ca7e1391f837735e9ef786d8d4f5861b04e7312883e1bc6', '2.138.84.14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', '2025-12-10 23:37:33', NULL, '2025-12-09 22:37:33'),
(2, 2, 'ab5dd31552a38430877be23e9d3a9a4399730c7c9392aef2648387a95271b87b', '2.138.84.14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', '2025-12-11 00:01:02', NULL, '2025-12-09 23:01:02'),
(3, 3, 'd60266db9ea869cd47740ca9604f68008068e9108eb152fae67599d7790726ca', '2.138.84.14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', '2025-12-11 00:22:30', NULL, '2025-12-09 23:22:30'),
(4, 4, '02c7c25cb092e42bc25e60d5593738d28f2e37c2965920bfe198c29125eb06c8', '2.138.84.14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-11 00:25:16', NULL, '2025-12-09 23:25:16'),
(5, 4, 'f493b2b10703a50c09787a9b392c154353c078cf56c02d0a02499a03bdb95563', '2.138.84.14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-11 00:25:25', NULL, '2025-12-09 23:25:25');

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_calificaciones`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_calificaciones` (
`alumno_id` int(10) unsigned
,`nombre` varchar(100)
,`apellidos` varchar(150)
,`email` varchar(190)
,`dni` varchar(20)
,`edicion` varchar(255)
,`fase_actual` enum('bienvenida','test','ctf','informe','finalizado')
,`nota_test` decimal(5,2)
,`nota_ctf` decimal(5,2)
,`nota_informe` enum('pendiente','aprobado','suspenso')
,`nota_final` decimal(5,2)
,`resultado_final` enum('pendiente','apto','no_apto')
,`estado_test` varchar(8)
,`estado_ctf` varchar(8)
,`fecha_registro` timestamp
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_progreso_ctf`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_progreso_ctf` (
`alumno_id` int(10) unsigned
,`nombre` varchar(100)
,`apellidos` varchar(150)
,`mision_id` tinyint(3) unsigned
,`total_submisiones` bigint(21)
,`completadas` decimal(22,0)
,`bloqueadas` decimal(22,0)
,`puntos_totales` decimal(27,2)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `v_calificaciones`
--
DROP TABLE IF EXISTS `v_calificaciones`;

CREATE ALGORITHM=UNDEFINED DEFINER=`wepanel_colegi57`@`localhost` SQL SECURITY DEFINER VIEW `v_calificaciones`  AS SELECT `a`.`id` AS `alumno_id`, `a`.`nombre` AS `nombre`, `a`.`apellidos` AS `apellidos`, `a`.`email` AS `email`, `a`.`dni` AS `dni`, `e`.`nombre` AS `edicion`, `a`.`fase_actual` AS `fase_actual`, `a`.`nota_test` AS `nota_test`, `a`.`nota_ctf` AS `nota_ctf`, `a`.`nota_informe` AS `nota_informe`, `a`.`nota_final` AS `nota_final`, `a`.`resultado_final` AS `resultado_final`, CASE WHEN `a`.`nota_test` >= `e`.`umbral_test` THEN 'APROBADO' ELSE 'SUSPENSO' END AS `estado_test`, CASE WHEN `a`.`nota_ctf` >= `e`.`umbral_ctf` THEN 'APROBADO' ELSE 'SUSPENSO' END AS `estado_ctf`, `a`.`created_at` AS `fecha_registro` FROM (`alumnos` `a` join `ediciones` `e` on(`a`.`edicion_id` = `e`.`id`)) WHERE `a`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_progreso_ctf`
--
DROP TABLE IF EXISTS `v_progreso_ctf`;

CREATE ALGORITHM=UNDEFINED DEFINER=`wepanel_colegi57`@`localhost` SQL SECURITY DEFINER VIEW `v_progreso_ctf`  AS SELECT `cp`.`alumno_id` AS `alumno_id`, `a`.`nombre` AS `nombre`, `a`.`apellidos` AS `apellidos`, `cp`.`mision_id` AS `mision_id`, count(0) AS `total_submisiones`, sum(case when `cp`.`flag_correcto` = 1 then 1 else 0 end) AS `completadas`, sum(case when `cp`.`estado` = 'bloqueado' then 1 else 0 end) AS `bloqueadas`, sum(`cp`.`puntaje_asignado`) AS `puntos_totales` FROM (`ctf_progreso` `cp` join `alumnos` `a` on(`cp`.`alumno_id` = `a`.`id`)) GROUP BY `cp`.`alumno_id`, `a`.`nombre`, `a`.`apellidos`, `cp`.`mision_id` ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `admin_audit_log`
--
ALTER TABLE `admin_audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin` (`admin_user`),
  ADD KEY `idx_accion` (`accion`),
  ADD KEY `idx_alumno` (`alumno_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indices de la tabla `alumnos`
--
ALTER TABLE `alumnos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_email_edicion` (`email`,`edicion_id`),
  ADD UNIQUE KEY `uk_dni_edicion` (`dni`,`edicion_id`),
  ADD KEY `idx_edicion` (`edicion_id`),
  ADD KEY `idx_fase_actual` (`fase_actual`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_alumno_edicion_fase` (`edicion_id`,`fase_actual`);

--
-- Indices de la tabla `archivos_entregas`
--
ALTER TABLE `archivos_entregas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_alumno_tipo` (`alumno_id`,`tipo`),
  ADD KEY `idx_tipo` (`tipo`);

--
-- Indices de la tabla `ctf_progreso`
--
ALTER TABLE `ctf_progreso`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_alumno_mision_sub` (`alumno_id`,`mision_id`,`submision_id`),
  ADD KEY `idx_alumno` (`alumno_id`),
  ADD KEY `idx_mision` (`mision_id`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `idx_revision` (`revision_manual`),
  ADD KEY `idx_ctf_alumno_mision` (`alumno_id`,`mision_id`,`estado`);

--
-- Indices de la tabla `ediciones`
--
ALTER TABLE `ediciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activa` (`activa`);

--
-- Indices de la tabla `preguntas_test`
--
ALTER TABLE `preguntas_test`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_edicion_tipo` (`edicion_id`,`tipo`),
  ADD KEY `idx_orden` (`orden_importacion`),
  ADD KEY `idx_activa` (`activa`);

--
-- Indices de la tabla `respuestas_test`
--
ALTER TABLE `respuestas_test`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_alumno_pregunta` (`alumno_id`,`pregunta_id`),
  ADD KEY `idx_alumno` (`alumno_id`),
  ADD KEY `idx_pregunta` (`pregunta_id`),
  ADD KEY `idx_requiere_revision` (`requiere_revision`,`revisada`),
  ADD KEY `idx_respuesta_revision` (`requiere_revision`,`revisada`,`alumno_id`);

--
-- Indices de la tabla `sesiones_recuperacion`
--
ALTER TABLE `sesiones_recuperacion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_token` (`token_hash`),
  ADD KEY `idx_alumno` (`alumno_id`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `admin_audit_log`
--
ALTER TABLE `admin_audit_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `alumnos`
--
ALTER TABLE `alumnos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `archivos_entregas`
--
ALTER TABLE `archivos_entregas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ctf_progreso`
--
ALTER TABLE `ctf_progreso`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ediciones`
--
ALTER TABLE `ediciones`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `preguntas_test`
--
ALTER TABLE `preguntas_test`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT de la tabla `respuestas_test`
--
ALTER TABLE `respuestas_test`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `sesiones_recuperacion`
--
ALTER TABLE `sesiones_recuperacion`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `alumnos`
--
ALTER TABLE `alumnos`
  ADD CONSTRAINT `alumnos_ibfk_1` FOREIGN KEY (`edicion_id`) REFERENCES `ediciones` (`id`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `archivos_entregas`
--
ALTER TABLE `archivos_entregas`
  ADD CONSTRAINT `archivos_entregas_ibfk_1` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `ctf_progreso`
--
ALTER TABLE `ctf_progreso`
  ADD CONSTRAINT `ctf_progreso_ibfk_1` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `preguntas_test`
--
ALTER TABLE `preguntas_test`
  ADD CONSTRAINT `preguntas_test_ibfk_1` FOREIGN KEY (`edicion_id`) REFERENCES `ediciones` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `respuestas_test`
--
ALTER TABLE `respuestas_test`
  ADD CONSTRAINT `respuestas_test_ibfk_1` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `respuestas_test_ibfk_2` FOREIGN KEY (`pregunta_id`) REFERENCES `preguntas_test` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `sesiones_recuperacion`
--
ALTER TABLE `sesiones_recuperacion`
  ADD CONSTRAINT `sesiones_recuperacion_ibfk_1` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
