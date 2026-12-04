# Instalación de Pollos RR&J (panel web y API en Laravel)

Esta guía explica cómo instalar el sistema desde el repositorio. La app Android tiene su propia guía en [android/PollosRRJ/README.md](android/PollosRRJ/README.md).

## Requisitos

- PHP 8.3 o superior
- Composer
- MySQL
- Git

En Windows, Laragon sirve para tener PHP y MySQL. Para las pruebas automáticas, PHP necesita además la extensión `pdo_sqlite`.

## 1. Descargar el proyecto

En la terminal de Laragon:

```
cd C:\laragon\www
git clone https://github.com/SiroCarv/pollos-rrj.git pollosrrj
cd pollosrrj
composer install
copy .env.example .env
php artisan key:generate
```

En Linux o macOS use `cp` en lugar de `copy`.

## 2. Configurar la base de datos

1. Cree una base de datos vacía llamada `pollos_rrj`, con cotejamiento `utf8mb4_unicode_ci`.
2. Si su MySQL tiene contraseña, escríbala en `.env` (`DB_PASSWORD`). El archivo `.env` no se sube al repositorio.
3. Si quiere recuperar la contraseña de la propietaria por correo, escriba antes en `.env` la línea `PROPIETARIA_CORREO=su_correo`.
4. Cree las tablas y los datos iniciales (usuarios de prueba, menú y tarifas de delivery):

```
php artisan migrate --seed
```

## 3. Ejecutar

```
php artisan serve --host=0.0.0.0 --port=8000
```

Abra `http://127.0.0.1:8000` en el navegador. Con Laragon también se puede usar `http://pollosrrj.test`.

## Usuarios de prueba

| Usuario | Roles |
|---|---|
| `admin` | Propietaria, Cajera y Cocina |
| `caja1` | Cajera |
| `cocina1` | Cocina |

Su contraseña no se escribe en esta guía: la define `database/seeders/LoginSeeder.php`. Cámbiela antes de usar el sistema fuera de su equipo.

Importante: `php artisan db:seed` y `php artisan migrate --seed` vuelven a poner a estos tres usuarios la contraseña de prueba. No los ejecute en un servidor donde ya se cambiaron las contraseñas.

## Pruebas automáticas

```
php artisan test
```

La versión 1.0.0 tiene 156 pruebas y todas pasan. Usan una base temporal en memoria, no la base `pollos_rrj`.

## Actualizar una instalación

Respalde la base de datos y luego ejecute:

```
git pull
composer install
php artisan migrate
php artisan config:clear
```

`migrate` agrega las tablas y columnas nuevas sin borrar los datos.

## Datos de demostración (opcional)

Solo para un equipo de pruebas. El primer comando **borra todos los datos**.

```
php artisan migrate:fresh --seed
php artisan db:seed --class=DemoSeeder
```

`DemoSeeder` agrega pedidos, cajas y compras de ejemplo. No lo ejecute en un servidor con datos reales.

## Qué incluye

El sistema cubre las historias de los Sprints 1 a 5.

- **Panel web** (Blade y sesión): acceso, creación de cuentas y recuperación de contraseña, apertura e historial de cajas, resumen del día, reportes, historial de pedidos, compras de bebidas, menú y zonas de delivery, usuarios y roles.
- **API JSON** (token Bearer) para la app Android: pedidos, cobro, cocina, arroz agotado, caja y arqueo. Las rutas están en `routes/api.php`.

Qué secciones ve cada persona depende de los módulos de sus roles, que se definen en «Usuarios y roles».

## Correo para recuperar la contraseña

Se ingresa con usuario y contraseña; el correo solo sirve para recuperarla. Si la cuenta de la propietaria se creó sin correo, entre como propietaria a **Usuarios y roles → Mi correo para recuperar la contraseña**.

Con `MAIL_MAILER=log` no se envía ningún correo: el enlace queda escrito en `storage/logs/laravel.log`. Para enviarlo con Gmail:

1. En su cuenta de Google active la verificación en dos pasos y cree una **contraseña de aplicación**.
2. En `.env` (nunca en `.env.example`) ponga:
   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=tu_correo@gmail.com
   MAIL_PASSWORD=las16letras_sin_espacios
   MAIL_FROM_ADDRESS="tu_correo@gmail.com"
   ```
3. Ejecute `php artisan config:clear`.

El enlace del correo se arma con `APP_URL`, así que debe tener la dirección desde la que se abrirá el sistema.

## Dibujos y fotos

Los dibujos de las pantallas web están en `public/img/ilustraciones`. Para usar una foto propia, cópiela en `public/img/fotos` con el nombre indicado en `public/img/fotos/LEEME.txt`.

## Probar la app Android

El servidor debe estar en marcha con `php artisan serve --host=0.0.0.0 --port=8000`.

- En el emulador de Android Studio, la computadora es `http://10.0.2.2:8000`.
- En un celular de la misma red Wi-Fi, use la IP de la computadora (`ipconfig`): `http://IP-DE-LA-PC:8000`.

## Si algo falla

| Problema | Solución |
|---|---|
| `Base table or view not found: sessions` | Falta migrar: `php artisan migrate`. |
| `419 Page Expired` | Ejecute `php artisan config:clear` y revise que exista la tabla `sessions`. |
| Dice que el usuario o la contraseña son incorrectos | Compruebe que se ejecutó `migrate --seed` y que `.env` tiene `AUTH_MODEL=App\Models\Usuario`. Luego `php artisan config:clear`. |
| `could not find driver` en las pruebas | Active `pdo_sqlite` (en Laragon: menú PHP → Extensiones). |
| Cuenta bloqueada por varios intentos fallidos | Espere 15 minutos. `php artisan cache:clear` también la desbloquea, pero borra el aviso de arroz agotado. |
