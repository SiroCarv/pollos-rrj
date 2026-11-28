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

    // Los mosaicos se acomodan de a dos por fila según los roles.
    val modulos = buildList {
        if (cajera) {
            add(Opcion("Nuevo pedido", R.drawable.ilu_pollo, onNuevoPedido))
            add(Opcion("Pedidos del día", R.drawable.ilu_pedido, onPedidos))
        }
        if (cocina) add(Opcion("Cola de cocina", R.drawable.ilu_olla, onCocina))
        if (cajera) add(Opcion("Caja y arqueo", R.drawable.ilu_caja, onCaja))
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
                Text("Usuarios, roles, zonas de delivery, compras y reportes: en el panel web", style = MaterialTheme.typography.bodyMedium)
            }

            Spacer(Modifier.height(12.dp))
            BotonClaro(onClick = onSalir, modifier = Modifier.fillMaxWidth()) { Text("Cerrar sesión") }
        }
    }
}

private class Opcion(val texto: String, val imagen: Int, val abrir: () -> Unit)
