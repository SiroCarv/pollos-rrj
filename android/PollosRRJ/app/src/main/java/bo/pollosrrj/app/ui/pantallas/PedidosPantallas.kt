package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.horizontalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.data.PedidoDto
import bo.pollosrrj.app.data.Sesion
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.CocinaViewModel
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.DetalleViewModel
import bo.pollosrrj.app.ui.FilaValor
import bo.pollosrrj.app.ui.MensajeError
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.PedidosViewModel
import bo.pollosrrj.app.ui.Tarjeta
import bo.pollosrrj.app.ui.bs
import bo.pollosrrj.app.ui.colorEstado
import bo.pollosrrj.app.ui.fechaCorta
import bo.pollosrrj.app.ui.horaCorta
import kotlinx.coroutines.delay
import androidx.compose.foundation.layout.padding

private const val REFRESCO_MS = 15_000L

@Composable
private fun TarjetaPedido(p: PedidoDto, resumen: String, onClick: () -> Unit) {
    val resaltado = p.estado == "listo"
    Card(
        modifier = Modifier.fillMaxWidth().clickable { onClick() },
        colors = CardDefaults.cardColors(containerColor = if (resaltado) Color(0xFFF3FAF3) else Color.White),
    ) {
        Column(Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text("N° ${p.id} · ${p.entregaTexto}", style = MaterialTheme.typography.titleMedium)
                Text(p.estadoTexto, color = colorEstado(p.estado), style = MaterialTheme.typography.titleSmall)
            }
            Text(resumen, style = MaterialTheme.typography.bodyMedium)
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text("${horaCorta(p.horaPedido)} · ${p.canalTexto}", style = MaterialTheme.typography.bodySmall)
                Text(bs(p.total), style = MaterialTheme.typography.titleSmall)
            }
        }
    }
}

private fun resumenLineas(p: PedidoDto): String =
    p.detalles?.joinToString(", ") { "${it.cantidad} ${it.nombre}" } ?: ""

