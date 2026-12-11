package com.smanbenlutu.portal.domain.repository

import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.common.AppThemeMode
import com.smanbenlutu.portal.domain.model.*
import kotlinx.coroutines.flow.Flow

interface AuthRepository {
    val isLoggedIn: Flow<Boolean>
    val activeRole: Flow<String>
    val themeMode: Flow<AppThemeMode>
    val notificationsEnabled: Flow<Boolean>

    suspend fun hydrateSession(): Boolean
    suspend fun login(login: String, password: String, rememberSession: Boolean = true): AppResult<SessionInfo>
    suspend fun fetchMe(): AppResult<SessionInfo>
    suspend fun switchRole(roleSlug: String): AppResult<SessionInfo>
    suspend fun createWebHandoffUrl(redirectPath: String): AppResult<String>
    suspend fun logout()
    suspend fun setThemeMode(mode: AppThemeMode)
    suspend fun setNotificationsEnabled(enabled: Boolean)
    suspend fun clearLocalCaches()
}

interface DashboardRepository {
    suspend fun fetchDashboard(): AppResult<DashboardSnapshot>
    suspend fun fetchJadwal(): AppResult<List<ScheduleSlot>>
    fun observeCachedSchedules(): Flow<List<ScheduleSlot>>
    suspend fun fetchInformasi(): AppResult<InformasiFeed>
    suspend fun fetchSchoolServices(): AppResult<List<SchoolServiceLink>>
    suspend fun fetchNotifications(): AppResult<Pair<Int, List<NotificationEntry>>>
    suspend fun markNotificationRead(id: String?): AppResult<Unit>
    suspend fun markAllNotificationsRead(): AppResult<Unit>
    suspend fun checkAppVersion(force: Boolean = false): AppResult<AppReleaseStatus?>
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
        metode: String = "tatap_muka",
        permasalahan: String?,
        solusiTindakan: String?,
        statusTindakLanjut: String = "selesai",
        visibilitasSiswa: Boolean = true,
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
        isMockLocation: Boolean = false,
        fotoBase64: String?,
        manualStatus: String? = null,
        keterangan: String? = null,
    ): AppResult<String>
    suspend fun fetchFaceStatus(tab: String = "", query: String = ""): AppResult<FaceStatusFeed> =
        AppResult.Error("Fitur pendaftaran wajah belum tersedia.")
    suspend fun enrollFace(fotoBase64: String, nativeFaceVerified: Boolean, livenessVerified: Boolean): AppResult<String> =
        AppResult.Error("Fitur pendaftaran wajah belum tersedia.")
    suspend fun resetFace(targetType: String, targetId: Long): AppResult<String> =
        AppResult.Error("Fitur reset wajah belum tersedia.")
}

interface PerpustakaanRepository {
    suspend fun lookupBarcode(code: String): AppResult<PerpusLookupResult>
    suspend fun submitTransaksi(mode: String, kodeAnggota: String, kodeBuku: String): AppResult<String>
}

interface ChatRepository {
    suspend fun fetchConversations(): AppResult<List<ChatConversation>>
    suspend fun fetchContacts(query: String = ""): AppResult<List<ChatContact>>
    suspend fun startDirect(userId: Long): AppResult<Pair<Long, List<ChatMessage>>>
    suspend fun fetchMessages(conversationId: Long, afterId: Long = 0L): AppResult<List<ChatMessage>>
    suspend fun sendMessage(
        conversationId: Long,
        body: String,
        attachmentBytes: ByteArray? = null,
        attachmentName: String? = null,
        attachmentMime: String? = null,
    ): AppResult<ChatMessage>
}

interface PortalModulesRepository {
    suspend fun fetchActivityLogs(category: String = "", scope: String = "", query: String = ""): AppResult<ActivityLogFeed>
    suspend fun fetchArticleDetail(id: Long): AppResult<ArticleDetail>
    suspend fun fetchJurnal(): AppResult<JurnalFeed>
    suspend fun createJurnal(
        mode: String = "kbm",
        guruMapelId: Long?,
        tujuanPembelajaranId: Long? = null,
        tanggal: String,
        jamMulai: String?,
        jamSelesai: String?,
        tempatKegiatan: String,
        materi: String,
        metode: String?,
        catatan: String?,
        kehadiran: Map<String, String> = emptyMap(),
    ): AppResult<String>
    suspend fun fetchMateri(query: String = ""): AppResult<MateriFeed>
    suspend fun createMateri(
        judul: String,
        mataPelajaranId: Long,
        kelasTarget: String,
        semester: String,
        linkUrl: String?,
        deskripsi: String,
    ): AppResult<String>
    suspend fun fetchRemedial(): AppResult<RemedialFeed>
    suspend fun createRemedial(
        penilaianSiswaId: Long,
        jenis: String,
        bentukKegiatan: String,
        nilaiHasil: Double,
        tanggalPelaksanaan: String?,
    ): AppResult<String>
    suspend fun fetchPerangkat(): AppResult<PerangkatFeed>
    suspend fun createPerangkat(jenisPerangkat: String, linkDrive: String): AppResult<String>
    suspend fun fetchAsesmen(guruMapelId: Long? = null): AppResult<AsesmenFeed>
    suspend fun storeAsesmen(
        guruMapelId: Long,
        tujuanPembelajaranId: Long?,
        judulAsesmen: String,
        jenisNilai: String,
        tanggalAsesmen: String?,
        scores: Map<Long, Double>,
    ): AppResult<String>
    suspend fun fetchNilai(): AppResult<NilaiFeed>
    suspend fun fetchSiswaBimbingan(): AppResult<SiswaBimbinganFeed>
    suspend fun changePassword(currentPassword: String, newPassword: String, confirmPassword: String): AppResult<String>
    suspend fun fetchMonitoringAbsensi(tanggal: String = "", target: String = "all"): AppResult<MonitoringAbsensiFeed>
    suspend fun fetchDirectory(type: String, query: String = ""): AppResult<DirectoryFeed>
}
