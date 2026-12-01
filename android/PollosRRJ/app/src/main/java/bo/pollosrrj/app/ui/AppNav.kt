package bo.pollosrrj.app.ui

import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavBackStackEntry
import androidx.navigation.NavController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.navigation
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import bo.pollosrrj.app.PollosApp
import bo.pollosrrj.app.data.Repositorio
import bo.pollosrrj.app.ui.pantallas.ArrozPantalla
import bo.pollosrrj.app.ui.pantallas.CajaPantalla
import bo.pollosrrj.app.ui.pantallas.CanalPantalla
import bo.pollosrrj.app.ui.pantallas.CobroPantalla
import bo.pollosrrj.app.ui.pantallas.CocinaPantalla
import bo.pollosrrj.app.ui.pantallas.DeliveryPantalla
import bo.pollosrrj.app.ui.pantallas.DetallePantalla
import bo.pollosrrj.app.ui.pantallas.ExtrasPantalla
import bo.pollosrrj.app.ui.pantallas.InicioPantalla
import bo.pollosrrj.app.ui.pantallas.LoginPantalla
import bo.pollosrrj.app.ui.pantallas.NuevaClavePantalla
import bo.pollosrrj.app.ui.pantallas.PedidosDiaPantalla
import bo.pollosrrj.app.ui.pantallas.PlatosPantalla
import bo.pollosrrj.app.ui.pantallas.RecuperarPantalla
import bo.pollosrrj.app.ui.pantallas.RegistradoPantalla
import bo.pollosrrj.app.ui.pantallas.RegistroPantalla
import bo.pollosrrj.app.ui.pantallas.ResumenPantalla
import kotlinx.coroutines.launch

// Rutas de la app
private const val LOGIN = "login"
private const val REGISTRO = "registro"
private const val RECUPERAR = "recuperar"
private const val NUEVA_CLAVE = "nueva-clave"
private const val INICIO = "inicio"
private const val PEDIDO = "pedido"                  // grupo con los pasos de "Nuevo pedido"
private const val PEDIDO_PLATOS = "pedido/platos"
private const val PEDIDO_EXTRAS = "pedido/extras"
private const val PEDIDO_CANAL = "pedido/canal"
private const val PEDIDO_DELIVERY = "pedido/delivery"
private const val PEDIDO_RESUMEN = "pedido/resumen"
private const val PEDIDO_COBRO = "pedido/cobro"
private const val PEDIDO_REGISTRADO = "pedido/registrado"
private const val PEDIDOS = "pedidos"
private const val COCINA = "cocina"
private const val ARROZ = "arroz"
private const val CAJA = "caja"
private const val DETALLE = "detalle/{id}/{origen}"

