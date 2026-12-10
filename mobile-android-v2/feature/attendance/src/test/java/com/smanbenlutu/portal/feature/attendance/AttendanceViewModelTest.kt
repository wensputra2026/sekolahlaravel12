package com.smanbenlutu.portal.feature.attendance

import com.smanbenlutu.portal.core.camera.FaceScanUpdate
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.common.AppThemeMode
import com.smanbenlutu.portal.domain.model.*
import com.smanbenlutu.portal.domain.repository.AttendanceRepository
import com.smanbenlutu.portal.domain.repository.AuthRepository
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.test.StandardTestDispatcher
import kotlinx.coroutines.test.advanceUntilIdle
import kotlinx.coroutines.test.resetMain
import kotlinx.coroutines.test.runTest
import kotlinx.coroutines.test.setMain
import org.junit.After
import org.junit.Assert.*
import org.junit.Before
import org.junit.Test
import java.time.YearMonth

@OptIn(ExperimentalCoroutinesApi::class)
class AttendanceViewModelTest {
    private val dispatcher = StandardTestDispatcher()

    @Before
    fun setUp() {
        Dispatchers.setMain(dispatcher)
    }

    @After
    fun tearDown() {
        Dispatchers.resetMain()
    }

    private class FakeAttendanceRepo : AttendanceRepository {
        var submitCount = 0
        var lastRekapMonth: String? = null

        override suspend fun fetchStatus(): AppResult<AttendanceStatusInfo> = AppResult.Success(
            AttendanceStatusInfo(
                serverDate = "2026-12-10",
                serverTime = "07:15:00",
                isWeekend = false,
                schoolLat = -9.8565,
                schoolLng = 124.2830,
                radiusMeters = 100.0,
                allowOutside = false,
                faceEnabled = true,
                livenessEnabled = true,
                faceEnrolled = true,
                todayLogs = emptyList(),
                recentLogs = emptyList(),
                monthStats = AttendanceMonthStats(10, 1, 0, 0, 0, 11),
            )
        )

        override suspend fun fetchMonthlyRekap(bulan: String): AppResult<Pair<AttendanceMonthStats, List<AttendanceLogRecord>>> {
            lastRekapMonth = bulan
            return AppResult.Success(
                AttendanceMonthStats(12, 2, 1, 0, 0, 15) to listOf(
                    AttendanceLogRecord(1, "$bulan-02", "Masuk", "Hadir", "07:05:00", 18.0, "Disetujui", null)
                )
            )
        }

        override suspend fun submitAttendance(
            jenis: String,
            latitude: Double,
            longitude: Double,
            livenessVerified: Boolean,
            nativeFaceVerified: Boolean,
            isMockLocation: Boolean,
            fotoBase64: String?,
            manualStatus: String?,
            keterangan: String?,
        ): AppResult<String> {
            submitCount++
            return AppResult.Success("Presensi $jenis berhasil dicatat.")
        }
    }

    private class StubAuthRepo : AuthRepository {
        override val isLoggedIn: Flow<Boolean> = MutableStateFlow(true)
        override val activeRole: Flow<String> = MutableStateFlow("gtk")
        override val themeMode: Flow<AppThemeMode> = MutableStateFlow(AppThemeMode.SYSTEM)
        override val notificationsEnabled: Flow<Boolean> = MutableStateFlow(true)
        override suspend fun hydrateSession() = true
        override suspend fun login(login: String, password: String, rememberSession: Boolean) = AppResult.Error("")
        override suspend fun fetchMe() = AppResult.Error("")
        override suspend fun switchRole(roleSlug: String) = AppResult.Error("")
        override suspend fun createWebHandoffUrl(redirectPath: String) = AppResult.Error("")
        override suspend fun logout() = Unit
        override suspend fun setThemeMode(mode: AppThemeMode) = Unit
        override suspend fun setNotificationsEnabled(enabled: Boolean) = Unit
        override suspend fun clearLocalCaches() = Unit
    }

    @Test
    fun `mock GPS location is strictly rejected before network submission`() = runTest {
        val repo = FakeAttendanceRepo()
        val vm = AttendanceViewModel(repo, StubAuthRepo())
        advanceUntilIdle()

        vm.updateLocation(-9.8565, 124.2830, isMock = true)
        vm.onFaceUpdate(FaceScanUpdate(faceDetected = true, livenessPassed = true, statusHint = "OK", snapshotBase64 = "data:image/jpeg;base64,abc"))
        vm.submitLive("Masuk")
        advanceUntilIdle()

        assertEquals(0, repo.submitCount)
        assertTrue(vm.uiState.value.isErrorFeedback)
        assertTrue(vm.uiState.value.feedbackMessage!!.contains("palsu", ignoreCase = true))
    }

    @Test
    fun `valid GPS and verified face liveness submits successfully`() = runTest {
        val repo = FakeAttendanceRepo()
        val vm = AttendanceViewModel(repo, StubAuthRepo())
        advanceUntilIdle()

        vm.updateLocation(-9.8565, 124.2830, isMock = false)
        vm.onFaceUpdate(FaceScanUpdate(faceDetected = true, livenessPassed = true, statusHint = "OK", snapshotBase64 = "data:image/jpeg;base64,abc"))
        vm.submitLive("Masuk")
        advanceUntilIdle()

        assertEquals(1, repo.submitCount)
        assertFalse(vm.uiState.value.isErrorFeedback)
    }

    @Test
    fun `monthly rekap loads selected YYYY-MM accurately`() = runTest {
        val repo = FakeAttendanceRepo()
        val vm = AttendanceViewModel(repo, StubAuthRepo())
        advanceUntilIdle()

        vm.loadMonthRekap(YearMonth.of(2026, 11))
        advanceUntilIdle()

        assertEquals("2026-11", repo.lastRekapMonth)
        assertEquals(12, vm.uiState.value.rekapStats?.hadir)
        assertEquals(1, vm.uiState.value.rekapLogs.size)
    }

    @Test
    fun `manual absence rejects overly short reason`() = runTest {
        val repo = FakeAttendanceRepo()
        val vm = AttendanceViewModel(repo, StubAuthRepo())
        advanceUntilIdle()

        vm.submitManual("Izin", "abc")
        advanceUntilIdle()

        assertEquals(0, repo.submitCount)
        assertTrue(vm.uiState.value.isErrorFeedback)
    }
}
