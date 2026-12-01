package bo.pollosrrj.app.data

import com.google.gson.annotations.SerializedName

// Modelos que coinciden con el JSON de la API de Laravel (routes/api.php).
// Los importes llegan como números en bolivianos (Bs).

// ---------- Sesión ----------
data class LoginRequest(val usuario: String, val password: String, val dispositivo: String? = null)

data class UsuarioDto(
    val id: Int,
    @SerializedName("nombre_completo") val nombreCompleto: String,
    val usuario: String,
    val roles: List<String>,
    /** Módulos a los que entra por sus roles (SCRUM-49): "pedidos", "cocina", "caja", "compras", "menu", "reportes". */
    val modulos: List<String>? = null,
    /** Entró con una contraseña temporal: primero debe elegir una nueva (M29). */
    @SerializedName("debe_cambiar_password") val debeCambiarClave: Boolean = false,
)

data class LoginResponse(val token: String, val usuario: UsuarioDto)

data class MensajeDto(val message: String?)

// ---------- Recuperar contraseña (SCRUM-39) ----------
data class RecuperarRequest(val usuario: String)

/** tipo: "solicitud" (la recibe la propietaria) o "correo" (se envió un enlace). */
data class RecuperarDto(val tipo: String, val correo: String?)

data class CambiarClaveRequest(
    @SerializedName("password_actual") val actual: String,
    val password: String,
    @SerializedName("password_confirmation") val confirmacion: String,
)

/** Roles que se pueden pedir al registrarse (los base menos propietaria y los que ella creó). */
data class RolesDto(val roles: List<String>)

/** SCRUM-38: solicitud de cuenta nueva; queda pendiente hasta que la propietaria la aprueba. */
data class RegistroRequest(
    @SerializedName("nombre_completo") val nombreCompleto: String,
    val usuario: String,
    /** Solo sirve para recuperar la contraseña. */
    val email: String,
    val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String,
    val rol: String,
)

/** Cuerpo de los errores de Laravel: { message, errors: { campo: [mensajes] } }. */
data class ErrorBody(val message: String?, val errors: Map<String, List<String>>?, val codigo: String? = null)

// ---------- Menú ----------
data class ProductoDto(
    val id: Int,
    val nombre: String,
    @SerializedName("nombre_corto") val nombreCorto: String,
    val categoria: String,
    val precio: Double,
    /** Nombre del dibujo del producto (SCRUM-51); sin imagen se muestra solo el nombre y el precio. */
    val imagen: String? = null,
)

data class ZonaDto(
    val id: Int,
    val nombre: String,
    @SerializedName("tarifa_base") val tarifaBase: Double,
    @SerializedName("recargo_lluvia") val recargoLluvia: Double,
)

data class MenuDto(
    val platos: List<ProductoDto>,
    val extras: List<ProductoDto>,
    /** null: el recargo se eliminó del menú y la opción no se ofrece. */
    @SerializedName("recargo_pura_papa") val recargoPuraPapa: Double?,
    @SerializedName("recargo_puro_arroz") val recargoPuroArroz: Double?,
    val zonas: List<ZonaDto>,
    /** Billetes y monedas en centavos: 20000 = Bs 200, 50 = Bs 0,50. */
    val denominaciones: List<Int>,
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
    /** Sin una caja abierta no se registran ventas. */
    @SerializedName("caja_abierta") val cajaAbierta: Boolean? = null,
)

// ---------- Pedido ----------
data class PlatoItem(
    @SerializedName("producto_id") val productoId: Int,
    val cantidad: Int,
    @SerializedName("pura_papa") val puraPapa: Int = 0,
    @SerializedName("puro_arroz") val puroArroz: Int = 0,
)

data class ExtraItem(
    @SerializedName("producto_id") val productoId: Int,
    val cantidad: Int,
)

/**
 * Cuerpo para /pedidos/calcular y /pedidos. La app nunca envía precios ni totales: el servidor los calcula (RNF-01).
 * Los campos null no se envían (Gson los omite).
 */
data class PedidoRequest(
    val platos: List<PlatoItem>,
    val extras: List<ExtraItem>,
    @SerializedName("tipo_pedido") val tipoPedido: String? = null,
    @SerializedName("tipo_entrega") val tipoEntrega: String,
    @SerializedName("cliente_nombre") val clienteNombre: String? = null,
    @SerializedName("cliente_telefono") val clienteTelefono: String? = null,
    @SerializedName("zona_id") val zonaId: Int? = null,
    val lluvia: Boolean = false,
    @SerializedName("metodo_pago") val metodoPago: String? = null,
    /** Solo en efectivo (SCRUM-48): denominación en centavos (como texto) -> cantidad que entrega. */
    val billetes: Map<String, Int>? = null,
    /** Solo en pago mixto: lo que entrega en efectivo (el resto va por QR). */
    @SerializedName("monto_efectivo") val montoEfectivo: Double? = null,
)

data class LineaDto(
    @SerializedName("producto_id") val productoId: Int,
    val nombre: String,
    val cantidad: Int,
    @SerializedName("pura_papa") val puraPapa: Boolean,
    @SerializedName("puro_arroz") val puroArroz: Boolean,
    @SerializedName("precio_unitario") val precioUnitario: Double,
    val subtotal: Double,
)

data class CalculoDto(
    val lineas: List<LineaDto>,
    val subtotal: Double,
    val zona: String?,
    val tarifa: Double,
    @SerializedName("recargo_lluvia") val recargoLluvia: Double,
    @SerializedName("costo_delivery") val costoDelivery: Double,
    val total: Double,
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
)

