package bo.pollosrrj.app.ui

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.RowScope
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import java.util.Locale

/** 67.0 -> "Bs 67"; 67.5 -> "Bs 67.50" */
fun bs(valor: Double): String =
    if (valor % 1.0 == 0.0) "Bs ${valor.toLong()}" else "Bs ${String.format(Locale.US, "%.2f", valor)}"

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
            TopAppBar(
                title = { Text(titulo) },
                navigationIcon = {
                    if (onAtras != null) TextButton(onClick = onAtras) { Text("‹ Atrás") }
                },
                actions = acciones,
            )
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
    Card(colors = CardDefaults.cardColors(containerColor = Color(0xFFFDECEA))) {
        Column(Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
            Text(texto, color = MaterialTheme.colorScheme.error)
            if (onReintentar != null) TextButton(onClick = onReintentar) { Text("Reintentar") }
        }
    }
}

@Composable
fun Tarjeta(modifier: Modifier = Modifier, contenido: @Composable () -> Unit) {
    Card(
        modifier = modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = Color.White),
    ) {
        Column(Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) { contenido() }
    }
}

/** Fila "texto ........ valor". */
@Composable
fun FilaValor(texto: String, valor: String, grande: Boolean = false) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
        Text(texto, style = if (grande) MaterialTheme.typography.titleMedium else MaterialTheme.typography.bodyMedium)
        Text(valor, style = if (grande) MaterialTheme.typography.titleMedium else MaterialTheme.typography.bodyMedium)
    }
}

@Composable
fun Contador(valor: Int, onMenos: () -> Unit, onMas: () -> Unit, maximo: Int = 50) {
    Row(verticalAlignment = Alignment.CenterVertically) {
        OutlinedButton(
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
        Button(
            onClick = onMas,
            enabled = valor < maximo,
            contentPadding = PaddingValues(0.dp),
            modifier = Modifier.size(40.dp),
        ) { Text("+") }
    }
}

/** Color del borde/estado de un pedido, igual que en la web. */
fun colorEstado(estado: String): Color = when (estado) {
    "pendiente" -> Color(0xFFF2A900)
    "en_preparacion" -> Color(0xFFD9541E)
    "listo" -> Color(0xFF2E7D32)
    else -> Color(0xFF8A7B72)
}
