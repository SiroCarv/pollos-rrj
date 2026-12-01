package bo.pollosrrj.app.data

import okhttp3.ResponseBody
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Path
import retrofit2.http.Query

/** Una función por cada ruta de routes/api.php. La URL base termina en /api/. */
interface ApiService {
    @POST("login") suspend fun login(@Body body: LoginRequest): LoginResponse
    @POST("registro") suspend fun registro(@Body body: RegistroRequest): MensajeDto
    @GET("registro/roles") suspend fun rolesRegistro(): RolesDto
    @GET("yo") suspend fun yo(): UsuarioDto
    @POST("logout") suspend fun logout(): MensajeDto
    @POST("recuperar") suspend fun recuperar(@Body body: RecuperarRequest): RecuperarDto
    @POST("cambiar-clave") suspend fun cambiarClave(@Body body: CambiarClaveRequest): UsuarioDto

    @GET("menu") suspend fun menu(): MenuDto

    @POST("pedidos/calcular") suspend fun calcular(@Body body: PedidoRequest): CalculoDto
    @POST("pedidos") suspend fun guardarPedido(@Body body: PedidoRequest): PedidoDto
    @GET("pedidos") suspend fun pedidos(@Query("estado") estado: String? = null): PedidosDiaDto
    @GET("pedidos/{id}") suspend fun pedido(@Path("id") id: Int): PedidoDto
    @POST("pedidos/{id}/entregar") suspend fun entregar(@Path("id") id: Int): PedidoDto
    @POST("pedidos/{id}/anular") suspend fun anular(@Path("id") id: Int): PedidoDto

    @GET("cocina") suspend fun cola(): ColaDto
    @GET("cocina/arroz") suspend fun arroz(): ArrozDto
    @POST("cocina/arroz") suspend fun marcarArroz(@Body body: ArrozRequest): ArrozDto
    @POST("cocina/{id}/iniciar") suspend fun iniciar(@Path("id") id: Int): PedidoDto
    @POST("cocina/{id}/listo") suspend fun listo(@Path("id") id: Int): PedidoDto

    @GET("caja") suspend fun caja(): CajaEstadoDto
    @POST("caja/abrir") suspend fun abrirCaja(@Body body: AbrirCajaRequest): CajaEstadoDto
    @POST("caja/conteo") suspend fun contar(@Body body: CierreRequest): CajaResultadoDto
    @POST("caja/cerrar") suspend fun cerrarCaja(@Body body: CierreRequest): CajaResultadoDto
    /** Hoja del arqueo (HTML) para imprimir. */
    @GET("caja/{id}/arqueo") suspend fun arqueo(@Path("id") id: Int): ResponseBody
}
