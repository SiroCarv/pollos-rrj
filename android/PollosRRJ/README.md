# Pollos RR&J — app móvil (Kotlin, Android)

App nativa para la **cajera**, la **cocina** y la **propietaria** (caja y arqueo). Consume la API JSON de Laravel (`/api/...`) con un token Bearer.
El panel web de Laravel (usuarios y roles, aprobación de cuentas, zonas de delivery, compras de bebidas y reportes) es aparte y no se usa desde la app. Desde la app cualquiera puede pedir una cuenta con «Crear usuario»; queda pendiente hasta que la propietaria la aprueba.

- Kotlin + Jetpack Compose (Material 3), Navigation Compose, ViewModel
- Retrofit + OkHttp + Gson
- minSdk 23 (Android 6.0), compileSdk/targetSdk 35, Java 17

## Cómo abrirla
1. Android Studio → File → Open → carpeta `PollosRRJ`. Esperar el *Gradle sync*. Si Android Studio ofrece actualizar el plugin de Android Gradle, aceptar.
2. Levantar Laravel: `php artisan serve --host=0.0.0.0 --port=8000` (antes, `php artisan migrate`; para empezar de cero, `php artisan migrate:fresh --seed`).
3. Ejecutar la app en el emulador. En el login, el servidor por defecto es `http://10.0.2.2:8000` (así el emulador ve el PC).
4. Usuarios de prueba: `admin` (propietaria), `caja1` (cajera) y `cocina1` (cocina). Su contraseña la define `database/seeders/LoginSeeder.php`.

En un celular real: conectar al mismo Wi-Fi que el PC y escribir en "Servidor" `http://IP-DEL-PC:8000`. El campo "Servidor" aparece al mantener presionado el título "Pollos RR&J" de la pantalla de ingreso.

La app y el servidor deben ser de la misma versión: si el servidor se actualiza, hay que volver a instalar la app (Run en Android Studio).

## Dibujos y fotos
Los dibujos son `app/src/main/res/drawable/ilu_*.xml`. Para usar una foto, borrar `ilu_nombre.xml` y copiar en la misma carpeta `ilu_nombre.png` o `ilu_nombre.jpg`. El ícono de la app es `logo_app.xml`.

## Estructura
- `data/` modelos JSON, `ApiService` (Retrofit), `Red`, `Sesion` (token), `Repositorio` (errores en español)
- `ui/` tema, componentes, `ViewModels.kt`, `AppNav.kt` (rutas) y `pantallas/`
