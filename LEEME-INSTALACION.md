# Sistema web de citas para barberías — Laravel 12 + Bootstrap 5 + MySQL (Docker)

Este paquete son **los archivos del sistema** (modelos, controladores, vistas, migraciones, reglas de reservas).
Se copian encima de un proyecto Laravel nuevo. Todo corre **en tu PC** (sin despliegue): Docker solo para MySQL.

## 1. Requisitos (una sola vez)
- PHP 8.2 o superior, con las extensiones: pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, fileinfo
- Composer (getcomposer.org)
- Docker Desktop (abierto y corriendo)
- Git

Prueba en la terminal: `php -v`, `composer -V`, `docker -v`.

## 2. Crear el proyecto y copiar los archivos
```bash
composer create-project laravel/laravel barberia
cd barberia
```
Descomprime este zip y **copia todo su contenido dentro de la carpeta `barberia`**, aceptando reemplazar:
`bootstrap/app.php`, `routes/web.php`, `app/Models/User.php` y `database/seeders/DatabaseSeeder.php`.

## 3. Configurar el .env
Abre el archivo `.env` de Laravel y pon los valores de `.env.ejemplo-barberia` (base de datos MySQL en el puerto 3307,
idioma español y zona horaria America/Lima). **Cambia las dos contraseñas** (`DB_PASSWORD` y `DB_ROOT_PASSWORD`).
Usa solo letras y números en esas claves.

## 4. Levantar la base de datos y crear las tablas
```bash
docker compose up -d          # espera ~30 segundos la primera vez
php artisan migrate --seed    # crea tablas, reglas (triggers) y datos de ejemplo
php artisan serve
```
Abre http://localhost:8000

## 5. Cuentas de ejemplo (CÁMBIALAS al entregar)
| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@barberia.local | Admin12345! |
| Barbero | barbero@barberia.local | Barbero12345! |

Puedes definir `ADMIN_EMAIL` y `ADMIN_PASSWORD` en el `.env` antes de correr `migrate --seed`.

## 6. Qué hace cada parte
| Carpeta | Qué contiene |
|---|---|
| `app/Models` | Modelos (Eloquent): User, Barbero, Servicio, Horario, Cliente, Cita |
| `app/Http/Controllers` | Controladores (validan y llaman a los servicios) |
| `app/Services/ReservaService.php` | Horas libres, reservar sin cruces, cancelar, agenda, reportes |
| `app/Services/Reglas.php` | Reglas del negocio (15 min, 60 min de anticipación, 30 días, máx. 3 citas…) |
| `app/Http/Middleware` | Control de roles y cabeceras de seguridad |
| `database/migrations` | Tablas con restricciones y las reglas dentro de MySQL (triggers) |
| `resources/views` | Vistas Blade con Bootstrap 5 |
| `public/css/barberia.css` | Colores (tema oscuro con dorado) |
| `routes/web.php` | Todas las rutas |

Páginas: `/` catálogo · `/reservar` · `/mi-cita` (código + teléfono) · `/login` · `/agenda` · `/admin` (servicios, barberos y horarios, reportes).

## 7. Seguridad y restricciones
- Contraseñas con hash (bcrypt); bloqueo 15 min tras 5 intentos fallidos; sesión regenerada al entrar.
- Token CSRF en todos los formularios; consultas preparadas (Eloquent / Query Builder); salida escapada (Blade).
- Roles (admin, barbero) validados en el servidor con middleware; el barbero solo toca sus citas.
- Reservas: horas cada 15 min dentro del horario del barbero; mínimo 60 min y máximo 30 días de anticipación;
  sin cruces del barbero ni del cliente; máximo 3 citas activas por cliente; estados con transiciones válidas.
- Reservas simultáneas: transacción con bloqueo (`FOR UPDATE`) + índice único. Las mismas reglas están en MySQL (triggers).
- Límites anti-abuso: 5 reservas y 10 consultas cada 10 min por conexión; campo trampa anti-bots.
- No subas el `.env` a GitHub (el `.gitignore` de Laravel ya lo evita).

## 8. Probar las reglas de la base de datos
```bash
docker exec -i barberia_db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" --force -t "$MYSQL_DATABASE"' < database/pruebas_reservas.sql
```
Cada prueba «OK» debe insertarse y cada «MAL» debe mostrar un ERROR 1644 con el motivo.

## 9. Si algo falla
- `php artisan optimize:clear` y vuelve a intentar.
- "Access denied" o no conecta: revisa que el `.env` tenga las mismas claves que usó Docker. Si cambiaste las claves después de crear el contenedor:
  `docker compose down -v` y luego `docker compose up -d` (borra los datos de prueba).
- Error al crear triggers: confirma que el contenedor se levantó con este `docker-compose.yml` (incluye `--log-bin-trust-function-creators=1`).
- Copia el mensaje de error completo y envíalo para corregirlo.
