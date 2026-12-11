package com.smanbenlutu.portal.data.repository

import android.webkit.CookieManager
import android.webkit.WebStorage
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.common.AppThemeMode
import com.smanbenlutu.portal.core.common.PortalMemoryCache
import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.core.common.UrlSecurityValidator
import com.smanbenlutu.portal.core.database.CatatanEntity
import com.smanbenlutu.portal.core.database.MenteeEntity
import com.smanbenlutu.portal.core.database.ScheduleEntity
import com.smanbenlutu.portal.core.database.SmanBenDao
import com.smanbenlutu.portal.core.datastore.SessionStorage
import com.smanbenlutu.portal.core.network.SmanBenApiService
import com.smanbenlutu.portal.core.network.dto.*
import com.smanbenlutu.portal.domain.model.*
import com.smanbenlutu.portal.domain.repository.*
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map
import kotlinx.coroutines.withContext
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.contentOrNull
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import okhttp3.Cache
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.toRequestBody
import retrofit2.HttpException
import java.io.IOException
import java.net.SocketTimeoutException
import java.net.UnknownHostException
import java.util.UUID
import javax.inject.Inject
import javax.inject.Singleton

private fun UserDto.toDomain(): UserProfile = UserProfile(
    id = id,
    name = name,
    email = email,
    baseRole = role,
    activeRole = activeRole,
    roleLabel = roleLabel,
    identityLabel = identityLabel,
    identityNumber = identityNumber,
    subDetail = subDetail,
    avatarUrl = avatarUrl,
    idGtk = idGtk,
    idSiswa = idSiswa,
    isGuruWali = isGuruWali,
    needsFaceEnroll = needsFaceEnroll,
    mustChangePassword = mustChangePassword,
)

private fun ActiveYearDto.toDomain(): ActiveYear = ActiveYear(id, year, semester)

private fun MenuItemDto.toDomain(): QuickMenuItem = QuickMenuItem(
    label = label,
    href = href,
    path = path.ifBlank { href },
    icon = icon,
    tone = tone,
)

private fun ChatMessageDto.toDomain(): ChatMessage = ChatMessage(
    id = id,
    senderId = senderId,
    senderName = senderName,
    senderAvatar = senderAvatar,
    isMine = isMine,
    body = body,
    attachmentUrl = attachmentUrl,
    attachmentName = attachmentName,
    isImage = isImage,
    time = time,
    dateLabel = dateLabel,
)

internal fun extractFriendlyError(t: Throwable, fallback: String): String {
    if (t is HttpException) {
        val raw = runCatching { t.response()?.errorBody()?.string() }.getOrNull().orEmpty()
        if (raw.isNotBlank()) {
            val parsedMsg = runCatching {
                Json.parseToJsonElement(raw).jsonObject["message"]?.jsonPrimitive?.contentOrNull
            }.getOrNull()
            if (!parsedMsg.isNullOrBlank()) return parsedMsg
            val regex = Regex("\"message\"\\s*:\\s*\"([^\"]+)\"")
            regex.find(raw)?.groupValues?.getOrNull(1)?.let { if (it.isNotBlank()) return it }
        }
        return when (t.code()) {
            401 -> "Sesi Anda telah berakhir. Silakan masuk kembali."
            403 -> "Anda tidak memiliki izin untuk mengakses fitur ini."
            404 -> "Data tidak ditemukan di server."
            409 -> "Permintaan ganda terdeteksi. Muat ulang data Anda."
            429 -> "Terlalu banyak permintaan. Coba beberapa saat lagi."
            in 500..599 -> "Server sekolah sedang sibuk. Silakan coba lagi sebentar."
            else -> fallback
        }
    }
    return when (t) {
        is UnknownHostException -> "Tidak ada koneksi internet. Periksa jaringan Wi-Fi atau data seluler Anda."
        is SocketTimeoutException -> "Koneksi ke server sekolah habis waktu. Coba lagi."
        is IOException -> "Gangguan jaringan saat menghubungi server sekolah."
        else -> t.message?.takeIf { it.isNotBlank() && !it.startsWith("HTTP ") } ?: fallback
    }
}

