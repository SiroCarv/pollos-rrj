<!DOCTYPE html>
<html lang="es">
<body style="margin:0;padding:24px;background:#eeede8;font-family:Arial,sans-serif;color:#241b14">
    <div style="max-width:460px;margin:0 auto;background:#fffef8;border-radius:14px;overflow:hidden">
        <div style="background:#1d1611;color:#ffc21a;padding:16px 22px;font-size:18px;font-weight:bold">Pollos RR&amp;J</div>
        <div style="padding:22px">
            <p>Hola, {{ $nombre }}:</p>
            <p>Pediste recuperar tu contraseña. Abre este enlace para elegir una nueva:</p>
            <p style="text-align:center;margin:24px 0">
                <a href="{{ $enlace }}" style="background:#c3281c;color:#ffffff;padding:13px 22px;border-radius:10px;text-decoration:none;font-weight:bold">Elegir nueva contraseña</a>
            </p>
            <p style="font-size:13px;color:#6f665c;word-break:break-all">{{ $enlace }}</p>
            <p style="font-size:13px;color:#6f665c">El enlace sirve una sola vez y vence en {{ $minutos }} minutos. Si no lo pediste, no hagas nada: tu contraseña sigue igual.</p>
        </div>
    </div>
</body>
</html>
