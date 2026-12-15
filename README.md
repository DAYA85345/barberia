# Sistema web para el agendamiento de citas y gestión de servicios en barberías (Huancayo)

Proyecto de titulación — Diseño y Programación Web
IESTP "Santiago Antúnez de Mayolo"

**Autora:** Castillo Leon Dayana Solange
**Asesor:** Moscoso Bravo Erick Donniex

## Descripción

Sistema web que permite a los clientes de una barbería reservar su cita sin crear cuenta, eligiendo servicio, barbero, fecha y hora disponible. El cliente recibe un código con el que, junto a su teléfono, puede consultar o cancelar su cita (hasta 2 horas antes). El personal (barberos y administrador) ingresa con usuario y contraseña. El sistema evita cruces de horarios, valida los datos y registra el estado de cada cita.

**Problema que resuelve:** las barberías de Huancayo agendan por llamadas o mensajes, lo que genera cruces de horarios, citas perdidas y falta de control de los servicios.

### Roles

| Rol | Qué puede hacer |
|---|---|
| Cliente (sin cuenta) | Reservar, consultar y cancelar su cita con código + teléfono. |
| Barbero | Ver solo su propia agenda (solo lectura). No puede modificar citas. |
| Administrador | Gestionar servicios, barberos, horarios, citas, estados y reportes. |

### Reglas principales

- Horas cada 15 minutos dentro del horario del barbero; un corte no se puede reservar si no termina antes del cierre.
- Mínimo 60 min y máximo 30 días de anticipación; sin cruces; máximo 3 citas activas por cliente.
- Celular peruano de 9 dígitos que empieza con 9; nombre solo con letras.
- Las reglas están en el backend (Laravel) **y** en la base de datos (restricciones y triggers de MySQL).
- Seguridad: contraseñas con bcrypt, token CSRF, consultas preparadas, bloqueo tras 5 intentos fallidos, roles validados en el servidor, límites anti-abuso.

## Tecnologías

Laravel 12 (PHP 8.2+) · Bootstrap 5 · MySQL 8.0 en Docker · Git/GitHub

> El sistema usa **MySQL**, no SQLite. Si `php artisan migrate` falla o crea una base SQLite, es porque falta el archivo `.env` (ver paso 3).

## Requisitos

PHP 8.2 o superior (extensiones pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, fileinfo), Composer, Docker Desktop (abierto) y Git.

## Instalación paso a paso

```bash
# 1. Clonar el repositorio
git clone <URL-DEL-REPOSITORIO> barberia
cd barberia

# 2. Instalar las dependencias (esto crea la carpeta vendor/)
composer install

# 3. Crear el archivo .env (usa MySQL) y la clave de la aplicación
cp .env.example .env          # en Windows: copy .env.example .env
php artisan key:generate

# 4. Levantar MySQL en Docker (esperar ~30 segundos la primera vez)
docker compose up -d

# 5. Crear las tablas, reglas (triggers) y datos de ejemplo
php artisan migrate --seed

# 6. Iniciar el sistema
php artisan serve
```

Abrir <http://localhost:8000>

Importante: la carpeta `vendor/` y el archivo `.env` no se suben a GitHub (son archivos generados y el `.env` guarda contraseñas). Se crean con los pasos 2 y 3.

## Cuentas de ejemplo (solo para pruebas)

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@barberia.local | Admin12345! |
| Barbero | barbero@barberia.local | Barbero12345! |
| Barbero | barbero2@barberia.local | Barbero12345! |
| Barbero | barbero3@barberia.local | Barbero12345! |

## Estructura

| Carpeta | Contenido |
|---|---|
| `app/Models` | Modelos Eloquent |
| `app/Http/Controllers` | Controladores |
| `app/Services` | Reglas del negocio y reservas |
| `database/migrations` | Tablas, restricciones y triggers |
| `resources/views` | Vistas Blade (Bootstrap 5) |
| `routes/web.php` | Rutas |
| `PRUEBAS.md` | Casos de prueba |

## Si algo falla

- Error de conexión: revisar que Docker esté abierto y que `.env` tenga las mismas claves que `docker-compose.yml`.
- Cambiaste claves después de crear el contenedor: `docker compose down -v` y luego `docker compose up -d`.
- `php artisan optimize:clear` limpia la caché.