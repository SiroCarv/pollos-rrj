package bo.pollosrrj.app.ui

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateMapOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import bo.pollosrrj.app.data.CajaEstadoDto
import bo.pollosrrj.app.data.CajaResultadoDto
import bo.pollosrrj.app.data.CalculoDto
import bo.pollosrrj.app.data.CierreRequest
import bo.pollosrrj.app.data.ExtraItem
import bo.pollosrrj.app.data.MenuDto
import bo.pollosrrj.app.data.PedidoDto
import bo.pollosrrj.app.data.PedidoRequest
import bo.pollosrrj.app.data.PlatoItem
import bo.pollosrrj.app.data.RecuperarDto
import bo.pollosrrj.app.data.RegistroRequest
import bo.pollosrrj.app.data.Repositorio
import bo.pollosrrj.app.data.Resultado
import bo.pollosrrj.app.data.Sesion
import kotlinx.coroutines.launch

/** Crea un ViewModel con parámetros sin escribir una fábrica por clase. */
fun <T : ViewModel> fabrica(crear: () -> T): ViewModelProvider.Factory = object : ViewModelProvider.Factory {
    @Suppress("UNCHECKED_CAST")
    override fun <V : ViewModel> create(modelClass: Class<V>): V = crear() as V
}

// ---------------------------------------------------------------------------------------------
// Login (M01)
// ---------------------------------------------------------------------------------------------
class LoginViewModel(private val repo: Repositorio, sesion: Sesion) : ViewModel() {
    var servidor by mutableStateOf(sesion.baseUrl)
    var usuario by mutableStateOf("")
    var clave by mutableStateOf("")
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set

