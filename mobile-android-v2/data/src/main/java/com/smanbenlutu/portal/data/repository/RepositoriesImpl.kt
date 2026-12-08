package com.smanbenlutu.portal.data.repository

import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.database.CatatanEntity
import com.smanbenlutu.portal.core.database.MenteeEntity
import com.smanbenlutu.portal.core.database.ScheduleEntity
import com.smanbenlutu.portal.core.database.SmanBenDao
import com.smanbenlutu.portal.core.datastore.SessionStorage
import com.smanbenlutu.portal.core.network.SmanBenApiService
import com.smanbenlutu.portal.core.network.dto.AbsensiSubmitRequest
import com.smanbenlutu.portal.core.network.dto.LoginRequest
import com.smanbenlutu.portal.core.network.dto.PerpusTransaksiRequest
import com.smanbenlutu.portal.core.network.dto.StoreCatatanRequest
import com.smanbenlutu.portal.core.network.dto.SwitchRoleRequest
import com.smanbenlutu.portal.core.network.dto.UserDto
import com.smanbenlutu.portal.core.network.dto.WebTokenRequest
import com.smanbenlutu.portal.domain.model.AppReleaseStatus
import com.smanbenlutu.portal.domain.model.AttendanceLogRecord
import com.smanbenlutu.portal.domain.model.AttendanceMonthStats
import com.smanbenlutu.portal.domain.model.AttendanceStatusInfo
import com.smanbenlutu.portal.domain.model.AuthSession
import com.smanbenlutu.portal.domain.model.CatatanNote
import com.smanbenlutu.portal.domain.model.DashboardSummary
import com.smanbenlutu.portal.domain.model.GuruWaliSummary
import com.smanbenlutu.portal.domain.model.InfoPostItem
import com.smanbenlutu.portal.domain.model.InformasiFeed
import com.smanbenlutu.portal.domain.model.MenteeStudent
import com.smanbenlutu.portal.domain.model.MenuSection
import com.smanbenlutu.portal.domain.model.MenuShortcut
import com.smanbenlutu.portal.domain.model.NotificationAlert
import com.smanbenlutu.portal.domain.model.PerpusLookupResult
import com.smanbenlutu.portal.domain.model.RoleKpiItem
import com.smanbenlutu.portal.domain.model.RoleOption
import com.smanbenlutu.portal.domain.model.ScheduleDayGroup
import com.smanbenlutu.portal.domain.model.ScheduleItem
import com.smanbenlutu.portal.domain.model.SchoolServiceLink
import com.smanbenlutu.portal.domain.model.SchoolYearInfo
import com.smanbenlutu.portal.domain.model.SiswaSeniorFlags
import com.smanbenlutu.portal.domain.model.TodayAttendanceInfo
import com.smanbenlutu.portal.domain.model.TugasUtamaItem
import com.smanbenlutu.portal.domain.model.UserProfile
import com.smanbenlutu.portal.domain.repository.AttendanceRepository
import com.smanbenlutu.portal.domain.repository.AuthRepository
import com.smanbenlutu.portal.domain.repository.DashboardRepository
import com.smanbenlutu.portal.domain.repository.GuruWaliRepository
import com.smanbenlutu.portal.domain.repository.PerpustakaanRepository
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map
import org.json.JSONObject
import retrofit2.HttpException
import javax.inject.Inject
import javax.inject.Singleton

private fun extractFriendlyError(err: Throwable, fallback: String): String {
    if (err is HttpException) {
        val code = err.code()
        val rawBody = runCatching { err.response()?.errorBody()?.string() }.getOrNull().orEmpty()
        val parsedMsg = runCatching {
            JSONObject(rawBody).optString("message").takeIf { it.isNotBlank() }
        }.getOrNull()
        if (!parsedMsg.isNullOrBlank()) {
            return parsedMsg
        }
        return when (code) {
            404 -> "Endpoint API v2 belum tersedia di server (HTTP 404)."
            401 -> "Sesi berakhir atau kredensial tidak sesuai. Silakan login ulang."
            403 -> "Akun tidak memiliki akses atau sedang nonaktif."
            422 -> "Data yang dikirim belum lengkap atau tidak memenuhi syarat."
            429 -> "Terlalu banyak percobaan. Silakan tunggu sebentar."
            else -> "Terjadi gangguan server (HTTP $code)."
        }
    }
    return err.message ?: fallback
}

