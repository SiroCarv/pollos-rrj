package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import bo.pollosrrj.app.ui.Boton
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import bo.pollosrrj.app.ui.BotonClaro
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.R
import bo.pollosrrj.app.data.PedidoDto
import bo.pollosrrj.app.data.Sesion
import bo.pollosrrj.app.ui.Amarillo
import bo.pollosrrj.app.ui.AmarilloTinta
import bo.pollosrrj.app.ui.Banner
import bo.pollosrrj.app.ui.Banner
import bo.pollosrrj.app.ui.Borde
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.CocinaViewModel
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.Desplegable
import bo.pollosrrj.app.ui.Dibujo
import bo.pollosrrj.app.ui.Ilustrado
import bo.pollosrrj.app.ui.DetalleViewModel
import bo.pollosrrj.app.ui.FilaValor
import bo.pollosrrj.app.ui.MensajeError
import bo.pollosrrj.app.ui.Papel
import bo.pollosrrj.app.ui.Tinta
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.PedidosViewModel
import bo.pollosrrj.app.ui.TarjetaBorde
import bo.pollosrrj.app.ui.bs
import bo.pollosrrj.app.ui.colorEstado
import bo.pollosrrj.app.ui.fechaCorta
import bo.pollosrrj.app.ui.haceTexto
import bo.pollosrrj.app.ui.horaActual
import bo.pollosrrj.app.ui.horaCorta
import kotlinx.coroutines.delay

private const val REFRESCO_MS = 15_000L

/** Tarjeta de un pedido con la franja del color de su estado (como en la web); el contenido lo pone cada pantalla. */
@Composable
private fun TarjetaClic(estado: String, onClick: () -> Unit, contenido: @Composable () -> Unit) {
    TarjetaBorde(colorEstado(estado), Modifier.clickable { onClick() }, contenido)
}

/** "1 Pierna (pura papa)" / "2 Contra": nombre con cantidad. */
private fun lineaConCantidad(cantidad: Int, nombre: String) = "$cantidad $nombre"

// ---------------------------------------------------------------------------------------------
// Pedidos del día (M14)
// ---------------------------------------------------------------------------------------------
@Composable
fun PedidosDiaPantalla(vm: PedidosViewModel, onAtras: () -> Unit, onDetalle: (Int) -> Unit, onNuevo: () -> Unit) {
    // Se actualiza solo cada 15 segundos mientras la pantalla está abierta.
    LaunchedEffect(Unit) {
        while (true) {
            vm.cargar()
            delay(REFRESCO_MS)
        }
    }
    val estados = listOf<Pair<String?, String>>(
        null to "Todos",
        "pendiente" to "Pendiente",
        "en_preparacion" to "En preparación",
        "listo" to "Listo",
        "entregado" to "Entregado",
        "anulado" to "Anulado",
    )
    val actual = estados.firstOrNull { it.first == vm.filtro }?.second ?: "Todos"

    Pantalla("Pedidos del día", onAtras) { pad ->
        Cuerpo(pad) {
            // Aviso de caja cuando cocina marca un pedido como listo (M14 y M20).
            if (vm.listos.isNotEmpty()) {
                Banner(
                    R.drawable.ilu_listo,
                    if (vm.listos.size == 1) "Pedido listo en cocina" else "Pedidos listos en cocina",
                    vm.listos.joinToString(", ") { "N° $it" },
                )
            }
            Desplegable("Estado: $actual", estados) { vm.filtrar(it) }
            MensajeError(vm.error) { vm.cargar() }
            if (vm.cargando && vm.pedidos.isEmpty()) Cargando()
            if (!vm.cargando && vm.pedidos.isEmpty() && vm.error == null) Ilustrado(R.drawable.ilu_pedido, "No hay pedidos en esta jornada.")
            vm.pedidos.forEach { p ->
                TarjetaClic(p.estado, { onDetalle(p.id) }) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("N° ${p.id}", fontWeight = FontWeight.Bold)
                        Text(bs(p.total), fontWeight = FontWeight.Bold)
                    }
                    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.SpaceBetween) {
                        Column {
                            Text("${p.canalTexto} · ${p.entregaTexto}")
                            Text("Estado: ${p.estadoTexto}")
                        }
                        if (p.tipoEntrega == "delivery") Dibujo(R.drawable.ilu_moto, 40.dp)
                    }
                }
            }
            Boton(onClick = onNuevo, modifier = Modifier.fillMaxWidth().height(48.dp)) { Text("Nuevo pedido") }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Detalle de un pedido. `origen` = "pedidos" (caja, M15) o "cocina" (M19 y M20).
