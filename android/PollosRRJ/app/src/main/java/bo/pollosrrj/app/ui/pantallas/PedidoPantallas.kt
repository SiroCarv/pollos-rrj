package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.size
import androidx.compose.material3.AlertDialog
import bo.pollosrrj.app.ui.Boton
import bo.pollosrrj.app.ui.BotonElegido
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import bo.pollosrrj.app.ui.BotonClaro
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
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.data.ProductoDto
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.Desplegable
import bo.pollosrrj.app.ui.FilaCheck
import bo.pollosrrj.app.ui.FilaValor
import bo.pollosrrj.app.ui.MensajeError
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.PedidoViewModel
import bo.pollosrrj.app.ui.Segmentos
import bo.pollosrrj.app.ui.Tarjeta
import bo.pollosrrj.app.ui.bs
import bo.pollosrrj.app.ui.fechaCorta
import bo.pollosrrj.app.ui.num

/** Atrás | Siguiente, lado a lado, como en los mockups M06, M07 y M08. */
@Composable
private fun BotonesAtrasSiguiente(onAtras: () -> Unit, siguiente: String, onSiguiente: () -> Unit) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
        BotonClaro(onClick = onAtras, modifier = Modifier.weight(1f).height(48.dp)) { Text("Atrás") }
        Boton(onClick = onSiguiente, modifier = Modifier.weight(1f).height(48.dp)) { Text(siguiente) }
    }
}

// ---------------------------------------------------------------------------------------------
// Paso 1 (M05): platos. Un toque agrega el plato con su precio fijo.
// ---------------------------------------------------------------------------------------------
@Composable
fun PlatosPantalla(vm: PedidoViewModel, onAtras: () -> Unit, onSiguiente: () -> Unit) {
    LaunchedEffect(Unit) { vm.cargarMenu() }
    Pantalla("Nuevo pedido · 1 de 4", onAtras) { pad ->
        Cuerpo(pad) {
            val menu = vm.menu
            if (menu == null) {
                if (vm.cargando) Cargando()
                MensajeError(vm.error) { vm.cargarMenu() }
            } else {
                Text("Pollo económico", fontWeight = FontWeight.Bold)
                CuadriculaPlatos(vm, menu.platos.filter { it.categoria == "Pollo" })
                Text("Hamburguesas y salchipapas", fontWeight = FontWeight.Bold)
                CuadriculaPlatos(vm, menu.platos.filter { it.categoria != "Pollo" })

                Tarjeta {
                    Text("Pedido actual", fontWeight = FontWeight.Bold)
                    menu.platos.filter { (vm.platos[it.id] ?: 0) > 0 }.forEach { p ->
                        val n = vm.platos[p.id] ?: 0
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Text("${p.nombreCorto} x$n")
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Text(bs(p.precio * n))
                                // Quitar una unidad (necesario para corregir un toque equivocado).
                                TextButton(
                                    onClick = { vm.cambiarPlato(p.id, -1) },
                                    contentPadding = PaddingValues(0.dp),
                                    modifier = Modifier.size(40.dp),
                                ) { Text("−") }
                            }
                        }
                    }
                    HorizontalDivider()
                    FilaValor("Subtotal", bs(vm.totalPlatosLocal), negrita = true)
                    Text("Toque de nuevo un plato para sumar otro", style = MaterialTheme.typography.bodySmall)
                }

                Boton(
                    onClick = onSiguiente,
                    enabled = vm.cantidadPlatos > 0,
                    modifier = Modifier.fillMaxWidth().height(48.dp),
                ) { Text("Siguiente: extras") }
            }
        }
    }
}

