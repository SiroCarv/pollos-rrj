package bo.pollosrrj.app.ui

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

private val Naranja = Color(0xFFD9541E)
private val Dorado = Color(0xFFF2A900)
private val Crema = Color(0xFFFFF8F1)
private val Espresso = Color(0xFF2A1A14)

private val Colores = lightColorScheme(
    primary = Naranja,
    onPrimary = Color.White,
    secondary = Dorado,
    onSecondary = Espresso,
    background = Crema,
    onBackground = Espresso,
    surface = Color.White,
    onSurface = Espresso,
    error = Color(0xFFB3261E),
)

@Composable
fun PollosTema(contenido: @Composable () -> Unit) {
    MaterialTheme(colorScheme = Colores, content = contenido)
}
