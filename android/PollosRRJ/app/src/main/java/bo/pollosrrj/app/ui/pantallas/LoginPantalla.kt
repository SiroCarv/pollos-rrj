package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.LoginViewModel
import bo.pollosrrj.app.ui.MensajeError

/** M01: inicio de sesión. El campo "Servidor" permite apuntar a Laragon, artisan serve o producción. */
@Composable
fun LoginPantalla(vm: LoginViewModel) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(24.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp, androidx.compose.ui.Alignment.CenterVertically),
    ) {
        Text("Pollos RR&J", style = MaterialTheme.typography.headlineLarge, color = MaterialTheme.colorScheme.primary)
        Text("Ingrese con su usuario del sistema", style = MaterialTheme.typography.bodyLarge)

        OutlinedTextField(
            value = vm.usuario,
            onValueChange = { vm.usuario = it },
            label = { Text("Usuario") },
            singleLine = true,
            modifier = Modifier.fillMaxWidth(),
        )
        OutlinedTextField(
            value = vm.clave,
            onValueChange = { vm.clave = it },
            label = { Text("Contraseña") },
            singleLine = true,
            visualTransformation = PasswordVisualTransformation(),
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
            modifier = Modifier.fillMaxWidth(),
        )
        OutlinedTextField(
            value = vm.servidor,
            onValueChange = { vm.servidor = it },
            label = { Text("Servidor") },
            supportingText = { Text("Emulador: http://10.0.2.2:8000 · Celular: http://IP-de-la-PC:8000") },
            singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Uri),
            modifier = Modifier.fillMaxWidth(),
        )

        MensajeError(vm.error)
        if (vm.cargando) {
            Cargando()
        } else {
            Button(onClick = { vm.entrar() }, modifier = Modifier.fillMaxWidth()) { Text("Ingresar") }
        }
    }
}
