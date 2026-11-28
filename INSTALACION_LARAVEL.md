# Login de Pollos RR&J en Laravel · guía paso a paso

Estos archivos se copian encima de un proyecto Laravel nuevo (11, 12 o superior). Usan las tablas `usuario`, `rol` y `usuario_rol` de tu modelo relacional y el mismo diseño del login que ya viste.

## 1. Crear el proyecto Laravel (sin kit de inicio)

En la terminal de Laragon (botón *Terminal*):

```
cd C:\laragon\www
laravel new pollosrrj
```

Cuando pregunte:
- *Starter kit*: **None** (ninguno). Si eliges Breeze, Jetstream o laravel/ui, traen su propio login y chocan con este.
- *Testing framework*: PHPUnit (o Pest, funciona igual).
- *Database*: MySQL.

Si no tienes el instalador `laravel`: `composer create-project laravel/laravel pollosrrj`.

Comprueba la versión: `cd pollosrrj` y luego `php artisan --version` (debe ser 11 o mayor).

## 2. Copiar los archivos

Copia el contenido de la carpeta `overlay` dentro de `C:\laragon\www\pollosrrj\`, aceptando mezclar carpetas y **reemplazar** `routes/web.php`:

```
app/Http/Controllers/Auth/LoginController.php
app/Http/Controllers/PanelController.php
app/Models/Usuario.php
app/Models/Rol.php
database/migrations/2026_10_15_000000_create_tablas_login.php
database/seeders/LoginSeeder.php
resources/views/auth/login.blade.php
resources/views/panel.blade.php
routes/web.php
public/css/login.css   public/css/estilos.css
public/js/login.js     public/img/logo.svg
tests/Feature/LoginTest.php
```

Borra `tests/Feature/ExampleTest.php` (viene de fábrica y espera que `/` responda 200; ahora `/` redirige).

## 3. Configurar `.env`

Abre el archivo `.env` y deja estas líneas (cambia o agrega las que falten):

```
APP_NAME="Pollos RR&J"
APP_URL=http://pollosrrj.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pollos_rrj
DB_USERNAME=root
DB_PASSWORD=

AUTH_MODEL=App\Models\Usuario
SESSION_LIFETIME=30
```

- `AUTH_MODEL` le dice a Laravel que el usuario del sistema es el modelo `Usuario` (tabla `usuario`), no el `User` de fábrica.
- `SESSION_LIFETIME=30` cierra la sesión tras 30 minutos sin actividad.

Haz **los mismos cambios en `.env.example`** (sin contraseñas reales). Ese archivo sí se sube a GitHub y es el que usará tu compañero.

Si tu `config/auth.php` no tiene `env('AUTH_MODEL', ...)` en la sección `providers.users.model`, cambia esa línea a `'model' => App\Models\Usuario::class,`.

## 4. Preparar la base de datos

1. En phpMyAdmin, si ya existe `pollos_rrj` con las 3 tablas que importaste con el SQL anterior, **elimina esa base** (pestaña *Operaciones → Eliminar la base de datos*) y créala vacía con cotejamiento `utf8mb4_unicode_ci`. Ahora las tablas las crea Laravel con la migración.
2. En la carpeta del proyecto:
   ```
   php artisan migrate
   php artisan db:seed --class=LoginSeeder
   ```
   Eso crea las tablas `rol`, `usuario` y `usuario_rol` y los 3 usuarios de prueba (contraseña `Rrj2026*`).
3. Para que tu compañero pueda usar solo `migrate --seed`, abre `database/seeders/DatabaseSeeder.php` y deja el método así:
   ```php
   public function run(): void
   {
       $this->call(LoginSeeder::class);
   }
   ```

## 5. Probarlo

Primero las pruebas automáticas:

```
php artisan test --filter=LoginTest
```

Deben salir **13 pruebas en verde** (acceso por rol, clave errónea, usuario inexistente, inyección SQL, cuenta inactiva, usuario sin rol, bloqueo tras 5 intentos, hash de contraseñas, cierre de sesión).

Luego en el navegador:
- Con Laragon iniciado, abre `http://pollosrrj.test` (Laragon crea ese dominio solo; si no responde, menú Laragon → *Apache → Reload*).
- O bien: `php artisan serve` y abre `http://127.0.0.1:8000`.

Usuarios: `admin`, `caja1` y `cocina1`, contraseña `Rrj2026*`.

## 6. Subir a GitHub

El proyecto Laravel ya trae su `.gitignore` (excluye `vendor/` y `.env`).

```
cd C:\laragon\www\pollosrrj
git init
git add .
git commit -m "Login del sistema Pollos RR&J en Laravel"
git branch -M main
git remote add origin https://github.com/SiroCarv/pollos-rrj.git
git push -u origin main
```

Si usaste la versión en PHP puro en ese mismo repositorio, súbela a otra rama o a otro repositorio para no mezclarlas.

## 7. Tu compañero

Con Laragon, Git y Composer instalados, tras aceptar la invitación al repositorio:

```
cd C:\laragon\www
git clone https://github.com/SiroCarv/pollos-rrj.git pollosrrj
cd pollosrrj
composer install
copy .env.example .env
php artisan key:generate
```

Luego:
1. En phpMyAdmin crea la base vacía `pollos_rrj` (`utf8mb4_unicode_ci`).
2. Si su MySQL tiene contraseña, la pone en su `.env` (`DB_PASSWORD`). El `.env` nunca se sube.
3. `php artisan migrate --seed`
4. `php artisan test --filter=LoginTest` (debe dar 13 en verde)
5. Abre `http://pollosrrj.test`.

