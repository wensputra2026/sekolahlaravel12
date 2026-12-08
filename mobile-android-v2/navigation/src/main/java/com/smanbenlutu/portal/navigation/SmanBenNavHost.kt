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
import com.smanbenlutu.portal.feature.services.SchoolServicesScreen

object Routes {
    const val SPLASH = "splash"
    const val LOGIN = "login"
    const val ROLE_SELECT = "role_select"
    const val DASHBOARD = "dashboard"
    const val ATTENDANCE = "attendance"
    const val GURU_WALI = "guru_wali"
    const val GURU_WALI_DETAIL = "guru_wali_detail/{siswaId}/{siswaNama}"
    const val ACADEMIC = "academic"
    const val LIBRARY_SCAN = "library_scan"
    const val SERVICES = "services"

    fun guruWaliDetail(siswaId: Long, siswaNama: String): String =
        "guru_wali_detail/$siswaId/${Uri.encode(siswaNama)}"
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
                onAuthenticated = { hasMulti ->
                    val dest = if (hasMulti) Routes.ROLE_SELECT else Routes.DASHBOARD
                    navController.navigate(dest) {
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
                onOpenAttendance = { navController.navigate(Routes.ATTENDANCE) },
                onOpenGuruWali = { navController.navigate(Routes.GURU_WALI) },
                onOpenLibraryScan = { navController.navigate(Routes.LIBRARY_SCAN) },
                onOpenSchoolServices = { navController.navigate(Routes.SERVICES) },
                onOpenAcademic = { navController.navigate(Routes.ACADEMIC) },
                onOpenRoleSwitcher = { navController.navigate(Routes.ROLE_SELECT) },
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
            )
        }

        composable(Routes.ATTENDANCE) {
            AttendanceScreen(onBack = { navController.popBackStack() })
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
            AcademicOverviewScreen(onBack = { navController.popBackStack() })
        }

        composable(Routes.LIBRARY_SCAN) {
            LibraryScanScreen(onBack = { navController.popBackStack() })
        }

        composable(Routes.SERVICES) {
            SchoolServicesScreen(onBack = { navController.popBackStack() })
        }
    }
}
