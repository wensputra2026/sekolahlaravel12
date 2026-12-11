package com.smanbenlutu.portal.navigation

import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.navigation.NavHostController
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.rememberNavController
import androidx.navigation.toRoute
import com.smanbenlutu.portal.feature.academic.AcademicOverviewScreen
import com.smanbenlutu.portal.feature.attendance.AttendanceScreen
import com.smanbenlutu.portal.feature.attendance.FaceEnrollScreen
import com.smanbenlutu.portal.feature.auth.LoginScreen
import com.smanbenlutu.portal.feature.auth.RoleSelectionScreen
import com.smanbenlutu.portal.feature.auth.SplashScreen
import com.smanbenlutu.portal.feature.dashboard.ActivityLogScreen
import com.smanbenlutu.portal.feature.dashboard.ArticleReaderScreen
import com.smanbenlutu.portal.feature.dashboard.ChangePasswordScreen
import com.smanbenlutu.portal.feature.dashboard.ChatThreadScreen
import com.smanbenlutu.portal.feature.dashboard.DashboardScreen
import com.smanbenlutu.portal.feature.dashboard.DirectoryScreen
import com.smanbenlutu.portal.feature.dashboard.GtkAsesmenScreen
import com.smanbenlutu.portal.feature.dashboard.JurnalScreen
import com.smanbenlutu.portal.feature.dashboard.MateriScreen
import com.smanbenlutu.portal.feature.dashboard.MonitoringAbsensiScreen
import com.smanbenlutu.portal.feature.dashboard.NilaiScreen
import com.smanbenlutu.portal.feature.dashboard.PerangkatScreen
import com.smanbenlutu.portal.feature.dashboard.RemedialScreen
import com.smanbenlutu.portal.feature.dashboard.SettingsScreen
import com.smanbenlutu.portal.feature.dashboard.SiswaBimbinganScreen
import com.smanbenlutu.portal.feature.guruwali.GuruWaliDetailScreen
import com.smanbenlutu.portal.feature.guruwali.GuruWaliScreen
import com.smanbenlutu.portal.feature.library.LibraryScanScreen
import com.smanbenlutu.portal.feature.services.PortalWebScreen
import com.smanbenlutu.portal.feature.services.PublicSchoolPortal
import com.smanbenlutu.portal.feature.services.SchoolServicesScreen
import kotlinx.serialization.Serializable

@Serializable object RouteSplash
@Serializable data class RouteLogin(val notice: String? = null)
@Serializable object RoutePublicPortal
@Serializable object RouteRoleSelection
@Serializable object RouteDashboard
@Serializable data class RouteAttendance(val initialTab: Int = 0)
@Serializable object RouteFaceEnroll
@Serializable object RouteAcademic
@Serializable object RouteGuruWali
@Serializable data class RouteGuruWaliDetail(val siswaId: Long, val siswaNama: String)
@Serializable object RouteLibraryScan
@Serializable object RouteServices
@Serializable data class RouteChatThread(val conversationId: Long, val title: String)
@Serializable object RouteSettings
@Serializable object RouteActivityLog
@Serializable data class RouteArticleReader(val postId: Long, val title: String)
@Serializable object RouteJurnal
@Serializable object RouteMateri
@Serializable object RouteRemedial
@Serializable object RoutePerangkat
@Serializable object RouteGtkAsesmen
@Serializable object RouteNilai
@Serializable object RouteSiswaBimbingan
@Serializable object RouteChangePassword
@Serializable object RouteMonitoringAbsensi
@Serializable data class RouteDirectory(val type: String)
@Serializable data class RoutePortalWeb(val title: String, val urlOrPath: String)

