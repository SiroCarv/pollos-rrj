package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.data.CajaResultadoDto
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.CajaViewModel
import bo.pollosrrj.app.ui.Contador
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.FilaValor
import bo.pollosrrj.app.ui.MensajeError
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.Tarjeta
import bo.pollosrrj.app.ui.bs
import bo.pollosrrj.app.ui.fechaCorta

/** Caja y arqueo (solo propietaria): M22 abrir jornada, M23 conteo de billetes, M24 resultado y cierre. */
@Composable
fun CajaPantalla(vm: CajaViewModel, onAtras: () -> Unit) {
    LaunchedEffect(Unit) { vm.cargar() }
    var cajaInicial by rememberSaveable { mutableStateOf("") }

    Pantalla("Caja y arqueo", onAtras) { pad ->
        Cuerpo(pad) {
            val estado = vm.estado
            val resultado = vm.resultado
            vm.aviso?.let { Tarjeta { Text(it) } }
            MensajeError(vm.error) { vm.cargar() }

            when {
                estado == null -> if (vm.cargando) Cargando()

                // M24: resultado del arqueo
                resultado != null -> ResultadoArqueo(resultado, vm.cargando, onVolverAContar = { vm.volverAContar() }, onCerrar = { vm.cerrar() })

                // M23: conteo
                vm.contando -> {
                    Text("Cuente los billetes y monedas de la caja", style = MaterialTheme.typography.titleMedium)
                    estado.denominaciones.forEach { den ->
                        val n = vm.conteo[den] ?: 0
                        Tarjeta {
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                Text("Bs $den", style = MaterialTheme.typography.titleMedium)
                                Contador(n, { vm.cambiar(den, -1) }, { vm.cambiar(den, 1) }, maximo = 5000)
                                Text(bs((den * n).toDouble()))
                            }
                        }
                    }
                    Tarjeta { FilaValor("Total contado", bs(vm.contado.toDouble()), grande = true) }
                    Button(onClick = { vm.comparar() }, enabled = !vm.cargando, modifier = Modifier.fillMaxWidth()) { Text("Comparar con el sistema") }
                    OutlinedButton(onClick = { vm.contando = false }, modifier = Modifier.fillMaxWidth()) { Text("Cancelar") }
                }

                // M22: jornada cerrada -> abrir con caja inicial
                !estado.abierta -> {
                    Text("Fecha de trabajo: ${fechaCorta(estado.fechaTrabajo)}", style = MaterialTheme.typography.titleMedium)
                    estado.ultimoCierre?.let {
                        Text("Último cierre: ${fechaCorta(it.fechaTrabajo)} · diferencia ${bs(it.diferencia)}", style = MaterialTheme.typography.bodyMedium)
                    }
                    OutlinedTextField(
                        value = cajaInicial,
                        onValueChange = { cajaInicial = it },
                        label = { Text("Caja inicial (Bs)") },
                        singleLine = true,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
                        modifier = Modifier.fillMaxWidth(),
                    )
                    Button(
                        onClick = { cajaInicial.replace(',', '.').toDoubleOrNull()?.let { vm.abrir(it) } },
                        enabled = !vm.cargando && cajaInicial.replace(',', '.').toDoubleOrNull() != null,
                        modifier = Modifier.fillMaxWidth(),
                    ) { Text("Abrir jornada") }
                }

                // Jornada abierta
                else -> {
                    Tarjeta {
                        FilaValor("Jornada", fechaCorta(estado.fechaTrabajo))
                        FilaValor("Caja inicial", bs(estado.cajaInicial ?: 0.0))
                    }
                    Text("Al terminar el día, cuente el efectivo para compararlo con las ventas y cerrar la jornada.", style = MaterialTheme.typography.bodyMedium)
                    Button(onClick = { vm.conteo.clear(); vm.contando = true; vm.aviso = null }, modifier = Modifier.fillMaxWidth()) { Text("Contar caja y cerrar") }
                }
            }
        }
    }
}

@Composable
private fun ResultadoArqueo(r: CajaResultadoDto, cargando: Boolean, onVolverAContar: () -> Unit, onCerrar: () -> Unit) {
    val ok = r.resultado == "cuadra"
    val texto = when (r.resultado) {
        "cuadra" -> "LA CAJA CUADRA"
        "faltante" -> "FALTANTE: ${bs(-r.diferencia)}"
        else -> "SOBRANTE: ${bs(r.diferencia)}"
    }
    Card(
        modifier = Modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = if (ok) Color(0xFFE3F4E4) else Color(0xFFFDECEA)),
    ) {
        Text(texto, modifier = Modifier.padding(16.dp), style = MaterialTheme.typography.titleLarge, color = if (ok) Color(0xFF1B5E20) else MaterialTheme.colorScheme.error)
    }
    Tarjeta {
        FilaValor("Caja inicial", bs(r.cajaInicial))
        FilaValor("Ventas en efectivo", bs(r.totalEfectivo))
        FilaValor("Tarifa de moto en efectivo (la cobra el motoquero)", "− ${bs(r.deliveryEfectivo)}")
        FilaValor("Efectivo esperado", bs(r.esperado), grande = true)
        FilaValor("Efectivo contado", bs(r.contado), grande = true)
    }
    Tarjeta {
        FilaValor("Ventas totales", bs(r.totalVentas))
        FilaValor("Ventas por QR", bs(r.totalQr))
        FilaValor("Moto pagada por QR (se transfiere al motoquero)", bs(r.deliveryQr))
    }
    Button(onClick = onCerrar, enabled = !cargando, modifier = Modifier.fillMaxWidth()) { Text("Cerrar jornada") }
    OutlinedButton(onClick = onVolverAContar, modifier = Modifier.fillMaxWidth()) { Text("Volver a contar") }
}