@Composable
fun AppNav(app: PollosApp) {
    val nav = rememberNavController()
    val sesion = app.sesion
    val repo = app.repo
    val usuario by sesion.usuarioFlow.collectAsState()
    val alcance = rememberCoroutineScope()

    // Si la sesión se cierra (botón o token vencido) se vuelve al login; si se abre, se pasa al inicio.
    // Con una contraseña temporal solo se puede ir a elegir la nueva (M29).
    LaunchedEffect(usuario) {
        val actual = nav.currentDestination?.route ?: return@LaunchedEffect
        val u = usuario
        val destino = when {
            u == null -> LOGIN.takeIf { actual != LOGIN }
            u.debeCambiarClave -> NUEVA_CLAVE.takeIf { actual != NUEVA_CLAVE }
            actual == LOGIN || actual == NUEVA_CLAVE -> INICIO
            else -> null
        }
        if (destino != null) nav.navigate(destino) { popUpTo(nav.graph.id) { inclusive = true } }
    }

    // La pantalla inicial se decide una sola vez; los cambios de sesión se manejan en el LaunchedEffect de arriba.
    val pantallaInicial = remember {
        val u = sesion.usuario
        when {
            u == null -> LOGIN
            u.debeCambiarClave -> NUEVA_CLAVE
            else -> INICIO
        }
    }

    NavHost(navController = nav, startDestination = pantallaInicial) {
        composable(LOGIN) {
            val vm: LoginViewModel = viewModel(factory = fabrica { LoginViewModel(repo, sesion) })
            LoginPantalla(
                vm,
                // Las dos pantallas usan la misma dirección de servidor que se ve en el ingreso.
                onCrearUsuario = { sesion.baseUrl = vm.servidor; nav.navigate(REGISTRO) },
                onOlvide = { sesion.baseUrl = vm.servidor; nav.navigate(RECUPERAR) },
            )
        }

        composable(RECUPERAR) {
            val vm: RecuperarViewModel = viewModel(factory = fabrica { RecuperarViewModel(repo, sesion) })
            RecuperarPantalla(vm, onVolver = { nav.popBackStack() })
        }

        composable(NUEVA_CLAVE) {
            val vm: ClaveViewModel = viewModel(factory = fabrica { ClaveViewModel(repo) })
            NuevaClavePantalla(vm, onSalir = { alcance.launch { repo.cerrarSesion() } })
        }

        composable(REGISTRO) {
            val vm: RegistroViewModel = viewModel(factory = fabrica { RegistroViewModel(repo, sesion) })
            RegistroPantalla(vm, onVolver = { nav.popBackStack() })
        }

        composable(INICIO) {
            val vmInicio: InicioViewModel = viewModel(factory = fabrica { InicioViewModel(repo) })
            InicioPantalla(
                sesion = sesion,
                fecha = vmInicio.fecha,
                onNuevoPedido = { nav.navigate(PEDIDO) },
                onPedidos = { nav.navigate(PEDIDOS) },
                onCocina = { nav.navigate(COCINA) },
                onArroz = { nav.navigate(ARROZ) },
                onCaja = { nav.navigate(CAJA) },
                onSalir = { alcance.launch { repo.cerrarSesion() } },
            )
        }

        // ---- Nuevo pedido: los 7 pasos comparten un solo PedidoViewModel (el del grupo "pedido") ----
        navigation(startDestination = PEDIDO_PLATOS, route = PEDIDO) {
            composable(PEDIDO_PLATOS) { entrada ->
                val vm = pedidoVm(nav, entrada, repo)
                PlatosPantalla(
                    vm,
                    puedeAbrirCaja = sesion.tieneModulo("caja"),
                    onAtras = { nav.popBackStack() },
                    onSiguiente = { nav.navigate(PEDIDO_EXTRAS) },
                    // Se abre encima del pedido: al volver con "<" no se pierde lo elegido.
                    onAbrirCaja = { nav.navigate(CAJA) },
                )
            }
            composable(PEDIDO_EXTRAS) { entrada ->
                val vm = pedidoVm(nav, entrada, repo)
                ExtrasPantalla(vm, onAtras = { nav.popBackStack() }, onSiguiente = { nav.navigate(PEDIDO_CANAL) })
            }
            composable(PEDIDO_CANAL) { entrada ->
                val vm = pedidoVm(nav, entrada, repo)
                CanalPantalla(
                    vm,
                    onAtras = { nav.popBackStack() },
                    onSiguiente = { nav.navigate(if (vm.esDelivery) PEDIDO_DELIVERY else PEDIDO_RESUMEN) },
                )
            }
            composable(PEDIDO_DELIVERY) { entrada ->
                val vm = pedidoVm(nav, entrada, repo)
                DeliveryPantalla(vm, onAtras = { nav.popBackStack() }, onSiguiente = { nav.navigate(PEDIDO_RESUMEN) })
            }
            composable(PEDIDO_RESUMEN) { entrada ->
                val vm = pedidoVm(nav, entrada, repo)
                ResumenPantalla(vm, onAtras = { nav.popBackStack() }, onCobrar = { nav.navigate(PEDIDO_COBRO) })
            }
            composable(PEDIDO_COBRO) { entrada ->
                val vm = pedidoVm(nav, entrada, repo)
                CobroPantalla(
                    vm,
                    puedeAbrirCaja = sesion.tieneModulo("caja"),
                    onAtras = { nav.popBackStack() },
                    onRegistrado = {
                        // Una vez registrado no se puede volver atrás a cobrar otra vez.
                        nav.navigate(PEDIDO_REGISTRADO) { popUpTo(PEDIDO_PLATOS) { inclusive = true } }
                    },
                    onAbrirCaja = { nav.navigate(CAJA) },
                )
            }
            composable(PEDIDO_REGISTRADO) { entrada ->
                val vm = pedidoVm(nav, entrada, repo)
                RegistradoPantalla(
                    vm,
                    onNuevo = { nav.navigate(PEDIDO) { popUpTo(INICIO) } },
                    onPedidos = { nav.navigate(PEDIDOS) { popUpTo(INICIO) } },
                )
            }
        }

        // ---- Pedidos del día y detalle ----
        composable(PEDIDOS) {
            val vm: PedidosViewModel = viewModel(factory = fabrica { PedidosViewModel(repo) })
            PedidosDiaPantalla(
                vm,
                onAtras = { nav.popBackStack() },
                onDetalle = { id -> nav.navigate("detalle/$id/pedidos") },
                onNuevo = { nav.navigate(PEDIDO) },
            )
        }

        // ---- Cocina ----
        composable(COCINA) {
            val vm: CocinaViewModel = viewModel(factory = fabrica { CocinaViewModel(repo) })
            CocinaPantalla(vm, onAtras = { nav.popBackStack() }, onDetalle = { id -> nav.navigate("detalle/$id/cocina") })
        }

        composable(ARROZ) {
            val vm: ArrozViewModel = viewModel(factory = fabrica { ArrozViewModel(repo) })
            ArrozPantalla(vm, onAtras = { nav.popBackStack() })
        }

        composable(
            DETALLE,
            arguments = listOf(
                navArgument("id") { type = NavType.IntType },
                navArgument("origen") { type = NavType.StringType },
            ),
        ) { entrada ->
            val id = entrada.arguments?.getInt("id") ?: 0
            val origen = entrada.arguments?.getString("origen") ?: PEDIDOS
            val vm: DetalleViewModel = viewModel(key = "detalle-$id", factory = fabrica { DetalleViewModel(repo, id) })
            DetallePantalla(vm, origen, sesion, onAtras = { nav.popBackStack() })
        }

        // ---- Caja y arqueo (módulo "caja") ----
        composable(CAJA) {
            val vm: CajaViewModel = viewModel(factory = fabrica { CajaViewModel(repo) })
            CajaPantalla(
                vm,
                usuario = usuario?.nombreCompleto ?: "",
                onAtras = { nav.popBackStack() },
                onInicio = { nav.popBackStack(INICIO, inclusive = false) },
            )
        }
    }
}

/** El PedidoViewModel pertenece al grupo "pedido": se crea al empezar y se descarta al salir del grupo. */
@Composable
private fun pedidoVm(nav: NavController, entrada: NavBackStackEntry, repo: Repositorio): PedidoViewModel {
    val grupo = remember(entrada) { nav.getBackStackEntry(PEDIDO) }
    return viewModel(viewModelStoreOwner = grupo, factory = fabrica { PedidoViewModel(repo) })
}
