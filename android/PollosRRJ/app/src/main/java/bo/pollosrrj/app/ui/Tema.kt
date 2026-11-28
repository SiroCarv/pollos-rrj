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

// Misma paleta que el panel web (public/css/estilos.css): amarillo fritura, rojo chile, tinta y papel.
val Tinta = Color(0xFF1D1611)
val TintaTexto = Color(0xFF241B14)
val Amarillo = Color(0xFFFFC21A)
val AmarilloClaro = Color(0xFFFFD964)
val AmarilloTinta = Color(0xFF2B1D00)
val Rojo = Color(0xFFC3281C)
val Verde = Color(0xFF1C7A43)
val Papel = Color(0xFFFFFEF8)
val Fondo = Color(0xFFEEEDE8)
val GrisCalido = Color(0xFF6F665C)
val Borde = Color(0xFFD9D3C6)
/** Letra suave sobre fondo oscuro. */
val CremaSuave = Color(0xFFE8DCC6)

private val Colores = lightColorScheme(
    // El rojo queda para texto, casillas y cargando; los botones principales van en amarillo (ver Boton).
    primary = Rojo,
    onPrimary = Color.White,
    secondary = Amarillo,
    onSecondary = AmarilloTinta,
    background = Fondo,
    onBackground = TintaTexto,
    surface = Papel,
    onSurface = TintaTexto,
    surfaceVariant = Color(0xFFF4F0E4),
    onSurfaceVariant = GrisCalido,
    surfaceContainer = Papel,
    surfaceContainerHigh = Papel,
    outline = Borde,
    error = Color(0xFF9B1C1C),
)

// Esquinas redondeadas como en la web.
private val Formas = Shapes(
    extraSmall = RoundedCornerShape(10.dp),
    small = RoundedCornerShape(10.dp),
    medium = RoundedCornerShape(12.dp),
    large = RoundedCornerShape(16.dp),
    extraLarge = RoundedCornerShape(18.dp),
)

// Botones en negrita, como los de la web.
private val Tipografia = Typography().let { t ->
    t.copy(labelLarge = t.labelLarge.copy(fontWeight = FontWeight.Bold))
}

@Composable
fun PollosTema(contenido: @Composable () -> Unit) {
    MaterialTheme(colorScheme = Colores, shapes = Formas, typography = Tipografia, content = contenido)
}
