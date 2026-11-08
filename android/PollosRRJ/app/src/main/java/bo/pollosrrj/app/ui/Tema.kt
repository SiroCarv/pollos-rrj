package bo.pollosrrj.app.ui

import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Shapes
import androidx.compose.material3.Typography
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp

// Misma paleta que el panel web (public/css/estilos.css).
val Naranja = Color(0xFFD9480F)
val NaranjaOsc = Color(0xFFB83A0A)
val Dorado = Color(0xFFF2A71B)
val Crema = Color(0xFFFFF8F0)
val Espresso = Color(0xFF2A1A14)
val GrisCalido = Color(0xFF6B5B53)
val Borde = Color(0xFFE6D9CE)
/** Fondo de lo elegido: igual al enlace activo del menú web. */
val Durazno = Color(0xFFFFE9DA)

private val Colores = lightColorScheme(
    primary = Naranja,
    onPrimary = Color.White,
    secondary = Dorado,
    onSecondary = Espresso,
    background = Crema,
    onBackground = Espresso,
    surface = Color.White,
    onSurface = Espresso,
    surfaceVariant = Color(0xFFFBF3EA),
    onSurfaceVariant = GrisCalido,
    outline = Borde,
    error = Color(0xFF9B1C1C),
)

// Esquinas redondeadas como en la web (botones y campos 10, tarjetas 12).
private val Formas = Shapes(
    extraSmall = RoundedCornerShape(10.dp),
    small = RoundedCornerShape(10.dp),
    medium = RoundedCornerShape(12.dp),
    large = RoundedCornerShape(14.dp),
    extraLarge = RoundedCornerShape(16.dp),
)

// Botones en negrita, como los de la web.
private val Tipografia = Typography().let { t ->
    t.copy(labelLarge = t.labelLarge.copy(fontWeight = FontWeight.Bold))
}

@Composable
fun PollosTema(contenido: @Composable () -> Unit) {
    MaterialTheme(colorScheme = Colores, shapes = Formas, typography = Tipografia, content = contenido)
}