// ---------------------------------------------------------------------------------------------
@Composable
fun DetallePantalla(vm: DetalleViewModel, origen: String, sesion: Sesion, onAtras: () -> Unit) {
    val p = vm.pedido
    val esCocina = origen == "cocina"
    Pantalla(
        "Pedido${p?.let { " N° ${it.id}" } ?: ""}",
        onAtras,
        acciones = { if (esCocina) Text(horaActual(), modifier = Modifier.padding(end = 16.dp)) },
    ) { pad ->
        Cuerpo(pad) {
            if (p == null) {
                if (vm.cargando) Cargando()
                MensajeError(vm.error) { vm.cargar() }
            } else if (esCocina) {
                DetalleCocina(vm, p, sesion, onAtras)
            } else {
                DetalleCaja(vm, p, sesion)
            }
        }
    }
}

/** M15: detalle para caja, con la barra de estados y el total. */
@Composable
private fun DetalleCaja(vm: DetalleViewModel, p: PedidoDto, sesion: Sesion) {
    Text(listOfNotNull(p.canalTexto, p.entregaTexto, p.zona).joinToString(" · "))
    Text("Fecha de trabajo: ${fechaCorta(p.fechaTrabajo)}")
    if (p.estado == "anulado") {
        Text("Pedido anulado: no suma en la caja", color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.Bold)
    } else {
        BarraEstados(p.estado)
    }
    p.tiempoEsperaMin?.let { if (p.estado == "pendiente" || p.estado == "en_preparacion") Text("Espera estimada: $it min (arroz agotado)") }
    HorizontalDivider()
    p.detalles?.forEach { d ->
        FilaValor(if (d.cantidad > 1) "${d.cantidad} × ${d.nombre}" else d.nombre, bs(d.subtotal))
    }
    if (p.costoDelivery > 0) {
        FilaValor(if (p.hayLluvia) "Tarifa de moto + lluvia" else "Tarifa de moto", bs(p.costoDelivery))
    }
    HorizontalDivider()
    val metodo = when (p.metodoPago) {
        "qr" -> "QR"
        "mixto" -> "mixto"
        else -> "efectivo"
    }
    FilaValor("Total ($metodo)", bs(p.total), negrita = true)
    // SCRUM-48: con qué billetes y monedas pagó y cuánto cambio recibió.
    textoBilletes(p)?.let { billetes ->
        FilaValor("Recibido", bs(p.montoRecibido ?: 0.0))
        Text(billetes, style = MaterialTheme.typography.bodySmall)
        FilaValor("Cambio", bs(p.cambio ?: 0.0))
    }
    if (p.metodoPago == "mixto") {
        FilaValor("En efectivo", bs(p.montoEfectivo ?: 0.0))
        FilaValor("Por QR", bs(p.montoQr ?: 0.0))
    }
    MensajeError(vm.error)

    if (sesion.tieneModulo("pedidos") && p.estado in listOf("pendiente", "en_preparacion", "listo")) {
        Boton(
            onClick = { vm.entregar() },
            enabled = p.estado == "listo" && !vm.cargando,
            modifier = Modifier.fillMaxWidth().height(48.dp),
        ) { Text("Marcar como entregado") }
        if (p.estado != "listo") Text("Se habilita cuando cocina lo marca listo", style = MaterialTheme.typography.bodySmall)
        AnularPedido(vm, p)
    }
}

/**
 * SCRUM-36 y 46: solo se anula un pedido pendiente. Al anularlo se avisa cuánto devolver y por qué medio;
 * desde que está en preparación se muestra el aviso de que ya no se anula.
 */
@Composable
private fun AnularPedido(vm: DetalleViewModel, p: PedidoDto) {
    var preguntando by remember { mutableStateOf(false) }

    BotonClaro(onClick = { preguntando = true }, enabled = !vm.cargando, modifier = Modifier.fillMaxWidth().height(48.dp)) {
        Text("Anular pedido", color = MaterialTheme.colorScheme.error)
    }
    if (!preguntando) return

    if (p.estado == "pendiente") {
        val devolver = when (p.metodoPago) {
            "qr" -> "${bs(p.total)} por QR"
            "mixto" -> "${bs(p.montoEfectivo ?: 0.0)} en efectivo y ${bs(p.montoQr ?: 0.0)} por QR"
            else -> "${bs(p.total)} en efectivo"
        }
        AlertDialog(
            onDismissRequest = { preguntando = false },
            title = { Text("¿Anular el pedido?") },
            text = { Text("Se anulará el pedido N° ${p.id}. Devuelva $devolver al cliente. La venta ya no sumará en la caja.") },
            confirmButton = {
                TextButton(onClick = { preguntando = false; vm.anular() }) { Text("Sí, anular") }
            },
            dismissButton = { TextButton(onClick = { preguntando = false }) { Text("Cancelar") } },
        )
    } else {
        val motivo = if (p.estado == "listo") "ya fue preparado: no se anula ni hay devolución."
        else "ya está en preparación: desde este momento no se anula ni hay devolución."
        AlertDialog(
            onDismissRequest = { preguntando = false },
            title = { Text("No se puede anular") },
            text = { Text("El pedido N° ${p.id} $motivo") },
            confirmButton = { TextButton(onClick = { preguntando = false }) { Text("Entendido") } },
        )
    }
}

