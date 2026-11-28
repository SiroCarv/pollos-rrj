<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Solicitud enviada · Pollos RR&amp;J</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<main class="login">
    <section class="login-card enviado">
        <img class="dibujo-tarjeta" src="{{ dibujo('listo') }}" alt="">
        <div class="login-head">
            <h1>Solicitud <span>enviada</span></h1>
        </div>
        <p class="lema">La propietaria la revisará y te avisará cuando tu acceso esté listo.</p>
        <a class="btn primary block" href="{{ route('login') }}">Volver a iniciar sesión</a>
    </section>
</main>
</body>
</html>
