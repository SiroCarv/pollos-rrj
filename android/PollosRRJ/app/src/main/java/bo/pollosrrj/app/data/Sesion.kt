package bo.pollosrrj.app.data

import android.content.Context
import com.google.gson.Gson
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow

/**
 * Guarda en el celular la dirección del servidor, el token y el usuario con sus roles.
 * El token se envía en cada llamada como "Authorization: Bearer ..." (RNF-04).
 */
class Sesion(context: Context) {
    private val prefs = context.getSharedPreferences("sesion_rrj", Context.MODE_PRIVATE)
    private val gson = Gson()

    private val _usuario = MutableStateFlow(leerUsuario())

    /** Cambia a null cuando se cierra la sesión o el servidor responde 401 (token vencido). */
    val usuarioFlow: StateFlow<UsuarioDto?> = _usuario.asStateFlow()
    val usuario: UsuarioDto? get() = _usuario.value

    val token: String? get() = prefs.getString(K_TOKEN, null)

    /** Dirección del servidor sin "/api". En el emulador, el PC es http://10.0.2.2:8000 */
    var baseUrl: String
        get() = prefs.getString(K_URL, URL_POR_DEFECTO) ?: URL_POR_DEFECTO
        set(valor) {
            prefs.edit().putString(K_URL, valor.trim()).apply()
        }

    fun guardar(token: String, usuario: UsuarioDto) {
        prefs.edit().putString(K_TOKEN, token).putString(K_USUARIO, gson.toJson(usuario)).apply()
        _usuario.value = usuario
    }

    /** Cambia los datos del usuario sin tocar el token. */
    fun actualizar(usuario: UsuarioDto) {
        prefs.edit().putString(K_USUARIO, gson.toJson(usuario)).apply()
        _usuario.value = usuario
    }

    fun cerrar() {
        prefs.edit().remove(K_TOKEN).remove(K_USUARIO).apply()
        _usuario.value = null
    }

    fun tieneRol(vararg roles: String): Boolean = usuario?.roles?.any { it in roles } == true

    /** Verdadero si alguno de sus roles incluye alguno de esos módulos (SCRUM-49). */
    fun tieneModulo(vararg modulos: String): Boolean {
        val u = usuario ?: return false
        // Una sesión guardada por una versión anterior de la app no trae los módulos: se deducen de los roles base.
        val propios = u.modulos ?: u.roles.flatMap { MODULOS_BASE[it] ?: emptyList() }
        return modulos.any { it in propios }
    }

    private fun leerUsuario(): UsuarioDto? {
        if (prefs.getString(K_TOKEN, null) == null) return null
        val json = prefs.getString(K_USUARIO, null) ?: return null
        return try {
            gson.fromJson(json, UsuarioDto::class.java)
        } catch (e: Exception) {
            null
        }
    }

    companion object {
        const val URL_POR_DEFECTO = "http://10.0.2.2:8000"
        private const val K_TOKEN = "token"
        private const val K_USUARIO = "usuario"
        private const val K_URL = "base_url"
        private val MODULOS_BASE = mapOf(
            "Propietaria" to listOf("pedidos", "cocina", "caja", "compras", "menu", "reportes"),
            "Cajera" to listOf("pedidos", "caja"),
            "Cocina" to listOf("cocina"),
        )
    }
}
