package bo.pollosrrj.app

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import bo.pollosrrj.app.ui.AppNav
import bo.pollosrrj.app.ui.PollosTema

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        val app = application as PollosApp
        setContent {
            PollosTema {
                AppNav(app)
            }
        }
    }
}