/** Barra de 4 pasos: Pendiente, Prep., Listo, Entreg. El paso actual va relleno. */
@Composable
private fun BarraEstados(estado: String) {
    val pasos = listOf("pendiente" to "Pendiente", "en_preparacion" to "Prep.", "listo" to "Listo", "entregado" to "Entreg.")
    Row(Modifier.fillMaxWidth()) {
        pasos.forEach { (valor, texto) ->
            val activo = valor == estado
            Box(
                modifier = Modifier
                    .weight(1f)
                    .background(if (activo) Amarillo else Papel)
                    .border(1.dp, if (activo) Tinta else Borde)
                    .padding(vertical = 8.dp),
                contentAlignment = Alignment.Center,
            ) {
                Text(
                    texto,
                    textAlign = TextAlign.Center,
                    maxLines = 1,
                    color = if (activo) AmarilloTinta else MaterialTheme.colorScheme.onBackground,
                    fontWeight = if (activo) FontWeight.Bold else null,
                    style = MaterialTheme.typography.bodySmall,
                )
            }
        }
    }
}

/** M19 (pendiente) y M20 (en preparación): detalle para cocina, sin precios. */
@Composable
private fun DetalleCocina(vm: DetalleViewModel, p: PedidoDto, sesion: Sesion, onAtras: () -> Unit) {
    Text(listOfNotNull(p.entregaTexto, p.canalTexto, p.zona).joinToString(" · "), fontWeight = FontWeight.Bold)
    Text(
        when (p.estado) {
            "pendiente" -> "Llegó ${horaCorta(p.horaPedido)} · ${haceTexto(p.minutosEspera ?: 0)}"
            "en_preparacion" -> "Preparación iniciada ${p.horaCocinaInicio?.let { horaCorta(it) } ?: horaCorta(p.horaPedido)}"
            else -> "Llegó ${horaCorta(p.horaPedido)}"
        },
    )
    HorizontalDivider()
    p.detalles?.forEach { d -> Text(lineaConCantidad(d.cantidad, d.nombre)) }
    Text("Estado: ${p.estadoTexto}", fontWeight = FontWeight.Bold)
    MensajeError(vm.error)

    if (sesion.tieneModulo("cocina")) {
        if (p.estado == "pendiente") {
            Boton(onClick = { vm.iniciar() }, enabled = !vm.cargando, modifier = Modifier.fillMaxWidth().height(56.dp)) { Text("Iniciar preparación") }
        }
        if (p.estado == "en_preparacion") {
            Boton(onClick = { vm.listo() }, enabled = !vm.cargando, modifier = Modifier.fillMaxWidth().height(56.dp)) { Text("Marcar como listo") }
        }
    }
    if (p.estado != "en_preparacion") {
        BotonClaro(onClick = onAtras, modifier = Modifier.fillMaxWidth()) { Text("Volver a la cola") }
    }
}

// ---------------------------------------------------------------------------------------------
// Cola de cocina (M18)
// ---------------------------------------------------------------------------------------------
@Composable
fun CocinaPantalla(vm: CocinaViewModel, onAtras: () -> Unit, onDetalle: (Int) -> Unit) {
    var ahora by remember { mutableStateOf(horaActual()) }
    LaunchedEffect(Unit) {
        while (true) {
            vm.cargar()
            ahora = horaActual()
            delay(REFRESCO_MS)
        }
    }
    Pantalla(
        "Cola de cocina",
        onAtras,
        acciones = { Text(ahora, modifier = Modifier.padding(end = 16.dp)) },
    ) { pad ->
        Cuerpo(pad) {
            MensajeError(vm.error) { vm.cargar() }
            vm.esperaArroz?.let { Banner(R.drawable.ilu_arroz, "Arroz agotado · espera de $it min", "Aplica a los pedidos nuevos") }
            if (vm.cargando && vm.cola.isEmpty()) Cargando()
            if (!vm.cargando && vm.cola.isEmpty() && vm.error == null) Ilustrado(R.drawable.ilu_olla, "No hay pedidos pendientes. ¡Todo al día!", 120.dp)
            vm.cola.forEach { p ->
                TarjetaClic(p.estado, { onDetalle(p.id) }) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("N° ${p.id}", fontWeight = FontWeight.Bold)
                        Text("${horaCorta(p.horaPedido)} · ${haceTexto(p.minutosEspera ?: 0)}", style = MaterialTheme.typography.bodySmall)
                    }
                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        if (p.tipoEntrega == "delivery") Dibujo(R.drawable.ilu_moto, 32.dp)
                        Text(if (p.tipoEntrega == "delivery") "Delivery · ${p.canalTexto}" else p.entregaTexto)
                    }
                    Text(p.detalles?.joinToString(", ") { if (it.cantidad > 1) "${it.cantidad} ${it.nombre}" else it.nombre } ?: "")
                    Text("Estado: ${p.estadoTexto}", fontWeight = FontWeight.Bold)
                }
            }
            Text("Orden de llegada: el más antiguo arriba", style = MaterialTheme.typography.bodySmall)
        }
    }
}