private fun UserDto.toDomain(overrideRole: String? = null): UserProfile = UserProfile(
    id = id,
    name = name,
    email = email,
    role = role,
    activeRole = overrideRole ?: activeRole,
    roleLabel = roleLabel.ifBlank { activeRole.uppercase() },
    identityLabel = identityLabel,
    identityNumber = identityNumber,
    subDetail = subDetail,
    avatarUrl = avatarUrl,
    isGuruWali = isGuruWali,
    needsFaceEnroll = needsFaceEnroll,
)

@Singleton
class AuthRepositoryImpl @Inject constructor(
    private val api: SmanBenApiService,
    private val storage: SessionStorage,
) : AuthRepository {

    override val isLoggedInFlow: Flow<Boolean> = storage.accessTokenFlow.map { !it.isNullOrBlank() }
    override val activeRoleFlow: Flow<String?> = storage.activeRoleFlow

    override suspend fun login(loginInput: String, password: String): AppResult<AuthSession> {
        return runCatching {
            val res = api.login(LoginRequest(login = loginInput.trim(), password = password))
            val data = res.data ?: error(res.message.ifBlank { "Login gagal." })
            val activeSlug = data.user.activeRole.ifBlank { data.user.role }
            storage.saveSession(
                token = data.accessToken,
                activeRole = activeSlug,
                userName = data.user.name,
                userEmail = data.user.email,
                rawRole = data.user.role,
                roleLabel = data.user.roleLabel,
                avatarUrl = data.user.avatarUrl,
                identityLabel = data.user.identityLabel,
                identityNumber = data.user.identityNumber,
                subDetail = data.user.subDetail,
            )
            AuthSession(
                user = data.user.toDomain(activeSlug),
                availableRoles = data.availableRoles.map { RoleOption(it.slug, it.name, it.desc) },
                activeYear = data.activeYear?.let { SchoolYearInfo(it.id, it.year, it.semester) },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal menghubungi server"), it) },
        )
    }

    override suspend fun fetchMe(): AppResult<AuthSession> {
        return runCatching {
            val res = api.me()
            val data = res.data ?: error(res.message.ifBlank { "Sesi tidak valid" })
            storage.updateProfileCache(
                activeRole = data.activeRole,
                userName = data.user.name,
                roleLabel = data.user.roleLabel,
                avatarUrl = data.user.avatarUrl,
                identityLabel = data.user.identityLabel,
                identityNumber = data.user.identityNumber,
                subDetail = data.user.subDetail,
            )
            AuthSession(
                user = data.user.toDomain(data.activeRole),
                availableRoles = data.availableRoles.map { RoleOption(it.slug, it.name, it.desc) },
                activeYear = data.activeYear?.let { SchoolYearInfo(it.id, it.year, it.semester) },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Sesi berakhir"), it) },
        )
    }

    override suspend fun switchRole(roleSlug: String): AppResult<String> {
        return runCatching {
            val res = api.switchRole(SwitchRoleRequest(roleSlug))
            val active = res.data?.activeRole ?: roleSlug
            storage.setActiveRole(active)
            active
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal mengganti peran"), it) },
        )
    }

    override suspend fun createWebHandoffUrl(redirectPath: String): AppResult<String> {
        return runCatching {
            val res = api.webToken(WebTokenRequest(redirect = redirectPath))
            res.data?.ssoUrl?.takeIf { it.isNotBlank() } ?: error(res.message.ifBlank { "Gagal membuat akses portal" })
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal membuka modul portal"), it) },
        )
    }

    override suspend fun logout() {
        runCatching { api.logout() }
        storage.clearSession()
    }
}

@Singleton
class DashboardRepositoryImpl @Inject constructor(
    private val api: SmanBenApiService,
    private val dao: SmanBenDao,
    private val storage: SessionStorage,
) : DashboardRepository {

    override suspend fun fetchDashboard(): AppResult<DashboardSummary> {
        return runCatching {
            val res = api.dashboard()
            val data = res.data ?: error(res.message.ifBlank { "Gagal memuat dashboard" })
            val schedules = data.todaySchedules.map {
                ScheduleItem(it.id, it.jamMulai, it.jamSelesai, it.mapel, it.kelas, it.guru)
            }
            dao.clearSchedules()
            dao.insertSchedules(
                schedules.map { ScheduleEntity(it.id, it.jamMulai, it.jamSelesai, it.mapel, it.kelas, it.guru) }
            )
            storage.updateProfileCache(
                activeRole = data.activeRole,
                userName = data.user.name,
                roleLabel = data.roleLabel.ifBlank { data.user.roleLabel },
                avatarUrl = data.user.avatarUrl,
                identityLabel = data.user.identityLabel,
                identityNumber = data.user.identityNumber,
                subDetail = data.user.subDetail,
            )
            DashboardSummary(
                activeRole = data.activeRole,
                roleLabel = data.roleLabel.ifBlank { data.user.roleLabel },
                user = data.user.toDomain(data.activeRole),
                availableRoles = data.availableRoles.map { RoleOption(it.slug, it.name, it.desc) },
                activeYear = data.activeYear?.let { SchoolYearInfo(it.id, it.year, it.semester) },
                todayAttendance = data.todayAttendance?.let {
                    TodayAttendanceInfo(it.checkedIn, it.checkedOut, it.status, it.time, it.checkoutTime, it.isWeekend)
                },
                metrics = data.metrics,
                roleKpis = data.roleKpis.map { RoleKpiItem(it.label, it.value, it.sub, it.tone, it.href) },
                quickMenus = data.quickMenus.map { MenuShortcut(it.label, it.href, it.path, it.icon, it.tone) },
                menuSections = data.menuSections.map { sec ->
                    MenuSection(sec.heading, sec.items.map { MenuShortcut(it.label, it.href, it.path, it.icon, it.tone) })
                },
                todaySchedules = schedules,
                siswaSeniorFlags = data.siswaSeniorFlags?.let {
                    SiswaSeniorFlags(it.isXii, it.kelulusan, it.skl, it.eIjazah)
                },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat data dari server"), it) },
        )
    }

    override fun observeCachedSchedules(): Flow<List<ScheduleItem>> =
        dao.observeSchedules().map { list ->
            list.map { ScheduleItem(it.id, it.jamMulai, it.jamSelesai, it.mapel, it.kelas, it.guru) }
        }

    override suspend fun fetchWeeklySchedule(): AppResult<List<ScheduleDayGroup>> {
        return runCatching {
            val res = api.jadwal()
            val data = res.data ?: error(res.message)
            data.days.map { day ->
                ScheduleDayGroup(
                    hari = day.hari,
                    items = day.items.map { ScheduleItem(it.id, it.jamMulai, it.jamSelesai, it.mapel, it.kelas, it.guru) },
                )
            }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat jadwal mingguan"), it) },
        )
    }

    override suspend fun fetchInformasi(): AppResult<InformasiFeed> {
        return runCatching {
            val res = api.informasi()
            val data = res.data ?: error(res.message)
            InformasiFeed(
                berita = data.berita.map { InfoPostItem(it.id, it.title, it.type, it.excerpt, it.dateLabel, it.location, it.url) },
                pengumuman = data.pengumuman.map { InfoPostItem(it.id, it.title, it.type, it.excerpt, it.dateLabel, it.location, it.url) },
                agendas = data.agendas.map { InfoPostItem(it.id, it.title, it.type, it.excerpt, it.dateLabel, it.location, it.url) },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat informasi sekolah"), it) },
        )
    }

    override suspend fun fetchSchoolServices(): AppResult<List<SchoolServiceLink>> {
        return runCatching {
            val res = api.schoolServices()
            res.data.orEmpty().map { SchoolServiceLink(it.key, it.label, it.url) }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat layanan sekolah"), it) },
        )
    }

    override suspend fun fetchNotifications(): AppResult<List<NotificationAlert>> {
        return runCatching {
            val res = api.notifications()
            res.data?.items.orEmpty().map {
                NotificationAlert(it.id, it.notifKey ?: it.id.toString(), it.title, it.body, it.url, it.isRead)
            }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat notifikasi"), it) },
        )
    }

    override suspend fun markNotificationRead(idOrKey: String): AppResult<Unit> {
        return runCatching {
            api.markNotificationRead(mapOf("id" to idOrKey))
            Unit
        }.fold(
            onSuccess = { AppResult.Success(Unit) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal menandai notifikasi"), it) },
        )
    }

    override suspend fun checkAppVersion(): AppResult<AppReleaseStatus> {
        return runCatching {
            val res = api.checkAppVersion()
            AppReleaseStatus(
                versionCode = res.versionCode,
                versionName = res.versionName,
                hasApk = res.hasApk,
                apkUrl = res.apkUrl,
                fileSizeHuman = res.fileSizeHuman,
                forceUpdate = res.forceUpdate,
                changelog = res.changelog,
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memeriksa versi aplikasi"), it) },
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
                modePenugasan = d.policy.assignmentMode,
                defaultJtm = d.policy.defaultJtm,
                nomorSk = d.sk?.nomorSk,
                totalStudents = d.totalStudents,
                earlyWarningStudents = d.earlyWarningStudents,
                totalNotes = d.totalNotes,
                tugasUtama = d.tugasUtama.map {
                    TugasUtamaItem(it.tugasKe, it.kode, it.judul, it.ringkas, it.jumlahCatatan)
                },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat ringkasan Guru Wali"), it) },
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
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat daftar siswa bimbingan"), it) },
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
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat catatan pendampingan"), it) },
        )
    }

    override suspend fun createCatatan(
        siswaId: Long,
        tanggal: String,
        topik: String,
        tugasKe: Int,
        permasalahan: String?,
        solusiTindakan: String?,
    ): AppResult<Long> {
        return runCatching {
            val res = api.storeGuruWaliCatatan(
                StoreCatatanRequest(
                    siswaId = siswaId,
                    tanggal = tanggal,
                    topik = topik,
                    tugasKe = tugasKe,
                    permasalahan = permasalahan,
                    solusiTindakan = solusiTindakan,
                )
            )
            res.data?.get("id") ?: 0L
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal menyimpan catatan"), it) },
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
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat status presensi"), it) },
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
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memuat rekap absensi"), it) },
        )
    }

    override suspend fun submitAttendance(
        jenis: String,
        latitude: Double,
        longitude: Double,
        livenessVerified: Boolean,
        nativeFaceVerified: Boolean,
        fotoBase64: String?,
        manualStatus: String?,
        keterangan: String?,
    ): AppResult<String> {
        return runCatching {
            val res = api.absensiSubmit(
                AbsensiSubmitRequest(
                    jenis = jenis,
                    latitude = latitude,
                    longitude = longitude,
                    livenessVerified = if (livenessVerified) 1 else 0,
                    nativeFaceVerified = if (nativeFaceVerified) 1 else 0,
                    fotoBase64 = fotoBase64,
                    manualStatus = manualStatus,
                    keterangan = keterangan,
                )
            )
            if (!res.success) {
                error(res.message.ifBlank { "Gagal menyimpan presensi" })
            }
            res.message.ifBlank { "Presensi berhasil dicatat." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal mengirim presensi"), it) },
        )
    }
}

@Singleton
class PerpustakaanRepositoryImpl @Inject constructor(
    private val api: SmanBenApiService,
) : PerpustakaanRepository {
    override suspend fun lookupBarcode(code: String): AppResult<PerpusLookupResult> {
        return runCatching {
            val res = api.perpusLookup(mapOf("code" to code))
            val d = res.data ?: error(res.message.ifBlank { "Data tidak ditemukan" })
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
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal mencari barcode"), it) },
        )
    }

    override suspend fun submitTransaksi(mode: String, kodeAnggota: String, kodeBuku: String): AppResult<String> {
        return runCatching {
            val res = api.perpusTransaksi(PerpusTransaksiRequest(mode = mode, kodeAnggota = kodeAnggota, kodeBuku = kodeBuku))
            if (!res.success) error(res.message.ifBlank { "Transaksi gagal" })
            res.message.ifBlank { "Transaksi perpustakaan berhasil." }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(extractFriendlyError(it, "Gagal memproses transaksi"), it) },
        )
    }
}