// ---------------------------------------------------------------------------------------------
// Pedidos del día (M14)
// ---------------------------------------------------------------------------------------------
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PedidosDiaPantalla(vm: PedidosViewModel, onAtras: () -> Unit, onDetalle: (Int) -> Unit, onNuevo: () -> Unit) {
    // Se actualiza solo cada 15 segundos mientras la pantalla está abierta.
    LaunchedEffect(Unit) {
        while (true) {
            vm.cargar()
            delay(REFRESCO_MS)
        }
    }
    Pantalla(
        "Pedidos del día",
        onAtras,
        acciones = { TextButton(onClick = { vm.cargar() }) { Text("Actualizar") } },
    ) { pad ->
        Cuerpo(pad) {
            if (vm.fecha.isNotEmpty()) Text("Fecha de trabajo: ${fechaCorta(vm.fecha)}", style = MaterialTheme.typography.bodyMedium)
            Row(Modifier.horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                listOf(
                    null to "Todos",
                    "pendiente" to "Pendiente",
                    "en_preparacion" to "En preparación",
                    "listo" to "Listo",
                    "entregado" to "Entregado",
                ).forEach { (valor, texto) ->
                    FilterChip(selected = vm.filtro == valor, onClick = { vm.filtrar(valor) }, label = { Text(texto) })
                }
            }
            MensajeError(vm.error) { vm.cargar() }
            if (vm.cargando && vm.pedidos.isEmpty()) Cargando()
            if (!vm.cargando && vm.pedidos.isEmpty() && vm.error == null) Text("No hay pedidos en esta jornada.")
            vm.pedidos.forEach { p -> TarjetaPedido(p, p.zona?.let { "Delivery · $it" } ?: p.entregaTexto) { onDetalle(p.id) } }
            Button(onClick = onNuevo, modifier = Modifier.fillMaxWidth()) { Text("Nuevo pedido") }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Detalle de un pedido (M15). `origen` = "pedidos" (caja) o "cocina": decide qué botón se muestra.
// ---------------------------------------------------------------------------------------------
@Composable
fun DetallePantalla(vm: DetalleViewModel, origen: String, sesion: Sesion, onAtras: () -> Unit) {
    val p = vm.pedido
    Pantalla("Pedido${p?.let { " N° ${it.id}" } ?: ""}", onAtras) { pad ->
        Cuerpo(pad) {
            if (p == null) {
                if (vm.cargando) Cargando()
                MensajeError(vm.error) { vm.cargar() }
                return@Cuerpo
            }
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(p.estadoTexto, color = colorEstado(p.estado), style = MaterialTheme.typography.titleLarge)
                Text(horaCorta(p.horaPedido), style = MaterialTheme.typography.titleMedium)
            }
            Tarjeta {
                p.detalles?.forEach { d -> FilaValor("${d.cantidad} × ${d.nombre}", bs(d.subtotal)) }
                FilaValor("Subtotal", bs(p.subtotal))
                if (p.costoDelivery > 0) FilaValor("Moto${p.zona?.let { " · $it" } ?: ""}${if (p.hayLluvia) " (lluvia)" else ""}", bs(p.costoDelivery))
                FilaValor("TOTAL", bs(p.total), grande = true)
            }
            Tarjeta {
                FilaValor("Canal", p.canalTexto)
                FilaValor("Entrega", p.entregaTexto)
                p.clienteNombre?.let { FilaValor("Cliente", it) }
                p.clienteTelefono?.let { FilaValor("Teléfono", it) }
                FilaValor("Pago", if (p.metodoPago == "qr") "QR" else "Efectivo")
                if (p.cambio != null) FilaValor("Cambio dado", bs(p.cambio))
            }
            MensajeError(vm.error)

            if (origen == "cocina" && sesion.tieneRol("Cocina", "Propietaria")) {
                if (p.estado == "pendiente") Button(onClick = { vm.iniciar() }, enabled = !vm.cargando, modifier = Modifier.fillMaxWidth()) { Text("Iniciar preparación") }
                if (p.estado == "en_preparacion") Button(onClick = { vm.listo() }, enabled = !vm.cargando, modifier = Modifier.fillMaxWidth()) { Text("Marcar como listo") }
            }
            if (origen == "pedidos" && sesion.tieneRol("Cajera", "Propietaria")) {
                if (p.estado == "listo") Button(onClick = { vm.entregar() }, enabled = !vm.cargando, modifier = Modifier.fillMaxWidth()) { Text("Entregar al cliente o al motoquero") }
                if (p.estado == "pendiente" || p.estado == "en_preparacion") Text("Cocina todavía no lo marcó como listo.", style = MaterialTheme.typography.bodyMedium)
            }
            OutlinedButton(onClick = onAtras, modifier = Modifier.fillMaxWidth()) { Text("Volver") }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Cola de cocina (M18)
// ---------------------------------------------------------------------------------------------
@Composable
fun CocinaPantalla(vm: CocinaViewModel, onAtras: () -> Unit, onDetalle: (Int) -> Unit) {
    LaunchedEffect(Unit) {
        while (true) {
            vm.cargar()
            delay(REFRESCO_MS)
        }
    }
    Pantalla(
        "Cola de cocina",
        onAtras,
        acciones = { TextButton(onClick = { vm.cargar() }) { Text("Actualizar") } },
    ) { pad ->
        Cuerpo(pad) {
            Text("Ordenados por hora de llegada: el primero de la lista es el más antiguo.", style = MaterialTheme.typography.bodyMedium)
            MensajeError(vm.error) { vm.cargar() }
            if (vm.cargando && vm.cola.isEmpty()) Cargando()
            if (!vm.cargando && vm.cola.isEmpty() && vm.error == null) Text("No hay pedidos pendientes. ¡Todo al día!")
            vm.cola.forEach { p ->
                TarjetaPedido(
                    p,
                    "${resumenLineas(p)} · espera ${p.minutosEspera ?: 0} min",
                ) { onDetalle(p.id) }
            }
        }
    }
}
