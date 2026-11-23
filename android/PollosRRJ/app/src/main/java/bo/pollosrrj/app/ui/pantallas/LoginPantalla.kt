package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.background
import androidx.compose.foundation.gestures.detectTapGestures
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.LoginViewModel
import bo.pollosrrj.app.ui.MensajeError

// Colores de la pantalla de ingreso de la web (public/css/login.css)
private val Oscuro = Color(0xFF1D1611)
private val Papel = Color(0xFFFFFEF8)
private val TintaPapel = Color(0xFF241B14)
private val Fritura = Color(0xFFFFC21A)
private val TintaFritura = Color(0xFF2B1D00)
private val GrisPapel = Color(0xFF6A5F53)
private val BordeCampo = Color(0xFFD8D2C5)

/**
 * M01: inicio de sesión, con el mismo look del login web (fondo oscuro, tarjeta crema, botón amarillo).
 * El campo "Servidor" (Laragon, artisan serve o producción) no forma parte del diseño:
 * queda oculto y se muestra manteniendo presionado el título "Pollos RR&J".
 */
@Composable
fun LoginPantalla(vm: LoginViewModel, onCrearUsuario: () -> Unit) {
    var verServidor by rememberSaveable { mutableStateOf(false) }
    val colorCampo = OutlinedTextFieldDefaults.colors(
        focusedTextColor = TintaPapel,
        unfocusedTextColor = TintaPapel,
        focusedContainerColor = Color.White,
        unfocusedContainerColor = Color.White,
        focusedBorderColor = TintaPapel,
        unfocusedBorderColor = BordeCampo,
        cursorColor = TintaPapel,
    )

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(Oscuro)
            .verticalScroll(rememberScrollState())
            .padding(20.dp),
        verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        Spacer(Modifier.height(24.dp))
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .background(Papel, RoundedCornerShape(18.dp))
                .padding(24.dp),
            verticalArrangement = Arrangement.spacedBy(8.dp),
        ) {
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .pointerInput(Unit) { detectTapGestures(onLongPress = { verServidor = !verServidor }) },
                horizontalArrangement = Arrangement.Center,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Text(
                    "Pollos ",
                    style = MaterialTheme.typography.headlineLarge,
                    fontWeight = FontWeight.ExtraBold,
                    color = TintaPapel,
                )
                Text(
                    "RR&J",
                    style = MaterialTheme.typography.headlineLarge,
                    fontWeight = FontWeight.ExtraBold,
                    color = TintaFritura,
                    modifier = Modifier.background(Fritura, RoundedCornerShape(8.dp)).padding(horizontal = 8.dp),
                )
            }
            Text(
                "Gestión de pedidos y cocina",
                style = MaterialTheme.typography.bodyLarge,
                color = GrisPapel,
                textAlign = TextAlign.Center,
                modifier = Modifier.fillMaxWidth(),
            )
            Spacer(Modifier.height(24.dp))

            Text("Usuario", fontWeight = FontWeight.Bold, color = TintaPapel)
            OutlinedTextField(
                value = vm.usuario,
                onValueChange = { vm.usuario = it },
                singleLine = true,
                shape = RoundedCornerShape(12.dp),
                colors = colorCampo,
                modifier = Modifier.fillMaxWidth(),
            )
            Spacer(Modifier.height(4.dp))
            Text("Contraseña", fontWeight = FontWeight.Bold, color = TintaPapel)
            OutlinedTextField(
                value = vm.clave,
                onValueChange = { vm.clave = it },
                singleLine = true,
                shape = RoundedCornerShape(12.dp),
                colors = colorCampo,
                visualTransformation = PasswordVisualTransformation(),
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                modifier = Modifier.fillMaxWidth(),
            )

            if (verServidor) {
                Text("Servidor", fontWeight = FontWeight.Bold, color = TintaPapel)
                OutlinedTextField(
                    value = vm.servidor,
                    onValueChange = { vm.servidor = it },
                    supportingText = { Text("Emulador: http://10.0.2.2:8000 · Celular: http://IP-de-la-PC:8000", color = GrisPapel) },
                    singleLine = true,
                    shape = RoundedCornerShape(12.dp),
                    colors = colorCampo,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Uri),
                    modifier = Modifier.fillMaxWidth(),
                )
            }

            Spacer(Modifier.height(8.dp))
            if (vm.cargando) {
                Cargando()
            } else {
                Button(
                    onClick = { vm.entrar() },
                    shape = RoundedCornerShape(12.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = Fritura, contentColor = TintaFritura),
                    modifier = Modifier.fillMaxWidth().height(52.dp),
                ) { Text("Ingresar", fontWeight = FontWeight.Bold) }
            }
            MensajeError(vm.error)
            if (!vm.cargando) {
                TextButton(onClick = onCrearUsuario, modifier = Modifier.fillMaxWidth()) {
                    Text("Crear usuario", fontWeight = FontWeight.Bold, color = TintaPapel)
                }
            }
        }

        Spacer(Modifier.height(16.dp))
        Text(
            "Versión 1.0 · Solo personal autorizado",
            style = MaterialTheme.typography.bodySmall,
            color = Color(0xFFC9BBA8),
            textAlign = TextAlign.Center,
            modifier = Modifier.fillMaxWidth(),
        )
    }
}
