-- ===========================================================================
-- La Casa del Pueblo — base de datos para el servidor (MySQL / MariaDB)
-- ===========================================================================
-- Generado: 2026-11-24 11:28 con «php artisan sitio:servidor». NO SE EDITA A
-- MANO: se vuelve a generar en la máquina de desarrollo antes de cada push.
--
-- CÓMO SE USA EN EL SERVIDOR, después de `git pull`:
--   phpMyAdmin → la base del sitio → Importar → este archivo → Continuar
--   o bien:  mysql -u USUARIO -p BASE < database/servidor/casadelpueblo.sql
--
-- SIRVE IGUAL CON LA BASE VACÍA (recién creada) QUE CON LA BASE EN USO:
--   · Tablas de contenido y `migrations`: las BORRA y las vuelve a crear con
--     las filas de la máquina de desarrollo (que antes trajo lo corregido en
--     el panel del servidor con «Descargar datos»).
--   · `users`, `solicitudes`, sesiones y colas: solo las CREA SI FALTAN. Nunca
--     borra cuentas ni las solicitudes que llegaron por el formulario.
--   · Vacía la caché, para que el sitio enseñe el contenido nuevo al momento.
--
-- Se puede importar las veces que haga falta: el resultado es el mismo.
-- ===========================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET UNIQUE_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '-06:00';

