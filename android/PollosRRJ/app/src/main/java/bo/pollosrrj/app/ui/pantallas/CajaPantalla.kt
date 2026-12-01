package bo.pollosrrj.app.ui.pantallas

import android.content.Context
import android.print.PrintAttributes
import android.print.PrintManager
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.activity.compose.BackHandler
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.BasicTextField
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import bo.pollosrrj.app.R
import bo.pollosrrj.app.data.CajaEstadoDto
import bo.pollosrrj.app.data.CajaResultadoDto
import bo.pollosrrj.app.ui.Banner
import bo.pollosrrj.app.ui.Boton
import bo.pollosrrj.app.ui.BotonClaro
import bo.pollosrrj.app.ui.CajaViewModel
import bo.pollosrrj.app.ui.Cargando
import bo.pollosrrj.app.ui.Cuerpo
import bo.pollosrrj.app.ui.Tinta
import bo.pollosrrj.app.ui.FilaValor
import bo.pollosrrj.app.ui.Ilustrado
import bo.pollosrrj.app.ui.MensajeError
import bo.pollosrrj.app.ui.Pantalla
import bo.pollosrrj.app.ui.Tarjeta
import bo.pollosrrj.app.ui.bs
import bo.pollosrrj.app.ui.etiquetaDinero
import bo.pollosrrj.app.ui.fechaCorta
import bo.pollosrrj.app.ui.horaCorta
import bo.pollosrrj.app.ui.num

/**
 * Caja y arqueo (cajera y propietaria): M22 abrir, M34 caja abierta, M23 contar para cerrar,
 * M24 y M25 resultado y M35 cierre registrado.
 */
@Composable
fun CajaPantalla(vm: CajaViewModel, usuario: String, onAtras: () -> Unit, onInicio: () -> Unit) {
    LaunchedEffect(Unit) { vm.cargar() }
    BackHandler(enabled = vm.contando || vm.resultado != null) { vm.retroceder() }

    ImprimirArqueo(vm)

    val estado = vm.estado
    val resultado = vm.resultado
    val cierre = vm.cierre
    val titulo = when {
        cierre != null -> "Cierre registrado"
        resultado != null -> "Caja · resultado"
        vm.contando -> "Caja · cerrar"
        estado == null -> "Caja y arqueo"
        !estado.abierta -> "Caja · abrir"
        else -> "Caja y arqueo"
    }

    Pantalla(titulo, if (cierre != null) null else ({ if (!vm.retroceder()) onAtras() })) { pad ->
        Cuerpo(pad) {
            MensajeError(vm.error) { vm.cargar() }

            when {
                cierre != null -> CierreRegistrado(vm, cierre, onInicio)
                estado == null -> if (vm.cargando) Cargando()
                resultado != null -> ResultadoArqueo(vm, resultado)
                vm.contando -> ContarParaCerrar(vm, estado)
                !estado.abierta -> AbrirCaja(vm, estado, usuario)
                else -> CajaAbierta(vm, estado, onInicio)
            }
        }
    }
}

/** "2026-11-05T17:45:00-04:00" -> "05/11/2026 17:45" */
private fun fechaHora(iso: String?): String = if (iso == null) "—" else "${fechaCorta(iso)} ${horaCorta(iso)}"

// ---------------------------------------------------------------------------------------------
// M22: abrir la caja contando billetes y monedas
// ---------------------------------------------------------------------------------------------
@Composable
private fun AbrirCaja(vm: CajaViewModel, estado: CajaEstadoDto, usuario: String) {
    Banner(R.drawable.ilu_luna, "Caja cerrada", "No se pueden registrar ventas hasta abrirla.")
    Text("Fecha de trabajo: ${fechaCorta(estado.fechaTrabajo)}", fontWeight = FontWeight.Bold)
    Text("Abre: $usuario · ${fechaHora(estado.ahora)}", style = MaterialTheme.typography.bodySmall)
    Text("Saldo inicial: cuente billetes y monedas", fontWeight = FontWeight.Bold)

    // Dos columnas, como en el mockup: de Bs 200 a Bs 10 a la izquierda y de Bs 5 a Bs 0,20 a la derecha.
    val mitad = (estado.denominaciones.size + 1) / 2
    for (i in 0 until mitad) {
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
            ConteoCompacto(vm, estado.denominaciones[i])
            estado.denominaciones.getOrNull(i + mitad)?.let { ConteoCompacto(vm, it) }
        }
    }

    HorizontalDivider()
    FilaValor("Saldo inicial", bs(vm.totalContado), grande = true, negrita = true)
    Text("La fecha de trabajo es la de hoy; antes de las 6:00 es la del día anterior.", style = MaterialTheme.typography.bodySmall)
    Text("Solo puede haber una caja abierta a la vez.", style = MaterialTheme.typography.bodySmall)

    if (vm.cargando) {
        Cargando()
    } else {
        Boton(onClick = { vm.abrir() }, modifier = Modifier.fillMaxWidth().height(52.dp)) { Text("Abrir caja") }
    }
}

