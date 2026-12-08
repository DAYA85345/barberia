<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Reglas de reservas dentro de MySQL (triggers + procedimiento). Se aplican SIEMPRE,
 * aunque alguien salte la aplicación. La aplicación valida lo mismo antes, para dar mensajes claros.
 * Reglas: horas cada 15 min, dentro del horario del barbero, 60 min a 30 días de anticipación,
 * sin cruces (barbero ni cliente), máximo 3 citas activas por cliente, estados válidos.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_citas_no_cruce_insert
BEFORE INSERT ON citas
FOR EACH ROW
BEGIN
    IF NEW.estado <> 'cancelada' AND EXISTS (
        SELECT 1 FROM citas c
        WHERE c.barbero_id  = NEW.barbero_id
          AND c.fecha       = NEW.fecha
          AND c.estado     <> 'cancelada'
          AND c.hora_inicio < NEW.hora_fin
          AND c.hora_fin    > NEW.hora_inicio
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El barbero ya tiene una cita en ese horario';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_citas_no_cruce_update
BEFORE UPDATE ON citas
FOR EACH ROW
BEGIN
    IF NEW.estado <> 'cancelada' AND EXISTS (
        SELECT 1 FROM citas c
        WHERE c.id         <> NEW.id
          AND c.barbero_id  = NEW.barbero_id
          AND c.fecha       = NEW.fecha
          AND c.estado     <> 'cancelada'
          AND c.hora_inicio < NEW.hora_fin
          AND c.hora_fin    > NEW.hora_inicio
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El barbero ya tiene una cita en ese horario';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_validar_cita(
    IN p_id          INT UNSIGNED,      -- 0 si es una cita nueva
    IN p_cliente     INT UNSIGNED,
    IN p_barbero     INT UNSIGNED,
    IN p_servicio    INT UNSIGNED,
    IN p_fecha       DATE,
    IN p_inicio      TIME,
    IN p_fin         TIME,
    IN p_precio      DECIMAL(8,2),
    IN p_nueva       TINYINT
)
BEGIN
    DECLARE v_dur     SMALLINT UNSIGNED;
    DECLARE v_precio  DECIMAL(8,2);
    DECLARE v_s_act   TINYINT;
    DECLARE v_b_act   TINYINT;
    DECLARE v_inicio_dt DATETIME;

    SET v_inicio_dt = TIMESTAMP(p_fecha, p_inicio);

    -- 1) Fecha y hora dentro de lo permitido
    IF v_inicio_dt < DATE_ADD(NOW(), INTERVAL 60 MINUTE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Debes reservar con al menos 60 minutos de anticipación';
    END IF;
    IF p_fecha > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se puede reservar con un máximo de 30 días de anticipación';
    END IF;
    IF MINUTE(p_inicio) % 15 <> 0 OR SECOND(p_inicio) <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La hora debe ser en punto, y cuarto, y media o menos cuarto';
    END IF;

    -- 2) Barbero y servicio activos; duración y precio correctos
    SELECT activo INTO v_b_act FROM barberos WHERE id = p_barbero;
    IF v_b_act IS NULL OR v_b_act <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El barbero no está disponible';
    END IF;

    SELECT duracion_min, precio, activo INTO v_dur, v_precio, v_s_act FROM servicios WHERE id = p_servicio;
    IF v_s_act IS NULL OR v_s_act <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El servicio no está disponible';
    END IF;
    IF p_fin <> SEC_TO_TIME(TIME_TO_SEC(p_inicio) + v_dur * 60) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La hora de fin no coincide con la duración del servicio';
    END IF;
    IF p_nueva = 1 AND p_precio <> v_precio THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El precio no coincide con el del servicio';
    END IF;

    -- 3) La cita debe caber completa dentro del horario del barbero ese día
    --    (WEEKDAY: lunes = 0, por eso se suma 1 para tener lunes = 1 … domingo = 7)
    IF NOT EXISTS (
        SELECT 1 FROM horarios_barbero h
         WHERE h.barbero_id  = p_barbero
           AND h.dia_semana  = WEEKDAY(p_fecha) + 1
           AND h.hora_inicio <= p_inicio
           AND h.hora_fin    >= p_fin
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El barbero no atiende en ese día u hora';
    END IF;

    -- 4) El cliente no puede estar en dos citas a la vez
    IF EXISTS (
        SELECT 1 FROM citas c
         WHERE c.cliente_id  = p_cliente
           AND c.id         <> p_id
           AND c.fecha       = p_fecha
           AND c.estado     IN ('pendiente','confirmada')
           AND c.hora_inicio < p_fin
           AND c.hora_fin    > p_inicio
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El cliente ya tiene otra cita que se cruza con ese horario';
    END IF;

    -- 5) Máximo de citas activas por venir por cliente (solo al crear)
    IF p_nueva = 1 AND (
        SELECT COUNT(*) FROM citas c
         WHERE c.cliente_id = p_cliente
           AND c.estado IN ('pendiente','confirmada')
           AND TIMESTAMP(c.fecha, c.hora_inicio) >= NOW()
    ) >= 3 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El cliente ya tiene 3 citas pendientes; espera a que se atienda alguna';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_citas_reglas_insert