/** Botones de plato en dos columnas; el que ya está en el pedido se ve relleno. */
@Composable
private fun CuadriculaPlatos(vm: PedidoViewModel, lista: List<ProductoDto>) {
    lista.chunked(2).forEach { fila ->
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            fila.forEach { p ->
                val etiqueta = "${p.nombreCorto}  ${bs(p.precio)}"
                if ((vm.platos[p.id] ?: 0) > 0) {
                    BotonElegido(
                        onClick = { vm.cambiarPlato(p.id, 1) },
                        modifier = Modifier.weight(1f).height(48.dp),
                        contentPadding = PaddingValues(horizontal = 4.dp),
                    ) { Text(etiqueta, maxLines = 1) }
                } else {
                    BotonClaro(
                        onClick = { vm.cambiarPlato(p.id, 1) },
                        modifier = Modifier.weight(1f).height(48.dp),
                        contentPadding = PaddingValues(horizontal = 4.dp),
                    ) { Text(etiqueta, maxLines = 1) }
                }
            }
            if (fila.size == 1) Spacer(Modifier.weight(1f))
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Paso 2 (M06): pura papa y extras
// ---------------------------------------------------------------------------------------------
@Composable
fun ExtrasPantalla(vm: PedidoViewModel, onAtras: () -> Unit, onSiguiente: () -> Unit) {
    val menu = vm.menu
    Pantalla("Nuevo pedido · 2 de 4", onAtras) { pad ->
        Cuerpo(pad) {
            if (menu == null) {
                Cargando()
            } else {
                val pollos = menu.platos.filter { it.categoria == "Pollo" && (vm.platos[it.id] ?: 0) > 0 }
                if (pollos.isNotEmpty()) {
                    Text("Pura papa (solo pollo económico)", fontWeight = FontWeight.Bold)
                    Tarjeta {
                        pollos.forEach { p ->
                            val pedidos = vm.platos[p.id] ?: 0
                            val conPapa = vm.puraPapa[p.id] ?: 0
                            FilaCheck(
                                texto = "${p.nombreCorto}: pura papa (+${bs(menu.recargoPuraPapa)})" + if (conPapa > 1) " ×$conPapa" else "",
                                marcado = conPapa > 0,
                                onCambio = { marcado -> vm.cambiarPuraPapa(p.id, if (marcado) 1 else -conPapa) },
                            ) {
                                // Solo aparece si pidió varias unidades del mismo pollo y quiere más de una con pura papa.
                                if (conPapa in 1 until pedidos) MasPequeno { vm.cambiarPuraPapa(p.id, 1) }
                            }
                        }
                    }
                }
                Text("Porciones y salsas extra", fontWeight = FontWeight.Bold)
                Tarjeta {
                    menu.extras.forEach { e ->
                        val n = vm.extras[e.id] ?: 0
                        FilaCheck(
                            texto = "${e.nombre} (+${bs(e.precio)})" + if (n > 1) " ×$n" else "",
                            marcado = n > 0,
                            onCambio = { marcado -> vm.cambiarExtra(e.id, if (marcado) 1 else -n) },
                        ) {
                            if (n in 1 until 20) MasPequeno { vm.cambiarExtra(e.id, 1) }
                        }
                    }
                }

                HorizontalDivider()
                FilaValor("Platos", bs(vm.totalPlatosLocal))
                FilaValor("Extras", bs(vm.totalExtrasLocal))
                FilaValor("Subtotal", bs(vm.subtotalLocal), negrita = true)

                BotonesAtrasSiguiente(onAtras, "Siguiente", onSiguiente)
            }
        }
    }
}

/** Botón "+" pequeño para sumar otra unidad cuando una casilla ya está marcada. */
@Composable
private fun MasPequeno(onClick: () -> Unit) {
    TextButton(onClick = onClick, contentPadding = PaddingValues(0.dp), modifier = Modifier.size(40.dp)) { Text("+") }
}

// ---------------------------------------------------------------------------------------------
// Paso 3 (M07): canal y tipo de entrega
// ---------------------------------------------------------------------------------------------
@Composable
fun CanalPantalla(vm: PedidoViewModel, onAtras: () -> Unit, onSiguiente: () -> Unit) {
    var faltan by rememberSaveable { mutableStateOf(false) }
    Pantalla("Nuevo pedido · 3 de 4", onAtras) { pad ->
        Cuerpo(pad) {
            Text("¿Por qué canal llegó el pedido?", fontWeight = FontWeight.Bold)
            Segmentos(
                listOf("presencial" to "Presencial", "telefono" to "Telefónico", "whatsapp" to "WhatsApp"),
                vm.tipoPedido,
            ) { vm.tipoPedido = it }

            Text("Tipo de entrega", fontWeight = FontWeight.Bold)
            Segmentos(
                listOf("llevar" to "Llevar", "mesa" to "Mesa", "delivery" to "Delivery"),
                vm.tipoEntrega,
            ) { vm.elegirEntrega(it) }

            if (vm.tipoPedido != null || vm.tipoEntrega != null) {
                Tarjeta {
                    Text("Comanda:", fontWeight = FontWeight.Bold)
                    Text(listOf(vm.canalTexto, vm.entregaTexto).filter { it.isNotEmpty() }.joinToString(" · "))
                }
            }
            if (vm.esDelivery) Text("Delivery pide el barrio en el siguiente paso", style = MaterialTheme.typography.bodySmall)
            if (faltan) MensajeError("Elija el canal y el tipo de entrega para continuar.")

            BotonesAtrasSiguiente(onAtras, "Siguiente") {
                if (vm.tipoPedido == null || vm.tipoEntrega == null) faltan = true else onSiguiente()
            }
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

    Pantalla("Nuevo pedido · 4 de 4", onAtras) { pad ->
        Cuerpo(pad) {
            if (menu == null) {
                Cargando()
            } else {
                val zona = menu.zonas.firstOrNull { it.id == vm.zonaId }
                Text("Barrio de entrega", fontWeight = FontWeight.Bold)
                Desplegable(
                    texto = zona?.let { "${it.nombre} · ${bs(it.tarifaBase)}" } ?: "Seleccione un barrio",
                    opciones = menu.zonas.map { it.id.toString() to "${it.nombre} · ${bs(it.tarifaBase)}" },
                ) { vm.zonaId = it?.toIntOrNull() }

                val tarifas = menu.zonas.groupBy { it.tarifaBase }.toSortedMap().entries
                    .joinToString(" · ") { e -> "${unirNombres(e.value.map { z -> z.nombre })} ${bs(e.key)}" }
                Text("Tarifas: $tarifas", style = MaterialTheme.typography.bodySmall)

                val recargoZona = zona?.recargoLluvia ?: 1.0
                Tarjeta {
                    FilaCheck("Lluvia (recargo +${bs(recargoZona)})", vm.lluvia, { vm.lluvia = it })
                }

                val tarifa = zona?.tarifaBase ?: 0.0
                val recargo = if (vm.lluvia) (zona?.recargoLluvia ?: 0.0) else 0.0
                HorizontalDivider()
                FilaValor("Subtotal", bs(vm.subtotalLocal))
                FilaValor(if (zona != null) "Tarifa de moto (${zona.nombre})" else "Tarifa de moto", bs(tarifa))
                FilaValor("Recargo de lluvia", bs(recargo))
                FilaValor("Total", bs(vm.subtotalLocal + tarifa + recargo), negrita = true)

                BotonesAtrasSiguiente(onAtras, "Ver resumen") {
                    if (vm.zonaId == null) avisoBarrio = true else onSiguiente()
                }
            }
        }
    }

    // M09: aviso cuando es delivery y falta el barrio (flujo alterno de CU-10)
    if (avisoBarrio) {
        AlertDialog(
            onDismissRequest = { avisoBarrio = false },
            title = { Text("Falta el barrio") },
            text = { Text("El pedido es delivery. Elija el barrio para calcular la tarifa de la moto antes de continuar.") },
            confirmButton = { TextButton(onClick = { avisoBarrio = false }) { Text("Entendido") } },
        )
    }
}

/** ["Villa Sol 1", "Villa Sol 2"] -> "Villa Sol 1 y Villa Sol 2" */
private fun unirNombres(n: List<String>): String =
    if (n.size <= 1) n.firstOrNull() ?: "" else n.dropLast(1).joinToString(", ") + " y " + n.last()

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
                Text("Pedido nuevo · ${vm.canalTexto} · ${vm.entregaTexto}", fontWeight = FontWeight.Bold)
                Text((c.zona?.let { "Barrio: $it · " } ?: "") + "Fecha de trabajo: ${fechaCorta(c.fechaTrabajo)}")
                HorizontalDivider()
                c.lineas.forEach { l ->
                    FilaValor(if (l.cantidad > 1) "${l.cantidad} × ${l.nombre}" else l.nombre, bs(l.subtotal))
                }
                HorizontalDivider()
                FilaValor("Subtotal", bs(c.subtotal), negrita = true)
                if (c.zona != null) {
                    FilaValor("Tarifa de moto (${c.zona})", bs(c.tarifa))
                    FilaValor("Recargo de lluvia", bs(c.recargoLluvia))
                }
                Tarjeta {
                    Text("TOTAL A INFORMAR AL CLIENTE", fontWeight = FontWeight.Bold)
                    Text(bs(c.total), style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
                }
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                    BotonClaro(onClick = onAtras, modifier = Modifier.weight(1f).height(48.dp)) { Text("Editar") }
                    Boton(onClick = onCobrar, modifier = Modifier.weight(1f).height(48.dp)) { Text("Cobrar") }
                }
            }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Cobro (M11 efectivo, M12 QR). La app no muestra ningún QR: solo registra que se pagó por QR.
// ---------------------------------------------------------------------------------------------
@Composable
fun CobroPantalla(vm: PedidoViewModel, onAtras: () -> Unit, onRegistrado: () -> Unit) {
    val total = vm.calculo?.total ?: 0.0
    val billete = vm.billete
    val alcanza = billete != null && billete >= total

    // El método de pago empieza en "Efectivo", como en el mockup M11.
    LaunchedEffect(Unit) { if (vm.metodoPago == null) vm.metodoPago = "efectivo" }

    Pantalla("Cobrar pedido", onAtras) { pad ->
        Cuerpo(pad) {
            Text("Total a cobrar", fontWeight = FontWeight.Bold)
            Text(bs(total), style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)

            Text("Método de pago", fontWeight = FontWeight.Bold)
            Segmentos(listOf("efectivo" to "Efectivo", "qr" to "QR"), vm.metodoPago) { vm.metodoPago = it }

            if (vm.metodoPago == "efectivo") {
                Text("Billete recibido (Bs)", fontWeight = FontWeight.Bold)
                Segmentos(
                    (vm.menu?.billetes ?: emptyList()).map { it.toString() to it.toString() },
                    billete?.let { num(it) },
                ) { vm.billete = it.toDouble() }
                if (billete != null) {
                    if (alcanza) {
                        Tarjeta {
                            Text("Cambio a devolver", fontWeight = FontWeight.Bold)
                            Text(bs(billete - total), style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
                        }
                        Text(
                            "Billete ${num(billete)} − total ${num(total)} = cambio ${num(billete - total)}",
                            style = MaterialTheme.typography.bodySmall,
                        )
                    } else {
                        MensajeError("El billete no alcanza para cubrir el total de ${bs(total)}.")
                    }
                }
            }
            if (vm.metodoPago == "qr") {
                Tarjeta {
                    Text("Pago por QR", fontWeight = FontWeight.Bold)
                    Text("El cliente paga por QR (fuera de la app).")
                    Text("La app solo registra que se pagó por QR.")
                }
                Text("Confirme cuando el cliente haya pagado", style = MaterialTheme.typography.bodySmall)
            }

            MensajeError(vm.error)
            if (vm.cargando) {
                Cargando()
            } else {
                Boton(
                    onClick = { vm.cobrar(onRegistrado) },
                    enabled = vm.metodoPago == "qr" || (vm.metodoPago == "efectivo" && alcanza),
                    modifier = Modifier.fillMaxWidth().height(52.dp),
                ) {
                    Text(if (vm.metodoPago == "qr") "Confirmar pago por QR y enviar a cocina" else "Confirmar cobro y enviar a cocina")
                }
            }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Pedido registrado (M13)
// ---------------------------------------------------------------------------------------------
@Composable
fun RegistradoPantalla(vm: PedidoViewModel, onNuevo: () -> Unit, onPedidos: () -> Unit) {
    val p = vm.registrado
    Pantalla("Pedido registrado") { pad ->
        Cuerpo(pad) {
            if (p == null) {
                Text("No hay un pedido reciente.")
            } else {
                Text("Pedido N° ${p.id}", style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
                Text("Estado: ${p.estadoTexto}", fontWeight = FontWeight.Bold)
                Tarjeta {
                    Text("Comanda", fontWeight = FontWeight.Bold)
                    Text("Canal: ${p.canalTexto} · Entrega: ${p.entregaTexto}")
                    p.zona?.let { Text("Barrio: $it" + if (p.hayLluvia) " (lluvia activada)" else "") }
                    Text(
                        "Pago: " + (if (p.metodoPago == "qr") "QR" else "efectivo") +
                            (p.cambio?.let { " · Cambio: ${bs(it)}" } ?: ""),
                    )
                    Text("Fecha de trabajo: ${fechaCorta(p.fechaTrabajo)}")
                    Text("Total cobrado: ${bs(p.total)}", fontWeight = FontWeight.Bold)
                }
                Text("Enviado a la cola de cocina")
            }
            Spacer(Modifier.height(24.dp))
            Boton(onClick = onNuevo, modifier = Modifier.fillMaxWidth().height(52.dp)) { Text("Nuevo pedido") }
            BotonClaro(onClick = onPedidos, modifier = Modifier.fillMaxWidth().height(48.dp)) { Text("Ver pedidos del día") }
        }
    }
}
