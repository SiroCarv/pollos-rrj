# Pollos RR&J

Sistema web y móvil para la gestión de pedidos, cocina y control de ingresos de la pollería "Pollos RR&J" (Santa Cruz de la Sierra, Bolivia).

Proyecto de Ingeniería de Software I, UNIFRANZ. Docente: Ing. Rolando Lara S.

## Qué hace

| Parte | Quién la usa | Funciones |
|---|---|---|
| App Android | Cajera, cocina y propietaria | Pedidos, cobro (efectivo, QR o mixto), cola de cocina, arroz agotado, caja y arqueo |
| Panel web | Propietaria y cajera | Resumen del día, historiales, reportes, menú, delivery, compras, usuarios y roles, apertura de caja |

La aplicación registra el método de pago; no cobra ni consulta al banco.

## Tecnologías

- Panel web y API: PHP 8.3, Laravel 13, MySQL (patrón MVC, vistas Blade, API JSON con token)
- App móvil: Kotlin, Jetpack Compose (Android 6.0 o superior)

## Estructura

| Carpeta | Contenido |
|---|---|
| `app/`, `routes/`, `resources/` | Panel web y API en Laravel |
| `database/` | Migraciones y datos iniciales |
| `tests/` | Pruebas automáticas |
| `android/PollosRRJ/` | App Android ([cómo abrirla](android/PollosRRJ/README.md)) |

## Cómo ejecutarlo en local

Se necesita PHP 8.3 o superior, Composer y MySQL. Primero cree una base de datos vacía llamada `pollos_rrj`.

```
git clone https://github.com/SiroCarv/pollos-rrj.git
cd pollos-rrj
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000
```

En Linux o macOS use `cp` en lugar de `copy`. Los usuarios de prueba se definen en `database/seeders/LoginSeeder.php`; cambie sus claves antes de usar el sistema fuera de su equipo.

Para correr las pruebas:

```
php artisan test
```

Más detalles de instalación y correo en [INSTALACION_LARAVEL.md](INSTALACION_LARAVEL.md).

## Versiones

La rama principal es `main`. Cada avance tiene su etiqueta; el detalle está en [CHANGELOG.md](CHANGELOG.md).

| Versión | Fecha | Avance |
|---|---|---|
| v1.0.0 | 01/12/2026 | Sprint 5, sistema completo |
| v0.4.0 | 27/11/2026 | Sprint 4 |
| v0.3.0 | 22/11/2026 | Alcance de los Sprints 1 a 3 |
| v0.2.0 | 08/11/2026 | App Android y API (avance del 75%) |
| v0.1.0 | 15/10/2026 | Login |

## Equipo

- José Sebastián Carvajal Aguilera
- Edwin Yamil Hidalgo Quispe
