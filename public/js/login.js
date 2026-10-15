(function () {
    'use strict';

    var campo = document.getElementById('password');
    var ver = document.getElementById('ver-clave');
    var form = document.getElementById('form-login');
    var enviar = document.getElementById('enviar');

    if (ver && campo) {
        ver.addEventListener('click', function () {
            var oculto = campo.type === 'password';
            campo.type = oculto ? 'text' : 'password';
            ver.textContent = oculto ? 'Ocultar' : 'Mostrar';
            ver.setAttribute('aria-label', oculto ? 'Ocultar contraseña' : 'Mostrar contraseña');
            ver.setAttribute('aria-pressed', oculto ? 'true' : 'false');
        });
    }

    // Evita enviar dos veces el formulario con doble clic.
    if (form && enviar) {
        form.addEventListener('submit', function () {
            enviar.disabled = true;
            enviar.textContent = 'Ingresando…';
        });
    }

    // Al volver con el botón "Atrás" el botón podría quedar bloqueado.
    window.addEventListener('pageshow', function () {
        if (enviar) {
            enviar.disabled = false;
            enviar.textContent = 'Ingresar';
        }
    });
}());
