package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.OutlinedTextField
import bo.pollosrrj.app.ui.Boton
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
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.R
import bo.pollosrrj.app.data.PedidoDto
import bo.pollosrrj.app.data.ProductoDto
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.Contador
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.Desplegable
import bo.pollosrrj.app.ui.Dibujo
import bo.pollosrrj.app.ui.Ilustrado
import bo.pollosrrj.app.ui.DialogoCajaCerrada
import bo.pollosrrj.app.ui.FichaDinero
import bo.pollosrrj.app.ui.FilaCheck
import bo.pollosrrj.app.ui.FilaValor
import bo.pollosrrj.app.ui.MensajeError
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.PedidoViewModel
import bo.pollosrrj.app.ui.Tarjeta
import bo.pollosrrj.app.ui.TarjetaOpcion
import bo.pollosrrj.app.ui.bs
import bo.pollosrrj.app.ui.dibujoProducto
import bo.pollosrrj.app.ui.etiquetaDinero
import bo.pollosrrj.app.ui.fechaCorta
import bo.pollosrrj.app.ui.num
import kotlin.math.roundToInt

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
fun PlatosPantalla(vm: PedidoViewModel, puedeAbrirCaja: Boolean, onAtras: () -> Unit, onSiguiente: () -> Unit, onAbrirCaja: () -> Unit) {
    LaunchedEffect(Unit) { vm.cargarMenu() }
    // M31: sin caja abierta no se registra la venta. "No" vuelve a la pantalla anterior.
    if (vm.cajaCerrada) {
        DialogoCajaCerrada(
            puedeAbrir = puedeAbrirCaja,
            onSi = { vm.cajaCerrada = false; onAbrirCaja() },
            onNo = { vm.cajaCerrada = false; onAtras() },
        )
    }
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

/** Platos en dos columnas con su dibujo, nombre y precio (SCRUM-51). Un toque suma uno; "x2" indica cuántos van. */
@Composable
private fun CuadriculaPlatos(vm: PedidoViewModel, lista: List<ProductoDto>) {
    lista.chunked(2).forEach { fila ->
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.Bottom) {
            fila.forEach { p ->
                val n = vm.platos[p.id] ?: 0
                TarjetaOpcion(
                    titulo = p.nombreCorto,
                    detalle = bs(p.precio),
                    imagen = dibujoProducto(p.imagen, p.nombre),
                    elegida = n > 0,
                    marca = if (n > 0) "x$n" else null,
                    tamanoImagen = 76.dp,
                    onClick = { vm.cambiarPlato(p.id, 1) },
                    modifier = Modifier.weight(1f),
                )
            }
            if (fila.size == 1) Spacer(Modifier.weight(1f))
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Paso 2 (M06): pura papa, puro arroz y extras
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
                val opciones = when {
                    menu.recargoPuraPapa != null && menu.recargoPuroArroz != null -> "Pura papa o puro arroz"
                    menu.recargoPuraPapa != null -> "Pura papa"
                    menu.recargoPuroArroz != null -> "Puro arroz"
                    else -> null
                }
                if (pollos.isNotEmpty() && opciones != null) {
                    Text("$opciones (pollo económico)", fontWeight = FontWeight.Bold)
                    pollos.forEach { p -> PresaConOpciones(vm, p, menu.recargoPuraPapa, menu.recargoPuroArroz) }
                }
                Text("Porciones y salsas extra", fontWeight = FontWeight.Bold)
                Tarjeta {
                    menu.extras.forEach { e ->
                        val n = vm.extras[e.id] ?: 0
                        Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                            dibujoProducto(e.imagen, e.nombre)?.let { Dibujo(it, 52.dp) }
                            Column(Modifier.weight(1f)) {
                                Text(e.nombre, fontWeight = FontWeight.Bold)
                                Text("+${bs(e.precio)}", style = MaterialTheme.typography.bodySmall)
                            }
                            Contador(n, onMenos = { vm.cambiarExtra(e.id, -1) }, onMas = { vm.cambiarExtra(e.id, 1) }, maximo = 20)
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

/** Una presa pedida: cuántas van con pura papa y cuántas con puro arroz; el resto va normal. */
@Composable
private fun PresaConOpciones(vm: PedidoViewModel, p: ProductoDto, recargoPapa: Double?, recargoArroz: Double?) {
    val pedidas = vm.platos[p.id] ?: 0
    val papa = vm.puraPapa[p.id] ?: 0
    val arroz = vm.puroArroz[p.id] ?: 0
    val normales = vm.presasNormales(p.id)

    Tarjeta {
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            dibujoProducto(p.imagen, p.nombre)?.let { Dibujo(it, 52.dp) }
            Column {
                Text("${p.nombreCorto} · pidió $pedidas", fontWeight = FontWeight.Bold)
                Text(if (normales == 1) "1 normal" else "$normales normales", style = MaterialTheme.typography.bodySmall)
            }
        }
        if (recargoPapa != null) {
            FilaOpcion(R.drawable.ilu_papas, "Pura papa (+${bs(recargoPapa)})", papa, maximo = papa + normales,
                onMenos = { vm.cambiarPuraPapa(p.id, -1) }, onMas = { vm.cambiarPuraPapa(p.id, 1) })
        }
        if (recargoArroz != null) {
            FilaOpcion(R.drawable.ilu_arroz, "Puro arroz (+${bs(recargoArroz)})", arroz, maximo = arroz + normales,
                onMenos = { vm.cambiarPuroArroz(p.id, -1) }, onMas = { vm.cambiarPuroArroz(p.id, 1) })
        }
    }
}

@Composable
private fun FilaOpcion(imagen: Int, texto: String, valor: Int, maximo: Int, onMenos: () -> Unit, onMas: () -> Unit) {
    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        Dibujo(imagen, 32.dp)
        Text(texto, modifier = Modifier.weight(1f))
        Contador(valor, onMenos = onMenos, onMas = onMas, maximo = maximo)
    }
}

private data class BotonDibujo(val valor: String, val texto: String, val imagen: Int)

/** Opciones en una fila, cada una con su dibujo. */
@Composable
private fun OpcionesConDibujo(opciones: List<BotonDibujo>, elegido: String?, onElegir: (String) -> Unit) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        opciones.forEach { o ->
            TarjetaOpcion(
                titulo = o.texto,
                imagen = o.imagen,
                elegida = o.valor == elegido,
                onClick = { onElegir(o.valor) },
                modifier = Modifier.weight(1f),
            )
        }
    }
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
            OpcionesConDibujo(
                listOf(
                    BotonDibujo("presencial", "Presencial", R.drawable.ilu_presencial),
                    BotonDibujo("telefono", "Telefónico", R.drawable.ilu_telefono),
                    BotonDibujo("whatsapp", "WhatsApp", R.drawable.ilu_mensaje),
                ),
                vm.tipoPedido,
            ) { vm.tipoPedido = it }

            Text("Tipo de entrega", fontWeight = FontWeight.Bold)
            OpcionesConDibujo(
                listOf(
                    BotonDibujo("llevar", "Llevar", R.drawable.ilu_llevar),
                    BotonDibujo("mesa", "Mesa", R.drawable.ilu_mesa),
                    BotonDibujo("delivery", "Delivery", R.drawable.ilu_moto),
                ),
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
                Ilustrado(R.drawable.ilu_moto, tamano = 88.dp)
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
// Cobro (M11 efectivo, M12 QR, M33 mixto). La app no muestra ningún QR: solo registra cuánto se pagó por cada medio.
// ---------------------------------------------------------------------------------------------
@Composable
fun CobroPantalla(vm: PedidoViewModel, puedeAbrirCaja: Boolean, onAtras: () -> Unit, onRegistrado: () -> Unit, onAbrirCaja: () -> Unit) {
    val total = vm.calculo?.total ?: 0.0
    // En centavos para comparar sin errores de redondeo.
    val totalCentavos = (total * 100).roundToInt()
    val recibido = vm.recibidoCentavos
    val alcanza = recibido > 0 && recibido >= totalCentavos
    val mixto = vm.montoMixto
    val mixtoValido = vm.mixtoValido(total)

    // El método de pago empieza en "Efectivo", como en el mockup M11.
    LaunchedEffect(Unit) { if (vm.metodoPago == null) vm.metodoPago = "efectivo" }

    // La caja se pudo cerrar mientras se armaba el pedido.
    if (vm.cajaCerrada) {
        DialogoCajaCerrada(
            puedeAbrir = puedeAbrirCaja,
            onSi = { vm.cajaCerrada = false; onAbrirCaja() },
            onNo = { vm.cajaCerrada = false; onAtras() },
        )
    }

    Pantalla("Cobrar pedido", onAtras) { pad ->
        Cuerpo(pad) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text("Total a cobrar", fontWeight = FontWeight.Bold)
                Text(bs(total), style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
            }

            Text("Método de pago", fontWeight = FontWeight.Bold)
            OpcionesConDibujo(
                listOf(
                    BotonDibujo("efectivo", "Efectivo", R.drawable.ilu_monedas),
                    BotonDibujo("qr", "QR", R.drawable.ilu_qr),
                    BotonDibujo("mixto", "Mixto", R.drawable.ilu_mixto),
                ),
                vm.metodoPago,
            ) {
                vm.metodoPago = it
                vm.error = null
            }

            if (vm.metodoPago == "efectivo") {
                BilletesRecibidos(vm, totalCentavos)
            }
            if (vm.metodoPago == "qr") {
                Tarjeta {
                    Text("Pago por QR", fontWeight = FontWeight.Bold)
                    Text("El cliente paga por QR (fuera de la app).")
                    Text("La app solo registra que se pagó por QR.")
                }
                Text("Confirme cuando el cliente haya pagado", style = MaterialTheme.typography.bodySmall)
            }
            if (vm.metodoPago == "mixto") {
                Text("Monto que entrega en efectivo (Bs)", fontWeight = FontWeight.Bold)
                OutlinedTextField(
                    value = vm.efectivoMixto,
                    onValueChange = { vm.efectivoMixto = it; vm.error = null },
                    singleLine = true,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
                    modifier = Modifier.fillMaxWidth(),
                )
                if (mixto != null && mixtoValido) {
                    Tarjeta {
                        Text("Saldo a cobrar por QR", fontWeight = FontWeight.Bold)
                        Text(bs(total - mixto), style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
                    }
                    Text("${num(mixto)} en efectivo + ${num(total - mixto)} por QR = ${num(total)}")
                } else if (vm.efectivoMixto.isNotBlank()) {
                    MensajeError("El efectivo debe ser mayor que Bs 0 y menor que el total (${bs(total)}).")
                }
                Text("La app solo registra el método y los montos.", style = MaterialTheme.typography.bodySmall)
            }

            MensajeError(vm.error)
            if (vm.cargando) {
                Cargando()
            } else {
                Boton(
                    onClick = { vm.cobrar(onRegistrado) },
                    enabled = when (vm.metodoPago) {
                        "qr" -> true
                        "efectivo" -> alcanza
                        "mixto" -> mixtoValido
                        else -> false
                    },
                    modifier = Modifier.fillMaxWidth().height(52.dp),
                ) {
                    Text(
                        when (vm.metodoPago) {
                            "qr" -> "Confirmar pago por QR y enviar a cocina"
                            "mixto" -> "Confirmar pago mixto y enviar a cocina"
                            else -> "Confirmar cobro y enviar a cocina"
                        },
                    )
                }
            }
        }
    }
}

/**
 * M11 y M32: se marca cuántos billetes y monedas de cada denominación entrega el cliente.
 * Se muestra el total recibido y el cambio; si no alcanza, cuánto falta.
 */
@Composable
private fun BilletesRecibidos(vm: PedidoViewModel, totalCentavos: Int) {
    val denominaciones = vm.menu?.denominaciones ?: emptyList()
    val recibido = vm.recibidoCentavos

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Text("Billetes y monedas que entrega", fontWeight = FontWeight.Bold, modifier = Modifier.weight(1f))
        if (recibido > 0) TextButton(onClick = { vm.quitarBilletes() }) { Text("Borrar") }
    }
    Text("Toque el billete o la moneda, o use + y −.", style = MaterialTheme.typography.bodySmall)

    // Dos columnas, como en el mockup: billetes a la izquierda y monedas a la derecha.
    val mitad = (denominaciones.size + 1) / 2
    for (i in 0 until mitad) {
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
            FilaDinero(vm, denominaciones[i])
            denominaciones.getOrNull(i + mitad)?.let { FilaDinero(vm, it) }
        }
    }

    Tarjeta {
        FilaValor("Total recibido", bs(recibido / 100.0), negrita = true)
        when {
            recibido == 0 -> Text("Marque lo que entrega el cliente.")
            recibido >= totalCentavos -> {
                Text("Cambio a devolver", fontWeight = FontWeight.Bold)
                Text(bs((recibido - totalCentavos) / 100.0), style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
            }
            else -> {
                Text("No alcanza", color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.Bold)
                Text(
                    "Faltan ${bs((totalCentavos - recibido) / 100.0)}",
                    color = MaterialTheme.colorScheme.error,
                    style = MaterialTheme.typography.headlineMedium,
                    fontWeight = FontWeight.Bold,
                )
            }
        }
    }
    if (vm.esDelivery) {
        Text("En delivery, marque los billetes con los que el cliente avisa que pagará (para el cambio).", style = MaterialTheme.typography.bodySmall)
    }
}

/** [billete] − cantidad + */
@Composable
private fun FilaDinero(vm: PedidoViewModel, centavos: Int) {
    val n = vm.billetes[centavos] ?: 0
    Row(verticalAlignment = Alignment.CenterVertically) {
        Box(Modifier.width(64.dp), contentAlignment = Alignment.Center) {
            FichaDinero(centavos, onClick = { vm.cambiarBillete(centavos, 1) })
        }
        Spacer(Modifier.width(4.dp))
        BotonClaro(
            onClick = { vm.cambiarBillete(centavos, -1) },
            enabled = n > 0,
            contentPadding = PaddingValues(0.dp),
            modifier = Modifier.size(32.dp),
        ) { Text("−") }
        Text("$n", modifier = Modifier.width(28.dp), textAlign = TextAlign.Center, fontWeight = if (n > 0) FontWeight.Bold else null)
        Boton(
            onClick = { vm.cambiarBillete(centavos, 1) },
            contentPadding = PaddingValues(0.dp),
            modifier = Modifier.size(32.dp),
        ) { Text("+") }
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
                Ilustrado(R.drawable.ilu_listo)
                Text("Pedido N° ${p.id}", style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
                Text("Estado: ${p.estadoTexto}", fontWeight = FontWeight.Bold)
                p.tiempoEsperaMin?.let {
                    Text("Espera estimada: $it min (arroz agotado)", color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.Bold)
                }
                Tarjeta {
                    Text("Comanda", fontWeight = FontWeight.Bold)
                    Text("Canal: ${p.canalTexto} · Entrega: ${p.entregaTexto}")
                    p.zona?.let { Text("Barrio: $it" + if (p.hayLluvia) " (lluvia activada)" else "") }
                    Text("Pago: " + textoPago(p))
                    textoBilletes(p)?.let { Text("Recibido: ${bs(p.montoRecibido ?: 0.0)} ($it)") }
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

/** "1 × Bs 50 · 2 × Bs 10", o null si el pedido no tiene billetes marcados. */
internal fun textoBilletes(p: PedidoDto): String? =
    p.billetes?.takeIf { it.isNotEmpty() }?.joinToString(" · ") { "${it.cantidad} × ${etiquetaDinero(it.denominacion)}" }

/** "efectivo · Cambio: Bs 3", "QR" o "mixto · Bs 20 en efectivo y Bs 37 por QR". */
internal fun textoPago(p: PedidoDto): String = when (p.metodoPago) {
    "qr" -> "QR"
    "mixto" -> "mixto · ${bs(p.montoEfectivo ?: 0.0)} en efectivo y ${bs(p.montoQr ?: 0.0)} por QR"
    "efectivo" -> "efectivo" + (p.cambio?.let { " · Cambio: ${bs(it)}" } ?: "")
    else -> "—"
}
