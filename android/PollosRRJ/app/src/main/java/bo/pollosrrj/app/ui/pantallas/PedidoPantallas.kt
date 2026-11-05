package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.data.ProductoDto
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.Contador
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.FilaValor
import bo.pollosrrj.app.ui.MensajeError
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.PedidoViewModel
import bo.pollosrrj.app.ui.Tarjeta
import bo.pollosrrj.app.ui.bs
import bo.pollosrrj.app.ui.fechaCorta

// ---------------------------------------------------------------------------------------------
// Paso 1 (M05): platos
// ---------------------------------------------------------------------------------------------
@Composable
fun PlatosPantalla(vm: PedidoViewModel, onAtras: () -> Unit, onSiguiente: () -> Unit) {
    LaunchedEffect(Unit) { vm.cargarMenu() }
    Pantalla("Nuevo pedido · Platos", onAtras) { pad ->
        Cuerpo(pad) {
            val menu = vm.menu
            if (menu == null) {
                if (vm.cargando) Cargando()
                MensajeError(vm.error) { vm.cargarMenu() }
            } else {
                Text("Pollo económico", style = MaterialTheme.typography.titleMedium)
                menu.platos.filter { it.categoria == "Pollo" }.forEach { FilaPlato(vm, it) }
                Text("Otros platos", style = MaterialTheme.typography.titleMedium)
                menu.platos.filter { it.categoria != "Pollo" }.forEach { FilaPlato(vm, it) }

                if (vm.cantidadPlatos == 0) Text("Toque al menos un plato para continuar.", style = MaterialTheme.typography.bodyMedium)
                Button(onClick = onSiguiente, enabled = vm.cantidadPlatos > 0, modifier = Modifier.fillMaxWidth()) {
                    Text("Siguiente · ${vm.cantidadPlatos} plato(s)")
                }
            }
        }
    }
}

@Composable
private fun FilaPlato(vm: PedidoViewModel, p: ProductoDto) {
    Tarjeta {
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
            Column1(p.nombreCorto, bs(p.precio))
            Contador(vm.platos[p.id] ?: 0, { vm.cambiarPlato(p.id, -1) }, { vm.cambiarPlato(p.id, 1) })
        }
    }
}

@Composable
private fun Column1(titulo: String, detalle: String) {
    Column {
        Text(titulo, style = MaterialTheme.typography.titleMedium)
        Text(detalle, style = MaterialTheme.typography.bodyMedium)
    }
}

