package bo.pollosrrj.app.ui

import androidx.annotation.DrawableRes
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.IntrinsicSize
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.RowScope
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxHeight
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.selection.selectable
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Checkbox
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.window.Dialog
import bo.pollosrrj.app.R
import java.util.Locale

/** 67.0 -> "Bs 67"; 67.5 -> "Bs 67.50" */
fun bs(valor: Double): String =
    if (valor % 1.0 == 0.0) "Bs ${valor.toLong()}" else "Bs ${String.format(Locale.US, "%.2f", valor)}"

/** 67.0 -> "67"; 67.5 -> "67.50" (sin "Bs", para frases como "Billete 100 − total 67"). */
fun num(valor: Double): String =
    if (valor % 1.0 == 0.0) "${valor.toLong()}" else String.format(Locale.US, "%.2f", valor)

/** Hora actual del teléfono, "20:52". */
fun horaActual(): String = java.text.SimpleDateFormat("HH:mm", Locale.US).format(java.util.Date())

/** Respaldo de la fecha de trabajo (mismo corte de las 06:00 que el servidor) cuando la API no la entrega. */
fun fechaTrabajoLocal(): String {
    val c = java.util.Calendar.getInstance()
    if (c.get(java.util.Calendar.HOUR_OF_DAY) < 6) c.add(java.util.Calendar.DAY_OF_MONTH, -1)
    return java.text.SimpleDateFormat("yyyy-MM-dd", Locale.US).format(c.time)
}

/** 7 -> "hace 7 min"; 75 -> "hace 1 h 15 min"; 3000 -> "hace 2 d". */
fun haceTexto(min: Int): String = when {
    min < 60 -> "hace $min min"
    min < 1440 -> "hace ${min / 60} h ${min % 60} min"
    else -> "hace ${min / 1440} d"
}

/** "2026-11-05" -> "05/11/2026" */
fun fechaCorta(iso: String): String {
    val p = iso.take(10).split("-")
    return if (p.size == 3) "${p[2]}/${p[1]}/${p[0]}" else iso
}

/** "2026-11-05T17:56:45-04:00" -> "17:56" (el servidor ya envía la hora de Bolivia). */
fun horaCorta(iso: String): String = if (iso.length >= 16) iso.substring(11, 16) else iso

/** Pantalla con barra superior y contenido con scroll. */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun Pantalla(
    titulo: String,
    onAtras: (() -> Unit)? = null,
    acciones: @Composable RowScope.() -> Unit = {},
    contenido: @Composable (PaddingValues) -> Unit,
) {
    Scaffold(
        topBar = {
            Column {
                TopAppBar(
                    title = { Text(titulo, fontWeight = FontWeight.Bold) },
                    navigationIcon = {
                        if (onAtras != null) {
                            TextButton(onClick = onAtras, colors = ButtonDefaults.textButtonColors(contentColor = Amarillo)) {
                                Text("<", fontWeight = FontWeight.Bold)
                            }
                        }
                    },
                    actions = acciones,
                    // Barra oscura con toldo, como la cabecera del panel web.
                    colors = TopAppBarDefaults.topAppBarColors(
                        containerColor = Tinta,
                        titleContentColor = Papel,
                        navigationIconContentColor = Amarillo,
                        actionIconContentColor = Papel,
                    ),
                )
                Toldo()
            }
        },
        containerColor = MaterialTheme.colorScheme.background,
        content = contenido,
    )
}

/** Columna con scroll y separación estándar. */
@Composable
fun Cuerpo(pad: PaddingValues, contenido: @Composable () -> Unit) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(pad)
            .padding(horizontal = 16.dp, vertical = 12.dp)
            .verticalScroll(rememberScrollState()),
        verticalArrangement = Arrangement.spacedBy(12.dp),
    ) {
        contenido()
    }
}

