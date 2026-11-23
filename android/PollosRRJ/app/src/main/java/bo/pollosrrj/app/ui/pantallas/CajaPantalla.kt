package bo.pollosrrj.app.ui.pantallas

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.text.KeyboardOptions
import bo.pollosrrj.app.ui.Boton
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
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
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import bo.pollosrrj.app.data.CajaResultadoDto
import bo.pollosrrj.app.ui.CajaViewModel
import bo.pollosrrj.app.ui.Cargando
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

    val estado = vm.estado
    val resultado = vm.resultado
    val titulo = when {
        estado == null -> "Caja y arqueo"
        resultado != null -> "Caja · resultado"
        vm.contando -> "Caja · conteo final"
        !estado.abierta -> "Caja · abrir jornada"
        else -> "Caja · jornada abierta"
    }

    Pantalla(titulo, onAtras) { pad ->
        Cuerpo(pad) {
            vm.aviso?.let { Tarjeta { Text(it) } }
            MensajeError(vm.error) { vm.cargar() }

            when {
                estado == null -> if (vm.cargando) Cargando()

                // M24: resultado del arqueo
                resultado != null -> ResultadoArqueo(resultado, vm.cargando, onCerrar = { vm.cerrar() })

                // M23: conteo
                vm.contando -> {
                    Text("Toque + o − por cada denominación")
                    estado.denominaciones.forEach { den ->
                        val n = vm.conteo[den] ?: 0
                        Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                            Text("Bs $den", fontWeight = FontWeight.Bold, modifier = Modifier.width(72.dp))
                            Contador(n, { vm.cambiar(den, -1) }, { vm.cambiar(den, 1) }, maximo = 5000)
                            Text(
                                bs((den * n).toDouble()),
                                modifier = Modifier.weight(1f),
                                textAlign = TextAlign.End,
                            )
                        }
                    }
                    HorizontalDivider()
                    FilaValor("Total contado", bs(vm.contado.toDouble()), negrita = true)
                    Boton(
                        onClick = { vm.comparar() },
                        enabled = !vm.cargando,
                        modifier = Modifier.fillMaxWidth().height(48.dp),
                    ) { Text("Calcular arqueo") }
                }

                // M22: jornada cerrada -> abrir con caja inicial
                !estado.abierta -> {
                    Text("Fecha de trabajo: ${fechaCorta(estado.fechaTrabajo)}", fontWeight = FontWeight.Bold)
                    Spacer(Modifier.height(8.dp))
                    Text("Caja inicial (Bs)", fontWeight = FontWeight.Bold)
                    OutlinedTextField(
                        value = cajaInicial,
                        onValueChange = { cajaInicial = it },
                        singleLine = true,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
                        modifier = Modifier.fillMaxWidth(),
                    )
                    Text("Efectivo con el que abre la caja", style = MaterialTheme.typography.bodySmall)
                    Spacer(Modifier.height(8.dp))
                    Boton(
                        onClick = { cajaInicial.replace(',', '.').toDoubleOrNull()?.let { vm.abrir(it) } },
                        enabled = !vm.cargando && cajaInicial.replace(',', '.').toDoubleOrNull() != null,
                        modifier = Modifier.fillMaxWidth().height(52.dp),
                    ) { Text("Abrir jornada") }
                }

                // Jornada abierta: espera a que termine la atención para contar la caja
                else -> {
                    Text("Fecha de trabajo: ${fechaCorta(estado.fechaTrabajo)}", fontWeight = FontWeight.Bold)
                    FilaValor("Caja inicial", bs(estado.cajaInicial ?: 0.0))
                    Text("Al terminar la atención, cuente el efectivo para comparar con las ventas y cerrar la jornada.")
                    Boton(
                        onClick = { vm.conteo.clear(); vm.contando = true; vm.aviso = null },
                        modifier = Modifier.fillMaxWidth().height(52.dp),
                    ) { Text("Contar caja y cerrar") }
                }
            }
        }
    }
}

/** M24: resultado del arqueo. El efectivo esperado ya descuenta la tarifa de moto (la cobra el motoquero). */
@Composable
private fun ResultadoArqueo(r: CajaResultadoDto, cargando: Boolean, onCerrar: () -> Unit) {
    val ok = r.resultado == "cuadra"
    val texto = when (r.resultado) {
        "cuadra" -> "LA CAJA CUADRA"
        "faltante" -> "FALTANTE: ${bs(-r.diferencia)}"
        else -> "SOBRANTE: ${bs(r.diferencia)}"
    }
    Text("Fecha de trabajo: ${fechaCorta(r.fechaTrabajo)}", fontWeight = FontWeight.Bold)
    FilaValor("Caja inicial", bs(r.cajaInicial))
    FilaValor("Ventas en efectivo (sin delivery)", bs(r.totalEfectivo))
    HorizontalDivider()
    FilaValor("Efectivo esperado", bs(r.esperado), negrita = true)
    FilaValor("Efectivo contado", bs(r.contado), negrita = true)
    Card(
        modifier = Modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = if (ok) Color(0xFFE3F4E4) else Color(0xFFFDECEA)),
    ) {
        Text(
            texto,
            modifier = Modifier.padding(12.dp),
            fontWeight = FontWeight.Bold,
            color = if (ok) Color(0xFF1B5E20) else MaterialTheme.colorScheme.error,
        )
    }

    Spacer(Modifier.height(8.dp))
    Text("Cobrado por QR", fontWeight = FontWeight.Bold)
    FilaValor("Total QR (incluye delivery)", bs(r.totalQr))
    FilaValor("De ese QR, delivery", bs(r.deliveryQr))
    Text("Delivery QR: transferir al motoquero", style = MaterialTheme.typography.bodySmall)

    HorizontalDivider()
    Text("Resumen de la jornada", fontWeight = FontWeight.Bold)
    FilaValor("Efectivo (ventas, sin delivery)", bs(r.totalEfectivo))
    FilaValor("QR (incluye delivery)", bs(r.totalQr))
    FilaValor("TOTAL RECAUDADO", bs(r.totalRecaudado), grande = true, negrita = true)

    Spacer(Modifier.height(8.dp))
    Boton(onClick = onCerrar, enabled = !cargando, modifier = Modifier.fillMaxWidth().height(52.dp)) { Text("Cerrar jornada") }
}
