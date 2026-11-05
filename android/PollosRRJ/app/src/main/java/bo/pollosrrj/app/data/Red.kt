package bo.pollosrrj.app.data

import okhttp3.OkHttpClient
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

/** Construye el cliente Retrofit. Si cambia la dirección del servidor, se vuelve a construir. */
class Red(private val sesion: Sesion) {
    private var urlActual: String? = null
    private var servicio: ApiService? = null

    private val http: OkHttpClient = OkHttpClient.Builder()
        .connectTimeout(15, TimeUnit.SECONDS)
        .readTimeout(20, TimeUnit.SECONDS)
        .addInterceptor { cadena ->
            val pedido = cadena.request().newBuilder().header("Accept", "application/json")
            sesion.token?.let { pedido.header("Authorization", "Bearer $it") }
            cadena.proceed(pedido.build())
        }
        .build()

    val api: ApiService
        @Synchronized get() {
            val url = normalizar(sesion.baseUrl)
            val actual = servicio
            if (actual != null && url == urlActual) return actual
            val nuevo = Retrofit.Builder()
                .baseUrl(url)
                .client(http)
                .addConverterFactory(GsonConverterFactory.create())
                .build()
                .create(ApiService::class.java)
            servicio = nuevo
            urlActual = url
            return nuevo
        }

    /** "192.168.0.5:8000" -> "http://192.168.0.5:8000/api/" */
    private fun normalizar(base: String): String {
        var url = base.trim().trimEnd('/')
        if (!url.startsWith("http://") && !url.startsWith("https://")) url = "http://$url"
        if (url.endsWith("/api")) url = url.removeSuffix("/api")
        return "$url/api/"
    }
}
