package bo.pollosrrj.app

import android.app.Application
import bo.pollosrrj.app.data.Red
import bo.pollosrrj.app.data.Repositorio
import bo.pollosrrj.app.data.Sesion

/** Crea una sola vez la sesión (token guardado) y el repositorio que habla con la API de Laravel. */
class PollosApp : Application() {
    lateinit var sesion: Sesion
        private set
    lateinit var repo: Repositorio
        private set

    override fun onCreate() {
        super.onCreate()
        sesion = Sesion(this)
        repo = Repositorio(Red(sesion), sesion)
    }
}
