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
)

data class LoginResponse(val token: String, val usuario: UsuarioDto)

data class MensajeDto(val message: String?)

/** SCRUM-38: solicitud de cuenta nueva; queda pendiente hasta que la propietaria la aprueba. */
data class RegistroRequest(
    @SerializedName("nombre_completo") val nombreCompleto: String,
    val usuario: String,
    val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String,
    val rol: String,
)

/** Cuerpo de los errores de Laravel: { message, errors: { campo: [mensajes] } }. */
data class ErrorBody(val message: String?, val errors: Map<String, List<String>>?)

// ---------- Menú ----------
data class ProductoDto(
    val id: Int,
    val nombre: String,
    @SerializedName("nombre_corto") val nombreCorto: String,
    val categoria: String,
    val precio: Double,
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
    @SerializedName("recargo_pura_papa") val recargoPuraPapa: Double,
    val zonas: List<ZonaDto>,
    val billetes: List<Int>,
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
)

// ---------- Pedido ----------
data class PlatoItem(
    @SerializedName("producto_id") val productoId: Int,
    val cantidad: Int,
    @SerializedName("pura_papa") val puraPapa: Int = 0,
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
    @SerializedName("monto_recibido") val montoRecibido: Double? = null,
)

data class LineaDto(
    @SerializedName("producto_id") val productoId: Int,
    val nombre: String,
    val cantidad: Int,
    @SerializedName("pura_papa") val puraPapa: Boolean,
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
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
    @SerializedName("hora_pedido") val horaPedido: String,
    @SerializedName("minutos_espera") val minutosEspera: Int?,
    val detalles: List<DetalleDto>?,
    /** Hora en que cocina inició la preparación (null mientras el pedido sigue pendiente). */
    @SerializedName("hora_cocina_inicio") val horaCocinaInicio: String? = null,
)

data class PedidosDiaDto(
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
    val pedidos: List<PedidoDto>,
)

data class ColaDto(val pedidos: List<PedidoDto>)

// ---------- Caja y arqueo ----------
data class UltimoCierreDto(
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
    val diferencia: Double,
)

data class CajaEstadoDto(
    val abierta: Boolean,
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
    @SerializedName("caja_inicial") val cajaInicial: Double?,
    @SerializedName("ya_conto") val yaConto: Boolean,
    val denominaciones: List<Int>,
    @SerializedName("ultimo_cierre") val ultimoCierre: UltimoCierreDto?,
)

data class AbrirCajaRequest(@SerializedName("caja_inicial") val cajaInicial: Double)

/** conteo: denominación (como texto, "200", "100", ...) -> cantidad de billetes o monedas. */
data class ConteoRequest(val conteo: Map<String, Int>, val observaciones: String? = null)

data class CajaResultadoDto(
    @SerializedName("fecha_trabajo") val fechaTrabajo: String,
    @SerializedName("caja_inicial") val cajaInicial: Double,
    @SerializedName("total_efectivo") val totalEfectivo: Double,
    @SerializedName("total_qr") val totalQr: Double,
    @SerializedName("delivery_qr") val deliveryQr: Double,
    @SerializedName("total_recaudado") val totalRecaudado: Double,
    val esperado: Double,
    val contado: Double,
    val diferencia: Double,
    /** "cuadra", "faltante" o "sobrante". */
    val resultado: String,
    val cerrada: Boolean? = null,
)
