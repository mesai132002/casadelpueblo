-- ===========================================================================
-- La Casa del Pueblo — base de datos para el servidor (PostgreSQL)
-- ===========================================================================
-- Generado: 2026-12-01 12:16 con «php artisan sitio:servidor». NO SE EDITA A
-- MANO: se vuelve a generar en la máquina de desarrollo.
--
-- CÓMO SE USA (con la base ya creada, vacía o en uso):
--   psql -h SERVIDOR -U USUARIO -d BASE -v ON_ERROR_STOP=1 -f database/servidor/casadelpueblo.sql
--
-- SIRVE IGUAL CON LA BASE VACÍA (recién creada) QUE CON LA BASE EN USO:
--   · Tablas de contenido (textos, noticias, carrusel, las IMÁGENES de la
--     tabla `archivos`) y `migrations`: las BORRA y las vuelve a crear con
--     las filas de la máquina de desarrollo.
--   · `users`, `solicitudes`, sesiones y colas: solo las CREA SI FALTAN.
--     Nunca borra cuentas ni las solicitudes que llegaron por el formulario.
--   · Vacía la caché, para que el sitio enseñe el contenido nuevo al momento.
--
-- Todo va en UNA transacción: si algo falla, la base queda como estaba.
-- Se puede importar las veces que haga falta: el resultado es el mismo.
-- ===========================================================================

BEGIN;
SET client_encoding = 'UTF8';
SET client_min_messages = warning;

-- ---------------------------------------------------------------------------
-- 1. Tablas del servidor: se crean si faltan y su contenido no se toca
-- ---------------------------------------------------------------------------

