// Resumen del día (SCRUM-27): pide los datos de nuevo cada 30 segundos, sin recargar la página.
(function () {
    var caja = document.getElementById('resumen');
    var texto = document.getElementById('actualizado');
    var boton = document.getElementById('actualizar');
    if (!caja || !texto) return;

    var cada = Number(caja.dataset.cada) || 30;
    var hace = 0;
    var pidiendo = false;
    var falla = false;

    function mostrar() {
        texto.textContent = falla
            ? 'Sin conexión con el servidor: datos de hace ' + hace + ' s, se vuelve a intentar'
            : 'Actualizado hace ' + hace + ' s · se actualiza cada ' + cada + ' s';
    }

    function actualizar() {
        if (pidiendo) return;
        pidiendo = true;
        fetch(caja.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' })
            .then(function (respuesta) {
                // Sesión terminada o sin permiso: se recarga para ir al ingreso.
                if (respuesta.status === 401 || respuesta.status === 403 || respuesta.redirected) {
                    window.location.reload();
                    return null;
                }
                if (!respuesta.ok) throw new Error(respuesta.status);
                return respuesta.text();
            })
            .then(function (html) {
                if (html === null) return;
                caja.innerHTML = html;
                hace = 0;
                falla = false;
            })
            .catch(function () { falla = true; })
            .finally(function () {
                pidiendo = false;
                mostrar();
            });
    }

    setInterval(function () {
        hace++;
        // Aunque falle, se vuelve a intentar en el siguiente intervalo.
        if (hace % cada === 0) actualizar();
        mostrar();
    }, 1000);

    if (boton) {
        boton.addEventListener('click', function (evento) {
            evento.preventDefault();
            actualizar();
        });
    }
    mostrar();
})();