Con esto tiene las mismas tablas y los mismos usuarios que tú, sin importar archivos SQL. Cuando uno de los dos agregue tablas, crea una migración (`php artisan make:migration ...`), la sube y el otro hace `git pull` y `php artisan migrate`.

## Si algo falla

| Mensaje | Causa y solución |
|---|---|
| `Base table or view not found: sessions` | Falta migrar: `php artisan migrate`. |
| `419 Page Expired` | Cache de configuración vieja: `php artisan config:clear`. Confirma que existe la tabla `sessions`, o pon `SESSION_DRIVER=file` en `.env`. |
| Entra pero dice "usuario o contraseña incorrectos" con la clave correcta | No se ejecutó el seeder, o `AUTH_MODEL` no se aplicó: `php artisan config:clear` y revisa el `.env`. |
| `Class "App\Models\Usuario" not found` | El archivo no está en `app/Models/Usuario.php`. |
| `could not find driver` en las pruebas | Activa `pdo_sqlite` en Laragon (menú PHP → Extensiones). |
| El bloqueo no se quita | Espera 15 minutos o ejecuta `php artisan cache:clear`. |

## Qué hace cada pieza

| Pieza | Función |
|---|---|
| `LoginController` | Valida, controla intentos (`RateLimiter`), verifica con `Hash::check`, revisa cuenta activa y rol, regenera la sesión |
| `PanelController` | Muestra los módulos que corresponden a los roles del usuario |
| `Usuario` / `Rol` | Modelos Eloquent sobre `usuario`, `rol` y `usuario_rol` |
| Migración y `LoginSeeder` | Crean las tablas y los datos de prueba, iguales para todo el equipo |
| `@csrf` en los formularios | Protección CSRF de Laravel |

## Sprints 1 a 4 (panel web + API para la app Kotlin)

Laravel tiene **dos partes separadas**:

- **Panel web** (Blade + sesión): `/login`, `/registro` (crear usuario), `/recuperar` (olvidé mi contraseña), `/panel`, `/caja` (apertura; cajera y propietaria) y, solo para la propietaria, `/reportes/platos`, `/reportes/horas`, `/zonas`, `/compras` y `/usuarios`.
- **API JSON** (token Bearer, sin vistas) que consume la app Kotlin: `/api/login`, `/api/registro`, `/api/recuperar`, `/api/menu`, `/api/pedidos`, `/api/cocina`, `/api/caja`. La cajera y la cocina trabajan desde la app.

Si ya tenías el sistema instalado, ejecuta en la carpeta `pollosrrj`:

```bash
composer dump-autoload                   # carga app/helpers.php
php artisan migrate                      # agrega las tablas y columnas del Sprint 4 sin borrar datos
php artisan config:clear
php artisan test                         # 99 pruebas
```

Para empezar de cero (**borra los datos**):

```bash
php artisan migrate:fresh --seed         # menú, tarifas y usuarios de prueba
php artisan db:seed --class=DemoSeeder   # opcional: pedidos, cajas y compras de demostración
```

Usuarios de prueba (clave `Rrj2026*`): `admin` (propietaria, con los tres roles), `caja1` (cajera) y `cocina1` (cocina).

### Correo para recuperar la contraseña

Se ingresa con usuario y contraseña; el correo solo sirve para recuperar la contraseña. «Crear usuario» lo pide a cada persona; si alguien lo escribió mal, la propietaria lo corrige en «Usuarios y roles». El de la propietaria se guarda al crear su cuenta: antes de `migrate --seed`, escríbelo en `.env` como `PROPIETARIA_CORREO=...`.

Mientras `MAIL_MAILER=log`, el correo no se envía: queda escrito en `storage/logs/laravel.log`. Para enviarlo de verdad con Gmail:

1. En tu cuenta de Google activa la verificación en dos pasos y crea una **contraseña de aplicación**.
2. En `.env` (nunca en `.env.example`) pon:
   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=tu_correo@gmail.com
   MAIL_PASSWORD=las16letras_sin_espacios
   MAIL_FROM_ADDRESS="tu_correo@gmail.com"
   ```
3. `php artisan config:clear`
4. Si la cuenta de la propietaria ya estaba creada sin correo, entra como propietaria a **Usuarios y roles → Mi correo para recuperar la contraseña** y regístralo.

El enlace se arma con `APP_URL`. Con `http://pollosrrj.test` solo abre en la computadora; desde el celular funcionará cuando el sistema esté publicado en el servidor privado y `APP_URL` tenga su dirección (`https://IP-del-servidor`).

### Dibujos y fotos

Los dibujos de las pantallas están en `public/img/ilustraciones`. Para usar una foto propia, cópiala en `public/img/fotos` con el nombre indicado en `public/img/fotos/LEEME.txt`.

Alcance: las historias de los Sprints 1 a 4 y, del Sprint 5, los billetes y monedas que entrega el cliente (SCRUM-48), las zonas en orden alfabético con búsqueda (SCRUM-50) y las imágenes de los productos (SCRUM-51). También el plato con puro arroz (+Bs 1). El resto del Sprint 5 (historial de cajas, reporte semanal, anulaciones, crear roles, etc.) todavía no está.

Para probar la app Kotlin con el emulador, el servidor debe escuchar en todas las interfaces:

```bash
php artisan serve --host=0.0.0.0 --port=8000
# En el emulador de Android Studio, el PC se ve como http://10.0.2.2:8000/api/
```

Si se usa Laragon (`pollosrrj.test`), el emulador no resuelve ese nombre: usar la IP del PC en la red (`ipconfig`) o `php artisan serve`.