    fun entrar() {
        if (usuario.isBlank() || clave.isBlank()) {
            error = "Ingrese su usuario y su contraseña."
            return
        }
        cargando = true
        error = null
        viewModelScope.launch {
            // Si sale bien, la Sesion cambia y la navegación pasa sola a la pantalla de inicio.
            val r = repo.login(servidor, usuario, clave)
            cargando = false
            if (r is Resultado.Error) {
                error = r.mensaje
                clave = ""
            }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Crear usuario (M26 y M28): la cuenta queda pendiente hasta que la propietaria la apruebe
// ---------------------------------------------------------------------------------------------
class RegistroViewModel(private val repo: Repositorio, sesion: Sesion) : ViewModel() {
    private val servidor = sesion.baseUrl
    /** Roles que se pueden pedir. Hasta que llegan los del servidor se ofrecen los dos base. */
    var roles by mutableStateOf(listOf("Cajera", "Cocina"))
        private set
    var nombre by mutableStateOf("")
    var usuario by mutableStateOf("")
    var correo by mutableStateOf("")
    var clave by mutableStateOf("")
    var confirmar by mutableStateOf("")
    var rol by mutableStateOf("Cajera")
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set
    var enviado by mutableStateOf(false)
        private set

    init {
        viewModelScope.launch {
            val r = repo.rolesRegistro(servidor)
            if (r is Resultado.Ok && r.dato.roles.isNotEmpty()) {
                roles = r.dato.roles
                if (rol !in roles) rol = roles.first()
            }
        }
    }

    fun enviar() {
        error = when {
            nombre.isBlank() || usuario.isBlank() || correo.isBlank() || clave.isBlank() || confirmar.isBlank() -> "Complete todos los campos."
            !correo.trim().matches(Regex("""[^@\s]+@[^@\s]+\.[^@\s]+""")) -> "El correo no está bien escrito."
            clave.length < 8 -> "La contraseña debe tener al menos 8 caracteres."
            clave != confirmar -> "Las contraseñas no coinciden."
            else -> null
        }
        if (error != null) return
        cargando = true
        viewModelScope.launch {
            val r = repo.registrar(servidor, RegistroRequest(nombre.trim(), usuario.trim(), correo.trim(), clave, confirmar, rol))
            cargando = false
            when (r) {
                is Resultado.Ok -> enviado = true
                is Resultado.Error -> error = r.mensaje
            }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Recuperar contraseña (M27, M28 y M30) y cambio obligatorio de la temporal (M29)
// ---------------------------------------------------------------------------------------------
class RecuperarViewModel(private val repo: Repositorio, sesion: Sesion) : ViewModel() {
    private val servidor = sesion.baseUrl
    var usuario by mutableStateOf("")
    var resultado by mutableStateOf<RecuperarDto?>(null)
        private set
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set

    fun pedir() {
        if (usuario.isBlank()) {
            error = "Escribe tu usuario."
            return
        }
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.recuperar(servidor, usuario)) {
                is Resultado.Ok -> resultado = r.dato
                is Resultado.Error -> error = if (r.codigo == 429) "Demasiados intentos. Espera un minuto." else r.mensaje
            }
            cargando = false
        }
    }
}

class ClaveViewModel(private val repo: Repositorio) : ViewModel() {
    var actual by mutableStateOf("")
    var nueva by mutableStateOf("")
    var repetir by mutableStateOf("")
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set

    fun guardar() {
        error = when {
            actual.isBlank() || nueva.isBlank() || repetir.isBlank() -> "Completa los tres campos."
            nueva.length < 8 -> "La contraseña debe tener al menos 8 caracteres."
            nueva != repetir -> "Las contraseñas no coinciden."
            else -> null
        }
        if (error != null) return
        cargando = true
        viewModelScope.launch {
            // Si sale bien, la Sesion cambia y la navegación pasa sola al inicio.
            val r = repo.cambiarClave(actual, nueva, repetir)
            if (r is Resultado.Error) error = r.mensaje
            cargando = false
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Inicio (M02 a M04): fecha de trabajo de la jornada
// ---------------------------------------------------------------------------------------------
class InicioViewModel(repo: Repositorio) : ViewModel() {
    /** Fecha de trabajo "yyyy-MM-dd". Mientras llega la del servidor se muestra la calculada en el teléfono. */
    var fecha by mutableStateOf(fechaTrabajoLocal())
        private set

    init {
        viewModelScope.launch {
            repo.actualizarUsuario()
            // /menu necesita el módulo de pedidos; sin él queda la fecha calculada en el teléfono.
            val r = repo.menu()
            if (r is Resultado.Ok) fecha = r.dato.fechaTrabajo
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Nuevo pedido (M05 a M13): un solo ViewModel compartido por todos los pasos
// ---------------------------------------------------------------------------------------------
class PedidoViewModel(private val repo: Repositorio) : ViewModel() {
    var menu by mutableStateOf<MenuDto?>(null)
        private set
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)

    // Paso 1 y 2: producto_id -> cantidad
    val platos = mutableStateMapOf<Int, Int>()
    val puraPapa = mutableStateMapOf<Int, Int>()
    val puroArroz = mutableStateMapOf<Int, Int>()
    val extras = mutableStateMapOf<Int, Int>()

    // Paso 3 y 4
    var tipoPedido by mutableStateOf<String?>(null)
    var tipoEntrega by mutableStateOf<String?>(null)
    var clienteNombre by mutableStateOf("")
    var clienteTelefono by mutableStateOf("")
    var zonaId by mutableStateOf<Int?>(null)
    var lluvia by mutableStateOf(false)

    // Resumen y cobro
    var calculo by mutableStateOf<CalculoDto?>(null)
        private set
    var metodoPago by mutableStateOf<String?>(null)
    /** Efectivo (SCRUM-48): denominación en centavos -> cantidad de billetes o monedas que entrega. */
    val billetes = mutableStateMapOf<Int, Int>()
    /** Pago mixto: lo que el cliente entrega en efectivo, tal como se escribe. */
    var efectivoMixto by mutableStateOf("")
    var registrado by mutableStateOf<PedidoDto?>(null)
        private set

    /** true cuando no hay una caja abierta: se muestra el aviso "Caja cerrada" y la venta no se registra. */
    var cajaCerrada by mutableStateOf(false)

    val montoMixto: Double? get() = efectivoMixto.trim().replace(',', '.').toDoubleOrNull()

    /** El efectivo del pago mixto debe ser mayor que cero y menor que el total. */
    fun mixtoValido(total: Double): Boolean = montoMixto?.let { it > 0 && it < total } == true

    val esDelivery: Boolean get() = tipoEntrega == "delivery"
    val cantidadPlatos: Int get() = platos.values.sum()

    val canalTexto: String
        get() = when (tipoPedido) {
            "presencial" -> "Presencial"
            "telefono" -> "Telefónico"
            "whatsapp" -> "WhatsApp"
            else -> ""
        }
    val entregaTexto: String
        get() = when (tipoEntrega) {
            "llevar" -> "Llevar"
            "mesa" -> "Mesa"
            "delivery" -> "Delivery"
            else -> ""
        }

    /** Total de los platos (sin extras ni pura papa). Solo para mostrar en pantalla: el total oficial lo calcula Laravel. */
    val totalPlatosLocal: Double
        get() {
            val m = menu ?: return 0.0
            return m.platos.sumOf { it.precio * (platos[it.id] ?: 0) }
        }

    /** Pura papa, puro arroz y porciones extra. Solo para mostrar en pantalla. */
    val totalExtrasLocal: Double
        get() {
            val m = menu ?: return 0.0
            val recargos = (m.recargoPuraPapa ?: 0.0) * puraPapa.values.sum() + (m.recargoPuroArroz ?: 0.0) * puroArroz.values.sum()
            return recargos + m.extras.sumOf { it.precio * (extras[it.id] ?: 0) }
        }

    /** Lo que suman los billetes y monedas marcados, en centavos. */
    val recibidoCentavos: Int get() = billetes.entries.sumOf { it.key * it.value }

    /** Unidades de un pollo que todavía no son ni pura papa ni puro arroz. */
    fun presasNormales(id: Int): Int = (platos[id] ?: 0) - (puraPapa[id] ?: 0) - (puroArroz[id] ?: 0)

    val subtotalLocal: Double get() = totalPlatosLocal + totalExtrasLocal

    /** Se llama cada vez que se entra al primer paso: además del menú, revisa si hay una caja abierta. */
    fun cargarMenu() {
        if (cargando) return
        cargando = menu == null
        error = null
        viewModelScope.launch {
            when (val r = repo.menu()) {
                is Resultado.Ok -> {
                    menu = r.dato
                    // Si se eliminó un recargo mientras se armaba el pedido, se quita lo que se había marcado.
                    if (r.dato.recargoPuraPapa == null) puraPapa.clear()
                    if (r.dato.recargoPuroArroz == null) puroArroz.clear()
                    cajaCerrada = r.dato.cajaAbierta == false
                }
                is Resultado.Error -> if (menu == null) error = r.mensaje
            }
            cargando = false
        }
    }

    fun cambiarPlato(id: Int, delta: Int) {
        val nueva = ((platos[id] ?: 0) + delta).coerceIn(0, 50)
        if (nueva == 0) {
            platos.remove(id)
            puraPapa.remove(id)          // si se quita el plato, también su pura papa y su puro arroz
            puroArroz.remove(id)
        } else {
            platos[id] = nueva
            // Entre pura papa y puro arroz no pueden superar las presas pedidas: sobra primero el arroz.
            val papa = minOf(puraPapa[id] ?: 0, nueva)
            guardar(puraPapa, id, papa)
            guardar(puroArroz, id, minOf(puroArroz[id] ?: 0, nueva - papa))
        }
        calculo = null
    }

    fun cambiarPuraPapa(id: Int, delta: Int) = cambiarOpcion(puraPapa, id, delta)

    fun cambiarPuroArroz(id: Int, delta: Int) = cambiarOpcion(puroArroz, id, delta)

    private fun cambiarOpcion(opcion: MutableMap<Int, Int>, id: Int, delta: Int) {
        val actual = opcion[id] ?: 0
        guardar(opcion, id, (actual + delta).coerceIn(0, actual + presasNormales(id)))
        calculo = null
    }

    private fun guardar(mapa: MutableMap<Int, Int>, id: Int, valor: Int) {
        if (valor <= 0) mapa.remove(id) else mapa[id] = valor
    }

    fun cambiarBillete(centavos: Int, delta: Int) {
        guardar(billetes, centavos, ((billetes[centavos] ?: 0) + delta).coerceIn(0, 100))
        error = null
    }

    fun quitarBilletes() {
        billetes.clear()
        error = null
    }

    fun cambiarExtra(id: Int, delta: Int) {
        val nueva = ((extras[id] ?: 0) + delta).coerceIn(0, 20)
        if (nueva == 0) extras.remove(id) else extras[id] = nueva
        calculo = null
    }

    fun elegirEntrega(tipo: String) {
        tipoEntrega = tipo
        if (tipo != "delivery") {
            zonaId = null
            lluvia = false
        }
        calculo = null
    }

    private fun armar(cobro: Boolean): PedidoRequest = PedidoRequest(
        platos = platos.map { (id, cant) -> PlatoItem(id, cant, puraPapa[id] ?: 0, puroArroz[id] ?: 0) },
        extras = extras.map { (id, cant) -> ExtraItem(id, cant) },
        tipoPedido = tipoPedido,
        tipoEntrega = tipoEntrega ?: "llevar",
        clienteNombre = clienteNombre.trim().ifEmpty { null },
        clienteTelefono = clienteTelefono.trim().ifEmpty { null },
        zonaId = if (esDelivery) zonaId else null,
        lluvia = esDelivery && lluvia,
        metodoPago = if (cobro) metodoPago else null,
        billetes = if (cobro && metodoPago == "efectivo") billetes.entries.associate { it.key.toString() to it.value } else null,
        montoEfectivo = if (cobro && metodoPago == "mixto") montoMixto else null,
    )

    /** Resumen (M10): el total lo calcula Laravel. */
    fun calcular() {
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.calcular(armar(false))) {
                is Resultado.Ok -> calculo = r.dato
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }

    /** Cobro (M11, M12 y M33): registra el pedido. Queda "pendiente" y entra a la cola de cocina. */
    fun cobrar(alRegistrar: () -> Unit) {
        if (cargando) return          // evita registrar dos veces si se toca dos veces
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.guardarPedido(armar(true))) {
                is Resultado.Ok -> {
                    registrado = r.dato
                    cargando = false
                    alRegistrar()
                }
                is Resultado.Error -> {
                    // 409: la caja se cerró mientras se armaba el pedido.
                    if (r.codigo == 409) cajaCerrada = true else error = r.mensaje
                    cargando = false
                }
            }
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Pedidos del día (M14) y detalle (M15)
// ---------------------------------------------------------------------------------------------
class PedidosViewModel(private val repo: Repositorio) : ViewModel() {
    val pedidos = mutableStateListOf<PedidoDto>()
    var fecha by mutableStateOf("")
        private set
    var filtro by mutableStateOf<String?>(null)
        private set
    /** Pedidos que cocina ya marcó como listos, para el aviso de caja; no depende del filtro. */
    var listos by mutableStateOf<List<Int>>(emptyList())
        private set
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set

    fun filtrar(estado: String?) {
        filtro = estado
        cargar()
    }

    fun cargar() {
        cargando = true
        viewModelScope.launch {
            // Se piden todos y se filtra aquí, para saber siempre cuáles están listos.
            when (val r = repo.pedidos(null)) {
                is Resultado.Ok -> {
                    fecha = r.dato.fechaTrabajo
                    listos = r.dato.pedidos.filter { it.estado == "listo" }.map { it.id }.sorted()
                    pedidos.clear()
                    pedidos.addAll(r.dato.pedidos.filter { filtro == null || it.estado == filtro })
                    error = null
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }
}

class DetalleViewModel(private val repo: Repositorio, private val id: Int) : ViewModel() {
    var pedido by mutableStateOf<PedidoDto?>(null)
        private set
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set

    init {
        cargar()
    }

    fun cargar() {
        cargando = true
        viewModelScope.launch {
            when (val r = repo.pedido(id)) {
                is Resultado.Ok -> {
                    pedido = r.dato
                    error = null
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }

    private fun accion(llamada: suspend () -> Resultado<PedidoDto>) {
        if (cargando) return
        cargando = true
        viewModelScope.launch {
            when (val r = llamada()) {
                is Resultado.Ok -> {
                    pedido = r.dato
                    error = null
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }

    fun entregar() = accion { repo.entregar(id) }

    /** SCRUM-36 y 46. Si cocina ya lo inició, el servidor lo rechaza y se vuelve a cargar su estado. */
    fun anular() {
        if (cargando) return
        cargando = true
        viewModelScope.launch {
            when (val r = repo.anular(id)) {
                is Resultado.Ok -> {
                    pedido = r.dato
                    error = null
                }
                is Resultado.Error -> {
                    val actual = repo.pedido(id)
                    if (actual is Resultado.Ok) pedido = actual.dato
                    error = r.mensaje
                }
            }
            cargando = false
        }
    }
    fun iniciar() = accion { repo.iniciar(id) }
    fun listo() = accion { repo.listo(id) }
}

// ---------------------------------------------------------------------------------------------
// Cola de cocina (M18)
// ---------------------------------------------------------------------------------------------
class CocinaViewModel(private val repo: Repositorio) : ViewModel() {
    val cola = mutableStateListOf<PedidoDto>()
    /** Minutos de espera si el arroz está agotado; null si hay arroz. */
    var esperaArroz by mutableStateOf<Int?>(null)
        private set
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set

    fun cargar() {
        cargando = true
        viewModelScope.launch {
            when (val r = repo.cola()) {
                is Resultado.Ok -> {
                    cola.clear()
                    cola.addAll(r.dato.pedidos)
                    esperaArroz = if (r.dato.arrozAgotado) r.dato.esperaMin else null
                    error = null
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Arroz agotado (M21, SCRUM-34)
// ---------------------------------------------------------------------------------------------
class ArrozViewModel(private val repo: Repositorio) : ViewModel() {
    var agotado by mutableStateOf(false)
        private set
    /** Verdadero cuando ya se conoce lo que dice el servidor: antes no se puede guardar. */
    var listo by mutableStateOf(false)
        private set
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set
    var guardado by mutableStateOf(false)
        private set

    init {
        cargar()
    }

    fun cargar() {
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.arroz()) {
                is Resultado.Ok -> {
                    agotado = r.dato.arrozAgotado
                    listo = true
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }

    fun marcar(valor: Boolean) {
        agotado = valor
        guardado = false
    }

    fun guardar() {
        if (cargando) return
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.marcarArroz(agotado)) {
                is Resultado.Ok -> {
                    agotado = r.dato.arrozAgotado
                    guardado = true
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Caja y arqueo (M22 a M25, M34 y M35)
// ---------------------------------------------------------------------------------------------
class CajaViewModel(private val repo: Repositorio) : ViewModel() {
    var estado by mutableStateOf<CajaEstadoDto?>(null)
        private set
    /** Arqueo calculado, todavía sin cerrar (M24 y M25). */
    var resultado by mutableStateOf<CajaResultadoDto?>(null)
        private set
    /** Caja recién cerrada (M35). */
    var cierre by mutableStateOf<CajaResultadoDto?>(null)
        private set
    var contando by mutableStateOf(false)
        private set
    val conteo = mutableStateMapOf<Int, Int>()          // denominación en centavos -> cantidad
    var qrCuenta by mutableStateOf("")
    /** Motivo que escribe la propietaria para cerrar una caja que no cuadra. */
    var motivo by mutableStateOf("")
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set
    /** Hoja del arqueo lista para mandar a imprimir. */
    var paraImprimir by mutableStateOf<String?>(null)

    val totalContado: Double get() = conteo.entries.sumOf { it.key.toLong() * it.value } / 100.0
    val montoQr: Double? get() = qrCuenta.trim().replace(',', '.').toDoubleOrNull()?.takeIf { it >= 0 }

    fun cargar() {
        cargando = true
        viewModelScope.launch {
            when (val r = repo.caja()) {
                is Resultado.Ok -> {
                    estado = r.dato
                    error = null
                    // Si otra persona cerró la caja mientras se contaba, se vuelve al inicio del módulo.
                    if (!r.dato.abierta) {
                        resultado = null
                        contando = false
                    }
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }

    fun poner(den: Int, cantidad: Int) {
        val n = cantidad.coerceIn(0, 5000)
        if (n == 0) conteo.remove(den) else conteo[den] = n
    }

    fun cambiar(den: Int, delta: Int) = poner(den, (conteo[den] ?: 0) + delta)

    /** El servidor espera todas las denominaciones, también las que están en cero. */
    private fun conteoCompleto(): Map<String, Int> =
        (estado?.denominaciones ?: emptyList()).associate { it.toString() to (conteo[it] ?: 0) }

    fun abrir() {
        if (cargando) return
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.abrirCaja(conteoCompleto())) {
                is Resultado.Ok -> {
                    estado = r.dato
                    conteo.clear()
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }

    fun empezarCierre() {
        conteo.clear()
        qrCuenta = ""
        motivo = ""
        resultado = null
        error = null
        contando = true
    }

    /** "<" o atrás: del resultado vuelve al conteo y del conteo a la caja abierta. Devuelve false si ya no hay pasos. */
    fun retroceder(): Boolean = when {
        resultado != null -> {
            resultado = null
            contando = true
            true
        }
        contando -> {
            contando = false
            error = null
            true
        }
        else -> false
    }

    private fun datosCierre(): CierreRequest? =
        montoQr?.let { CierreRequest(conteoCompleto(), it, numero = estado?.numero, observaciones = motivo.trim().ifEmpty { null }) }

    /** Compara lo contado y el QR de la cuenta con lo que registró el sistema (M24). */
    fun calcular() {
        val datos = datosCierre()
        if (datos == null) {
            error = "Anote el total QR que figura en la cuenta (si no hubo, escriba 0)."
            return
        }
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.contar(datos)) {
                is Resultado.Ok -> {
                    resultado = r.dato
                    contando = false
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }

    fun cerrar() {
        val datos = datosCierre() ?: return
        if (cargando) return
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.cerrarCaja(datos)) {
                is Resultado.Ok -> {
                    cierre = r.dato
                    resultado = null
                    contando = false
                    conteo.clear()
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }

    fun abrirOtra() {
        cierre = null
        conteo.clear()
        estado = null
        cargar()
    }

    fun imprimir() {
        val numero = cierre?.numero ?: return
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.arqueo(numero)) {
                is Resultado.Ok -> paraImprimir = r.dato
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }
}
