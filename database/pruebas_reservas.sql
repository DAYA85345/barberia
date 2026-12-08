-- =====================================================================
-- Pruebas de las reglas de reservas. Ejecutar con --force para que siga
-- aunque haya errores (los errores son lo ESPERADO en las pruebas «MAL»):
--   docker exec -i barberia_db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" --force -t "$MYSQL_DATABASE"' < database/pruebas_reservas.sql
-- Al final borra todo lo que creó (barbero y cliente de prueba).
-- Esperado: las pruebas «OK» se insertan; las «MAL» muestran ERROR 1644 con el motivo.
-- =====================================================================
SET @lunes = DATE_ADD(CURDATE(), INTERVAL 7 - WEEKDAY(CURDATE()) DAY);   -- próximo lunes (dentro de 30 días)
SET @srv   = (SELECT id FROM servicios WHERE nombre = 'Corte clásico');   -- 30 min, S/ 20

INSERT INTO barberos (nombre) VALUES ('ZZ Prueba');
SET @b = LAST_INSERT_ID();
INSERT INTO horarios_barbero (barbero_id, dia_semana, hora_inicio, hora_fin) VALUES (@b, 1, '09:00', '13:00');
INSERT INTO clientes (nombre, telefono) VALUES ('Cliente Prueba', '900000001'), ('Cliente Dos', '900000002');
SET @c1 = (SELECT id FROM clientes WHERE telefono = '900000001');
SET @c2 = (SELECT id FROM clientes WHERE telefono = '900000002');

SELECT 'OK  09:00-09:30 lunes' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST01', @c1, @b, @srv, @lunes, '09:00', '09:30', 20.00);

SELECT 'MAL cruce con otro cliente (09:15) -> ya tiene una cita en ese horario' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST02', @c2, @b, @srv, @lunes, '09:15', '09:45', 20.00);

SELECT 'MAL mismo cliente a la misma hora con otro barbero' AS prueba;
INSERT INTO barberos (nombre) VALUES ('ZZ Prueba 2');
SET @b2 = LAST_INSERT_ID();
INSERT INTO horarios_barbero (barbero_id, dia_semana, hora_inicio, hora_fin) VALUES (@b2, 1, '09:00', '13:00');
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST03', @c1, @b2, @srv, @lunes, '09:00', '09:30', 20.00);

SELECT 'MAL hora fuera del horario (13:00-13:30)' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST04', @c2, @b, @srv, @lunes, '13:00', '13:30', 20.00);

SELECT 'MAL cita que se pasa del cierre (12:45-13:15)' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST05', @c2, @b, @srv, @lunes, '12:45', '13:15', 20.00);

SELECT 'MAL día sin horario (martes)' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST06', @c2, @b, @srv, DATE_ADD(@lunes, INTERVAL 1 DAY), '10:00', '10:30', 20.00);

SELECT 'MAL hora no alineada (10:10)' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST07', @c2, @b, @srv, @lunes, '10:10', '10:40', 20.00);

SELECT 'MAL fin que no coincide con la duración (10:00-11:00)' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST08', @c2, @b, @srv, @lunes, '10:00', '11:00', 20.00);

SELECT 'MAL precio distinto al del servicio' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST09', @c2, @b, @srv, @lunes, '10:00', '10:30', 1.00);

SELECT 'MAL fecha pasada' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST10', @c2, @b, @srv, DATE_SUB(@lunes, INTERVAL 14 DAY), '10:00', '10:30', 20.00);

SELECT 'MAL más de 30 días' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST11', @c2, @b, @srv, DATE_ADD(@lunes, INTERVAL 35 DAY), '10:00', '10:30', 20.00);

SELECT 'MAL estado inicial atendida' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado, estado)
VALUES ('ZZTEST12', @c2, @b, @srv, @lunes, '10:00', '10:30', 20.00, 'atendida');

SELECT 'MAL marcar atendida una cita futura' AS prueba;
UPDATE citas SET estado = 'atendida' WHERE codigo = 'ZZTEST01';

SELECT 'OK  cancelar y volver a usar el horario 09:00' AS prueba;
UPDATE citas SET estado = 'cancelada' WHERE codigo = 'ZZTEST01';
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST13', @c2, @b, @srv, @lunes, '09:00', '09:30', 20.00);

SELECT 'MAL reactivar una cita cancelada' AS prueba;
UPDATE citas SET estado = 'pendiente' WHERE codigo = 'ZZTEST01';

SELECT 'MAL cuarta cita pendiente del mismo cliente (máx. 3)' AS prueba;
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado) VALUES
 ('ZZTEST14', @c2, @b, @srv, @lunes, '10:00', '10:30', 20.00),
 ('ZZTEST15', @c2, @b, @srv, @lunes, '11:00', '11:30', 20.00);
INSERT INTO citas (codigo, cliente_id, barbero_id, servicio_id, fecha, hora_inicio, hora_fin, precio_cobrado)
VALUES ('ZZTEST16', @c2, @b, @srv, @lunes, '12:00', '12:30', 20.00);

-- Limpieza
DELETE FROM citas WHERE codigo LIKE 'ZZTEST%';
DELETE FROM clientes WHERE telefono IN ('900000001','900000002');
DELETE FROM barberos WHERE nombre LIKE 'ZZ Prueba%';
