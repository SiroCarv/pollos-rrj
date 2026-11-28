package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.R
import bo.pollosrrj.app.ui.Boton
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.ClaveViewModel
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.Ilustrado
import bo.pollosrrj.app.ui.MensajeError
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.RecuperarViewModel

/**
 * "Olvidé mi contraseña" (SCRUM-39): M27 pide el usuario; M28 confirma que la propietaria recibió la solicitud
 * (cuenta sin correo) y M30 avisa que el enlace salió al correo registrado.
 */
@Composable
fun RecuperarPantalla(vm: RecuperarViewModel, onVolver: () -> Unit) {
    val r = vm.resultado

    when {
        r == null -> Pantalla("Recuperar contraseña", onAtras = onVolver) { pad ->
            Cuerpo(pad) {
                Ilustrado(R.drawable.ilu_llave)
                Text("Escribe tu usuario", fontWeight = FontWeight.Bold)
                OutlinedTextField(
                    value = vm.usuario,
                    onValueChange = { vm.usuario = it },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth(),
                )
                Text("Te enviaremos un enlace a tu correo registrado para elegir una contraseña nueva.")
                Text("Si tu cuenta no tiene correo, la propietaria recibirá tu solicitud y te dará una contraseña temporal.")
                MensajeError(vm.error)
                if (vm.cargando) {
                    Cargando()
                } else {
                    Boton(onClick = { vm.pedir() }, modifier = Modifier.fillMaxWidth().height(52.dp)) { Text("Continuar") }
                    TextButton(onClick = onVolver, modifier = Modifier.fillMaxWidth()) { Text("Volver a iniciar sesión") }
                }
            }
        }

        r.tipo == "correo" -> Pantalla("Revisa tu correo") { pad ->
            Cuerpo(pad) {
                Ilustrado(R.drawable.ilu_sobre, tamano = 120.dp)
                Text("Revisa tu correo", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
                Text("Enviamos un enlace a ${r.correo ?: "tu correo"}. Sirve una sola vez y vence en 60 minutos.")
                MensajeError(vm.error)
                Boton(onClick = onVolver, modifier = Modifier.fillMaxWidth().height(52.dp)) { Text("Volver a iniciar sesión") }
                if (vm.cargando) {
                    Cargando()
                } else {
                    TextButton(onClick = { vm.pedir() }, modifier = Modifier.fillMaxWidth()) { Text("Enviar otro enlace") }
                }
            }
        }

        else -> Pantalla("Solicitud enviada") { pad ->
            Cuerpo(pad) {
                Ilustrado(R.drawable.ilu_listo, tamano = 120.dp)
                Text("Solicitud enviada", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
                Text("La propietaria la recibió. Te dará una contraseña temporal; al ingresar con ella elegirás una nueva.")
                Boton(onClick = onVolver, modifier = Modifier.fillMaxWidth().height(52.dp)) { Text("Volver a iniciar sesión") }
            }
        }
    }
}

/** M29: quien entra con la contraseña temporal debe elegir una nueva antes de usar la app. */
@Composable
fun NuevaClavePantalla(vm: ClaveViewModel, onSalir: () -> Unit) {
    Pantalla("Nueva contraseña") { pad ->
        Cuerpo(pad) {
            Ilustrado(R.drawable.ilu_candado)
            CampoClave("Contraseña temporal", vm.actual) { vm.actual = it }
            CampoClave("Nueva contraseña", vm.nueva) { vm.nueva = it }
            CampoClave("Repetir nueva contraseña", vm.repetir) { vm.repetir = it }
            Text("Mínimo 8 caracteres", style = MaterialTheme.typography.bodySmall)
            MensajeError(vm.error)
            if (vm.cargando) {
                Cargando()
            } else {
                Boton(onClick = { vm.guardar() }, modifier = Modifier.fillMaxWidth().height(52.dp)) { Text("Guardar y entrar") }
                TextButton(onClick = onSalir, modifier = Modifier.fillMaxWidth()) { Text("Cerrar sesión") }
            }
        }
    }
}

@Composable
private fun CampoClave(etiqueta: String, valor: String, onCambio: (String) -> Unit) {
    Text(etiqueta, fontWeight = FontWeight.Bold)
    OutlinedTextField(
        value = valor,
        onValueChange = onCambio,
        singleLine = true,
        visualTransformation = PasswordVisualTransformation(),
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
        modifier = Modifier.fillMaxWidth(),
    )
}
