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
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import bo.pollosrrj.app.ui.BotonClaro
import androidx.compose.material3.Text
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
import bo.pollosrrj.app.data.PedidoDto
import bo.pollosrrj.app.data.Sesion
import bo.pollosrrj.app.ui.Borde
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.CocinaViewModel
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.Desplegable
import bo.pollosrrj.app.ui.Durazno
import bo.pollosrrj.app.ui.DetalleViewModel
import bo.pollosrrj.app.ui.FilaValor
import bo.pollosrrj.app.ui.MensajeError
import bo.pollosrrj.app.ui.Naranja
import bo.pollosrrj.app.ui.NaranjaOsc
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
    )
    val actual = estados.firstOrNull { it.first == vm.filtro }?.second ?: "Todos"

    Pantalla("Pedidos del día", onAtras) { pad ->
        Cuerpo(pad) {
            Desplegable("Estado: $actual", estados) { vm.filtrar(it) }
            MensajeError(vm.error) { vm.cargar() }
            if (vm.cargando && vm.pedidos.isEmpty()) Cargando()
            if (!vm.cargando && vm.pedidos.isEmpty() && vm.error == null) Text("No hay pedidos en esta jornada.")
            vm.pedidos.forEach { p ->
                TarjetaClic(p.estado, { onDetalle(p.id) }) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("N° ${p.id}", fontWeight = FontWeight.Bold)
                        Text(bs(p.total), fontWeight = FontWeight.Bold)
                    }
                    Text("${p.canalTexto} · ${p.entregaTexto}")
                    Text("Estado: ${p.estadoTexto}")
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
    BarraEstados(p.estado)
    HorizontalDivider()
    p.detalles?.forEach { d ->
        FilaValor(if (d.cantidad > 1) "${d.cantidad} × ${d.nombre}" else d.nombre, bs(d.subtotal))
    }
    if (p.costoDelivery > 0) {
        FilaValor(if (p.hayLluvia) "Tarifa de moto + lluvia" else "Tarifa de moto", bs(p.costoDelivery))
    }
    HorizontalDivider()
    FilaValor("Total (${if (p.metodoPago == "qr") "QR" else "efectivo"})", bs(p.total), negrita = true)
    MensajeError(vm.error)

    if (sesion.tieneRol("Cajera", "Propietaria") && p.estado in listOf("pendiente", "en_preparacion", "listo")) {
        Boton(
            onClick = { vm.entregar() },
            enabled = p.estado == "listo" && !vm.cargando,
            modifier = Modifier.fillMaxWidth().height(48.dp),
        ) { Text("Marcar como entregado") }
        if (p.estado != "listo") Text("Se habilita cuando cocina lo marca listo", style = MaterialTheme.typography.bodySmall)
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
                    .background(if (activo) Durazno else Color.White)
                    .border(1.dp, if (activo) Naranja else Borde)
                    .padding(vertical = 8.dp),
                contentAlignment = Alignment.Center,
            ) {
                Text(
                    texto,
                    textAlign = TextAlign.Center,
                    maxLines = 1,
                    color = if (activo) NaranjaOsc else MaterialTheme.colorScheme.onBackground,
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

    if (sesion.tieneRol("Cocina", "Propietaria")) {
        if (p.estado == "pendiente") {
            Boton(onClick = { vm.iniciar() }, enabled = !vm.cargando, modifier = Modifier.fillMaxWidth().height(56.dp)) { Text("Iniciar preparación") }
        }
        if (p.estado == "en_preparacion") {
            Boton(onClick = { vm.listo() }, enabled = !vm.cargando, modifier = Modifier.fillMaxWidth().height(56.dp)) { Text("Marcar como listo") }
            Text("Ya no se puede anular este pedido", style = MaterialTheme.typography.bodySmall)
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
            if (vm.cargando && vm.cola.isEmpty()) Cargando()
            if (!vm.cargando && vm.cola.isEmpty() && vm.error == null) Text("No hay pedidos pendientes. ¡Todo al día!")
            vm.cola.forEach { p ->
                TarjetaClic(p.estado, { onDetalle(p.id) }) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("N° ${p.id}", fontWeight = FontWeight.Bold)
                        Text("${horaCorta(p.horaPedido)} · ${haceTexto(p.minutosEspera ?: 0)}", style = MaterialTheme.typography.bodySmall)
                    }
                    Text(if (p.tipoEntrega == "delivery") "Delivery · ${p.canalTexto}" else p.entregaTexto)
                    Text(p.detalles?.joinToString(", ") { if (it.cantidad > 1) "${it.cantidad} ${it.nombre}" else it.nombre } ?: "")
                    Text("Estado: ${p.estadoTexto}", fontWeight = FontWeight.Bold)
                }
            }
            Text("Orden de llegada: el más antiguo arriba", style = MaterialTheme.typography.bodySmall)
        }
    }
}
