# Pruebas del sistema (marca ✔ o ✘ y toma captura de cada una)

Antes: `docker compose up -d` y `php artisan serve`. Datos: admin@barberia.local / Admin12345! · barbero@barberia.local / Barbero12345!

## A. Cliente (sin iniciar sesión)
| # | Prueba | Resultado esperado |
|---|--------|--------------------|
| A1 | Reservar con datos válidos | Muestra código de cita |
| A2 | Reservar la misma hora con el mismo barbero | Rechazada: "horario ya ocupado" |
| A3 | Reservar con una hora ya pasada o dentro de la próxima hora | Rechazada |
| A4 | Reservar a más de 30 días | Rechazada |
| A5 | Nombre con números o símbolos (`<script>`) | Rechazada por validación |
| A6 | Teléfono con letras | Rechazado |
| A7 | Hacer 4 reservas activas con el mismo teléfono | La 4.ª es rechazada (máx. 3) |
| A8 | Consultar cita con código + teléfono correctos | Muestra su cita |
| A9 | Consultar con teléfono equivocado | "No se encontró" (no revela si el código existe) |
| A10 | Cancelar con menos de 2 h de anticipación | Rechazada |
| A11 | Escribir en la barra `/admin`, `/agenda`, `/admin/servicios` | Redirige a login |

## B. Barbero (solo consulta)
| # | Prueba | Resultado esperado |
|---|--------|--------------------|
| B1 | Iniciar sesión | Ve solo "Mi agenda" |
| B2 | Ver agenda de hoy | Solo sus citas, sin botones de acción |
| B3 | Escribir `/admin/servicios` | Error 403 |
| B4 | Escribir `/admin/reportes` | Error 403 |
| B5 | Intentar cambiar estado (POST a `/agenda/1/estado`) | Error 403 |

## C. Administrador
| # | Prueba | Resultado esperado |
|---|--------|--------------------|
| C1 | Iniciar sesión | Ve el panel con menú lateral |
| C2 | Crear / editar / desactivar un servicio | Funciona; precio negativo es rechazado |
| C3 | Crear un barbero y asignarle horario | Funciona; horarios que se cruzan son rechazados |
| C4 | Confirmar y marcar atendida una cita | Funciona; "atendida" antes de la hora es rechazada |
| C5 | Ver reportes por fecha | Ingresos solo de citas atendidas |

## D. Seguridad
| # | Prueba | Resultado esperado |
|---|--------|--------------------|
| D1 | 5 contraseñas incorrectas seguidas | Cuenta bloqueada 15 min |
| D2 | Enviar un formulario quitando el token (F12 → borrar `_token`) | Error 419 |
| D3 | Escribir `' OR 1=1 --` en el campo de nombre o correo | Rechazado / sin efecto |
| D4 | Cerrar sesión y presionar "Atrás" | No muestra datos del panel |
| D5 | Ejecutar `database/pruebas_reservas.sql` en MySQL | La base rechaza cruces aunque se salte el sistema |