@Composable
fun Cargando() {
    Box(Modifier.fillMaxWidth().padding(24.dp), contentAlignment = Alignment.Center) { CircularProgressIndicator() }
}

@Composable
fun MensajeError(texto: String?, onReintentar: (() -> Unit)? = null) {
    if (texto == null) return
    Card(
        colors = CardDefaults.cardColors(containerColor = Color(0xFFFDECEA)),
        border = BorderStroke(1.dp, Color(0xFFF5C2BE)),
    ) {
        Column(Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
            Text(texto, color = MaterialTheme.colorScheme.error)
            if (onReintentar != null) TextButton(onClick = onReintentar) { Text("Reintentar") }
        }
    }
}

/** Tarjeta tipo ticket (borde inferior en zigzag). */
@Composable
fun Tarjeta(modifier: Modifier = Modifier, contenido: @Composable () -> Unit) {
    Card(
        modifier = modifier.fillMaxWidth(),
        shape = FormaTicket,
        colors = CardDefaults.cardColors(containerColor = Papel),
        elevation = CardDefaults.cardElevation(defaultElevation = 3.dp),
    ) {
        Column(
            Modifier.padding(start = 14.dp, end = 14.dp, top = 14.dp, bottom = 18.dp),
            verticalArrangement = Arrangement.spacedBy(6.dp),
        ) { contenido() }
    }
}

/** Tarjeta con franja de color a la izquierda, para ver de un vistazo el estado de un pedido. */
@Composable
fun TarjetaBorde(franja: Color, modifier: Modifier = Modifier, contenido: @Composable () -> Unit) {
    Card(
        modifier = modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = Papel),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
    ) {
        Row(Modifier.height(IntrinsicSize.Min)) {
            Box(Modifier.width(7.dp).fillMaxHeight().background(franja))
            Column(Modifier.weight(1f).padding(14.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) { contenido() }
        }
    }
}

// ---------- Botones con la forma y los colores del panel web ----------
private val FormaBoton = RoundedCornerShape(12.dp)

/** Botón principal: amarillo con letra oscura (como `.boton` de la web). */
@Composable
fun Boton(
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    contentPadding: PaddingValues = ButtonDefaults.ContentPadding,
    content: @Composable RowScope.() -> Unit,
) {
    Button(
        onClick = onClick,
        modifier = modifier,
        enabled = enabled,
        shape = FormaBoton,
        colors = ButtonDefaults.buttonColors(containerColor = Amarillo, contentColor = AmarilloTinta),
        contentPadding = contentPadding,
        content = content,
    )
}

/** Botón secundario: blanco con borde suave (como `.boton--claro` de la web). */
@Composable
fun BotonClaro(
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    contentPadding: PaddingValues = ButtonDefaults.ContentPadding,
    content: @Composable RowScope.() -> Unit,
) {
    OutlinedButton(
        onClick = onClick,
        modifier = modifier,
        enabled = enabled,
        shape = FormaBoton,
        colors = ButtonDefaults.outlinedButtonColors(containerColor = Papel, contentColor = Tinta),
        border = BorderStroke(1.5.dp, Borde),
        contentPadding = contentPadding,
        content = content,
    )
}

/** Opción elegida: fondo oscuro con letra amarilla. */
@Composable
fun BotonElegido(
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    contentPadding: PaddingValues = ButtonDefaults.ContentPadding,
    content: @Composable RowScope.() -> Unit,
) {
    Button(
        onClick = onClick,
        modifier = modifier,
        shape = FormaBoton,
        colors = ButtonDefaults.buttonColors(containerColor = Tinta, contentColor = Amarillo),
        border = BorderStroke(1.5.dp, Tinta),
        contentPadding = contentPadding,
        content = content,
    )
}