@Composable
private fun ConteoCompacto(vm: CajaViewModel, den: Int) {
    Row(verticalAlignment = Alignment.CenterVertically) {
        Text(etiquetaDinero(den), fontWeight = FontWeight.Bold, modifier = Modifier.width(60.dp), style = MaterialTheme.typography.bodyMedium)
        SumarRestar(vm, den)
    }
}

/** − cantidad + . La cantidad también se puede escribir (útil cuando hay muchas monedas). */
@Composable
private fun SumarRestar(vm: CajaViewModel, den: Int) {
    val n = vm.conteo[den] ?: 0
    Row(verticalAlignment = Alignment.CenterVertically) {
        BotonClaro(
            onClick = { vm.cambiar(den, -1) },
            enabled = n > 0,
            contentPadding = PaddingValues(0.dp),
            modifier = Modifier.size(34.dp),
        ) { Text("−") }
        BasicTextField(
            value = n.toString(),
            onValueChange = { texto -> vm.poner(den, texto.filter { it.isDigit() }.take(4).toIntOrNull() ?: 0) },
            singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            textStyle = TextStyle(textAlign = TextAlign.Center, fontSize = 16.sp, color = Tinta),
            modifier = Modifier.width(36.dp),
        )
        Boton(
            onClick = { vm.cambiar(den, 1) },
            contentPadding = PaddingValues(0.dp),
            modifier = Modifier.size(34.dp),
        ) { Text("+") }
    }
}

// ---------------------------------------------------------------------------------------------
// M34: caja abierta
// ---------------------------------------------------------------------------------------------
@Composable
private fun CajaAbierta(vm: CajaViewModel, estado: CajaEstadoDto, onInicio: () -> Unit) {
    Banner(R.drawable.ilu_caja, "Caja N° ${estado.numero} abierta", "Las ventas de ahora se anotan en esta caja. Para abrir otra, primero cierre esta.")
    Tarjeta {
        FilaValor("Fecha de trabajo", fechaCorta(estado.fechaTrabajo))
        FilaValor("Abrió", estado.abiertaPor ?: "—")
        FilaValor("Fecha y hora", fechaHora(estado.fechaHoraApertura))
        FilaValor("Saldo inicial", bs(estado.saldoInicial ?: 0.0))
    }
    Spacer(Modifier.height(24.dp))
    BotonClaro(onClick = onInicio, modifier = Modifier.fillMaxWidth().height(48.dp)) { Text("Volver al inicio") }
    Boton(onClick = { vm.empezarCierre() }, modifier = Modifier.fillMaxWidth().height(52.dp)) { Text("Contar y cerrar caja") }
}

// ---------------------------------------------------------------------------------------------
// M23: contar el efectivo y anotar el QR de la cuenta
// ---------------------------------------------------------------------------------------------
@Composable
private fun ContarParaCerrar(vm: CajaViewModel, estado: CajaEstadoDto) {
    Text("Toque + o − por cada denominación")
    estado.denominaciones.forEach { den ->
        Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
            Text(etiquetaDinero(den), fontWeight = FontWeight.Bold, modifier = Modifier.width(72.dp))
            SumarRestar(vm, den)
            Text(bs(den.toLong() * (vm.conteo[den] ?: 0) / 100.0), modifier = Modifier.weight(1f), textAlign = TextAlign.End)
        }
    }
    HorizontalDivider()
    FilaValor("Total en caja", bs(vm.totalContado), grande = true, negrita = true)

    Text("Total QR en la cuenta (Bs)", fontWeight = FontWeight.Bold)
    OutlinedTextField(
        value = vm.qrCuenta,
        onValueChange = { vm.qrCuenta = it },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
        modifier = Modifier.fillMaxWidth(),
    )

    if (vm.cargando) {
        Cargando()
    } else {
        Boton(onClick = { vm.calcular() }, modifier = Modifier.fillMaxWidth().height(52.dp)) { Text("Calcular arqueo") }
    }
}