@Singleton
class AuthRepositoryImpl @Inject constructor(
    private val api: SmanBenApiService,
    private val storage: SessionStorage,
    private val dao: SmanBenDao,
    private val httpCache: Cache,
) : AuthRepository {

    override val isLoggedIn: Flow<Boolean> = storage.isLoggedInFlow
    override val activeRole: Flow<String> = storage.activeRoleFlow
    override val themeMode: Flow<AppThemeMode> = storage.themeModeFlow
    override val notificationsEnabled: Flow<Boolean> = storage.notificationsEnabledFlow

    override suspend fun hydrateSession(): Boolean {
        val hasToken = storage.hydrateCache()
        if (!hasToken) return false
        if (!storage.shouldRememberSession()) {
            clearLocalSessionOnly()
            return false
        }
        return true
    }

    override suspend fun login(login: String, password: String, rememberSession: Boolean): AppResult<SessionInfo> {
        return runCatching {
            val res = api.login(
                LoginRequest(
                    login = login.trim(),
                    password = password,
                    deviceName = "Android ${android.os.Build.MODEL}",
                    appVersion = SchoolConfig.APP_VERSION_NAME,
                )
            )
            val data = res.data ?: error(res.message.ifBlank { "Login gagal" })
            val profile = data.user.toDomain()
            storage.saveSession(
                accessToken = data.accessToken,
                activeRole = profile.activeRole,
                baseRole = profile.baseRole,
                userName = profile.name,
                userEmail = profile.email,
                avatarUrl = profile.avatarUrl,
                rememberSession = rememberSession,
            )
            SessionInfo(
                user = profile,
                availableRoles = data.availableRoles.map { RoleOption(it.slug, it.displayLabel()) },
                activeYear = data.activeYear?.toDomain(),
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal masuk ke portal."), it) },
        )
    }

    override suspend fun fetchMe(): AppResult<SessionInfo> {
        return runCatching {
            val res = api.me()
            val data = res.data ?: error(res.message)
            SessionInfo(
                user = data.user.toDomain(),
                availableRoles = data.availableRoles.map { RoleOption(it.slug, it.displayLabel()) },
                activeYear = data.activeYear?.toDomain(),
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat profil sesi."), it) },
        )
    }

    override suspend fun switchRole(roleSlug: String): AppResult<SessionInfo> {
        return runCatching {
            val res = api.switchRole(SwitchRoleRequest(roleSlug))
            val data = res.data ?: error(res.message)
            val finalRole = data.activeRole.ifBlank { roleSlug }
            storage.setActiveRole(finalRole)
            PortalMemoryCache.clearAll()
            val user = data.user?.toDomain() ?: (fetchMe() as? AppResult.Success)?.data?.user
                ?: error("Gagal menyegarkan profil peran.")
            SessionInfo(
                user = user,
                availableRoles = data.availableRoles.map { RoleOption(it.slug, it.displayLabel()) },
                activeYear = null,
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal mengganti peran aktif."), it) },
        )
    }

    override suspend fun createWebHandoffUrl(redirectPath: String): AppResult<String> {
        return runCatching {
            val res = api.createWebToken(WebTokenRequest(redirect = redirectPath))
            val sso = res.data?.ssoUrl?.takeIf { it.isNotBlank() } ?: error("Gagal membuat sesi portal.")
            if (!UrlSecurityValidator.isTrustedPortalUrl(sso)) {
                error("Domain tujuan tidak diizinkan.")
            }
            sso
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal membuka halaman portal."), it) },
        )
    }

    override suspend fun logout() {
        runCatching { api.logout() }
        clearLocalSessionOnly()
    }

    private suspend fun clearLocalSessionOnly() {
        storage.clearSession()
        clearLocalCaches()
        withContext(Dispatchers.Main.immediate) {
            runCatching {
                CookieManager.getInstance().removeAllCookies(null)
                CookieManager.getInstance().flush()
                WebStorage.getInstance().deleteAllData()
            }
        }
    }

    override suspend fun setThemeMode(mode: AppThemeMode) {
        storage.setThemeMode(mode)
    }

    override suspend fun setNotificationsEnabled(enabled: Boolean) {
        storage.setNotificationsEnabled(enabled)
    }

    override suspend fun clearLocalCaches() {
        PortalMemoryCache.clearAll()
        runCatching { dao.clearSchedules() }
        runCatching { dao.clearMentees() }
        runCatching { dao.clearAllCatatan() }
        runCatching { httpCache.evictAll() }
    }
}

@Singleton
class DashboardRepositoryImpl @Inject constructor(
    private val api: SmanBenApiService,
    private val dao: SmanBenDao,
    private val storage: SessionStorage,
) : DashboardRepository {

    override suspend fun fetchDashboard(): AppResult<DashboardSnapshot> {
        return runCatching {
            val res = api.dashboard()
            val d = res.data ?: error(res.message)
            DashboardSnapshot(
                activeRole = d.activeRole,
                roleLabel = d.roleLabel,
                user = d.user?.toDomain(),
                availableRoles = d.availableRoles.map { RoleOption(it.slug, it.displayLabel()) },
                activeYear = d.activeYear?.toDomain(),
                unreadNotifications = d.unreadNotifications,
                chatEnabled = d.chatEnabled,
                unreadChatCount = d.unreadChatCount,
                todayAttendance = d.todayAttendance?.let {
                    TodayAttendanceSummary(
                        checkedIn = it.checkedIn,
                        checkedOut = it.checkedOut,
                        status = it.status,
                        time = it.time,
                        checkoutTime = it.checkoutTime,
                        isWeekend = it.isWeekend,
                    )
                },
                metrics = d.metrics,
                roleKpis = d.roleKpis.map { RoleKpi(it.label, it.value, it.sub, it.tone, it.href) },
                todaySchedules = d.todaySchedules.map {
                    ScheduleSlot(it.id, "Hari Ini", it.jamMulai, it.jamSelesai, it.mapel, it.kelas, it.guru)
                },
                quickMenus = d.quickMenus.map { it.toDomain() },
                menuSections = d.menuSections.map { sec ->
                    MenuSection(sec.heading, sec.items.map { it.toDomain() })
                },
                siswaSeniorFlags = d.siswaSeniorFlags?.let {
                    SiswaSeniorFlags(it.isKelasXii, it.kelulusan, it.skl, it.eIjazah)
                },
                videoGuidesEnabled = d.videoGuidesEnabled,
                videoGuidePageUrl = d.videoGuidePageUrl,
                videoGuides = d.videoGuides.map { v ->
                    VideoGuideItem(
                        key = v.key,
                        badge = v.badge,
                        title = v.title,
                        desc = v.desc,
                        ytId = v.ytId,
                        watchUrl = v.watchUrl,
                        thumbUrl = v.thumbUrl,
                        embedUrl = v.embedUrl,
                    )
                },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat ringkasan dasbor."), it) },
        )
    }

    override suspend fun fetchJadwal(): AppResult<List<ScheduleSlot>> {
        return runCatching {
            val res = api.jadwal()
            val days = res.data?.days.orEmpty()
            val slots = days.flatMap { day ->
                day.items.map { item ->
                    ScheduleSlot(item.id, day.hari, item.jamMulai, item.jamSelesai, item.mapel, item.kelas, item.guru)
                }
            }
            dao.clearSchedules()
            dao.insertSchedules(
                slots.map {
                    ScheduleEntity(it.id, it.hari, it.jamMulai, it.jamSelesai, it.mapel, it.kelas, it.guru)
                }
            )
            slots
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat jadwal pelajaran."), it) },
        )
    }

    override fun observeCachedSchedules(): Flow<List<ScheduleSlot>> =
        dao.observeSchedules().map { list ->
            list.map { ScheduleSlot(it.id, it.hari, it.jamMulai, it.jamSelesai, it.mapel, it.kelas, it.guru) }
        }

    override suspend fun fetchInformasi(): AppResult<InformasiFeed> {
        return runCatching {
            val res = api.informasi()
            val d = res.data ?: error(res.message)
            InformasiFeed(
                berita = d.berita.map { InfoPostItem(it.id, it.title, it.type, it.excerpt, it.dateLabel, it.location, it.imageUrl, it.url) },
                pengumuman = d.pengumuman.map { InfoPostItem(it.id, it.title, it.type, it.excerpt, it.dateLabel, it.location, it.imageUrl, it.url) },
                agendas = d.agendas.map { InfoPostItem(it.id, it.title, it.type, it.excerpt, it.dateLabel, it.location, it.imageUrl, it.url) },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat informasi sekolah."), it) },
        )
    }

    override suspend fun fetchSchoolServices(): AppResult<List<SchoolServiceLink>> {
        return runCatching {
            val res = api.schoolServices()
            res.data.orEmpty().map { SchoolServiceLink(it.key, it.label, it.url) }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat layanan sekolah."), it) },
        )
    }

    override suspend fun fetchNotifications(): AppResult<Pair<Int, List<NotificationEntry>>> {
        return runCatching {
            val res = api.notifications()
            val d = res.data ?: error(res.message)
            d.unreadCount to d.items.map {
                NotificationEntry(it.id, it.notifKey, it.title, it.body, it.url, it.isRead)
            }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat notifikasi."), it) },
        )
    }

    override suspend fun markNotificationRead(id: String?): AppResult<Unit> {
        return runCatching {
            api.markNotificationRead(MarkNotificationReadRequest(id = id, markAll = id.isNullOrBlank()))
            Unit
        }.fold(
            onSuccess = { AppResult.Success(Unit) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memperbarui notifikasi."), it) },
        )
    }

    override suspend fun markAllNotificationsRead(): AppResult<Unit> {
        return runCatching {
            api.markNotificationRead(MarkNotificationReadRequest(id = null, markAll = true))
            Unit
        }.fold(
            onSuccess = { AppResult.Success(Unit) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal menandai semua notifikasi."), it) },
        )
    }

    override suspend fun checkAppVersion(force: Boolean): AppResult<AppReleaseStatus?> {
        val nowMs = System.currentTimeMillis()
        if (!force) {
            val lastCheck = storage.getLastVersionCheckMs()
            if (nowMs - lastCheck < SchoolConfig.UPDATE_CHECK_INTERVAL_MS) {
                return AppResult.Success(null)
            }
        }
        return runCatching {
            val dto = api.appVersion()
            storage.setLastVersionCheckMs(nowMs)
            val trustedUrl = UrlSecurityValidator.isTrustedApkDownloadUrl(dto.apkUrl)
            val hasUpdate = dto.hasApk && trustedUrl && dto.versionCode > SchoolConfig.APP_VERSION_CODE
            AppReleaseStatus(
                latestVersionCode = dto.versionCode,
                latestVersionName = dto.versionName,
                hasUpdate = hasUpdate,
                forceUpdate = dto.forceUpdate && hasUpdate,
                apkUrl = if (trustedUrl) dto.apkUrl else null,
                fileSizeHuman = dto.fileSizeHuman,
                sha256 = dto.sha256?.takeIf { UrlSecurityValidator.isValidSha256(it) },
                isTrustedDownload = trustedUrl,
                changelog = dto.changelog,
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memeriksa pembaruan aplikasi."), it) },
        )
    }
}

@Singleton
class GuruWaliRepositoryImpl @Inject constructor(
    private val api: SmanBenApiService,
    private val dao: SmanBenDao,
) : GuruWaliRepository {

    override suspend fun fetchSummary(): AppResult<GuruWaliSummary> {
        return runCatching {
            val res = api.guruWaliSummary()
            val d = res.data ?: error(res.message)
            GuruWaliSummary(
                modePenugasan = d.policy?.modePenugasan ?: "tahunan",
                defaultJtm = d.policy?.defaultJtm ?: 2,
                minPertemuan = d.policy?.minPertemuan ?: 2,
                nomorSk = d.sk?.nomorSk,
                totalStudents = d.totalStudents,
                earlyWarningStudents = d.earlyWarningStudents,
                totalNotes = d.totalNotes,
                tugasUtama = d.tugasUtama.map {
                    GuruWaliTugasItem(it.tugasKe, it.kode, it.judul, it.ringkas, it.jumlahCatatan)
                },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat ringkasan Guru Wali."), it) },
        )
    }

    override suspend fun fetchMentees(): AppResult<List<MenteeStudent>> {
        return runCatching {
            val res = api.guruWaliStudents()
            val items = res.data.orEmpty().map {
                MenteeStudent(
                    id = it.id,
                    studentKey = it.studentKey,
                    nama = it.nama,
                    nisn = it.nisn,
                    kelas = it.kelas,
                    noWaOrtu = it.noWaOrtu,
                    catatanCount = it.catatanCount,
                    needsAttention = it.needsAttention,
                    earlyWarningFlags = it.earlyWarningFlags,
                )
            }
            dao.clearMentees()
            dao.insertMentees(
                items.map {
                    MenteeEntity(
                        id = it.id,
                        studentKey = it.studentKey,
                        nama = it.nama,
                        nisn = it.nisn,
                        kelas = it.kelas,
                        noWaOrtu = it.noWaOrtu,
                        catatanCount = it.catatanCount,
                        needsAttention = it.needsAttention,
                        warningSummary = it.earlyWarningFlags.joinToString("|"),
                    )
                }
            )
            items
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat daftar siswa bimbingan."), it) },
        )
    }

    override fun observeCachedMentees(): Flow<List<MenteeStudent>> =
        dao.observeMentees().map { list ->
            list.map {
                MenteeStudent(
                    id = it.id,
                    studentKey = it.studentKey,
                    nama = it.nama,
                    nisn = it.nisn,
                    kelas = it.kelas,
                    noWaOrtu = it.noWaOrtu,
                    catatanCount = it.catatanCount,
                    needsAttention = it.needsAttention,
                    earlyWarningFlags = it.warningSummary.split('|').filter { f -> f.isNotBlank() },
                )
            }
        }

    override suspend fun fetchStudentCatatan(siswaId: Long): AppResult<Pair<Boolean, List<CatatanNote>>> {
        return runCatching {
            val res = api.guruWaliStudentCatatan(siswaId)
            val d = res.data ?: error(res.message)
            val notes = d.notes.map {
                CatatanNote(
                    id = it.id,
                    tanggal = it.tanggal,
                    tugasKe = it.tugasKe,
                    topik = it.topik,
                    permasalahan = it.permasalahan,
                    solusiTindakan = it.solusiTindakan,
                    statusTindakLanjut = it.statusTindakLanjut,
                    namaGuruWali = it.namaGuruWali,
                    namaProgramPrioritas = it.namaProgramPrioritas,
                )
            }
            dao.clearSyncedCatatanForStudent(siswaId)
            dao.insertCatatan(
                notes.map {
                    CatatanEntity(
                        remoteId = it.id,
                        siswaId = siswaId,
                        tanggal = it.tanggal,
                        tugasKe = it.tugasKe,
                        topik = it.topik,
                        permasalahan = it.permasalahan,
                        solusiTindakan = it.solusiTindakan,
                    )
                }
            )
            d.canWrite to notes
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat catatan pendampingan."), it) },
        )
    }

    override suspend fun createCatatan(
        siswaId: Long,
        tanggal: String,
        topik: String,
        tugasKe: Int,
        metode: String,
        permasalahan: String?,
        solusiTindakan: String?,
        statusTindakLanjut: String,
        visibilitasSiswa: Boolean,
    ): AppResult<Long> {
        return runCatching {
            val res = api.storeGuruWaliCatatan(
                StoreCatatanRequest(
                    siswaId = siswaId,
                    tanggal = tanggal,
                    topik = topik.trim(),
                    tugasKe = tugasKe.coerceIn(1, 8),
                    metode = metode,
                    permasalahan = permasalahan?.trim()?.ifBlank { null },
                    solusiTindakan = solusiTindakan?.trim()?.ifBlank { null },
                    statusTindakLanjut = statusTindakLanjut,
                    visibilitasSiswa = visibilitasSiswa,
                )
            )
            res.data?.get("id") ?: 0L
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal menyimpan catatan pendampingan."), it) },
        )
    }
}

@Singleton
class AttendanceRepositoryImpl @Inject constructor(
    private val api: SmanBenApiService,
) : AttendanceRepository {
    override suspend fun fetchStatus(): AppResult<AttendanceStatusInfo> {
        return runCatching {
            val res = api.absensiStatus()
            val d = res.data ?: error(res.message)
            AttendanceStatusInfo(
                serverDate = d.serverDate,
                serverTime = d.serverTime,
                isWeekend = d.isWeekend,
                schoolLat = d.schoolLocation.latitude,
                schoolLng = d.schoolLocation.longitude,
                radiusMeters = d.schoolLocation.radiusMeters,
                allowOutside = d.schoolLocation.allowOutside,
                faceEnabled = d.faceConfig.enabled,
                livenessEnabled = d.faceConfig.liveness,
                faceEnrolled = d.faceConfig.enrolled,
                todayLogs = d.todayLogs.map {
                    AttendanceLogRecord(it.id, it.tanggal, it.jenis, it.status, it.jam, it.jarak, it.statusKonfirmasi ?: "Disetujui", it.keterangan)
                },
                recentLogs = d.recentLogs.map {
                    AttendanceLogRecord(it.id, it.tanggal, it.jenis, it.status, it.jam, it.jarak, it.statusKonfirmasi ?: "Disetujui", it.keterangan)
                },
                monthStats = AttendanceMonthStats(
                    hadir = d.monthStats.hadir,
                    terlambat = d.monthStats.terlambat,
                    izin = d.monthStats.izin,
                    sakit = d.monthStats.sakit,
                    dinasLuar = d.monthStats.dinasLuar,
                    total = d.monthStats.total,
                ),
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat status presensi."), it) },
        )
    }

    override suspend fun fetchMonthlyRekap(bulan: String): AppResult<Pair<AttendanceMonthStats, List<AttendanceLogRecord>>> {
        return runCatching {
            val res = api.absensiRekap(bulan)
            val d = res.data ?: error(res.message)
            val stats = AttendanceMonthStats(
                hadir = d.stats.hadir,
                terlambat = d.stats.terlambat,
                izin = d.stats.izin,
                sakit = d.stats.sakit,
                dinasLuar = d.stats.dinasLuar,
                total = d.stats.total,
            )
            val logs = d.logs.map {
                AttendanceLogRecord(it.id, it.tanggal, it.jenis, it.status, it.jam, it.jarak, it.statusKonfirmasi ?: "Disetujui", it.keterangan)
            }
            stats to logs
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat rekap absensi."), it) },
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
        return runCatching {
            val requestId = UUID.randomUUID().toString()
            val res = api.absensiSubmit(
                AbsensiSubmitRequest(
                    jenis = jenis,
                    latitude = latitude,
                    longitude = longitude,
                    livenessVerified = if (livenessVerified) 1 else 0,
                    nativeFaceVerified = if (nativeFaceVerified) 1 else 0,
                    isMockLocation = if (isMockLocation) 1 else 0,
                    clientRequestId = requestId,
                    fotoBase64 = fotoBase64,
                    manualStatus = manualStatus,
                    keterangan = keterangan?.trim()?.ifBlank { null },
                )
            )
            if (!res.success) {
                error(res.message.ifBlank { "Gagal menyimpan presensi." })
            }
            PortalMemoryCache.notifyAttendanceChanged()
            res.message.ifBlank { "Presensi berhasil dicatat." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal mengirim presensi."), it) },
        )
    }

    override suspend fun fetchFaceStatus(tab: String, query: String): AppResult<FaceStatusFeed> {
        return runCatching {
            val res = api.faceStatus(tab = tab, query = query.trim())
            val d = res.data ?: FaceStatusResponseDto()
            FaceStatusFeed(
                faceEnabled = d.faceEnabled,
                livenessEnabled = d.livenessEnabled,
                selfEnrolled = d.selfEnrolled,
                selfEnrolledAt = d.selfEnrolledAt,
                selfEnrolledBy = d.selfEnrolledBy,
                canSelfEnroll = d.canSelfEnroll,
                canManage = d.canManage,
                isAdmin = d.isAdmin,
                totalGtk = d.stats.totalGtk,
                enrolledGtk = d.stats.enrolledGtk,
                totalSiswa = d.stats.totalSiswa,
                enrolledSiswa = d.stats.enrolledSiswa,
                directory = d.directory.map {
                    FaceDirectoryItem(it.id, it.targetType, it.nama, it.sub, it.enrolled, it.enrolledAt)
                },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat status pendaftaran wajah."), it) },
        )
    }

    override suspend fun enrollFace(
        fotoBase64: String,
        nativeFaceVerified: Boolean,
        livenessVerified: Boolean,
    ): AppResult<String> {
        return runCatching {
            val res = api.faceEnroll(
                FaceEnrollRequest(
                    fotoBase64 = fotoBase64,
                    nativeFaceVerified = if (nativeFaceVerified) 1 else 0,
                    livenessVerified = if (livenessVerified) 1 else 0,
                )
            )
            if (!res.success) error(res.message.ifBlank { "Pendaftaran wajah gagal." })
            PortalMemoryCache.invalidate("dashboard")
            PortalMemoryCache.invalidate("absensi")
            res.message.ifBlank { "Wajah berhasil didaftarkan." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal mendaftarkan wajah."), it) },
        )
    }

    override suspend fun resetFace(targetType: String, targetId: Long): AppResult<String> {
        return runCatching {
            val res = api.faceReset(FaceResetRequest(targetType, targetId))
            if (!res.success) error(res.message.ifBlank { "Gagal mereset data wajah." })
            res.message.ifBlank { "Data wajah berhasil direset." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal mereset data wajah."), it) },
        )
    }
}

@Singleton
class PerpustakaanRepositoryImpl @Inject constructor(
    private val api: SmanBenApiService,
) : PerpustakaanRepository {
    override suspend fun lookupBarcode(code: String): AppResult<PerpusLookupResult> {
        return runCatching {
            val res = api.perpusLookup(mapOf("code" to code.trim()))
            val d = res.data ?: error(res.message.ifBlank { "Data tidak ditemukan." })
            PerpusLookupResult(
                code = d.code,
                bookId = d.buku?.id,
                bookCode = d.buku?.kodeBuku,
                bookTitle = d.buku?.judul,
                bookAuthor = d.buku?.pengarang,
                bookStock = d.buku?.stok,
                memberId = d.anggota?.id,
                memberNumber = d.anggota?.nomorAnggota,
                memberName = d.anggota?.nama,
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal mencari barcode."), it) },
        )
    }

    override suspend fun submitTransaksi(mode: String, kodeAnggota: String, kodeBuku: String): AppResult<String> {
        return runCatching {
            val res = api.perpusTransaksi(
                PerpusTransaksiRequest(
                    mode = mode,
                    kodeAnggota = kodeAnggota.trim(),
                    kodeBuku = kodeBuku.trim(),
                )
            )
            if (!res.success) error(res.message.ifBlank { "Transaksi gagal." })
            res.message.ifBlank { "Transaksi perpustakaan berhasil." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memproses transaksi."), it) },
        )
    }
}

@Singleton
class ChatRepositoryImpl @Inject constructor(
    private val api: SmanBenApiService,
) : ChatRepository {
    override suspend fun fetchConversations(): AppResult<List<ChatConversation>> {
        return runCatching {
            val res = api.chatConversations()
            res.data?.conversations.orEmpty().map {
                ChatConversation(
                    id = it.id,
                    type = it.type,
                    isGroup = it.isGroup,
                    name = it.name,
                    subtitle = it.subtitle,
                    avatar = it.avatar,
                    isOnline = it.isOnline,
                    lastMessage = it.lastMessage,
                    lastTime = it.lastTime,
                    unreadCount = it.unreadCount,
                    memberCount = it.memberCount,
                )
            }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat daftar percakapan."), it) },
        )
    }

    override suspend fun fetchContacts(query: String): AppResult<List<ChatContact>> {
        return runCatching {
            val res = api.chatContacts(query.trim())
            res.data?.contacts.orEmpty().map {
                ChatContact(it.id, it.name, it.subtitle, it.avatar, it.isOnline)
            }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat kontak sekolah."), it) },
        )
    }

    override suspend fun startDirect(userId: Long): AppResult<Pair<Long, List<ChatMessage>>> {
        return runCatching {
            val res = api.chatStartDirect(ChatStartDirectRequest(userId))
            val d = res.data ?: error(res.message)
            d.conversationId to d.messages.map { it.toDomain() }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memulai percakapan."), it) },
        )
    }

    override suspend fun fetchMessages(conversationId: Long, afterId: Long): AppResult<List<ChatMessage>> {
        return runCatching {
            val res = api.chatMessages(conversationId, afterId)
            res.data?.messages.orEmpty().map { it.toDomain() }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat pesan."), it) },
        )
    }

    override suspend fun sendMessage(
        conversationId: Long,
        body: String,
        attachmentBytes: ByteArray?,
        attachmentName: String?,
        attachmentMime: String?,
    ): AppResult<ChatMessage> {
        return runCatching {
            val cleanBody = body.trim()
            val res = if (attachmentBytes != null && attachmentBytes.isNotEmpty()) {
                val safeName = (attachmentName?.takeIf { it.isNotBlank() } ?: "lampiran.bin")
                    .replace(Regex("[^A-Za-z0-9._-]"), "_")
                val mime = (attachmentMime?.takeIf { it.isNotBlank() } ?: "application/octet-stream").toMediaTypeOrNull()
                val filePart = MultipartBody.Part.createFormData(
                    name = "attachment",
                    filename = safeName,
                    body = attachmentBytes.toRequestBody(mime),
                )
                val bodyPart = cleanBody.takeIf { it.isNotBlank() }?.toRequestBody("text/plain".toMediaTypeOrNull())
                api.chatSendMultipart(conversationId, bodyPart, filePart)
            } else {
                api.chatSend(conversationId, ChatSendRequest(body = cleanBody))
            }
            val msg = res.data?.message ?: error(res.message.ifBlank { "Pesan gagal dikirim." })
            PortalMemoryCache.invalidate("chat_conversations")
            msg.toDomain()
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal mengirim pesan."), it) },
        )
    }
}

@Singleton
class PortalModulesRepositoryImpl @Inject constructor(
    private val api: SmanBenApiService,
) : PortalModulesRepository {

    override suspend fun fetchActivityLogs(category: String, scope: String, query: String): AppResult<ActivityLogFeed> {
        return runCatching {
            val res = api.activityLogs(category = category, scope = scope, query = query.trim())
            val d = res.data ?: ActivityLogResponseDto()
            ActivityLogFeed(
                total = d.total,
                today = d.today,
                isAdminScope = d.isAdminScope,
                items = d.items.map { ActivityLogEntry(it.id, it.action, it.actorName, it.description, it.ipAddress, it.createdAt) },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat riwayat aktivitas."), it) },
        )
    }

    override suspend fun fetchArticleDetail(id: Long): AppResult<ArticleDetail> {
        return runCatching {
            val res = api.informasiDetail(id)
            val d = res.data ?: error(res.message.ifBlank { "Artikel tidak ditemukan." })
            ArticleDetail(d.id, d.title, d.type, d.dateLabel, d.imageUrl, d.contentText, d.url)
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat isi informasi."), it) },
        )
    }

    override suspend fun fetchJurnal(): AppResult<JurnalFeed> {
        PortalMemoryCache.get<JurnalFeed>("jurnal_feed")?.let { return AppResult.Success(it) }
        return runCatching {
            val res = api.jurnalList()
            val d = res.data ?: JurnalIndexResponseDto()
            JurnalFeed(
                items = d.items.map {
                    JurnalEntry(it.id, it.tanggal, it.jamMulai, it.jamSelesai, it.tempatKegiatan, it.materi, it.metode, it.catatan, it.mapel, it.kelas, it.guru, it.tpKode, it.kehadiranSummary)
                },
                guruMapelOptions = d.guruMapelOptions.map { gm ->
                    GuruMapelOption(
                        id = gm.id,
                        label = gm.label,
                        tps = gm.tps.map { SimpleOption(it.id, it.label) },
                        students = gm.students.map { RosterStudent(it.id, it.nama) },
                    )
                },
            ).also { PortalMemoryCache.put("jurnal_feed", it) }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat jurnal mengajar."), it) },
        )
    }

    override suspend fun createJurnal(
        mode: String,
        guruMapelId: Long?,
        tujuanPembelajaranId: Long?,
        tanggal: String,
        jamMulai: String?,
        jamSelesai: String?,
        tempatKegiatan: String,
        materi: String,
        metode: String?,
        catatan: String?,
        kehadiran: Map<String, String>,
    ): AppResult<String> {
        return runCatching {
            val res = api.jurnalStore(
                StoreJurnalRequest(
                    mode = mode,
                    guruMapelId = guruMapelId,
                    tujuanPembelajaranId = tujuanPembelajaranId,
                    tanggal = tanggal,
                    jamMulai = jamMulai?.trim()?.ifBlank { null },
                    jamSelesai = jamSelesai?.trim()?.ifBlank { null },
                    tempatKegiatan = tempatKegiatan.trim(),
                    materi = materi.trim(),
                    metode = metode?.trim()?.ifBlank { null },
                    catatan = catatan?.trim()?.ifBlank { null },
                    kehadiran = kehadiran,
                )
            )
            PortalMemoryCache.invalidate("jurnal_feed")
            PortalMemoryCache.invalidate("activity")
            res.message.ifBlank { "Jurnal berhasil disimpan." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal menyimpan jurnal."), it) },
        )
    }

    override suspend fun fetchMateri(query: String): AppResult<MateriFeed> {
        val cleanQ = query.trim()
        val cacheKey = "materi_feed:$cleanQ"
        if (cleanQ.isEmpty()) {
            PortalMemoryCache.get<MateriFeed>(cacheKey)?.let { return AppResult.Success(it) }
        }
        return runCatching {
            val res = api.materiList(cleanQ)
            val d = res.data ?: MateriResponseDto()
            MateriFeed(
                canCreate = d.canCreate,
                defaultSemester = d.defaultSemester,
                mapelOptions = d.mapelOptions.map { SimpleOption(it.id, it.label) },
                kelasOptions = d.kelasOptions.map { StringOption(it.value, it.label) },
                items = d.items.map {
                    MateriItem(it.id, it.judul, it.mapel, it.guru, it.kelas, it.deskripsiText, it.fileUrl, it.linkUrl, it.dateLabel)
                },
            ).also { if (cleanQ.isEmpty()) PortalMemoryCache.put(cacheKey, it) }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat materi belajar."), it) },
        )
    }

    override suspend fun createMateri(
        judul: String,
        mataPelajaranId: Long,
        kelasTarget: String,
        semester: String,
        linkUrl: String?,
        deskripsi: String,
    ): AppResult<String> {
        return runCatching {
            val res = api.materiStore(
                StoreMateriRequest(
                    judul = judul.trim(),
                    mataPelajaranId = mataPelajaranId,
                    kelasTarget = kelasTarget.trim(),
                    semester = semester,
                    linkUrl = linkUrl?.trim()?.ifBlank { null },
                    deskripsi = deskripsi.trim(),
                )
            )
            PortalMemoryCache.invalidate("materi_feed")
            PortalMemoryCache.invalidate("activity")
            res.message.ifBlank { "Materi belajar berhasil ditambahkan." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal menambah materi belajar."), it) },
        )
    }

    override suspend fun fetchRemedial(): AppResult<RemedialFeed> {
        PortalMemoryCache.get<RemedialFeed>("remedial_feed")?.let { return AppResult.Success(it) }
        return runCatching {
            val res = api.remedialList()
            val d = res.data ?: RemedialResponseDto()
            RemedialFeed(
                items = d.items.map { RemedialItem(it.id, it.siswa, it.kelas, it.mapel, it.jenis, it.bentukKegiatan, it.nilaiAwal, it.nilaiHasil, it.tanggal) },
                penilaianOptions = d.penilaianOptions.map { SimpleOption(it.id, it.label) },
            ).also { PortalMemoryCache.put("remedial_feed", it) }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat data remedial & pengayaan."), it) },
        )
    }

    override suspend fun createRemedial(
        penilaianSiswaId: Long,
        jenis: String,
        bentukKegiatan: String,
        nilaiHasil: Double,
        tanggalPelaksanaan: String?,
    ): AppResult<String> {
        return runCatching {
            val res = api.remedialStore(
                StoreRemedialRequest(
                    penilaianSiswaId = penilaianSiswaId,
                    jenis = jenis,
                    bentukKegiatan = bentukKegiatan.trim(),
                    nilaiHasil = nilaiHasil,
                    tanggalPelaksanaan = tanggalPelaksanaan,
                )
            )
            PortalMemoryCache.invalidate("remedial_feed")
            PortalMemoryCache.invalidate("asesmen_feed")
            res.message.ifBlank { "Data $jenis berhasil disimpan." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal menyimpan remedial/pengayaan."), it) },
        )
    }

    override suspend fun fetchPerangkat(): AppResult<PerangkatFeed> {
        PortalMemoryCache.get<PerangkatFeed>("perangkat_feed")?.let { return AppResult.Success(it) }
        return runCatching {
            val res = api.perangkatList()
            val d = res.data ?: PerangkatResponseDto()
            PerangkatFeed(
                perangkat = d.perangkat.map { PerangkatItem(it.id, it.jenisPerangkat, it.status, it.catatanVerifikasi, it.linkUrl, it.tanggal) },
                pendukung = d.pendukung.map { PendukungItem(it.id, it.jenis, it.nama, it.linkUrl, it.tanggal) },
                standardTypes = d.standardTypes,
            ).also { PortalMemoryCache.put("perangkat_feed", it) }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat perangkat pembelajaran."), it) },
        )
    }

    override suspend fun createPerangkat(jenisPerangkat: String, linkDrive: String): AppResult<String> {
        return runCatching {
            val res = api.perangkatStore(StorePerangkatRequest(jenisPerangkat.trim(), linkDrive.trim()))
            PortalMemoryCache.invalidate("perangkat_feed")
            res.message.ifBlank { "Perangkat pembelajaran berhasil diajukan." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal mengajukan perangkat pembelajaran."), it) },
        )
    }

    override suspend fun fetchAsesmen(guruMapelId: Long?): AppResult<AsesmenFeed> {
        val cacheKey = "asesmen_feed:${guruMapelId ?: 0L}"
        PortalMemoryCache.get<AsesmenFeed>(cacheKey)?.let { return AppResult.Success(it) }
        return runCatching {
            val res = api.asesmenList(guruMapelId)
            val d = res.data ?: AsesmenResponseDto()
            AsesmenFeed(
                totalNilai = d.totalNilai,
                rataRata = d.rataRata,
                diBawahKktp = d.diBawahKktp,
                jenisOptions = d.jenisOptions,
                guruMapelOptions = d.guruMapelOptions.map { gm ->
                    GuruMapelOption(
                        id = gm.id,
                        label = gm.label,
                        tps = gm.tps.map { SimpleOption(it.id, it.label) },
                        students = gm.students.map { RosterStudent(it.id, it.nama) },
                    )
                },
                items = d.items.map {
                    AsesmenItem(it.id, it.siswa, it.kelas, it.mapel, it.judul, it.jenis, it.nilai, it.kkm, it.tanggal)
                },
            ).also { PortalMemoryCache.put(cacheKey, it) }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat data asesmen & nilai."), it) },
        )
    }

    override suspend fun storeAsesmen(
        guruMapelId: Long,
        tujuanPembelajaranId: Long?,
        judulAsesmen: String,
        jenisNilai: String,
        tanggalAsesmen: String?,
        scores: Map<Long, Double>,
    ): AppResult<String> {
        return runCatching {
            val res = api.asesmenStore(
                StoreAsesmenRequest(
                    guruMapelId = guruMapelId,
                    tujuanPembelajaranId = tujuanPembelajaranId,
                    judulAsesmen = judulAsesmen.trim(),
                    jenisNilai = jenisNilai.trim(),
                    tanggalAsesmen = tanggalAsesmen,
                    scores = scores.map { (sid, sc) -> AsesmenScoreEntryDto(siswaId = sid, nilai = sc) },
                )
            )
            PortalMemoryCache.invalidate("asesmen_feed")
            PortalMemoryCache.invalidate("remedial_feed")
            res.message.ifBlank { "Nilai asesmen berhasil disimpan." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal menyimpan nilai asesmen."), it) },
        )
    }

    override suspend fun fetchNilai(): AppResult<NilaiFeed> {
        PortalMemoryCache.get<NilaiFeed>("nilai_feed")?.let { return AppResult.Success(it) }
        return runCatching {
            val res = api.nilaiList()
            val d = res.data ?: NilaiResponseDto()
            NilaiFeed(
                totalAsesmen = d.totalAsesmen,
                rataRata = d.rataRata,
                remedialCount = d.remedialCount,
                items = d.items.map { NilaiItem(it.id, it.mapel, it.judul, it.jenis, it.nilai, it.status, it.tanggal, it.guru, it.kodeTp) },
            ).also { PortalMemoryCache.put("nilai_feed", it) }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat nilai asesmen."), it) },
        )
    }

    override suspend fun fetchSiswaBimbingan(): AppResult<SiswaBimbinganFeed> {
        return runCatching {
            val res = api.siswaBimbingan()
            val d = res.data ?: SiswaBimbinganResponseDto()
            SiswaBimbinganFeed(
                guruWaliNama = d.guruWali?.nama,
                guruWaliNip = d.guruWali?.nip ?: d.guruWali?.nuptk,
                guruWaliHp = d.guruWali?.hp,
                totalPoinTataTertib = d.totalPoinTataTertib,
                notes = d.notes.map {
                    CatatanNote(it.id, it.tanggal, it.tugasKe, it.topik, it.permasalahan, it.solusiTindakan, it.statusTindakLanjut, it.namaGuruWali, it.namaProgramPrioritas)
                },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat data bimbingan."), it) },
        )
    }

    override suspend fun changePassword(currentPassword: String, newPassword: String, confirmPassword: String): AppResult<String> {
        return runCatching {
            val res = api.changePassword(ChangePasswordRequest(currentPassword, newPassword, confirmPassword))
            if (!res.success) error(res.message.ifBlank { "Gagal mengubah kata sandi." })
            res.message.ifBlank { "Kata sandi berhasil diperbarui." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal mengubah kata sandi."), it) },
        )
    }

    override suspend fun fetchMonitoringAbsensi(tanggal: String, target: String): AppResult<MonitoringAbsensiFeed> {
        return runCatching {
            val res = api.monitoringAbsensi(tanggal = tanggal, target = target)
            val d = res.data ?: MonitoringAbsensiResponseDto()
            MonitoringAbsensiFeed(
                tanggal = d.tanggal,
                gtkCount = d.gtkCount,
                siswaCount = d.siswaCount,
                items = d.items.map { MonitoringAbsensiItem(it.id, it.nama, it.tipe, it.jenis, it.status, it.jam, it.statusKonfirmasi) },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat monitoring absensi."), it) },
        )
    }

    override suspend fun fetchDirectory(type: String, query: String): AppResult<DirectoryFeed> {
        return runCatching {
            val res = api.directory(type = type, query = query.trim())
            val d = res.data ?: DirectoryResponseDto()
            DirectoryFeed(
                total = d.total,
                items = d.items.map { DirectoryItem(it.id, it.nama, it.kode, it.sub, it.kontak) },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat direktori data."), it) },
        )
    }
}
