package bo.pollosrrj.app.data

import android.os.Build
import com.google.gson.Gson
import kotlinx.coroutines.CancellationException
import retrofit2.HttpException
import java.io.IOException

sealed class Resultado<out T> {
    data class Ok<T>(val dato: T) : Resultado<T>()
    data class Error(val mensaje: String, val codigo: Int = 0) : Resultado<Nothing>()
}

/** Capa entre las pantallas y la API: convierte las respuestas y los errores en mensajes para el usuario. */
class Repositorio(private val red: Red, private val sesion: Sesion) {
    private val gson = Gson()

    private suspend fun <T> llamar(bloque: suspend (ApiService) -> T): Resultado<T> = try {
        Resultado.Ok(bloque(red.api))
    } catch (e: CancellationException) {
        throw e
    } catch (e: HttpException) {
        errorHttp(e)
    } catch (e: IOException) {
        Resultado.Error("No hay conexión con el servidor. Revise el Wi-Fi y la dirección del servidor.")
    } catch (e: IllegalArgumentException) {
        Resultado.Error("La dirección del servidor no es válida.")
    } catch (e: Exception) {
        Resultado.Error("Ocurrió un error inesperado (${e.message}).")
    }

    private fun errorHttp(e: HttpException): Resultado.Error {
        val cuerpo = try {
            e.response()?.errorBody()?.string()
        } catch (ex: Exception) {
            null
        }
        val parseado = try {
            gson.fromJson(cuerpo, ErrorBody::class.java)
        } catch (ex: Exception) {
            null
        }
        // En los errores de validación (422) se muestra el primer mensaje del campo con error.
        val primero = parseado?.errors?.values?.firstOrNull()?.firstOrNull()
        val mensaje = primero ?: parseado?.message?.takeIf { it.isNotBlank() } ?: "Error ${e.code()} del servidor."
        // 401 con sesión iniciada = token vencido o cerrado: la app vuelve al login.
        if (e.code() == 401 && sesion.usuario != null) sesion.cerrar()
        // La propietaria restableció la contraseña: la app pasa a pedir la nueva.
        if (parseado?.codigo == "cambiar_clave") sesion.usuario?.let { sesion.actualizar(it.copy(debeCambiarClave = true)) }
        return Resultado.Error(mensaje, e.code())
    }

    // ---------- Sesión ----------
    suspend fun login(servidor: String, usuario: String, clave: String): Resultado<UsuarioDto> {
        sesion.baseUrl = servidor
        return when (val r = llamar { it.login(LoginRequest(usuario.trim(), clave, Build.MODEL)) }) {
            is Resultado.Ok -> {
                sesion.guardar(r.dato.token, r.dato.usuario)
                Resultado.Ok(r.dato.usuario)
            }
            is Resultado.Error -> r
        }
    }

    /** SCRUM-38: crea la solicitud de cuenta (queda pendiente de aprobación; no inicia sesión). */
    suspend fun registrar(servidor: String, datos: RegistroRequest): Resultado<MensajeDto> {
        sesion.baseUrl = servidor
        return llamar { it.registro(datos) }
    }

    suspend fun rolesRegistro(servidor: String): Resultado<RolesDto> {
        sesion.baseUrl = servidor
        return llamar { it.rolesRegistro() }
    }

    /** Vuelve a pedir el usuario con sus roles y módulos: la propietaria pudo cambiarlos (SCRUM-49). */
    suspend fun actualizarUsuario() {
        val r = llamar { it.yo() }
        if (r is Resultado.Ok && sesion.usuario != null) sesion.actualizar(r.dato)
    }

    // ---------- Recuperar contraseña (SCRUM-39) ----------
    suspend fun recuperar(servidor: String, usuario: String): Resultado<RecuperarDto> {
        sesion.baseUrl = servidor
        return llamar { it.recuperar(RecuperarRequest(usuario.trim())) }
    }

    suspend fun cambiarClave(actual: String, nueva: String, repetir: String): Resultado<UsuarioDto> {
        val r = llamar { it.cambiarClave(CambiarClaveRequest(actual, nueva, repetir)) }
        if (r is Resultado.Ok) sesion.actualizar(r.dato)
        return r
    }

    suspend fun cerrarSesion() {
        llamar { it.logout() }
        sesion.cerrar()
    }

    // ---------- Pedido ----------
    suspend fun menu() = llamar { it.menu() }
    suspend fun calcular(p: PedidoRequest) = llamar { it.calcular(p) }
    suspend fun guardarPedido(p: PedidoRequest) = llamar { it.guardarPedido(p) }
    suspend fun pedidos(estado: String?) = llamar { it.pedidos(estado) }
    suspend fun pedido(id: Int) = llamar { it.pedido(id) }
    suspend fun entregar(id: Int) = llamar { it.entregar(id) }
    suspend fun anular(id: Int) = llamar { it.anular(id) }

    // ---------- Cocina ----------
    suspend fun cola() = llamar { it.cola() }
    suspend fun arroz() = llamar { it.arroz() }
    suspend fun marcarArroz(agotado: Boolean) = llamar { it.marcarArroz(ArrozRequest(agotado)) }
    suspend fun iniciar(id: Int) = llamar { it.iniciar(id) }
    suspend fun listo(id: Int) = llamar { it.listo(id) }

    // ---------- Caja ----------
    suspend fun caja() = llamar { it.caja() }
    suspend fun abrirCaja(conteo: Map<String, Int>) = llamar { it.abrirCaja(AbrirCajaRequest(conteo)) }
    suspend fun contar(cierre: CierreRequest) = llamar { it.contar(cierre) }
    suspend fun cerrarCaja(cierre: CierreRequest) = llamar { it.cerrarCaja(cierre) }
    suspend fun arqueo(id: Int) = llamar { it.arqueo(id).string() }
}