// ---------------------------------------------------------------------------------------------
// M24 y M25: resumen de movimientos y cuadre de efectivo y de QR
// ---------------------------------------------------------------------------------------------
@Composable
private fun ResultadoArqueo(vm: CajaViewModel, r: CajaResultadoDto) {
    Text("Fecha de trabajo: ${fechaCorta(r.fechaTrabajo)} · Caja N° ${r.numero}", fontWeight = FontWeight.Bold)

    Ilustrado(R.drawable.ilu_monedas, tamano = 72.dp)
    Text("Resumen de movimientos", fontWeight = FontWeight.Bold)
    FilaValor("Saldo inicial", bs(r.saldoInicial))
    FilaValor("Ingresos en efectivo (sin delivery)", bs(r.ingresosEfectivo))
    FilaValor("Ingresos por QR (incluye delivery)", bs(r.ingresosQr))
    HorizontalDivider()
    FilaValor("Saldo neto (inicial + ingresos)", bs(r.saldoNeto), negrita = true)
    FilaValor("TOTAL RECAUDADO (efectivo + QR)", bs(r.totalRecaudado), negrita = true)
    HorizontalDivider()

    Text("Cuadre de efectivo", fontWeight = FontWeight.Bold)
    FilaValor("Efectivo esperado (${num(r.saldoInicial)} + ${num(r.ingresosEfectivo)})", bs(r.efectivoEsperado))
    FilaValor("Efectivo contado", bs(r.efectivoContado))
    CajaResultado(textoCuadre(r.resultadoEfectivo, r.diferenciaEfectivo).uppercase(), r.resultadoEfectivo == "cuadra")

    Text("Cuadre de QR", fontWeight = FontWeight.Bold)
    FilaValor("QR registrado", bs(r.ingresosQr))
    FilaValor("QR en la cuenta", bs(r.qrEnCuenta))
    CajaResultado("QR: " + textoCuadre(r.resultadoQr, r.diferenciaQr).uppercase(), r.resultadoQr == "cuadra")

    FilaValor("De ese QR, delivery", bs(r.deliveryQr))
    Text("Delivery QR: transferir al motoquero", style = MaterialTheme.typography.bodySmall)

    Spacer(Modifier.height(8.dp))
    if (vm.cargando) {
        Cargando()
    } else {
        BotonCierre(vm, r)
        TextButton(onClick = { vm.retroceder() }, modifier = Modifier.fillMaxWidth()) { Text("Volver a contar") }
    }
}

/**
 * La caja solo se cierra si cuadran el efectivo y el QR. Si no cuadra, la cajera debe volver a contar
 * y solo la propietaria puede cerrarla escribiendo el motivo.
 */
@Composable
private fun BotonCierre(vm: CajaViewModel, r: CajaResultadoDto) {
    val ancho = Modifier.fillMaxWidth().height(52.dp)
    when {
        r.cuadra -> Boton(onClick = { vm.cerrar() }, modifier = ancho) { Text("Cerrar caja") }
        r.puedeCerrarSinCuadrar -> {
            Text("La caja no cuadra. Vuelva a contar. Si sigue igual, escriba el motivo para cerrarla.", fontWeight = FontWeight.Bold)
            OutlinedTextField(
                value = vm.motivo,
                onValueChange = { vm.motivo = it.take(255) },
                label = { Text("Motivo") },
                modifier = Modifier.fillMaxWidth(),
            )
            Boton(onClick = { vm.cerrar() }, enabled = vm.motivo.isNotBlank(), modifier = ancho) { Text("Cerrar sin cuadrar") }
        }
        else -> {
            Text("No se puede cerrar hasta que cuadre. Vuelva a contar; si sigue igual, llame a la propietaria.", fontWeight = FontWeight.Bold)
            Boton(onClick = {}, enabled = false, modifier = ancho) { Text("Cerrar caja") }
        }
    }
}