-- ---------------------------------------------------------------------------
-- 1. Tablas del servidor: se crean si faltan y su contenido no se toca
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `solicitudes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `localidad` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tema` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `atendida_en` timestamp NULL DEFAULT NULL,
  `notas` text COLLATE utf8mb4_unicode_ci,
  `consentimiento_en` timestamp NULL DEFAULT NULL,
  `aviso_version` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `solicitudes_created_at_index` (`created_at`),
  KEY `solicitudes_atendida_en_index` (`atendida_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'admin',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELETE FROM `cache`;
DELETE FROM `cache_locks`;

-- ---------------------------------------------------------------------------
-- 2. Tablas de contenido: se sustituyen enteras
-- ---------------------------------------------------------------------------

-- migrations
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_23_000100_create_tablas_del_contenido', 1),
(5, '2026_11_23_000200_create_publicaciones_y_medios', 1),
(6, '2026_11_23_000300_create_diapositivas_y_solicitudes', 1);

-- sitios
DROP TABLE IF EXISTS `sitios`;
CREATE TABLE `sitios` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `clave` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dominio` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `ajustes` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sitios_slug_unique` (`slug`),
  UNIQUE KEY `sitios_clave_unique` (`clave`),
  UNIQUE KEY `sitios_dominio_unique` (`dominio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `sitios` (`id`, `nombre`, `slug`, `clave`, `dominio`, `activo`, `ajustes`, `created_at`, `updated_at`) VALUES
(1, 'La Casa del Pueblo', 'casadelpueblo', 'casadelpueblo', NULL, 1, NULL, '2026-11-23 15:40:54', '2026-11-23 15:40:54');

-- versiones_contenido
DROP TABLE IF EXISTS `versiones_contenido`;
CREATE TABLE `versiones_contenido` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sitio_id` bigint unsigned NOT NULL,
  `etiqueta` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `versiones_contenido_sitio_id_estado_index` (`sitio_id`,`estado`),
  CONSTRAINT `versiones_contenido_sitio_id_foreign` FOREIGN KEY (`sitio_id`) REFERENCES `sitios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `versiones_contenido` (`id`, `sitio_id`, `etiqueta`, `estado`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'draft', '2026-11-23 15:40:54', '2026-11-23 15:40:54');

-- contenidos_sitio
DROP TABLE IF EXISTS `contenidos_sitio`;
CREATE TABLE `contenidos_sitio` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sitio_id` bigint unsigned NOT NULL,
  `version_id` bigint unsigned NOT NULL,
  `locale` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'es',
  `clave` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` text COLLATE utf8mb4_unicode_ci,
  `ruta_medio` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contenidos_sitio_version_id_locale_clave_unique` (`version_id`,`locale`,`clave`),
  KEY `contenidos_sitio_sitio_id_foreign` (`sitio_id`),
  KEY `contenidos_sitio_clave_index` (`clave`),
  CONSTRAINT `contenidos_sitio_sitio_id_foreign` FOREIGN KEY (`sitio_id`) REFERENCES `sitios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `contenidos_sitio_version_id_foreign` FOREIGN KEY (`version_id`) REFERENCES `versiones_contenido` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tipos_publicacion
DROP TABLE IF EXISTS `tipos_publicacion`;
CREATE TABLE `tipos_publicacion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clave` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `orden` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tipos_publicacion_clave_unique` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `tipos_publicacion` (`id`, `clave`, `nombre`, `orden`, `created_at`, `updated_at`) VALUES
(1, 'noticia', 'Noticia', 1, '2026-11-23 15:40:55', '2026-11-23 15:40:55'),
(2, 'encuentro', 'Encuentro comunitario', 2, '2026-11-23 15:40:55', '2026-11-23 15:40:55'),
(3, 'jornada', 'Jornada informativa', 3, '2026-11-23 15:40:55', '2026-11-23 15:40:55'),
(4, 'reunion', 'Reunión vecinal', 4, '2026-11-23 15:40:55', '2026-11-23 15:40:55'),
(5, 'gestion', 'Seguimiento de gestiones', 5, '2026-11-23 15:40:55', '2026-11-23 15:40:55');

-- publicaciones
DROP TABLE IF EXISTS `publicaciones`;
CREATE TABLE `publicaciones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slugs_anteriores` json DEFAULT NULL,
  `atajo` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `titulo_seo` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `resumen` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `cuerpo` longtext COLLATE utf8mb4_unicode_ci,
  `tipo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'noticia',
  `fecha_actividad` timestamp NULL DEFAULT NULL,
  `lugar` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'borrador',
  `publicada_en` timestamp NULL DEFAULT NULL,
  `creado_por` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `publicaciones_slug_unique` (`slug`),
  UNIQUE KEY `publicaciones_atajo_unique` (`atajo`),
  KEY `publicaciones_creado_por_foreign` (`creado_por`),
  KEY `publicaciones_estado_index` (`estado`),
  KEY `publicaciones_tipo_index` (`tipo`),
  KEY `publicaciones_publicada_en_index` (`publicada_en`),
  CONSTRAINT `publicaciones_creado_por_foreign` FOREIGN KEY (`creado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `publicaciones` (`id`, `titulo`, `slug`, `slugs_anteriores`, `atajo`, `titulo_seo`, `resumen`, `cuerpo`, `tipo`, `fecha_actividad`, `lugar`, `estado`, `publicada_en`, `creado_por`, `created_at`, `updated_at`) VALUES
(1, 'Próximo encuentro comunitario', 'proximo-encuentro-comunitario', NULL, NULL, NULL, 'Muy pronto anunciaremos la fecha, la localidad y el tema del próximo encuentro con las familias.', '<p>Los encuentros comunitarios son un espacio para escuchar a las familias de cada localidad, conocer sus propuestas y dar seguimiento a lo que nos plantean.</p><p>Aquí publicaremos la fecha, el lugar y el tema del próximo encuentro.</p>', 'encuentro', NULL, NULL, 'publicada', '2026-11-23 15:30:55', NULL, '2026-11-23 15:40:55', '2026-11-23 15:40:55'),
(2, 'Jornada informativa', 'jornada-informativa', NULL, NULL, NULL, 'Información y orientación sobre programas y servicios: requisitos oficiales y la instancia que corresponde.', '<p>En las jornadas informativas compartimos los requisitos oficiales de programas y servicios, y orientamos sobre la instancia que tiene las facultades para atender cada caso.</p>', 'jornada', NULL, NULL, 'publicada', '2026-11-23 15:31:55', NULL, '2026-11-23 15:40:55', '2026-11-23 15:40:55'),
(3, 'Seguimiento de gestiones', 'seguimiento-de-gestiones', NULL, NULL, NULL, 'Un resumen de las solicitudes recibidas y del seguimiento que les damos.', '<p>Cada solicitud que llega a La Casa del Pueblo recibe seguimiento. En esta sección compartiremos un resumen de lo atendido.</p>', 'gestion', NULL, NULL, 'publicada', '2026-11-23 15:32:55', NULL, '2026-11-23 15:40:55', '2026-11-23 15:40:55');

-- diapositivas
DROP TABLE IF EXISTS `diapositivas`;
CREATE TABLE `diapositivas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `titulo` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `imagen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `texto_alternativo` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `destino_tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ninguno',
  `destino_valor` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `destino_rotulo` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nueva_pestana` tinyint(1) NOT NULL DEFAULT '0',
  `activa` tinyint(1) NOT NULL DEFAULT '1',
  `orden` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `diapositivas_activa_orden_index` (`activa`,`orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `diapositivas` (`id`, `titulo`, `descripcion`, `imagen`, `texto_alternativo`, `destino_tipo`, `destino_valor`, `destino_rotulo`, `nueva_pestana`, `activa`, `orden`, `created_at`, `updated_at`) VALUES
(1, 'Aquí tu voz cuenta', 'Imagen de ejemplo. Sustitúyela por una foto de La Casa del Pueblo en el panel → Carrusel.\n\nEl botón de abajo lleva a una sección de esta misma página.', 'carrusel/muestra-1.svg', NULL, 'seccion', 'atencion-ciudadana', '¿Cómo podemos orientarte?', 0, 1, 1, '2026-11-23 15:40:55', '2026-11-23 15:40:55'),
(2, 'Encuentros en nuestras comunidades', 'Imagen de ejemplo. El botón de abajo lleva a una noticia o actividad.', 'carrusel/muestra-2.svg', NULL, 'noticia', '1', NULL, 0, 1, 2, '2026-11-23 15:40:55', '2026-11-23 15:40:55'),
(3, 'Paso de Ovejas se construye entre todas y todos', 'Imagen de ejemplo, sin botón.', 'carrusel/muestra-3.svg', NULL, 'ninguno', NULL, NULL, 0, 1, 3, '2026-11-23 15:40:55', '2026-11-23 15:40:55');

-- media
DROP TABLE IF EXISTS `media`;
CREATE TABLE `media` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `disk` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `conversions_disk` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` bigint unsigned NOT NULL,
  `manipulations` json NOT NULL,
  `custom_properties` json NOT NULL,
  `generated_conversions` json NOT NULL,
  `responsive_images` json NOT NULL,
  `order_column` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `media_uuid_unique` (`uuid`),
  KEY `media_model_type_model_id_index` (`model_type`,`model_id`),
  KEY `media_order_column_index` (`order_column`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. Cambios escritos a mano para tablas del servidor
--    (database/servidor/cambios-tablas-servidor.sql)
-- ---------------------------------------------------------------------------

-- ===========================================================================
-- Cambios escritos a mano para las TABLAS DEL SERVIDOR
-- ===========================================================================
-- `php artisan sitio:servidor` pega este archivo al final de
-- database/servidor/casadelpueblo.sql.
--
-- Las tablas del servidor (users, solicitudes, sessions, cache, jobs…) solo
-- se CREAN si faltan: nunca se borran, porque tienen datos que nacen allá
-- (las cuentas, las solicitudes del formulario). Por eso, si una migración
-- les añade una columna, el ALTER TABLE tiene que escribirse AQUÍ, y de
-- forma que se pueda importar dos veces: preguntando antes a
-- information_schema si la columna ya existe. Ejemplo:
--
--   SET @falta := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
--                  WHERE TABLE_SCHEMA = DATABASE()
--                    AND TABLE_NAME = 'solicitudes' AND COLUMN_NAME = 'canal');
--   SET @sql := IF(@falta, 'ALTER TABLE `solicitudes` ADD `canal` VARCHAR(40) NULL', 'SELECT 1');
--   PREPARE p FROM @sql; EXECUTE p; DEALLOCATE PREPARE p;
--
-- Hoy no hay ninguno: las tablas nacen ya completas (2026-11-23).
-- ===========================================================================

SET FOREIGN_KEY_CHECKS = 1;
SET UNIQUE_CHECKS = 1;