@Composable
fun SmanBenNavHost(
    navController: NavHostController = rememberNavController(),
    sessionExpiredNotice: String? = null,
    onConsumeExpiredNotice: () -> Unit = {},
    deepLinkTarget: Pair<String, String>? = null,
    onConsumeDeepLink: () -> Unit = {},
) {
    LaunchedEffect(sessionExpiredNotice) {
        if (!sessionExpiredNotice.isNullOrBlank()) {
            onConsumeExpiredNotice()
            navController.navigate(RouteLogin(notice = sessionExpiredNotice)) {
                popUpTo(0) { inclusive = true }
            }
        }
    }

    LaunchedEffect(deepLinkTarget) {
        val (title, rawPath) = deepLinkTarget ?: return@LaunchedEffect
        val currentRoute = navController.currentBackStackEntry?.destination?.route.orEmpty()
        if (currentRoute.contains("RouteSplash") || currentRoute.contains("RouteLogin")) return@LaunchedEffect

        onConsumeDeepLink()
        val p = rawPath.lowercase()
        when {
            p.contains("absensi/rekap") -> navController.navigate(RouteAttendance(initialTab = 2))
            p.contains("wajah") -> navController.navigate(RouteFaceEnroll)
            p.contains("absensi") -> navController.navigate(RouteAttendance(initialTab = 0))
            p.contains("jadwal") -> navController.navigate(RouteAcademic)
            p.contains("guru-wali") -> navController.navigate(RouteGuruWali)
            p.contains("bimbingan") -> navController.navigate(RouteSiswaBimbingan)
            p.contains("jurnal") -> navController.navigate(RouteJurnal)
            p.contains("materi") -> navController.navigate(RouteMateri)
            p.contains("remedial") -> navController.navigate(RouteRemedial)
            p.contains("perangkat") -> navController.navigate(RoutePerangkat)
            p.contains("asesmen") || p.contains("erapor-nilai") -> navController.navigate(RouteGtkAsesmen)
            p.contains("nilai") -> navController.navigate(RouteNilai)
            p.contains("aktivitas") || p.contains("activity") -> navController.navigate(RouteActivityLog)
            p.contains("perpustakaan") -> navController.navigate(RouteLibraryScan)
            p.isNotBlank() && p != "/app" -> navController.navigate(RoutePortalWeb(title.ifBlank { "Portal Sekolah" }, rawPath))
        }
    }

    val goHome: () -> Unit = {
        navController.popBackStack(RouteDashboard, inclusive = false)
    }

    NavHost(
        navController = navController,
        startDestination = RouteSplash,
    ) {
        composable<RouteSplash> {
            SplashScreen(
                onAuthenticated = { needsRolePicker ->
                    val target: Any = if (needsRolePicker) RouteRoleSelection else RouteDashboard
                    navController.navigate(target) {
                        popUpTo(RouteSplash) { inclusive = true }
                    }
                },
                onUnauthenticated = {
                    navController.navigate(RouteLogin()) {
                        popUpTo(RouteSplash) { inclusive = true }
                    }
                },
            )
        }

        composable<RouteLogin> { entry ->
            val args = entry.toRoute<RouteLogin>()
            LoginScreen(
                initialNotice = args.notice,
                onLoginSuccess = { needsRolePicker ->
                    val target: Any = if (needsRolePicker) RouteRoleSelection else RouteDashboard
                    navController.navigate(target) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                onOpenPublicPortal = {
                    navController.navigate(RoutePublicPortal)
                },
            )
        }

        composable<RoutePublicPortal> {
            PublicSchoolPortal(
                onLogin = {
                    navController.navigate(RouteLogin()) {
                        popUpTo(RoutePublicPortal) { inclusive = true }
                    }
                },
                onOpenInPortal = { title, url ->
                    navController.navigate(RoutePortalWeb(title, url))
                },
            )
        }

        composable<RouteRoleSelection> {
            RoleSelectionScreen(
                onRoleConfirmed = {
                    navController.navigate(RouteDashboard) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                onBack = if (navController.previousBackStackEntry != null) {
                    { navController.popBackStack() }
                } else null,
            )
        }

        composable<RouteDashboard> {
            DashboardScreen(
                onOpenAttendance = { tab -> navController.navigate(RouteAttendance(initialTab = tab)) },
                onOpenFaceEnroll = { navController.navigate(RouteFaceEnroll) },
                onOpenGuruWali = { navController.navigate(RouteGuruWali) },
                onOpenAcademic = { navController.navigate(RouteAcademic) },
                onOpenLibraryScan = { navController.navigate(RouteLibraryScan) },
                onOpenServices = { navController.navigate(RouteServices) },
                onOpenRoleSwitcher = { navController.navigate(RouteRoleSelection) },
                onOpenSettings = { navController.navigate(RouteSettings) },
                onOpenChatThread = { convId, title -> navController.navigate(RouteChatThread(convId, title)) },
                onOpenActivityLog = { navController.navigate(RouteActivityLog) },
                onOpenArticleReader = { postId, title -> navController.navigate(RouteArticleReader(postId, title)) },
                onOpenJurnal = { navController.navigate(RouteJurnal) },
                onOpenMateri = { navController.navigate(RouteMateri) },
                onOpenRemedial = { navController.navigate(RouteRemedial) },
                onOpenPerangkat = { navController.navigate(RoutePerangkat) },
                onOpenGtkAsesmen = { navController.navigate(RouteGtkAsesmen) },
                onOpenNilai = { navController.navigate(RouteNilai) },
                onOpenSiswaBimbingan = { navController.navigate(RouteSiswaBimbingan) },
                onOpenChangePassword = { navController.navigate(RouteChangePassword) },
                onOpenMonitoringAbsensi = { navController.navigate(RouteMonitoringAbsensi) },
                onOpenDirectory = { type -> navController.navigate(RouteDirectory(type)) },
                onOpenInPortal = { title, urlOrPath -> navController.navigate(RoutePortalWeb(title, urlOrPath)) },
                onLoggedOut = {
                    navController.navigate(RouteLogin()) {
                        popUpTo(0) { inclusive = true }
                    }
                },
            )
        }

        composable<RouteAttendance> { entry ->
            val args = entry.toRoute<RouteAttendance>()
            AttendanceScreen(
                initialTab = args.initialTab,
                onBack = { navController.popBackStack() },
                onHome = goHome,
            )
        }

        composable<RouteFaceEnroll> {
            FaceEnrollScreen(
                onBack = { navController.popBackStack() },
                onHome = goHome,
            )
        }

        composable<RouteAcademic> {
            AcademicOverviewScreen(
                onOpenInPortal = { title, path ->
                    val p = path.lowercase()
                    when {
                        p.contains("/jurnal") -> navController.navigate(RouteJurnal)
                        p.contains("/materi") -> navController.navigate(RouteMateri)
                        else -> navController.navigate(RoutePortalWeb(title, path))
                    }
                },
                onBack = { navController.popBackStack() },
            )
        }

        composable<RouteGuruWali> {
            GuruWaliScreen(
                onOpenStudentDetail = { siswaId, nama -> navController.navigate(RouteGuruWaliDetail(siswaId, nama)) },
                onBack = { navController.popBackStack() },
            )
        }

        composable<RouteGuruWaliDetail> { entry ->
            val args = entry.toRoute<RouteGuruWaliDetail>()
            GuruWaliDetailScreen(
                siswaId = args.siswaId,
                siswaNama = args.siswaNama,
                onBack = { navController.popBackStack() },
            )
        }

        composable<RouteLibraryScan> {
            LibraryScanScreen(onBack = { navController.popBackStack() })
        }

        composable<RouteServices> {
            SchoolServicesScreen(
                onOpenInPortal = { title, url -> navController.navigate(RoutePortalWeb(title, url)) },
                onBack = { navController.popBackStack() },
            )
        }

        composable<RouteChatThread> { entry ->
            val args = entry.toRoute<RouteChatThread>()
            ChatThreadScreen(
                conversationId = args.conversationId,
                title = args.title,
                onBack = { navController.popBackStack() },
                onHome = goHome,
            )
        }

        composable<RouteSettings> {
            SettingsScreen(onBack = { navController.popBackStack() })
        }

        composable<RouteActivityLog> {
            ActivityLogScreen(onBack = { navController.popBackStack() })
        }

        composable<RouteArticleReader> { entry ->
            val args = entry.toRoute<RouteArticleReader>()
            ArticleReaderScreen(
                postId = args.postId,
                fallbackTitle = args.title,
                onBack = { navController.popBackStack() },
            )
        }

        composable<RouteJurnal> {
            JurnalScreen(onBack = { navController.popBackStack() })
        }

        composable<RouteMateri> {
            MateriScreen(onBack = { navController.popBackStack() })
        }

        composable<RouteRemedial> {
            RemedialScreen(onBack = { navController.popBackStack() })
        }

        composable<RoutePerangkat> {
            PerangkatScreen(onBack = { navController.popBackStack() })
        }

        composable<RouteGtkAsesmen> {
            GtkAsesmenScreen(
                onBack = { navController.popBackStack() },
                onHome = goHome,
            )
        }

        composable<RouteNilai> {
            NilaiScreen(onBack = { navController.popBackStack() })
        }

        composable<RouteSiswaBimbingan> {
            SiswaBimbinganScreen(onBack = { navController.popBackStack() })
        }

        composable<RouteChangePassword> {
            ChangePasswordScreen(onBack = { navController.popBackStack() })
        }

        composable<RouteMonitoringAbsensi> {
            MonitoringAbsensiScreen(onBack = { navController.popBackStack() })
        }

        composable<RouteDirectory> { entry ->
            val args = entry.toRoute<RouteDirectory>()
            DirectoryScreen(type = args.type, onBack = { navController.popBackStack() })
        }

        composable<RoutePortalWeb> { entry ->
            val args = entry.toRoute<RoutePortalWeb>()
            PortalWebScreen(
                title = args.title,
                targetUrlOrPath = args.urlOrPath,
                onBack = { navController.popBackStack() },
            )
        }
    }
}
