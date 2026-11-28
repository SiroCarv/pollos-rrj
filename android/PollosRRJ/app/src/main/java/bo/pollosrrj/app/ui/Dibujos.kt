package bo.pollosrrj.app.ui

import androidx.annotation.DrawableRes
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Outline
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.Shape
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.Density
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.LayoutDirection
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.R

/**
 * Un dibujo de res/drawable (ilu_*). Para usar una foto propia basta con cambiar el archivo
 * ilu_nombre.xml por ilu_nombre.png o .jpg: aquí no se toca nada.
 */
@Composable
fun Dibujo(@DrawableRes imagen: Int, tamano: Dp, modifier: Modifier = Modifier) {
    Image(painterResource(imagen), contentDescription = null, modifier = modifier.size(tamano))
}

/**
 * Dibujo de un producto según su campo "imagen" (SCRUM-51). Si el servidor no lo manda (base sin actualizar),
 * se reconoce por el nombre. Un producto que la app no conoce devuelve null y muestra solo nombre y precio.
 */
@DrawableRes
fun dibujoProducto(imagen: String?, nombre: String): Int? = when (imagen ?: claveDibujo(nombre)) {
    "pierna" -> R.drawable.ilu_pierna
    "ala" -> R.drawable.ilu_ala
    "contra" -> R.drawable.ilu_contra
    "pecho" -> R.drawable.ilu_pecho
    "hamburguesa" -> R.drawable.ilu_hamburguesa
    "salchipapa" -> R.drawable.ilu_salchipapa
    "papas" -> R.drawable.ilu_papas
    "arroz" -> R.drawable.ilu_arroz
    "salsa" -> R.drawable.ilu_salsa
    else -> null
}

/** El dibujo que le toca a cada producto del menú según su nombre. */
private fun claveDibujo(nombre: String): String? = when (nombre) {
    "Pollo económico pierna" -> "pierna"
    "Pollo económico ala" -> "ala"
    "Pollo económico contra" -> "contra"
    "Pollo económico pecho" -> "pecho"
    "Hamburguesa" -> "hamburguesa"
    "Salchipapa" -> "salchipapa"
    "Porción de papa" -> "papas"
    "Porción de arroz" -> "arroz"
    "Salsa extra" -> "salsa"
    else -> null
}

/** Toldo rojo y amarillo bajo la barra superior, como en la web. */
@Composable
fun Toldo() {
    Canvas(Modifier.fillMaxWidth().height(10.dp)) {
        val ancho = 20.dp.toPx()
        var x = 0f
        var i = 0
        while (x < size.width) {
            // Media luna: la mitad inferior de un óvalo.
            drawArc(
                color = if (i % 2 == 0) Rojo else Amarillo,
                startAngle = 0f,
                sweepAngle = 180f,
                useCenter = true,
                topLeft = Offset(x, -size.height),
                size = Size(ancho, size.height * 2),
            )
            x += ancho
            i++
        }
    }
}

/** Borde de abajo en zigzag, como un ticket. */
object FormaTicket : Shape {
    override fun createOutline(size: Size, layoutDirection: LayoutDirection, density: Density): Outline {
        val diente = with(density) { 14.dp.toPx() }
        val alto = with(density) { 6.dp.toPx() }
        val esquina = with(density) { 12.dp.toPx() }
        val dientes = (size.width / diente).toInt().coerceAtLeast(1)
        val paso = size.width / dientes
        val camino = Path().apply {
            moveTo(0f, esquina)
            quadraticTo(0f, 0f, esquina, 0f)
            lineTo(size.width - esquina, 0f)
            quadraticTo(size.width, 0f, size.width, esquina)
            lineTo(size.width, size.height - alto)
            for (i in 0 until dientes) {
                val derecha = size.width - i * paso
                lineTo(derecha - paso / 2, size.height)
                lineTo(derecha - paso, size.height - alto)
            }
            close()
        }
        return Outline.Generic(camino)
    }
}

/** Franja oscura con un dibujo: caja cerrada, caja abierta, saludo. */
@Composable
fun Banner(@DrawableRes imagen: Int, titulo: String, detalle: String? = null) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(16.dp))
            .background(Tinta)
            .padding(14.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(14.dp),
    ) {
        Dibujo(imagen, 60.dp)
        Column(verticalArrangement = Arrangement.spacedBy(2.dp)) {
            Text(titulo, color = Papel, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleMedium)
            if (detalle != null) Text(detalle, color = CremaSuave, style = MaterialTheme.typography.bodySmall)
        }
    }
}

/** Dibujo centrado con un texto: listas vacías y avisos de "listo". */
@Composable
fun Ilustrado(@DrawableRes imagen: Int, texto: String? = null, tamano: Dp = 96.dp) {
    Column(
        modifier = Modifier.fillMaxWidth().padding(vertical = 8.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        Dibujo(imagen, tamano)
        if (texto != null) Text(texto, textAlign = TextAlign.Center, color = GrisCalido)
    }
}

/** Opción del inicio: mosaico amarillo con su dibujo, como los módulos del panel web. */
@Composable
fun Modulo(texto: String, @DrawableRes imagen: Int, onClick: () -> Unit, modifier: Modifier = Modifier) {
    Column(
        modifier = modifier
            .clip(RoundedCornerShape(18.dp))
            .background(Brush.linearGradient(listOf(AmarilloClaro, Amarillo, Color(0xFFF4AA00))))
            .clickable { onClick() }
            .padding(horizontal = 8.dp, vertical = 14.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        Dibujo(imagen, 72.dp)
        Text(texto, fontWeight = FontWeight.Bold, color = AmarilloTinta, textAlign = TextAlign.Center, minLines = 2)
    }
}
