package bo.pollosrrj.app

import bo.pollosrrj.app.ui.bs
import bo.pollosrrj.app.ui.fechaCorta
import bo.pollosrrj.app.ui.horaCorta
import org.junit.Assert.assertEquals
import org.junit.Test

/** Pruebas de las funciones que dan formato a importes, fechas y horas. Se ejecutan con: ./gradlew testDebugUnitTest */
class FormatosTest {
    @Test
    fun importeEnteroSinDecimales() {
        assertEquals("Bs 67", bs(67.0))
    }

    @Test
    fun importeConDecimales() {
        assertEquals("Bs 67.50", bs(67.5))
    }

    @Test
    fun fechaDeTrabajoEnFormatoBoliviano() {
        assertEquals("05/11/2026", fechaCorta("2026-11-05"))
    }

    @Test
    fun horaDelPedido() {
        assertEquals("17:56", horaCorta("2026-11-05T17:56:45-04:00"))
    }
}