data class DetalleDto(
    @SerializedName("producto_id") val productoId: Int,
    val nombre: String,
    val cantidad: Int,
    @SerializedName("pura_papa") val puraPapa: Boolean,
    @SerializedName("puro_arroz") val puroArroz: Boolean,
    @SerializedName("precio_unitario") val precioUnitario: Double,
    val subtotal: Double,
)

data class PedidoDto(
    val id: Int,
    val estado: String,
    @SerializedName("estado_texto") val estadoTexto: String,
    @SerializedName("tipo_pedido") val tipoPedido: String,
    @SerializedName("canal_texto") val canalTexto: String,
    @SerializedName("tipo_entrega") val tipoEntrega: String,
    @SerializedName("entrega_texto") val entregaTexto: String,
    @SerializedName("cliente_nombre") val clienteNombre: String?,
    @SerializedName("cliente_telefono") val clienteTelefono: String?,
    val zona: String?,
    @SerializedName("hay_lluvia") val hayLluvia: Boolean,
    val subtotal: Double,
    @SerializedName("costo_delivery") val costoDelivery: Double,
    val total: Double,
    val pagado: Boolean,
    @SerializedName("metodo_pago") val metodoPago: String?,
    @SerializedName("monto_recibido") val montoRecibido: Double?,
    val cambio: Double?,
    @SerializedName("monto_efectivo") val montoEfectivo: Double? = null,
    @SerializedName("monto_qr") val montoQr: Double? = null,
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
    @SerializedName("hora_pedido") val horaPedido: String,
    /** Billetes y monedas que entregó, solo en efectivo. */
    val billetes: List<BilleteDto>? = null,
    @SerializedName("minutos_espera") val minutosEspera: Int?,
    val detalles: List<DetalleDto>?,
    /** Hora en que cocina inició la preparación (null mientras el pedido sigue pendiente). */
    @SerializedName("hora_cocina_inicio") val horaCocinaInicio: String? = null,
    /** Espera estimada que quedó en el pedido cuando se registró con el arroz agotado (SCRUM-34). */
    @SerializedName("tiempo_espera_min") val tiempoEsperaMin: Int? = null,
)

/** denominacion en centavos: 5000 = Bs 50. */
data class BilleteDto(val denominacion: Int, val cantidad: Int)

data class PedidosDiaDto(
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
    val pedidos: List<PedidoDto>,
)

data class ColaDto(
    val pedidos: List<PedidoDto>,
    @SerializedName("arroz_agotado") val arrozAgotado: Boolean = false,
    @SerializedName("espera_min") val esperaMin: Int? = null,
)

// ---------- Arroz agotado (SCRUM-34) ----------
data class ArrozDto(
    @SerializedName("arroz_agotado") val arrozAgotado: Boolean,
    @SerializedName("espera_min") val esperaMin: Int?,
)

data class ArrozRequest(val agotado: Boolean)

// ---------- Caja y arqueo ----------
data class UltimoCierreDto(
    val numero: Int,
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
    @SerializedName("diferencia_efectivo") val diferenciaEfectivo: Double,
    @SerializedName("diferencia_qr") val diferenciaQr: Double?,
)

data class CajaEstadoDto(
    val abierta: Boolean,
    val numero: Int?,
    @SerializedName("abierta_por") val abiertaPor: String?,
    @SerializedName("fecha_hora_apertura") val fechaHoraApertura: String?,
    @SerializedName("saldo_inicial") val saldoInicial: Double?,
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
    val ahora: String,
    /** Valores en centavos: 20000 = Bs 200, 50 = Bs 0,50. */
    val denominaciones: List<Int>,
    @SerializedName("ultimo_cierre") val ultimoCierre: UltimoCierreDto?,
)

/** conteo: denominación en centavos (como texto, "20000", "50", ...) -> cantidad de billetes o monedas. */
data class AbrirCajaRequest(val conteo: Map<String, Int>, val observaciones: String? = null)

data class CierreRequest(
    val conteo: Map<String, Int>,
    @SerializedName("qr_en_cuenta") val qrEnCuenta: Double,
    val numero: Int? = null,
    val observaciones: String? = null,
)

data class CajaResultadoDto(
    val numero: Int,
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
    @SerializedName("abierta_por") val abiertaPor: String?,
    @SerializedName("saldo_inicial") val saldoInicial: Double,
    @SerializedName("ingresos_efectivo") val ingresosEfectivo: Double,
    @SerializedName("ingresos_qr") val ingresosQr: Double,
    @SerializedName("delivery_qr") val deliveryQr: Double,
    @SerializedName("total_recaudado") val totalRecaudado: Double,
    @SerializedName("saldo_neto") val saldoNeto: Double,
    @SerializedName("efectivo_esperado") val efectivoEsperado: Double,
    @SerializedName("efectivo_contado") val efectivoContado: Double,
    @SerializedName("diferencia_efectivo") val diferenciaEfectivo: Double,
    /** "cuadra", "faltante" o "sobrante". */
    @SerializedName("resultado_efectivo") val resultadoEfectivo: String,
    @SerializedName("qr_en_cuenta") val qrEnCuenta: Double,
    @SerializedName("diferencia_qr") val diferenciaQr: Double,
    @SerializedName("resultado_qr") val resultadoQr: String,
    val cerrada: Boolean = false,
    @SerializedName("cerrada_por") val cerradaPor: String? = null,
    @SerializedName("fecha_hora_cierre") val fechaHoraCierre: String? = null,
    /** Verdadero si el efectivo y el QR cuadran. Sin eso no se puede cerrar (SCRUM-56). */
    val cuadra: Boolean = false,
    /** Solo la propietaria puede cerrar una caja que no cuadra, escribiendo el motivo. */
    @SerializedName("puede_cerrar_sin_cuadrar") val puedeCerrarSinCuadrar: Boolean = false,
    val observaciones: String? = null,
)