/** Fila "texto ........ valor". */
@Composable
fun FilaValor(texto: String, valor: String, grande: Boolean = false, negrita: Boolean = false) {
    val estilo = if (grande) MaterialTheme.typography.titleMedium else MaterialTheme.typography.bodyMedium
    val peso = if (negrita) FontWeight.Bold else null
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
        Text(texto, style = estilo, fontWeight = peso)
        Text(valor, style = estilo, fontWeight = peso)
    }
}

@Composable
fun Contador(valor: Int, onMenos: () -> Unit, onMas: () -> Unit, maximo: Int = 50) {
    Row(verticalAlignment = Alignment.CenterVertically) {
        BotonClaro(
            onClick = onMenos,
            enabled = valor > 0,
            contentPadding = PaddingValues(0.dp),
            modifier = Modifier.size(40.dp),
        ) { Text("−") }
        Text(
            "$valor",
            modifier = Modifier.width(36.dp),
            textAlign = TextAlign.Center,
            style = MaterialTheme.typography.titleMedium,
        )
        Boton(
            onClick = onMas,
            enabled = valor < maximo,
            contentPadding = PaddingValues(0.dp),
            modifier = Modifier.size(40.dp),
        ) { Text("+") }
    }
}

/** Botones de opción en una fila (como los selectores de los mockups). El elegido va relleno. */
@Composable
fun Segmentos(opciones: List<Pair<String, String>>, elegido: String?, onElegir: (String) -> Unit) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        opciones.forEach { (valor, texto) ->
            if (valor == elegido) {
                BotonElegido(
                    onClick = { onElegir(valor) },
                    modifier = Modifier.weight(1f),
                    contentPadding = PaddingValues(horizontal = 4.dp),
                ) { Text(texto, maxLines = 1) }
            } else {
                BotonClaro(
                    onClick = { onElegir(valor) },
                    modifier = Modifier.weight(1f),
                    contentPadding = PaddingValues(horizontal = 4.dp),
                ) { Text(texto, maxLines = 1) }
            }
        }
    }
}

/**
 * Opción grande con su dibujo arriba y el texto abajo (platos, canal, entrega y forma de pago).
 * La elegida se ve amarilla con borde oscuro. `marca` es la etiqueta de la esquina, por ejemplo "x2".
 */