DO $$
BEGIN
  IF to_regclass('"users"') IS NULL THEN
    create table "users" ("id" bigserial not null primary key, "name" varchar(255) not null, "email" varchar(255) not null, "rol" varchar(255) not null default 'admin', "email_verified_at" timestamp(0) without time zone null, "password" varchar(255) not null, "remember_token" varchar(100) null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
    alter table "users" add constraint "users_email_unique" unique ("email");
  END IF;
END $$;

DO $$
BEGIN
  IF to_regclass('"password_reset_tokens"') IS NULL THEN
    create table "password_reset_tokens" ("email" varchar(255) not null, "token" varchar(255) not null, "created_at" timestamp(0) without time zone null);
    alter table "password_reset_tokens" add primary key ("email");
  END IF;
END $$;

DO $$
BEGIN
  IF to_regclass('"sessions"') IS NULL THEN
    create table "sessions" ("id" varchar(255) not null, "user_id" bigint null, "ip_address" varchar(45) null, "user_agent" text null, "payload" text not null, "last_activity" integer not null);
    alter table "sessions" add primary key ("id");
    create index "sessions_user_id_index" on "sessions" ("user_id");
    create index "sessions_last_activity_index" on "sessions" ("last_activity");
  END IF;
END $$;

DO $$
BEGIN
  IF to_regclass('"cache"') IS NULL THEN
    create table "cache" ("key" varchar(255) not null, "value" text not null, "expiration" bigint not null);
    alter table "cache" add primary key ("key");
    create index "cache_expiration_index" on "cache" ("expiration");
  END IF;
END $$;

DO $$
BEGIN
  IF to_regclass('"cache_locks"') IS NULL THEN
    create table "cache_locks" ("key" varchar(255) not null, "owner" varchar(255) not null, "expiration" bigint not null);
    alter table "cache_locks" add primary key ("key");
    create index "cache_locks_expiration_index" on "cache_locks" ("expiration");
  END IF;
END $$;

DO $$
BEGIN
  IF to_regclass('"jobs"') IS NULL THEN
    create table "jobs" ("id" bigserial not null primary key, "queue" varchar(255) not null, "payload" text not null, "attempts" smallint not null, "reserved_at" integer null, "available_at" integer not null, "created_at" integer not null);
    create index "jobs_queue_index" on "jobs" ("queue");
  END IF;
END $$;

DO $$
BEGIN
  IF to_regclass('"job_batches"') IS NULL THEN
    create table "job_batches" ("id" varchar(255) not null, "name" varchar(255) not null, "total_jobs" integer not null, "pending_jobs" integer not null, "failed_jobs" integer not null, "failed_job_ids" text not null, "options" text null, "cancelled_at" integer null, "created_at" integer not null, "finished_at" integer null);
    alter table "job_batches" add primary key ("id");
  END IF;
END $$;

DO $$
BEGIN
  IF to_regclass('"failed_jobs"') IS NULL THEN
    create table "failed_jobs" ("id" bigserial not null primary key, "uuid" varchar(255) not null, "connection" varchar(255) not null, "queue" varchar(255) not null, "payload" text not null, "exception" text not null, "failed_at" timestamp(0) without time zone not null default CURRENT_TIMESTAMP);
    create index "failed_jobs_connection_queue_failed_at_index" on "failed_jobs" ("connection", "queue", "failed_at");
    alter table "failed_jobs" add constraint "failed_jobs_uuid_unique" unique ("uuid");
  END IF;
END $$;

DO $$
BEGIN
  IF to_regclass('"solicitudes"') IS NULL THEN
    create table "solicitudes" ("id" bigserial not null primary key, "nombre" varchar(160) not null, "localidad" varchar(160) not null, "telefono" varchar(40) not null, "tema" varchar(80) not null, "descripcion" text not null, "atendida_en" timestamp(0) without time zone null, "notas" text null, "consentimiento_en" timestamp(0) without time zone null, "aviso_version" varchar(20) null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
    create index "solicitudes_created_at_index" on "solicitudes" ("created_at");
    create index "solicitudes_atendida_en_index" on "solicitudes" ("atendida_en");
  END IF;
END $$;

DELETE FROM "cache";
DELETE FROM "cache_locks";

-- ---------------------------------------------------------------------------
-- 2. Tablas de contenido: se sustituyen enteras
-- ---------------------------------------------------------------------------

DROP TABLE IF EXISTS "archivos" CASCADE;
DROP TABLE IF EXISTS "media" CASCADE;
DROP TABLE IF EXISTS "diapositivas" CASCADE;
DROP TABLE IF EXISTS "publicaciones" CASCADE;
DROP TABLE IF EXISTS "tipos_publicacion" CASCADE;
DROP TABLE IF EXISTS "contenidos_sitio" CASCADE;
DROP TABLE IF EXISTS "versiones_contenido" CASCADE;
DROP TABLE IF EXISTS "sitios" CASCADE;
DROP TABLE IF EXISTS "migrations" CASCADE;

create table "migrations" ("id" serial not null primary key, "migration" varchar(255) not null, "batch" integer not null);

-- sitios
create table "sitios" ("id" bigserial not null primary key, "nombre" varchar(255) not null, "slug" varchar(255) not null, "clave" varchar(255) not null, "dominio" varchar(255) null, "activo" boolean not null default '1', "ajustes" json null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
alter table "sitios" add constraint "sitios_slug_unique" unique ("slug");
alter table "sitios" add constraint "sitios_clave_unique" unique ("clave");
alter table "sitios" add constraint "sitios_dominio_unique" unique ("dominio");

-- versiones_contenido
create table "versiones_contenido" ("id" bigserial not null primary key, "sitio_id" bigint not null, "etiqueta" varchar(255) null, "estado" varchar(255) not null default 'draft', "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
create index "versiones_contenido_sitio_id_estado_index" on "versiones_contenido" ("sitio_id", "estado");

-- contenidos_sitio
create table "contenidos_sitio" ("id" bigserial not null primary key, "sitio_id" bigint not null, "version_id" bigint not null, "locale" varchar(5) not null default 'es', "clave" varchar(255) not null, "valor" text null, "ruta_medio" text null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
alter table "contenidos_sitio" add constraint "contenidos_sitio_version_id_locale_clave_unique" unique ("version_id", "locale", "clave");
create index "contenidos_sitio_clave_index" on "contenidos_sitio" ("clave");

-- tipos_publicacion
create table "tipos_publicacion" ("id" bigserial not null primary key, "clave" varchar(255) not null, "nombre" varchar(255) not null, "orden" integer not null default '0', "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
alter table "tipos_publicacion" add constraint "tipos_publicacion_clave_unique" unique ("clave");

-- publicaciones
create table "publicaciones" ("id" bigserial not null primary key, "titulo" varchar(255) not null, "slug" varchar(255) not null, "slugs_anteriores" json null, "atajo" varchar(80) null, "titulo_seo" varchar(120) null, "resumen" text not null, "cuerpo" text null, "tipo" varchar(255) not null default 'noticia', "fecha_actividad" timestamp(0) without time zone null, "lugar" varchar(160) null, "estado" varchar(255) not null default 'borrador', "publicada_en" timestamp(0) without time zone null, "creado_por" bigint null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
create index "publicaciones_estado_index" on "publicaciones" ("estado");
create index "publicaciones_tipo_index" on "publicaciones" ("tipo");
create index "publicaciones_publicada_en_index" on "publicaciones" ("publicada_en");
alter table "publicaciones" add constraint "publicaciones_slug_unique" unique ("slug");
alter table "publicaciones" add constraint "publicaciones_atajo_unique" unique ("atajo");

-- media
create table "media" ("id" bigserial not null primary key, "model_type" varchar(255) not null, "model_id" bigint not null, "uuid" uuid null, "collection_name" varchar(255) not null, "name" varchar(255) not null, "file_name" varchar(255) not null, "mime_type" varchar(255) null, "disk" varchar(255) not null, "conversions_disk" varchar(255) null, "size" bigint not null, "manipulations" json not null, "custom_properties" json not null, "generated_conversions" json not null, "responsive_images" json not null, "order_column" integer null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
create index "media_model_type_model_id_index" on "media" ("model_type", "model_id");
alter table "media" add constraint "media_uuid_unique" unique ("uuid");
create index "media_order_column_index" on "media" ("order_column");

-- diapositivas
create table "diapositivas" ("id" bigserial not null primary key, "titulo" varchar(160) not null, "descripcion" text null, "imagen" varchar(255) not null, "texto_alternativo" varchar(200) null, "destino_tipo" varchar(20) not null default 'ninguno', "destino_valor" varchar(500) null, "destino_rotulo" varchar(80) null, "nueva_pestana" boolean not null default '0', "activa" boolean not null default '1', "orden" integer not null default '0', "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
create index "diapositivas_activa_orden_index" on "diapositivas" ("activa", "orden");

-- archivos
create table "archivos" ("id" bigserial not null primary key, "ruta" varchar(500) not null, "tipo" varchar(150) not null default 'application/octet-stream', "peso" bigint not null default '0', "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null, "contenido" text not null);
alter table "archivos" add constraint "archivos_ruta_unique" unique ("ruta");

-- Las filas

-- migrations
INSERT INTO "migrations" ("id", "migration", "batch") VALUES
(1, E'0001_01_01_000000_create_users_table', 1),
(2, E'0001_01_01_000001_create_cache_table', 1),
(3, E'0001_01_01_000002_create_jobs_table', 1),
(4, E'2026_11_23_000100_create_tablas_del_contenido', 1),
(5, E'2026_11_23_000200_create_publicaciones_y_medios', 1),
(6, E'2026_11_23_000300_create_diapositivas_y_solicitudes', 1),
(7, E'2026_11_30_000100_create_archivos_table', 1);
SELECT setval(pg_get_serial_sequence('"migrations"', 'id'), COALESCE((SELECT MAX(id) FROM "migrations"), 1), (SELECT MAX(id) FROM "migrations") IS NOT NULL);

-- sitios
INSERT INTO "sitios" ("id", "nombre", "slug", "clave", "dominio", "activo", "ajustes", "created_at", "updated_at") VALUES
(1, E'La Casa del Pueblo', E'casadelpueblo', E'casadelpueblo', NULL, TRUE, NULL, E'2026-11-23 15:40:54', E'2026-11-23 15:40:54');
SELECT setval(pg_get_serial_sequence('"sitios"', 'id'), COALESCE((SELECT MAX(id) FROM "sitios"), 1), (SELECT MAX(id) FROM "sitios") IS NOT NULL);

-- versiones_contenido
INSERT INTO "versiones_contenido" ("id", "sitio_id", "etiqueta", "estado", "created_at", "updated_at") VALUES
(1, 1, NULL, E'draft', E'2026-11-23 15:40:54', E'2026-11-23 15:40:54');
SELECT setval(pg_get_serial_sequence('"versiones_contenido"', 'id'), COALESCE((SELECT MAX(id) FROM "versiones_contenido"), 1), (SELECT MAX(id) FROM "versiones_contenido") IS NOT NULL);

-- contenidos_sitio
SELECT setval(pg_get_serial_sequence('"contenidos_sitio"', 'id'), COALESCE((SELECT MAX(id) FROM "contenidos_sitio"), 1), (SELECT MAX(id) FROM "contenidos_sitio") IS NOT NULL);

-- tipos_publicacion
INSERT INTO "tipos_publicacion" ("id", "clave", "nombre", "orden", "created_at", "updated_at") VALUES
(1, E'noticia', E'Noticia', 1, E'2026-11-23 15:40:55', E'2026-11-23 15:40:55'),
(2, E'encuentro', E'Encuentro comunitario', 2, E'2026-11-23 15:40:55', E'2026-11-23 15:40:55'),
(3, E'jornada', E'Jornada informativa', 3, E'2026-11-23 15:40:55', E'2026-11-23 15:40:55'),
(4, E'reunion', E'Reunión vecinal', 4, E'2026-11-23 15:40:55', E'2026-11-23 15:40:55'),
(5, E'gestion', E'Seguimiento de gestiones', 5, E'2026-11-23 15:40:55', E'2026-11-23 15:40:55');
SELECT setval(pg_get_serial_sequence('"tipos_publicacion"', 'id'), COALESCE((SELECT MAX(id) FROM "tipos_publicacion"), 1), (SELECT MAX(id) FROM "tipos_publicacion") IS NOT NULL);

-- publicaciones
INSERT INTO "publicaciones" ("id", "titulo", "slug", "slugs_anteriores", "atajo", "titulo_seo", "resumen", "cuerpo", "tipo", "fecha_actividad", "lugar", "estado", "publicada_en", "creado_por", "created_at", "updated_at") VALUES
(1, E'Próximo encuentro comunitario', E'proximo-encuentro-comunitario', NULL, NULL, NULL, E'Muy pronto anunciaremos la fecha, la localidad y el tema del próximo encuentro con las familias.', E'<p>Los encuentros comunitarios son un espacio para escuchar a las familias de cada localidad, conocer sus propuestas y dar seguimiento a lo que nos plantean.</p><p>Aquí publicaremos la fecha, el lugar y el tema del próximo encuentro.</p>', E'encuentro', NULL, NULL, E'publicada', E'2026-11-23 15:30:55', NULL, E'2026-11-23 15:40:55', E'2026-11-23 15:40:55'),
(2, E'Jornada informativa', E'jornada-informativa', NULL, NULL, NULL, E'Información y orientación sobre programas y servicios: requisitos oficiales y la instancia que corresponde.', E'<p>En las jornadas informativas compartimos los requisitos oficiales de programas y servicios, y orientamos sobre la instancia que tiene las facultades para atender cada caso.</p>', E'jornada', NULL, NULL, E'publicada', E'2026-11-23 15:31:55', NULL, E'2026-11-23 15:40:55', E'2026-11-23 15:40:55'),
(3, E'Seguimiento de gestiones', E'seguimiento-de-gestiones', NULL, NULL, NULL, E'Un resumen de las solicitudes recibidas y del seguimiento que les damos.', E'<p>Cada solicitud que llega a La Casa del Pueblo recibe seguimiento. En esta sección compartiremos un resumen de lo atendido.</p>', E'gestion', NULL, NULL, E'publicada', E'2026-11-23 15:32:55', NULL, E'2026-11-23 15:40:55', E'2026-11-23 15:40:55');
SELECT setval(pg_get_serial_sequence('"publicaciones"', 'id'), COALESCE((SELECT MAX(id) FROM "publicaciones"), 1), (SELECT MAX(id) FROM "publicaciones") IS NOT NULL);

-- diapositivas
INSERT INTO "diapositivas" ("id", "titulo", "descripcion", "imagen", "texto_alternativo", "destino_tipo", "destino_valor", "destino_rotulo", "nueva_pestana", "activa", "orden", "created_at", "updated_at") VALUES
(1, E'Aquí tu voz cuenta', E'Imagen de ejemplo. Sustitúyela por una foto de La Casa del Pueblo en el panel → Carrusel.\n\nEl botón de abajo lleva a una sección de esta misma página.', E'carrusel/muestra-1.svg', NULL, E'seccion', E'atencion-ciudadana', E'¿Cómo podemos orientarte?', FALSE, TRUE, 1, E'2026-11-23 15:40:55', E'2026-11-23 15:40:55'),
(2, E'Encuentros en nuestras comunidades', E'Imagen de ejemplo. El botón de abajo lleva a una noticia o actividad.', E'carrusel/muestra-2.svg', NULL, E'noticia', E'1', NULL, FALSE, TRUE, 2, E'2026-11-23 15:40:55', E'2026-11-23 15:40:55'),
(3, E'Paso de Ovejas se construye entre todas y todos', E'Imagen de ejemplo, sin botón.', E'carrusel/muestra-3.svg', NULL, E'ninguno', NULL, NULL, FALSE, TRUE, 3, E'2026-11-23 15:40:55', E'2026-11-23 15:40:55');
SELECT setval(pg_get_serial_sequence('"diapositivas"', 'id'), COALESCE((SELECT MAX(id) FROM "diapositivas"), 1), (SELECT MAX(id) FROM "diapositivas") IS NOT NULL);

-- media
SELECT setval(pg_get_serial_sequence('"media"', 'id'), COALESCE((SELECT MAX(id) FROM "media"), 1), (SELECT MAX(id) FROM "media") IS NOT NULL);

-- archivos
INSERT INTO "archivos" ("id", "ruta", "tipo", "peso", "created_at", "updated_at", "contenido") VALUES
(1, E'carrusel/muestra-1.svg', E'image/svg+xml', 613, E'2026-12-01 12:10:25', E'2026-12-01 12:10:25', E'PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxNjAwIDcwMCI+PGRlZnM+PGxpbmVhckdyYWRpZW50IGlkPSJnIiB4MT0iMCIgeTE9IjAiIHgyPSIxIiB5Mj0iMSI+PHN0b3Agb2Zmc2V0PSIwIiBzdG9wLWNvbG9yPSIjN0IxNDI4Ii8+PHN0b3Agb2Zmc2V0PSIxIiBzdG9wLWNvbG9yPSIjQTcxOTMwIi8+PC9saW5lYXJHcmFkaWVudD48L2RlZnM+PHJlY3Qgd2lkdGg9IjE2MDAiIGhlaWdodD0iNzAwIiBmaWxsPSJ1cmwoI2cpIi8+PGNpcmNsZSBjeD0iMTI5MCIgY3k9IjE5MCIgcj0iMTIwIiBmaWxsPSIjRDhCNTZEIiBvcGFjaXR5PSIuOSIvPjxwYXRoIGQ9Ik0wIDU2MCBRNDAwIDQ0MCA4MDAgNTQwIFQxNjAwIDUwMFY3MDBIMHoiIGZpbGw9IiM1YzBmMWUiIG9wYWNpdHk9Ii43Ii8+PHBhdGggZD0iTTY0MCA0NzAgODAwIDM0MGwxNjAgMTMwdjE3MEg2NDB6IiBmaWxsPSIjRDhCNTZEIiBvcGFjaXR5PSIuODUiLz48dGV4dCB4PSI2MCIgeT0iODAiIGZvbnQtZmFtaWx5PSJBcmlhbCxzYW5zLXNlcmlmIiBmb250LXNpemU9IjI4IiBmaWxsPSIjZjZlOWVjIiBvcGFjaXR5PSIuOCI+SW1hZ2VuIGRlIGVqZW1wbG88L3RleHQ+PC9zdmc+Cg=='),
(2, E'carrusel/muestra-2.svg', E'image/svg+xml', 684, E'2026-12-01 12:10:25', E'2026-12-01 12:10:25', E'PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxNjAwIDcwMCI+PHJlY3Qgd2lkdGg9IjE2MDAiIGhlaWdodD0iNzAwIiBmaWxsPSIjRjNGMUVGIi8+PGcgZmlsbD0iI0E3MTkzMCI+PGNpcmNsZSBjeD0iNDIwIiBjeT0iMzMwIiByPSI3MCIvPjxjaXJjbGUgY3g9IjY0MCIgY3k9IjMwMCIgcj0iODAiLz48Y2lyY2xlIGN4PSI4ODAiIGN5PSIzMjAiIHI9Ijc0Ii8+PGNpcmNsZSBjeD0iMTExMCIgY3k9IjMwMCIgcj0iODIiLz48L2c+PGcgZmlsbD0iIzdCMTQyOCI+PHJlY3QgeD0iMzMwIiB5PSI0MjAiIHdpZHRoPSIxODAiIGhlaWdodD0iMjAwIiByeD0iODAiLz48cmVjdCB4PSI1NDUiIHk9IjQwMCIgd2lkdGg9IjE5MCIgaGVpZ2h0PSIyMjAiIHJ4PSI4NSIvPjxyZWN0IHg9Ijc5MCIgeT0iNDEwIiB3aWR0aD0iMTgwIiBoZWlnaHQ9IjIxMCIgcng9IjgwIi8+PHJlY3QgeD0iMTAxNSIgeT0iNDAwIiB3aWR0aD0iMTkwIiBoZWlnaHQ9IjIyMCIgcng9Ijg1Ii8+PC9nPjxyZWN0IHk9IjYyMCIgd2lkdGg9IjE2MDAiIGhlaWdodD0iODAiIGZpbGw9IiNEOEI1NkQiLz48dGV4dCB4PSI2MCIgeT0iODAiIGZvbnQtZmFtaWx5PSJBcmlhbCxzYW5zLXNlcmlmIiBmb250LXNpemU9IjI4IiBmaWxsPSIjNWQ1ODUzIj5JbWFnZW4gZGUgZWplbXBsbzwvdGV4dD48L3N2Zz4K'),
(3, E'carrusel/muestra-3.svg', E'image/svg+xml', 559, E'2026-12-01 12:10:25', E'2026-12-01 12:10:25', E'PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxNjAwIDcwMCI+PHJlY3Qgd2lkdGg9IjE2MDAiIGhlaWdodD0iNzAwIiBmaWxsPSIjRDhCNTZEIi8+PHBhdGggZD0iTTAgNDMwIFEzMDAgMzMwIDYyMCA0MjAgVDEyNTAgMzgwIDE2MDAgNDIwVjcwMEgweiIgZmlsbD0iI0E3MTkzMCIvPjxwYXRoIGQ9Ik0wIDUyMCBRMzgwIDQ1MCA3NjAgNTIwIFQxNjAwIDUwMFY3MDBIMHoiIGZpbGw9IiM3QjE0MjgiLz48ZyBmaWxsPSIjZmZmIiBvcGFjaXR5PSIuOSI+PHBhdGggZD0iTTI2MCAzNjAgMzAwIDMzMGw0MCAzMHY1MGgtODB6Ii8+PHBhdGggZD0iTTExODAgMzMwIDEyMzAgMjkwbDUwIDQwdjcwaC0xMDB6Ii8+PC9nPjxjaXJjbGUgY3g9IjgwMCIgY3k9IjE3MCIgcj0iOTAiIGZpbGw9IiNmZmYiIG9wYWNpdHk9Ii41NSIvPjx0ZXh0IHg9IjYwIiB5PSI4MCIgZm9udC1mYW1pbHk9IkFyaWFsLHNhbnMtc2VyaWYiIGZvbnQtc2l6ZT0iMjgiIGZpbGw9IiMyYzIzMTIiIG9wYWNpdHk9Ii43NSI+SW1hZ2VuIGRlIGVqZW1wbG88L3RleHQ+PC9zdmc+Cg==');
SELECT setval(pg_get_serial_sequence('"archivos"', 'id'), COALESCE((SELECT MAX(id) FROM "archivos"), 1), (SELECT MAX(id) FROM "archivos") IS NOT NULL);

-- Las claves ajenas de las tablas de contenido
alter table "versiones_contenido" add constraint "versiones_contenido_sitio_id_foreign" foreign key ("sitio_id") references "sitios" ("id") on delete cascade;
alter table "contenidos_sitio" add constraint "contenidos_sitio_sitio_id_foreign" foreign key ("sitio_id") references "sitios" ("id") on delete cascade;
alter table "contenidos_sitio" add constraint "contenidos_sitio_version_id_foreign" foreign key ("version_id") references "versiones_contenido" ("id") on delete cascade;
alter table "publicaciones" add constraint "publicaciones_creado_por_foreign" foreign key ("creado_por") references "users" ("id") on delete set null NOT VALID;

-- ---------------------------------------------------------------------------
-- 3. Cambios escritos a mano para tablas del servidor
--    (database/servidor/cambios-tablas-servidor.sql)
-- ---------------------------------------------------------------------------

-- ===========================================================================
-- Cambios escritos a mano para las TABLAS DEL SERVIDOR (PostgreSQL)
-- ===========================================================================
-- `php artisan sitio:servidor` pega este archivo al final de
-- database/servidor/casadelpueblo.sql.
--
-- Las tablas del servidor (users, solicitudes, sessions, cache, jobs…) solo
-- se CREAN si faltan: nunca se borran, porque tienen datos que nacen allá
-- (las cuentas, las solicitudes del formulario). Por eso, si una migración
-- les añade una columna, el ALTER TABLE tiene que escribirse AQUÍ, y de
-- forma que se pueda importar dos veces. En PostgreSQL basta con
-- IF NOT EXISTS. Ejemplo:
--
--   ALTER TABLE "solicitudes" ADD COLUMN IF NOT EXISTS "canal" varchar(40) NULL;
--
-- Hoy no hay ninguno: las tablas nacen ya completas (2026-11-30, el paso a
-- PostgreSQL).
-- ===========================================================================

COMMIT;
