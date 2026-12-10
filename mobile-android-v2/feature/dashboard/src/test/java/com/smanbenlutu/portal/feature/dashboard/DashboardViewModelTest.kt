package com.smanbenlutu.portal.feature.dashboard

import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.common.AppThemeMode
import com.smanbenlutu.portal.domain.model.*
import com.smanbenlutu.portal.domain.repository.AuthRepository
import com.smanbenlutu.portal.domain.repository.DashboardRepository
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.flowOf
import kotlinx.coroutines.test.StandardTestDispatcher
import kotlinx.coroutines.test.advanceUntilIdle
import kotlinx.coroutines.test.resetMain
import kotlinx.coroutines.test.runTest
import kotlinx.coroutines.test.setMain
import org.junit.After
import org.junit.Assert.*
import org.junit.Before
import org.junit.Test

@OptIn(ExperimentalCoroutinesApi::class)
class DashboardViewModelTest {
    private val dispatcher = StandardTestDispatcher()

    @Before
    fun setUp() {
        Dispatchers.setMain(dispatcher)
    }

    @After
    fun tearDown() {
        Dispatchers.resetMain()
    }

    private class FakeDashboardRepo : DashboardRepository {
        var dashboardCalls = 0
        var informasiCalls = 0
        var notificationCalls = 0
        var markAllCalls = 0

        override suspend fun fetchDashboard(): AppResult<DashboardSnapshot> {
            dashboardCalls++
            return AppResult.Success(
                DashboardSnapshot(
                    activeRole = "gtk",
                    roleLabel = "Guru / GTK",
                    user = null,
                    availableRoles = emptyList(),
                    activeYear = ActiveYear(12, "2026/2027", "Ganjil"),
                    unreadNotifications = 2,
                    chatEnabled = true,
                    unreadChatCount = 1,
                    todayAttendance = TodayAttendanceSummary(false, false, "Belum Absen", null, null, false),
                    metrics = emptyMap(),
                    roleKpis = emptyList(),
                    todaySchedules = emptyList(),
                    quickMenus = emptyList(),
                    menuSections = emptyList(),
                    siswaSeniorFlags = null,
                )
            )
        }

        override suspend fun fetchJadwal(): AppResult<List<ScheduleSlot>> = AppResult.Success(emptyList())
        override fun observeCachedSchedules(): Flow<List<ScheduleSlot>> = flowOf(emptyList())
        override suspend fun fetchInformasi(): AppResult<InformasiFeed> {
            informasiCalls++
            return AppResult.Success(InformasiFeed(emptyList(), emptyList(), emptyList()))
        }
        override suspend fun fetchSchoolServices(): AppResult<List<SchoolServiceLink>> = AppResult.Success(emptyList())
        override suspend fun fetchNotifications(): AppResult<Pair<Int, List<NotificationEntry>>> {
            notificationCalls++
            return AppResult.Success(
                2 to listOf(
                    NotificationEntry(1, "k1", "Absen", "Belum absen", "/gtk/absensi", false),
                    NotificationEntry(2, "k2", "Jadwal", "Kelas X", "/gtk/jadwal", false),
                )
            )
        }
        override suspend fun markNotificationRead(id: String?): AppResult<Unit> = AppResult.Success(Unit)
        override suspend fun markAllNotificationsRead(): AppResult<Unit> {
            markAllCalls++
            return AppResult.Success(Unit)
        }
        override suspend fun checkAppVersion(force: Boolean): AppResult<AppReleaseStatus?> = AppResult.Success(null)
    }

    private class FakeAuthRepo : AuthRepository {
        var clearedCaches = 0
        var loggedOut = 0
        override val isLoggedIn: Flow<Boolean> = MutableStateFlow(true)
        override val activeRole: Flow<String> = MutableStateFlow("gtk")
        override val themeMode: Flow<AppThemeMode> = MutableStateFlow(AppThemeMode.SYSTEM)
        override val notificationsEnabled: Flow<Boolean> = MutableStateFlow(true)
        override suspend fun hydrateSession() = true
        override suspend fun login(login: String, password: String, rememberSession: Boolean) = AppResult.Error("")
        override suspend fun fetchMe() = AppResult.Error("")
        override suspend fun switchRole(roleSlug: String) = AppResult.Error("")
        override suspend fun createWebHandoffUrl(redirectPath: String) = AppResult.Error("")
        override suspend fun logout() { loggedOut++ }
        override suspend fun setThemeMode(mode: AppThemeMode) = Unit
        override suspend fun setNotificationsEnabled(enabled: Boolean) = Unit
        override suspend fun clearLocalCaches() { clearedCaches++ }
    }

    @Test
    fun `dashboard startup executes only 1 primary call and lazy loads informasi on demand`() = runTest {
        val dashRepo = FakeDashboardRepo()
        val authRepo = FakeAuthRepo()
        val vm = DashboardViewModel(authRepo, dashRepo)
        advanceUntilIdle()

        // Proves 5-call waterfall was eliminated!
        assertEquals(1, dashRepo.dashboardCalls)
        assertEquals(0, dashRepo.informasiCalls)
        assertEquals(0, dashRepo.notificationCalls)
        assertEquals(2, vm.uiState.value.unreadNotifications)

        // Lazy load informasi once; subsequent non-forced visits reuse cached state
        vm.ensureInformasiLoaded()
        advanceUntilIdle()
        vm.ensureInformasiLoaded()
        advanceUntilIdle()
        assertEquals(1, dashRepo.informasiCalls)
    }

    @Test
    fun `markAllNotificationsRead resets unread count optimistically and notifies server`() = runTest {
        val dashRepo = FakeDashboardRepo()
        val authRepo = FakeAuthRepo()
        val vm = DashboardViewModel(authRepo, dashRepo)
        advanceUntilIdle()

        vm.loadNotifications()
        advanceUntilIdle()
        assertEquals(2, vm.uiState.value.unreadNotifications)

        vm.markAllNotificationsRead()
        advanceUntilIdle()
        assertEquals(0, vm.uiState.value.unreadNotifications)
        assertTrue(vm.uiState.value.notifications.all { it.isRead })
        assertEquals(1, dashRepo.markAllCalls)
    }

    @Test
    fun `clearLocalCaches and logout delegate cleanly to repository`() = runTest {
        val dashRepo = FakeDashboardRepo()
        val authRepo = FakeAuthRepo()
        val vm = DashboardViewModel(authRepo, dashRepo)
        advanceUntilIdle()

        vm.clearLocalCaches()
        advanceUntilIdle()
        assertEquals(1, authRepo.clearedCaches)

        var logoutDone = false
        vm.logout { logoutDone = true }
        advanceUntilIdle()
        assertEquals(1, authRepo.loggedOut)
        assertTrue(logoutDone)
    }
}
