package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.material3.Button
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import bo.pollosrrj.app.data.Sesion
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.Tarjeta

/** M02, M03 y M04: el inicio muestra solo las opciones que corresponden a los roles del usuario. */
@Composable
fun InicioPantalla(
    sesion: Sesion,
    onNuevoPedido: () -> Unit,
    onPedidos: () -> Unit,
    onCocina: () -> Unit,
    onCaja: () -> Unit,
    onSalir: () -> Unit,
) {
    val usuario = sesion.usuario
    val nombre = usuario?.nombreCompleto?.trim()?.split(" ")?.firstOrNull() ?: ""
    val cajera = sesion.tieneRol("Cajera", "Propietaria")
    val cocina = sesion.tieneRol("Cocina", "Propietaria")
    val propietaria = sesion.tieneRol("Propietaria")

    Pantalla("Pollos RR&J") { pad ->
        Cuerpo(pad) {
            Text("Hola, $nombre", style = MaterialTheme.typography.headlineSmall)
            Text(usuario?.roles?.joinToString(" · ") ?: "", style = MaterialTheme.typography.bodyMedium)

            if (cajera) {
                Button(onClick = onNuevoPedido, modifier = Modifier.fillMaxWidth()) { Text("Nuevo pedido") }
                OutlinedButton(onClick = onPedidos, modifier = Modifier.fillMaxWidth()) { Text("Pedidos del día") }
            }
            if (cocina) {
                Button(onClick = onCocina, modifier = Modifier.fillMaxWidth()) { Text("Cola de cocina") }
            }
            if (propietaria) {
                OutlinedButton(onClick = onCaja, modifier = Modifier.fillMaxWidth()) { Text("Caja y arqueo") }
                Tarjeta {
                    Text("Compras de bebidas, reportes, usuarios y roles están en el panel web.", style = MaterialTheme.typography.bodyMedium)
                }
            }
            Row { OutlinedButton(onClick = onSalir) { Text("Cerrar sesión") } }
        }
    }
}
