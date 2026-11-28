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
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.OutlinedButton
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
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.R
import bo.pollosrrj.app.ui.Amarillo
import bo.pollosrrj.app.ui.AmarilloTinta
import bo.pollosrrj.app.ui.Borde
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.Dibujo
import bo.pollosrrj.app.ui.FormaTicket
import bo.pollosrrj.app.ui.GrisCalido
import bo.pollosrrj.app.ui.Papel
import bo.pollosrrj.app.ui.Tinta
import bo.pollosrrj.app.ui.TintaTexto
import bo.pollosrrj.app.ui.LoginViewModel
import bo.pollosrrj.app.ui.MensajeError

/**
 * M01: inicio de sesión, con el mismo look del login web (fondo oscuro, tarjeta crema, botón amarillo).
 * El campo "Servidor" (Laragon, artisan serve o producción) no forma parte del diseño:
 * queda oculto y se muestra manteniendo presionado el título "Pollos RR&J".
 */
@Composable
fun LoginPantalla(vm: LoginViewModel, onCrearUsuario: () -> Unit, onOlvide: () -> Unit) {
    var verServidor by rememberSaveable { mutableStateOf(false) }
    val colorCampo = OutlinedTextFieldDefaults.colors(
        focusedTextColor = TintaTexto,
        unfocusedTextColor = TintaTexto,
        focusedContainerColor = Color.White,
        unfocusedContainerColor = Color.White,
        focusedBorderColor = TintaTexto,
        unfocusedBorderColor = Borde,
        cursorColor = TintaTexto,
    )

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(Tinta)
            .verticalScroll(rememberScrollState())
            .padding(20.dp),
        verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        Spacer(Modifier.height(8.dp))
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceEvenly, verticalAlignment = Alignment.Bottom) {
            Dibujo(R.drawable.ilu_papas, 64.dp)
            Dibujo(R.drawable.ilu_pollo, 80.dp)
            Dibujo(R.drawable.ilu_hamburguesa, 72.dp)
            Dibujo(R.drawable.ilu_gaseosa, 64.dp)
        }
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .background(Papel, FormaTicket)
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
                    color = TintaTexto,
                )
                Text(
                    "RR&J",
                    style = MaterialTheme.typography.headlineLarge,
                    fontWeight = FontWeight.ExtraBold,
                    color = AmarilloTinta,
                    modifier = Modifier.background(Amarillo, RoundedCornerShape(8.dp)).padding(horizontal = 8.dp),
                )
            }
            Text(
                "Gestión de pedidos y cocina",
                style = MaterialTheme.typography.bodyLarge,
                color = GrisCalido,
                textAlign = TextAlign.Center,
                modifier = Modifier.fillMaxWidth(),
            )
            Spacer(Modifier.height(24.dp))

            Text("Usuario", fontWeight = FontWeight.Bold, color = TintaTexto)
            OutlinedTextField(
                value = vm.usuario,
                onValueChange = { vm.usuario = it },
                singleLine = true,
                shape = RoundedCornerShape(12.dp),
                colors = colorCampo,
                modifier = Modifier.fillMaxWidth(),
            )
            Spacer(Modifier.height(4.dp))
            Text("Contraseña", fontWeight = FontWeight.Bold, color = TintaTexto)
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
                Text("Servidor", fontWeight = FontWeight.Bold, color = TintaTexto)
                OutlinedTextField(
                    value = vm.servidor,
                    onValueChange = { vm.servidor = it },
                    supportingText = { Text("Emulador: http://10.0.2.2:8000 · Celular: http://IP-de-la-PC:8000", color = GrisCalido) },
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
                    colors = ButtonDefaults.buttonColors(containerColor = Amarillo, contentColor = AmarilloTinta),
                    modifier = Modifier.fillMaxWidth().height(52.dp),
                ) { Text("Ingresar", fontWeight = FontWeight.Bold) }
            }
            MensajeError(vm.error)
            if (!vm.cargando) {
                TextButton(onClick = onOlvide, modifier = Modifier.fillMaxWidth()) {
                    Text("¿Olvidé mi contraseña?", color = TintaTexto, textDecoration = TextDecoration.Underline)
                }
                HorizontalDivider(color = Borde)
                Text("¿No tienes usuario?", color = GrisCalido, textAlign = TextAlign.Center, modifier = Modifier.fillMaxWidth())
                OutlinedButton(
                    onClick = onCrearUsuario,
                    shape = RoundedCornerShape(12.dp),
                    colors = ButtonDefaults.outlinedButtonColors(contentColor = TintaTexto),
                    modifier = Modifier.fillMaxWidth().height(48.dp),
                ) { Text("Crear usuario", fontWeight = FontWeight.Bold) }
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
