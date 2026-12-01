package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.R
import bo.pollosrrj.app.data.Sesion
import bo.pollosrrj.app.ui.Banner
import bo.pollosrrj.app.ui.BotonClaro
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.Modulo
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.fechaCorta

/** M02, M03 y M04: el inicio muestra solo las opciones que corresponden a los módulos del usuario. */
@Composable
fun InicioPantalla(
    sesion: Sesion,
    fecha: String,
    onNuevoPedido: () -> Unit,
    onPedidos: () -> Unit,
    onCocina: () -> Unit,
    onArroz: () -> Unit,
    onCaja: () -> Unit,
    onSalir: () -> Unit,
) {
    // Al observar el usuario, la pantalla se actualiza si la propietaria le cambió los roles.
    val usuario by sesion.usuarioFlow.collectAsState()
    val nombre = usuario?.nombreCompleto?.trim()?.split(" ")?.firstOrNull() ?: ""
    val roles = usuario?.roles?.joinToString(", ") { it.lowercase() } ?: ""
    val pedidos = sesion.tieneModulo("pedidos")
    val cocina = sesion.tieneModulo("cocina")
    val caja = sesion.tieneModulo("caja")
    val soloWeb = sesion.tieneModulo("compras", "menu", "reportes")
    val propietaria = sesion.tieneRol("Propietaria")

    // Los mosaicos se acomodan de a dos por fila según los módulos de sus roles (SCRUM-49).
    val modulos = buildList {
        if (pedidos) {
            add(Opcion("Nuevo pedido", R.drawable.ilu_pollo, onNuevoPedido))
            add(Opcion("Pedidos del día", R.drawable.ilu_pedido, onPedidos))
        }
        if (cocina) {
            add(Opcion("Cola de cocina", R.drawable.ilu_olla, onCocina))
            add(Opcion("Arroz agotado", R.drawable.ilu_arroz, onArroz))
        }
        if (caja) add(Opcion("Caja y arqueo", R.drawable.ilu_caja, onCaja))
    }

    Pantalla(
        "Inicio",
        acciones = { Text(nombre, modifier = Modifier.padding(end = 16.dp)) },
    ) { pad ->
        Cuerpo(pad) {
            Banner(R.drawable.logo_app, "Hola, $nombre", "Fecha de trabajo: ${fechaCorta(fecha)}\nRoles: $roles")

            modulos.chunked(2).forEach { fila ->
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                    fila.forEach { Modulo(it.texto, it.imagen, it.abrir, Modifier.weight(1f)) }
                    if (fila.size == 1) Spacer(Modifier.weight(1f))
                }
            }
            if (propietaria) {
                Text("Usuarios, roles, menú y tarifas, compras y reportes: en el panel web", style = MaterialTheme.typography.bodyMedium)
            } else if (soloWeb) {
                Text("Menú, compras y reportes: en el panel web", style = MaterialTheme.typography.bodyMedium)
            }

            Spacer(Modifier.height(12.dp))
            BotonClaro(onClick = onSalir, modifier = Modifier.fillMaxWidth()) { Text("Cerrar sesión") }
        }
    }
}

private class Opcion(val texto: String, val imagen: Int, val abrir: () -> Unit)
