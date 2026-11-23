package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import bo.pollosrrj.app.ui.BotonClaro
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.data.Sesion
import bo.pollosrrj.app.ui.BotonModulo
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.fechaCorta

/** M02, M03 y M04: el inicio muestra solo las opciones que corresponden a los roles del usuario. */
@Composable
fun InicioPantalla(
    sesion: Sesion,
    fecha: String,
    onNuevoPedido: () -> Unit,
    onPedidos: () -> Unit,
    onCocina: () -> Unit,
    onCaja: () -> Unit,
    onSalir: () -> Unit,
) {
    val usuario = sesion.usuario
    val nombre = usuario?.nombreCompleto?.trim()?.split(" ")?.firstOrNull() ?: ""
    val roles = usuario?.roles?.joinToString(", ") { it.lowercase() } ?: ""
    val cajera = sesion.tieneRol("Cajera", "Propietaria")
    val cocina = sesion.tieneRol("Cocina", "Propietaria")
    val propietaria = sesion.tieneRol("Propietaria")

    Pantalla(
        "Inicio",
        acciones = { Text(nombre, modifier = Modifier.padding(end = 16.dp)) },
    ) { pad ->
        Cuerpo(pad) {
            Text("Hola, $nombre", style = MaterialTheme.typography.bodyLarge)
            Text("Fecha de trabajo: ${fechaCorta(fecha)}", style = MaterialTheme.typography.bodyLarge)
            Text("Roles: $roles", style = MaterialTheme.typography.bodyLarge)
            HorizontalDivider()

            if (cajera) {
                BotonModulo("Nuevo pedido", onNuevoPedido)
                BotonModulo("Pedidos del día", onPedidos)
            }
            if (cocina) {
                BotonModulo("Cola de cocina", onCocina)
            }
            if (propietaria) {
                BotonModulo("Caja y arqueo", onCaja)
                HorizontalDivider()
                Text("Usuarios, roles y zonas de delivery: en el panel web", style = MaterialTheme.typography.bodyMedium)
            }

            Spacer(Modifier.height(24.dp))
            BotonClaro(onClick = onSalir, modifier = Modifier.fillMaxWidth()) { Text("Cerrar sesión") }
        }
    }
}
