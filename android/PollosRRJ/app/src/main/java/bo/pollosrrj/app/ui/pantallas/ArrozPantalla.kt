package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.R
import bo.pollosrrj.app.ui.ArrozViewModel
import bo.pollosrrj.app.ui.Boton
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.FilaCheck
import bo.pollosrrj.app.ui.Ilustrado
import bo.pollosrrj.app.ui.MensajeError
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.Tarjeta

/** M21: cocina avisa que no hay arroz (SCRUM-34). Los pedidos nuevos quedan con 30 minutos de espera. */
@Composable
fun ArrozPantalla(vm: ArrozViewModel, onAtras: () -> Unit) {
    Pantalla("Disponibilidad", onAtras) { pad ->
        Cuerpo(pad) {
            Ilustrado(R.drawable.ilu_arroz, tamano = 110.dp)
            MensajeError(vm.error) { vm.cargar() }
            if (!vm.listo) {
                if (vm.cargando) Cargando()
            } else {
                FilaCheck("Arroz agotado", vm.agotado, { vm.marcar(it) })
                Tarjeta {
                    Text("Tiempo de espera estimado")
                    Text("30 min", style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
                    Text("Aplica a los pedidos nuevos", style = MaterialTheme.typography.bodySmall)
                }
                Text("Desmarque la casilla cuando haya arroz")
                Boton(onClick = { vm.guardar() }, enabled = !vm.cargando, modifier = Modifier.fillMaxWidth().height(56.dp)) { Text("Guardar") }
                if (vm.guardado) {
                    Text(
                        if (vm.agotado) "Guardado: los pedidos nuevos esperan 30 min." else "Guardado: hay arroz, sin tiempo de espera.",
                        fontWeight = FontWeight.Bold,
                    )
                }
            }
        }
    }
}
