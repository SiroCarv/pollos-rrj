// Zonas de delivery (SCRUM-50): filtra la tabla mientras se escribe y la ordena con el botón A–Z / Z–A,
// sin importar mayúsculas ni tildes.
(function () {
    var campo = document.getElementById('buscar-zona');
    var vacio = document.getElementById('sin-resultados');
    var filas = document.querySelectorAll('#tabla-zonas tr[data-barrio]');
    if (!campo || !vacio) return;

    function normalizar(texto) {
        return texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    }

    function filtrar() {
        var termino = normalizar(campo.value);
        var visibles = 0;
        filas.forEach(function (fila) {
            var coincide = normalizar(fila.getAttribute('data-barrio')).indexOf(termino) !== -1;
            fila.hidden = !coincide;
            if (coincide) visibles++;
        });
        vacio.hidden = !(filas.length > 0 && visibles === 0);
    }

    // Cada toque alterna entre A–Z y Z–A. El orden queda en la dirección, para que no se pierda al recargar.
    var boton = document.getElementById('ordenar-zonas');
    var orden = document.getElementById('orden-zona');

    function ordenar(sentido) {
        Array.from(filas)
            .sort(function (a, b) {
                var x = normalizar(a.getAttribute('data-barrio'));
                var y = normalizar(b.getAttribute('data-barrio'));
                var resultado = x.localeCompare(y, 'es', { numeric: true });
                return sentido === 'za' ? -resultado : resultado;
            })
            .forEach(function (fila) { vacio.parentNode.insertBefore(fila, vacio); });

        orden.value = sentido;
        boton.value = sentido === 'az' ? 'za' : 'az';
        boton.textContent = sentido === 'az' ? 'Ordenar Z–A' : 'Ordenar A–Z';
    }

    if (boton && orden) {
        boton.addEventListener('click', function (evento) {
            evento.preventDefault();
            ordenar(boton.value);
            var direccion = new URL(window.location.href);
            direccion.searchParams.set('orden', orden.value);
            window.history.replaceState(null, '', direccion);
        });
    }

    // Con JavaScript la tabla se filtra al escribir: el botón «Buscar» solo hace falta sin él (W07).
    var enviar = campo.form && campo.form.querySelector('button[type="submit"]:not([name])');
    if (enviar) enviar.style.display = 'none';

    campo.addEventListener('input', filtrar);
    filtrar();
})();
