package com.smanbenlutu.portal.navigation

import android.net.Uri
import androidx.compose.runtime.Composable
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.smanbenlutu.portal.feature.academic.AcademicOverviewScreen
import com.smanbenlutu.portal.feature.attendance.AttendanceScreen
import com.smanbenlutu.portal.feature.auth.LoginScreen
import com.smanbenlutu.portal.feature.auth.RoleSelectionScreen
import com.smanbenlutu.portal.feature.auth.SplashScreen
import com.smanbenlutu.portal.feature.dashboard.DashboardScreen
import com.smanbenlutu.portal.feature.guruwali.GuruWaliDetailScreen
import com.smanbenlutu.portal.feature.guruwali.GuruWaliScreen
import com.smanbenlutu.portal.feature.library.LibraryScanScreen
import com.smanbenlutu.portal.feature.services.PortalWebScreen
import com.smanbenlutu.portal.feature.services.SchoolServicesScreen

object Routes {
    const val SPLASH = "splash"
    const val LOGIN = "login"
    const val ROLE_SELECT = "role_select"
    const val DASHBOARD = "dashboard"
    const val ATTENDANCE = "attendance/{tab}"
    const val GURU_WALI = "guru_wali"
    const val GURU_WALI_DETAIL = "guru_wali_detail/{siswaId}/{siswaNama}"
    const val ACADEMIC = "academic"
    const val LIBRARY_SCAN = "library_scan"
    const val SERVICES = "services"
    const val PORTAL_WEB = "portal_web/{title}/{target}"

    fun attendance(tab: Int = 0): String = "attendance/$tab"

    fun guruWaliDetail(siswaId: Long, siswaNama: String): String =
        "guru_wali_detail/$siswaId/${Uri.encode(siswaNama)}"

    fun portalWeb(title: String, target: String): String =
        "portal_web/${Uri.encode(title.ifBlank { "Portal Sekolah" })}/${Uri.encode(target.ifBlank { "/app" })}"
}

@Composable
fun SmanBenNavHost() {
    val navController = rememberNavController()

    NavHost(
        navController = navController,
        startDestination = Routes.SPLASH,
    ) {
        composable(Routes.SPLASH) {
            SplashScreen(
                onAuthenticated = {
                    navController.navigate(Routes.DASHBOARD) {
                        popUpTo(Routes.SPLASH) { inclusive = true }
                    }
                },
                onUnauthenticated = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(Routes.SPLASH) { inclusive = true }
                    }
                },
            )
        }

        composable(Routes.LOGIN) {
            LoginScreen(
                onLoginSuccess = { hasMulti ->
                    val dest = if (hasMulti) Routes.ROLE_SELECT else Routes.DASHBOARD
                    navController.navigate(dest) {
                        popUpTo(Routes.LOGIN) { inclusive = true }
                    }
                },
            )
        }

        composable(Routes.ROLE_SELECT) {
            RoleSelectionScreen(
                onRoleSelected = {
                    navController.navigate(Routes.DASHBOARD) {
                        popUpTo(Routes.ROLE_SELECT) { inclusive = true }
                    }
                },
                onBack = { navController.popBackStack() },
            )
        }

        composable(Routes.DASHBOARD) {
            DashboardScreen(
                onOpenAttendance = { tab -> navController.navigate(Routes.attendance(tab)) },
                onOpenGuruWali = { navController.navigate(Routes.GURU_WALI) },
                onOpenLibraryScan = { navController.navigate(Routes.LIBRARY_SCAN) },
                onOpenSchoolServices = { navController.navigate(Routes.SERVICES) },
                onOpenAcademic = { navController.navigate(Routes.ACADEMIC) },
                onOpenRoleSwitcher = { navController.navigate(Routes.ROLE_SELECT) },
                onOpenPortalWeb = { title, urlOrPath ->
                    navController.navigate(Routes.portalWeb(title, urlOrPath))
                },
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
            )
        }

        composable(
            route = Routes.ATTENDANCE,
            arguments = listOf(navArgument("tab") { type = NavType.IntType; defaultValue = 0 }),
        ) { backStackEntry ->
            val tab = backStackEntry.arguments?.getInt("tab") ?: 0
            AttendanceScreen(
                initialTab = tab,
                onOpenFullRekap = {
                    navController.navigate(Routes.portalWeb("Rekap Absensi", "/gtk/absensi/rekap"))
                },
                onBack = { navController.popBackStack() },
            )
        }

        composable(Routes.GURU_WALI) {
            GuruWaliScreen(
                onOpenStudentDetail = { id, nama ->
                    navController.navigate(Routes.guruWaliDetail(id, nama))
                },
                onBack = { navController.popBackStack() },
            )
        }

        composable(
            route = Routes.GURU_WALI_DETAIL,
            arguments = listOf(
                navArgument("siswaId") { type = NavType.LongType },
                navArgument("siswaNama") { type = NavType.StringType },
            ),
        ) { backStackEntry ->
            val siswaId = backStackEntry.arguments?.getLong("siswaId") ?: 0L
            val siswaNama = Uri.decode(backStackEntry.arguments?.getString("siswaNama") ?: "")
            GuruWaliDetailScreen(
                siswaId = siswaId,
                siswaNama = siswaNama,
                onBack = { navController.popBackStack() },
            )
        }

        composable(Routes.ACADEMIC) {
            AcademicOverviewScreen(
                onOpenInPortal = { title, path ->
                    navController.navigate(Routes.portalWeb(title, path))
                },
                onBack = { navController.popBackStack() },
            )
        }

        composable(Routes.LIBRARY_SCAN) {
            LibraryScanScreen(
                onOpenFullLibrary = {
                    navController.navigate(Routes.portalWeb("Perpustakaan Sekolah", "/gtk/perpustakaan"))
                },
                onBack = { navController.popBackStack() },
            )
        }

        composable(Routes.SERVICES) {
            SchoolServicesScreen(
                onOpenInPortal = { title, url ->
                    navController.navigate(Routes.portalWeb(title, url))
                },
                onBack = { navController.popBackStack() },
            )
        }

        composable(
            route = Routes.PORTAL_WEB,
            arguments = listOf(
                navArgument("title") { type = NavType.StringType },
                navArgument("target") { type = NavType.StringType },
            ),
        ) { backStackEntry ->
            val title = Uri.decode(backStackEntry.arguments?.getString("title") ?: "Portal Sekolah")
            val target = Uri.decode(backStackEntry.arguments?.getString("target") ?: "/app")
            PortalWebScreen(
                title = title,
                targetUrlOrPath = target,
                onBack = { navController.popBackStack() },
            )
        }
    }
}
