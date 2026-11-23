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
import bo.pollosrrj.app.data.ExtraItem
import bo.pollosrrj.app.data.MenuDto
import bo.pollosrrj.app.data.PedidoDto
import bo.pollosrrj.app.data.PedidoRequest
import bo.pollosrrj.app.data.PlatoItem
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
    var nombre by mutableStateOf("")
    var usuario by mutableStateOf("")
    var clave by mutableStateOf("")
    var confirmar by mutableStateOf("")
    var rol by mutableStateOf("Cajera")
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set
    var enviado by mutableStateOf(false)
        private set

    fun enviar() {
        error = when {
            nombre.isBlank() || usuario.isBlank() || clave.isBlank() || confirmar.isBlank() -> "Complete todos los campos."
            clave.length < 8 -> "La contraseña debe tener al menos 8 caracteres."
            clave != confirmar -> "Las contraseñas no coinciden."
            else -> null
        }
        if (error != null) return
        cargando = true
        viewModelScope.launch {
            val r = repo.registrar(servidor, RegistroRequest(nombre.trim(), usuario.trim(), clave, confirmar, rol))
            cargando = false
            when (r) {
                is Resultado.Ok -> enviado = true
                is Resultado.Error -> error = r.mensaje
            }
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
            // /menu solo lo pueden usar cajera y propietaria; para cocina queda la fecha calculada en el teléfono.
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
    var billete by mutableStateOf<Double?>(null)
    var registrado by mutableStateOf<PedidoDto?>(null)
        private set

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

    /** Pura papa + porciones extra. Solo para mostrar en pantalla. */
    val totalExtrasLocal: Double
        get() {
            val m = menu ?: return 0.0
            val papa = m.recargoPuraPapa * puraPapa.values.sum()
            return papa + m.extras.sumOf { it.precio * (extras[it.id] ?: 0) }
        }

    val subtotalLocal: Double get() = totalPlatosLocal + totalExtrasLocal

    fun cargarMenu() {
        if (menu != null || cargando) return
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.menu()) {
                is Resultado.Ok -> menu = r.dato
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }

    fun cambiarPlato(id: Int, delta: Int) {
        val nueva = ((platos[id] ?: 0) + delta).coerceIn(0, 50)
        if (nueva == 0) {
            platos.remove(id)
            puraPapa.remove(id)          // si se quita el plato, también su pura papa
        } else {
            platos[id] = nueva
            val papa = puraPapa[id] ?: 0
            if (papa > nueva) puraPapa[id] = nueva
        }
        calculo = null
    }

    fun cambiarPuraPapa(id: Int, delta: Int) {
        val maximo = platos[id] ?: 0
        val nueva = ((puraPapa[id] ?: 0) + delta).coerceIn(0, maximo)
        if (nueva == 0) puraPapa.remove(id) else puraPapa[id] = nueva
        calculo = null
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
        platos = platos.map { (id, cant) -> PlatoItem(id, cant, puraPapa[id] ?: 0) },
        extras = extras.map { (id, cant) -> ExtraItem(id, cant) },
        tipoPedido = tipoPedido,
        tipoEntrega = tipoEntrega ?: "llevar",
        clienteNombre = clienteNombre.trim().ifEmpty { null },
        clienteTelefono = clienteTelefono.trim().ifEmpty { null },
        zonaId = if (esDelivery) zonaId else null,
        lluvia = esDelivery && lluvia,
        metodoPago = if (cobro) metodoPago else null,
        montoRecibido = if (cobro && metodoPago == "efectivo") billete else null,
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

    /** Cobro (M11/M12): registra el pedido. Queda "pendiente" y entra a la cola de cocina. */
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
                    error = r.mensaje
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
            when (val r = repo.pedidos(filtro)) {
                is Resultado.Ok -> {
                    fecha = r.dato.fechaTrabajo
                    pedidos.clear()
                    pedidos.addAll(r.dato.pedidos)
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
    fun iniciar() = accion { repo.iniciar(id) }
    fun listo() = accion { repo.listo(id) }
}

// ---------------------------------------------------------------------------------------------
// Cola de cocina (M18)
// ---------------------------------------------------------------------------------------------
class CocinaViewModel(private val repo: Repositorio) : ViewModel() {
    val cola = mutableStateListOf<PedidoDto>()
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
                    error = null
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }
}

// ---------------------------------------------------------------------------------------------
// Caja y arqueo (M22 a M24)
// ---------------------------------------------------------------------------------------------
class CajaViewModel(private val repo: Repositorio) : ViewModel() {
    var estado by mutableStateOf<CajaEstadoDto?>(null)
        private set
    var resultado by mutableStateOf<CajaResultadoDto?>(null)
        private set
    var contando by mutableStateOf(false)
    val conteo = mutableStateMapOf<Int, Int>()          // denominación -> cantidad
    var cargando by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
    var aviso by mutableStateOf<String?>(null)

    val contado: Int get() = conteo.entries.sumOf { it.key * it.value }

    fun cargar() {
        cargando = true
        viewModelScope.launch {
            when (val r = repo.caja()) {
                is Resultado.Ok -> {
                    estado = r.dato
                    error = null
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }

    fun abrir(cajaInicial: Double) {
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.abrirCaja(cajaInicial)) {
                is Resultado.Ok -> {
                    estado = r.dato
                    aviso = "Jornada abierta."
                }
                is Resultado.Error -> error = r.mensaje
            }
            cargando = false
        }
    }

    fun cambiar(den: Int, delta: Int) {
        val n = ((conteo[den] ?: 0) + delta).coerceIn(0, 5000)
        if (n == 0) conteo.remove(den) else conteo[den] = n
    }

    fun volverAContar() {
        resultado = null
        contando = true
    }

    /** Compara lo contado con lo que dice el sistema (M24). */
    fun comparar() {
        cargando = true
        error = null
        viewModelScope.launch {
            val mapa = conteo.entries.associate { it.key.toString() to it.value }
            when (val r = repo.contar(mapa)) {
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
        cargando = true
        error = null
        viewModelScope.launch {
            when (val r = repo.cerrarCaja()) {
                is Resultado.Ok -> {
                    resultado = null
                    conteo.clear()
                    aviso = "Jornada del ${fechaCorta(r.dato.fechaTrabajo)} cerrada."
                    cargar()
                }
                is Resultado.Error -> {
                    error = r.mensaje
                    cargando = false
                }
            }
        }
    }
}
