package com.smanbenlutu.portal.domain.repository

import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.domain.model.AppReleaseStatus
import com.smanbenlutu.portal.domain.model.AttendanceLogRecord
import com.smanbenlutu.portal.domain.model.AttendanceMonthStats
import com.smanbenlutu.portal.domain.model.AttendanceStatusInfo
import com.smanbenlutu.portal.domain.model.AuthSession
import com.smanbenlutu.portal.domain.model.CatatanNote
import com.smanbenlutu.portal.domain.model.DashboardSummary
import com.smanbenlutu.portal.domain.model.GuruWaliSummary
import com.smanbenlutu.portal.domain.model.InformasiFeed
import com.smanbenlutu.portal.domain.model.MenteeStudent
import com.smanbenlutu.portal.domain.model.NotificationAlert
import com.smanbenlutu.portal.domain.model.PerpusLookupResult
import com.smanbenlutu.portal.domain.model.ScheduleDayGroup
import com.smanbenlutu.portal.domain.model.ScheduleItem
import com.smanbenlutu.portal.domain.model.SchoolServiceLink
import kotlinx.coroutines.flow.Flow

interface AuthRepository {
    val isLoggedInFlow: Flow<Boolean>
    val activeRoleFlow: Flow<String?>
    suspend fun login(loginInput: String, password: String): AppResult<AuthSession>
    suspend fun fetchMe(): AppResult<AuthSession>
    suspend fun switchRole(roleSlug: String): AppResult<String>
    suspend fun createWebHandoffUrl(redirectPath: String): AppResult<String>
    suspend fun logout()
}

interface DashboardRepository {
    suspend fun fetchDashboard(): AppResult<DashboardSummary>
    fun observeCachedSchedules(): Flow<List<ScheduleItem>>
    suspend fun fetchWeeklySchedule(): AppResult<List<ScheduleDayGroup>>
    suspend fun fetchInformasi(): AppResult<InformasiFeed>
    suspend fun fetchSchoolServices(): AppResult<List<SchoolServiceLink>>
    suspend fun fetchNotifications(): AppResult<List<NotificationAlert>>
    suspend fun markNotificationRead(idOrKey: String): AppResult<Unit>
    suspend fun checkAppVersion(): AppResult<AppReleaseStatus>
}

interface GuruWaliRepository {
    suspend fun fetchSummary(): AppResult<GuruWaliSummary>
    suspend fun fetchMentees(): AppResult<List<MenteeStudent>>
    fun observeCachedMentees(): Flow<List<MenteeStudent>>
    suspend fun fetchStudentCatatan(siswaId: Long): AppResult<Pair<Boolean, List<CatatanNote>>>
    suspend fun createCatatan(
        siswaId: Long,
        tanggal: String,
        topik: String,
        tugasKe: Int,
        permasalahan: String?,
        solusiTindakan: String?,
    ): AppResult<Long>
}

interface AttendanceRepository {
    suspend fun fetchStatus(): AppResult<AttendanceStatusInfo>
    suspend fun fetchMonthlyRekap(bulan: String): AppResult<Pair<AttendanceMonthStats, List<AttendanceLogRecord>>>
    suspend fun submitAttendance(
        jenis: String,
        latitude: Double,
        longitude: Double,
        livenessVerified: Boolean,
        nativeFaceVerified: Boolean,
        fotoBase64: String?,
        manualStatus: String?,
        keterangan: String?,
    ): AppResult<String>
}

interface PerpustakaanRepository {
    suspend fun lookupBarcode(code: String): AppResult<PerpusLookupResult>
    suspend fun submitTransaksi(mode: String, kodeAnggota: String, kodeBuku: String): AppResult<String>
}
