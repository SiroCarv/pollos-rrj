package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.R
import bo.pollosrrj.app.ui.Boton
import bo.pollosrrj.app.ui.BotonClaro
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.Ilustrado
import bo.pollosrrj.app.ui.MensajeError
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.RegistroViewModel
import bo.pollosrrj.app.ui.Segmentos

/**
 * M26 y M28: "Crear usuario". Cualquier persona puede pedir una cuenta de Cajera, Cocina o un rol creado;
 * la cuenta queda pendiente y solo entra cuando la propietaria la aprueba desde el panel web.
 */
@Composable
fun RegistroPantalla(vm: RegistroViewModel, onVolver: () -> Unit) {
    if (vm.enviado) {
        Pantalla("Solicitud enviada") { pad ->
            Cuerpo(pad) {
                Ilustrado(R.drawable.ilu_listo, tamano = 120.dp)
                Text("Solicitud enviada", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
                Text(
                    "Su cuenta quedó pendiente de aprobación. La propietaria debe aprobarla antes de que pueda ingresar a la app.",
                    style = MaterialTheme.typography.bodyLarge,
                )
                Boton(onClick = onVolver, modifier = Modifier.fillMaxWidth().height(56.dp)) { Text("Volver al ingreso") }
            }
        }
        return
    }

    Pantalla("Crear usuario", onAtras = onVolver) { pad ->
        Cuerpo(pad) {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text("Nombre completo", fontWeight = FontWeight.Bold)
                OutlinedTextField(
                    value = vm.nombre, onValueChange = { vm.nombre = it },
                    singleLine = true, modifier = Modifier.fillMaxWidth(),
                )
                Text("Usuario", fontWeight = FontWeight.Bold)
                OutlinedTextField(
                    value = vm.usuario, onValueChange = { vm.usuario = it },
                    singleLine = true, modifier = Modifier.fillMaxWidth(),
                )
                Text("Correo", fontWeight = FontWeight.Bold)
                OutlinedTextField(
                    value = vm.correo, onValueChange = { vm.correo = it },
                    supportingText = { Text("Solo se usa si olvida su contraseña") },
                    singleLine = true,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                    modifier = Modifier.fillMaxWidth(),
                )
                Text("Contraseña", fontWeight = FontWeight.Bold)
                OutlinedTextField(
                    value = vm.clave, onValueChange = { vm.clave = it },
                    supportingText = { Text("Mínimo 8 caracteres") },
                    singleLine = true,
                    visualTransformation = PasswordVisualTransformation(),
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                    modifier = Modifier.fillMaxWidth(),
                )
                Text("Confirmar contraseña", fontWeight = FontWeight.Bold)
                OutlinedTextField(
                    value = vm.confirmar, onValueChange = { vm.confirmar = it },
                    singleLine = true,
                    visualTransformation = PasswordVisualTransformation(),
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                    modifier = Modifier.fillMaxWidth(),
                )
                Text("Rol solicitado", fontWeight = FontWeight.Bold)
                // De a tres por fila: la propietaria puede crear más roles (SCRUM-49).
                vm.roles.chunked(3).forEach { fila -> Segmentos(fila.map { it to it }, vm.rol) { vm.rol = it } }
                Text(
                    "La propietaria revisará su solicitud antes de activar la cuenta.",
                    style = MaterialTheme.typography.bodySmall,
                )
            }
            MensajeError(vm.error)
            if (vm.cargando) {
                Cargando()
            } else {
                Boton(onClick = { vm.enviar() }, modifier = Modifier.fillMaxWidth().height(56.dp)) { Text("Enviar solicitud") }
                BotonClaro(onClick = onVolver, modifier = Modifier.fillMaxWidth()) { Text("Cancelar") }
            }
        }
    }
}