// ---------------------------------------------------------------------------------------------
// Paso 2 (M06): pura papa y extras
// ---------------------------------------------------------------------------------------------
@Composable
fun ExtrasPantalla(vm: PedidoViewModel, onAtras: () -> Unit, onSiguiente: () -> Unit) {
    val menu = vm.menu
    Pantalla("Nuevo pedido · Extras", onAtras) { pad ->
        Cuerpo(pad) {
            if (menu == null) {
                Cargando()
                return@Cuerpo
            }
            val pollos = menu.platos.filter { it.categoria == "Pollo" && (vm.platos[it.id] ?: 0) > 0 }
            if (pollos.isNotEmpty()) {
                Text("Pura papa (+${bs(menu.recargoPuraPapa)} c/u)", style = MaterialTheme.typography.titleMedium)
                Text("Solo para el pollo económico: cambia el arroz por más papa.", style = MaterialTheme.typography.bodyMedium)
                pollos.forEach { p ->
                    Tarjeta {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Column1(p.nombreCorto, "de ${vm.platos[p.id]} pedido(s)")
                            Contador(
                                vm.puraPapa[p.id] ?: 0,
                                { vm.cambiarPuraPapa(p.id, -1) },
                                { vm.cambiarPuraPapa(p.id, 1) },
                                maximo = vm.platos[p.id] ?: 0,
                            )
                        }
                    }
                }
            }
            Text("Porciones extra", style = MaterialTheme.typography.titleMedium)
            menu.extras.forEach { e ->
                Tarjeta {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                        Column1(e.nombre, bs(e.precio))
                        Contador(vm.extras[e.id] ?: 0, { vm.cambiarExtra(e.id, -1) }, { vm.cambiarExtra(e.id, 1) }, maximo = 20)
                    }
                }
            }
            Button(onClick = onSiguiente, modifier = Modifier.fillMaxWidth()) { Text("Siguiente") }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Paso 3 (M07): canal y tipo de entrega
// ---------------------------------------------------------------------------------------------
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CanalPantalla(vm: PedidoViewModel, onAtras: () -> Unit, onSiguiente: () -> Unit) {
    var faltan by rememberSaveable { mutableStateOf(false) }
    Pantalla("Nuevo pedido · Canal", onAtras) { pad ->
        Cuerpo(pad) {
            Text("¿Por dónde llegó el pedido?", style = MaterialTheme.typography.titleMedium)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                listOf("presencial" to "Presencial", "telefono" to "Telefónico", "whatsapp" to "WhatsApp").forEach { (valor, texto) ->
                    FilterChip(selected = vm.tipoPedido == valor, onClick = { vm.tipoPedido = valor }, label = { Text(texto) })
                }
            }
            Text("Tipo de entrega", style = MaterialTheme.typography.titleMedium)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                listOf("llevar" to "Llevar", "mesa" to "Mesa", "delivery" to "Delivery").forEach { (valor, texto) ->
                    FilterChip(selected = vm.tipoEntrega == valor, onClick = { vm.elegirEntrega(valor) }, label = { Text(texto) })
                }
            }
            OutlinedTextField(
                value = vm.clienteNombre,
                onValueChange = { vm.clienteNombre = it },
                label = { Text("Nombre del cliente (opcional)") },
                singleLine = true,
                modifier = Modifier.fillMaxWidth(),
            )
            OutlinedTextField(
                value = vm.clienteTelefono,
                onValueChange = { vm.clienteTelefono = it },
                label = { Text("Teléfono (opcional)") },
                singleLine = true,
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                modifier = Modifier.fillMaxWidth(),
            )
            if (faltan) MensajeError("Elija el canal y el tipo de entrega para continuar.")
            Button(
                onClick = {
                    if (vm.tipoPedido == null || vm.tipoEntrega == null) faltan = true else onSiguiente()
                },
                modifier = Modifier.fillMaxWidth(),
            ) { Text("Siguiente") }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Paso 4 (M08 y M09): barrio y lluvia
// ---------------------------------------------------------------------------------------------
@Composable
fun DeliveryPantalla(vm: PedidoViewModel, onAtras: () -> Unit, onSiguiente: () -> Unit) {
    val menu = vm.menu
    var avisoBarrio by rememberSaveable { mutableStateOf(false) }

    Pantalla("Nuevo pedido · Barrio y lluvia", onAtras) { pad ->
        Cuerpo(pad) {
            if (menu == null) {
                Cargando()
                return@Cuerpo
            }
            Text("Barrio de entrega", style = MaterialTheme.typography.titleMedium)
            menu.zonas.forEach { z ->
                val elegido = vm.zonaId == z.id
                Card(
                    modifier = Modifier.fillMaxWidth().clickable { vm.zonaId = z.id },
                    colors = CardDefaults.cardColors(containerColor = if (elegido) Color(0xFFFFE9DA) else Color.White),
                ) {
                    Row(
                        Modifier.fillMaxWidth().padding(14.dp),
                        horizontalArrangement = Arrangement.SpaceBetween,
                    ) {
                        Text(z.nombre, style = MaterialTheme.typography.titleMedium)
                        Text("Moto ${bs(z.tarifaBase)}")
                    }
                }
            }
            val zona = menu.zonas.firstOrNull { it.id == vm.zonaId }
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text("Está lloviendo (+${bs(zona?.recargoLluvia ?: 1.0)})")
                Switch(checked = vm.lluvia, onCheckedChange = { vm.lluvia = it })
            }
            Button(
                onClick = { if (vm.zonaId == null) avisoBarrio = true else onSiguiente() },
                modifier = Modifier.fillMaxWidth(),
            ) { Text("Ver resumen") }
        }
    }

    // M09: aviso cuando es delivery y falta el barrio (flujo alterno de CU-10)
    if (avisoBarrio) {
        AlertDialog(
            onDismissRequest = { avisoBarrio = false },
            title = { Text("Falta el barrio") },
            text = { Text("El pedido es delivery. Elija el barrio para calcular la tarifa de la moto antes de continuar.") },
            confirmButton = { TextButton(onClick = { avisoBarrio = false }) { Text("Elegir barrio") } },
        )
    }
}

// ---------------------------------------------------------------------------------------------
// Resumen (M10)
// ---------------------------------------------------------------------------------------------
@Composable
fun ResumenPantalla(vm: PedidoViewModel, onAtras: () -> Unit, onCobrar: () -> Unit) {
    LaunchedEffect(Unit) { vm.calcular() }
    Pantalla("Resumen del pedido", onAtras) { pad ->
        Cuerpo(pad) {
            val c = vm.calculo
            if (c == null) {
                if (vm.cargando) Cargando()
                MensajeError(vm.error) { vm.calcular() }
            } else {
                Tarjeta {
                    c.lineas.forEach { l -> FilaValor("${l.cantidad} × ${l.nombre}", bs(l.subtotal)) }
                    FilaValor("Subtotal", bs(c.subtotal))
                    if (c.zona != null) {
                        FilaValor("Moto · ${c.zona}", bs(c.tarifa))
                        if (c.recargoLluvia > 0) FilaValor("Recargo por lluvia", bs(c.recargoLluvia))
                    }
                    FilaValor("TOTAL", bs(c.total), grande = true)
                }
                Text("Fecha de trabajo: ${fechaCorta(c.fechaTrabajo)}", style = MaterialTheme.typography.bodyMedium)
                Button(onClick = onCobrar, modifier = Modifier.fillMaxWidth()) { Text("Cobrar ${bs(c.total)}") }
                OutlinedButton(onClick = onAtras, modifier = Modifier.fillMaxWidth()) { Text("Editar pedido") }
            }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Cobro (M11 efectivo, M12 QR)
// ---------------------------------------------------------------------------------------------
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CobroPantalla(vm: PedidoViewModel, onAtras: () -> Unit, onRegistrado: () -> Unit) {
    val total = vm.calculo?.total ?: 0.0
    var texto by rememberSaveable { mutableStateOf("") }
    val billete = vm.billete
    val alcanza = billete != null && billete >= total

    Pantalla("Cobro", onAtras) { pad ->
        Cuerpo(pad) {
            Tarjeta { FilaValor("Total a cobrar", bs(total), grande = true) }

            Text("¿Cómo paga el cliente?", style = MaterialTheme.typography.titleMedium)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                FilterChip(selected = vm.metodoPago == "efectivo", onClick = { vm.metodoPago = "efectivo" }, label = { Text("Efectivo") })
                FilterChip(selected = vm.metodoPago == "qr", onClick = { vm.metodoPago = "qr" }, label = { Text("QR") })
            }

            if (vm.metodoPago == "efectivo") {
                Text("Billete que entrega el cliente", style = MaterialTheme.typography.titleMedium)
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    vm.menu?.billetes?.forEach { b ->
                        FilterChip(
                            selected = vm.billete == b.toDouble(),
                            onClick = { vm.billete = b.toDouble(); texto = "" },
                            label = { Text("$b") },
                        )
                    }
                }
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    FilterChip(selected = vm.billete == total, onClick = { vm.billete = total; texto = "" }, label = { Text("Exacto") })
                }
                OutlinedTextField(
                    value = texto,
                    onValueChange = {
                        texto = it
                        vm.billete = it.replace(',', '.').toDoubleOrNull()
                    },
                    label = { Text("Otro monto (Bs)") },
                    singleLine = true,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
                    modifier = Modifier.fillMaxWidth(),
                )
                if (billete != null) {
                    if (alcanza) {
                        Tarjeta { FilaValor("Cambio a devolver", bs(billete - total), grande = true) }
                    } else {
                        MensajeError("El billete no alcanza para cubrir el total de ${bs(total)}.")
                    }
                }
            }
            if (vm.metodoPago == "qr") {
                Tarjeta { Text("Confirme que el pago por QR ya llegó antes de registrar el pedido.") }
            }

            MensajeError(vm.error)
            if (vm.cargando) {
                Cargando()
            } else {
                Button(
                    onClick = { vm.cobrar(onRegistrado) },
                    enabled = vm.metodoPago == "qr" || (vm.metodoPago == "efectivo" && alcanza),
                    modifier = Modifier.fillMaxWidth(),
                ) { Text("Confirmar cobro") }
            }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Pedido registrado (M13)
// ---------------------------------------------------------------------------------------------
@Composable
fun RegistradoPantalla(vm: PedidoViewModel, onNuevo: () -> Unit, onInicio: () -> Unit) {
    val p = vm.registrado
    Pantalla("Pedido registrado") { pad ->
        Cuerpo(pad) {
            if (p == null) {
                Text("No hay un pedido reciente.")
            } else {
                Text("Pedido N° ${p.id}", style = MaterialTheme.typography.headlineMedium, color = MaterialTheme.colorScheme.primary)
                Text("Enviado a cocina · estado ${p.estadoTexto}")
                Tarjeta {
                    FilaValor("Total", bs(p.total))
                    FilaValor("Pago", if (p.metodoPago == "qr") "QR" else "Efectivo")
                    if (p.cambio != null) FilaValor("Cambio", bs(p.cambio))
                    FilaValor("Entrega", p.entregaTexto + (p.zona?.let { " · $it" } ?: ""))
                }
            }
            Button(onClick = onNuevo, modifier = Modifier.fillMaxWidth()) { Text("Nuevo pedido") }
            OutlinedButton(onClick = onInicio, modifier = Modifier.fillMaxWidth()) { Text("Ir al inicio") }
        }
    }
}
