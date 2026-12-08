<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tablas del sistema. Las restricciones (PK, FK, UNIQUE, CHECK, ENUM) protegen los datos
 * aunque la aplicación tenga un error.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE barberos (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     BIGINT UNSIGNED NULL,
    nombre      VARCHAR(80)  NOT NULL,
    telefono    VARCHAR(15)  NULL,
    activo      TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_barberos_user (user_id),
    CONSTRAINT fk_barberos_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT ck_barberos_nombre   CHECK (CHAR_LENGTH(TRIM(nombre)) >= 2),
    CONSTRAINT ck_barberos_telefono CHECK (telefono IS NULL OR telefono REGEXP '^[0-9+ ]{7,15}$'),
    CONSTRAINT ck_barberos_activo   CHECK (activo IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE TABLE servicios (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(80)  NOT NULL,
    precio       DECIMAL(8,2) NOT NULL,
    duracion_min SMALLINT UNSIGNED NOT NULL,
    activo       TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_servicios_nombre (nombre),
    CONSTRAINT ck_servicios_nombre   CHECK (CHAR_LENGTH(TRIM(nombre)) >= 2),
    CONSTRAINT ck_servicios_precio   CHECK (precio >= 0 AND precio <= 9999),
    CONSTRAINT ck_servicios_duracion CHECK (duracion_min BETWEEN 5 AND 480 AND duracion_min % 5 = 0),
    CONSTRAINT ck_servicios_activo   CHECK (activo IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE TABLE horarios_barbero (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    barbero_id  INT UNSIGNED NOT NULL,
    dia_semana  TINYINT UNSIGNED NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin    TIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_horario (barbero_id, dia_semana, hora_inicio),
    CONSTRAINT fk_horarios_barbero FOREIGN KEY (barbero_id) REFERENCES barberos (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT ck_horarios_dia  CHECK (dia_semana BETWEEN 1 AND 7),
    CONSTRAINT ck_horarios_hora CHECK (hora_fin > hora_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE TABLE clientes (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre    VARCHAR(80)  NOT NULL,
    telefono  VARCHAR(15)  NOT NULL,
    email     VARCHAR(120) NULL,
    creado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_clientes_telefono (telefono),
    CONSTRAINT ck_clientes_nombre   CHECK (CHAR_LENGTH(TRIM(nombre)) >= 2),
    CONSTRAINT ck_clientes_telefono CHECK (telefono REGEXP '^[+]?[0-9]{7,14}$'),
    CONSTRAINT ck_clientes_email    CHECK (email IS NULL OR email LIKE '_%@_%._%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE TABLE citas (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo        CHAR(8)      NOT NULL,
    cliente_id    INT UNSIGNED NOT NULL,
    barbero_id    INT UNSIGNED NOT NULL,
    servicio_id   INT UNSIGNED NOT NULL,
    fecha         DATE NOT NULL,
    hora_inicio   TIME NOT NULL,
    hora_fin      TIME NOT NULL,
    precio_cobrado DECIMAL(8,2) NOT NULL,
    estado        ENUM('pendiente','confirmada','atendida','cancelada') NOT NULL DEFAULT 'pendiente',
    creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    inicio_activo TIME GENERATED ALWAYS AS (IF(estado = 'cancelada', NULL, hora_inicio)) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_citas_codigo (codigo),
    UNIQUE KEY uq_citas_barbero_inicio (barbero_id, fecha, inicio_activo),
    KEY ix_citas_fecha (fecha, barbero_id),
    KEY ix_citas_cliente (cliente_id),
    KEY ix_citas_servicio (servicio_id),
    CONSTRAINT fk_citas_cliente  FOREIGN KEY (cliente_id)  REFERENCES clientes  (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_citas_barbero  FOREIGN KEY (barbero_id)  REFERENCES barberos  (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_citas_servicio FOREIGN KEY (servicio_id) REFERENCES servicios (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_citas_horas  CHECK (hora_fin > hora_inicio),
    CONSTRAINT ck_citas_precio CHECK (precio_cobrado >= 0),
    CONSTRAINT ck_citas_codigo CHECK (codigo REGEXP '^[A-Z0-9]{8}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['citas', 'clientes', 'horarios_barbero', 'servicios', 'barberos'] as $t) {
            DB::unprepared("DROP TABLE IF EXISTS $t");
        }
        DB::unprepared('SET FOREIGN_KEY_CHECKS = 1');
    }
};