@Composable
fun TarjetaOpcion(
    titulo: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    @DrawableRes imagen: Int? = null,
    detalle: String? = null,
    elegida: Boolean = false,
    marca: String? = null,
    tamanoImagen: Dp = 64.dp,
) {
    val forma = RoundedCornerShape(14.dp)
    Box(
        modifier = modifier
            .clip(forma)
            .background(if (elegida) AmarilloClaro else Papel)
            .border(if (elegida) 3.dp else 1.5.dp, if (elegida) Tinta else Borde, forma)
            .selectable(selected = elegida, onClick = onClick, role = Role.Button),
    ) {
        Column(
            Modifier.fillMaxWidth().padding(horizontal = 4.dp, vertical = 10.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(4.dp),
        ) {
            if (imagen != null) Dibujo(imagen, tamanoImagen)
            Text(titulo, color = Tinta, fontWeight = FontWeight.Bold, textAlign = TextAlign.Center, maxLines = 2, style = MaterialTheme.typography.bodyMedium)
            if (detalle != null) Text(detalle, color = Tinta, textAlign = TextAlign.Center, style = MaterialTheme.typography.bodySmall)
        }
        if (marca != null) {
            Text(
                marca,
                color = Amarillo,
                fontWeight = FontWeight.Bold,
                modifier = Modifier.align(Alignment.TopEnd).padding(6.dp).background(Tinta, RoundedCornerShape(50)).padding(horizontal = 8.dp, vertical = 2.dp),
            )
        }
    }
}

/** 20000 -> "Bs 200"; 50 -> "Bs 0,50" */
fun etiquetaDinero(centavos: Int): String =
    if (centavos >= 100) "Bs ${centavos / 100}" else "Bs 0,${centavos.toString().padStart(2, '0')}"

/** Dibujo genérico de un billete (rectángulo) o de una moneda (círculo) con su valor. Un toque suma uno. */
@Composable
fun FichaDinero(centavos: Int, onClick: () -> Unit, modifier: Modifier = Modifier) {
    val esBillete = centavos >= 1000
    val forma = if (esBillete) RoundedCornerShape(6.dp) else CircleShape
    Box(
        modifier = modifier
            .size(width = if (esBillete) 62.dp else 46.dp, height = if (esBillete) 38.dp else 46.dp)
            .clip(forma)
            .background(if (esBillete) Color(0xFFD5ECDB) else AmarilloClaro)
            .border(2.dp, if (esBillete) Verde else Color(0xFFA8581C), forma)
            .clickable(onClickLabel = "Sumar ${etiquetaDinero(centavos)}", onClick = onClick),
        contentAlignment = Alignment.Center,
    ) {
        Text(
            if (esBillete) etiquetaDinero(centavos) else etiquetaDinero(centavos).removePrefix("Bs "),
            color = Tinta,
            fontWeight = FontWeight.Bold,
            maxLines = 1,
            style = MaterialTheme.typography.bodySmall,
        )
    }
}

/** Lista desplegable de una sola elección. `opciones` = (valor, etiqueta). */
@Composable
fun Desplegable(texto: String, opciones: List<Pair<String?, String>>, onElegir: (String?) -> Unit) {
    var abierto by remember { mutableStateOf(false) }
    Box(Modifier.fillMaxWidth()) {
        BotonClaro(onClick = { abierto = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text(texto)
                Text("▾")
            }
        }
        DropdownMenu(expanded = abierto, onDismissRequest = { abierto = false }) {
            opciones.forEach { (valor, etiqueta) ->
                DropdownMenuItem(
                    text = { Text(etiqueta) },
                    onClick = {
                        abierto = false
                        onElegir(valor)
                    },
                )
            }
        }
    }
}

/** Fila con casilla: "[x] texto". `extra` va a la derecha (por ejemplo un botón "+"). */
@Composable
fun FilaCheck(texto: String, marcado: Boolean, onCambio: (Boolean) -> Unit, extra: @Composable () -> Unit = {}) {
    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        Checkbox(checked = marcado, onCheckedChange = onCambio)
        Text(texto, modifier = Modifier.weight(1f))
        extra()
    }
}

/** Color del borde/estado de un pedido, igual que en la web. */
fun colorEstado(estado: String): Color = when (estado) {
    "pendiente" -> Amarillo
    "en_preparacion" -> Rojo
    "listo" -> Verde
    else -> Color(0xFF9D9184)
}

/** M31: sin una caja abierta no se registran ventas. */
@Composable
fun DialogoCajaCerrada(puedeAbrir: Boolean, onSi: () -> Unit, onNo: () -> Unit) {
    Dialog(onDismissRequest = onNo) {
        Card(shape = RoundedCornerShape(18.dp), colors = CardDefaults.cardColors(containerColor = Papel)) {
            Column(Modifier.padding(20.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Ilustrado(R.drawable.ilu_luna, tamano = 88.dp)
                Text("Caja cerrada", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                Text("No hay una caja abierta, así que la venta no se registra.")
                if (puedeAbrir) {
                    Text("¿Quiere ir a abrir la caja?")
                    Boton(onClick = onSi, modifier = Modifier.fillMaxWidth().height(48.dp)) { Text("Sí, ir a la apertura de caja") }
                    BotonClaro(onClick = onNo, modifier = Modifier.fillMaxWidth().height(48.dp)) { Text("No") }
                } else {
                    // Un rol con pedidos pero sin el módulo de caja (SCRUM-49).
                    Text("Pida que abran la caja para registrar ventas.")
                    Boton(onClick = onNo, modifier = Modifier.fillMaxWidth().height(48.dp)) { Text("Entendido") }
                }
            }
        }
    }
}