BEFORE INSERT ON citas
FOR EACH ROW
FOLLOWS trg_citas_no_cruce_insert
BEGIN
    IF NEW.estado NOT IN ('pendiente','confirmada') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una cita nueva solo puede ser pendiente o confirmada';
    END IF;
    CALL sp_validar_cita(0, NEW.cliente_id, NEW.barbero_id, NEW.servicio_id,
                         NEW.fecha, NEW.hora_inicio, NEW.hora_fin, NEW.precio_cobrado, 1);
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_citas_reglas_update
BEFORE UPDATE ON citas
FOR EACH ROW
FOLLOWS trg_citas_no_cruce_update
BEGIN
    DECLARE v_cambio_dato TINYINT;
    SET v_cambio_dato = NOT (NEW.cliente_id  <=> OLD.cliente_id
                         AND NEW.barbero_id  <=> OLD.barbero_id
                         AND NEW.servicio_id <=> OLD.servicio_id
                         AND NEW.fecha       <=> OLD.fecha
                         AND NEW.hora_inicio <=> OLD.hora_inicio
                         AND NEW.hora_fin    <=> OLD.hora_fin
                         AND NEW.precio_cobrado <=> OLD.precio_cobrado);

    -- Una cita atendida o cancelada ya no se puede modificar
    IF OLD.estado IN ('atendida','cancelada') AND (NEW.estado <> OLD.estado OR v_cambio_dato = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una cita atendida o cancelada ya no se puede modificar';
    END IF;

    -- Transiciones válidas: pendiente → confirmada/atendida/cancelada ; confirmada → atendida/cancelada
    IF NEW.estado <> OLD.estado AND OLD.estado = 'confirmada' AND NEW.estado = 'pendiente' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una cita confirmada no puede volver a pendiente';
    END IF;

    -- Solo se atiende cuando la hora ya llegó
    IF NEW.estado = 'atendida' AND OLD.estado <> 'atendida'
       AND TIMESTAMP(NEW.fecha, NEW.hora_inicio) > NOW() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No puedes marcar como atendida una cita que aún no empieza';
    END IF;

    -- Reprogramar (cambiar fecha/hora/barbero/servicio) vuelve a validar todo
    IF NEW.estado IN ('pendiente','confirmada') AND v_cambio_dato = 1 THEN
        CALL sp_validar_cita(OLD.id, NEW.cliente_id, NEW.barbero_id, NEW.servicio_id,
                             NEW.fecha, NEW.hora_inicio, NEW.hora_fin, NEW.precio_cobrado, 0);
    END IF;
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_citas_reglas_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_citas_reglas_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_citas_no_cruce_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_citas_no_cruce_insert');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_validar_cita');
    }
};