/** "Cuadra", "Faltante: Bs 5" o "Sobrante: Bs 5". */
private fun textoCuadre(resultado: String, diferencia: Double): String = when (resultado) {
    "cuadra" -> "Cuadra"
    "faltante" -> "Faltante: ${bs(-diferencia)}"
    else -> "Sobrante: ${bs(diferencia)}"
}

@Composable
private fun CajaResultado(texto: String, ok: Boolean) {
    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(10.dp),
        colors = CardDefaults.cardColors(containerColor = if (ok) Color(0xFFE3F4E4) else Color(0xFFFDECEA)),
        border = BorderStroke(1.5.dp, if (ok) Color(0xFF2E7D32) else MaterialTheme.colorScheme.error),
    ) {
        Box(Modifier.padding(12.dp)) {
            Text(texto, fontWeight = FontWeight.Bold, color = if (ok) Color(0xFF1B5E20) else MaterialTheme.colorScheme.error)
        }
    }
}

// ---------------------------------------------------------------------------------------------
// M35: cierre registrado e impresión
// ---------------------------------------------------------------------------------------------
@Composable
private fun CierreRegistrado(vm: CajaViewModel, r: CajaResultadoDto, onInicio: () -> Unit) {
    Banner(R.drawable.ilu_listo, "Caja N° ${r.numero} cerrada", "Puede abrir otra caja, incluso el mismo día.")
    Tarjeta {
        FilaValor("Cerró", r.cerradaPor ?: "—")
        FilaValor("Fecha y hora", fechaHora(r.fechaHoraCierre))
        FilaValor("Efectivo", textoCuadre(r.resultadoEfectivo, r.diferenciaEfectivo).replace(":", ""))
        FilaValor("QR", textoCuadre(r.resultadoQr, r.diferenciaQr).replace(":", ""))
        FilaValor("Total recaudado", bs(r.totalRecaudado), negrita = true)
        if (!r.cuadra) r.observaciones?.let { Text("Motivo del cierre sin cuadrar: $it", style = MaterialTheme.typography.bodySmall) }
    }
    Spacer(Modifier.height(24.dp))
    if (vm.cargando) {
        Cargando()
    } else {
        Boton(onClick = { vm.imprimir() }, modifier = Modifier.fillMaxWidth().height(52.dp)) { Text("Imprimir arqueo") }
    }
    BotonClaro(onClick = { vm.abrirOtra() }, modifier = Modifier.fillMaxWidth().height(48.dp)) { Text("Abrir otra caja") }
    BotonClaro(onClick = onInicio, modifier = Modifier.fillMaxWidth().height(48.dp)) { Text("Volver al inicio") }
}

/** Carga la hoja del arqueo en un WebView invisible y abre el diálogo de impresión de Android (también guarda PDF). */
@Composable
private fun ImprimirArqueo(vm: CajaViewModel) {
    val contexto = LocalContext.current
    // Hay que conservar el WebView mientras se crea el trabajo de impresión.
    var web by remember { mutableStateOf<WebView?>(null) }
    val html = vm.paraImprimir

    LaunchedEffect(html) {
        if (html != null) {
            web = prepararImpresion(contexto, html, "Arqueo de caja ${vm.cierre?.numero ?: ""}")
            vm.paraImprimir = null
        }
    }
}

private fun prepararImpresion(contexto: Context, html: String, nombre: String): WebView {
    val web = WebView(contexto)
    web.webViewClient = object : WebViewClient() {
        override fun onPageFinished(view: WebView, url: String?) {
            val gestor = contexto.getSystemService(Context.PRINT_SERVICE) as PrintManager
            gestor.print(nombre, view.createPrintDocumentAdapter(nombre), PrintAttributes.Builder().build())
        }
    }
    web.loadDataWithBaseURL(null, html, "text/html", "UTF-8", null)

    return web
}
