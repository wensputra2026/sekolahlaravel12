package com.smanbenlutu.portal.data.repository

import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.database.CatatanEntity
import com.smanbenlutu.portal.core.database.MenteeEntity
import com.smanbenlutu.portal.core.database.ScheduleEntity
import com.smanbenlutu.portal.core.database.SmanBenDao
import com.smanbenlutu.portal.core.datastore.SessionStorage
import com.smanbenlutu.portal.core.network.SmanBenApiService
import com.smanbenlutu.portal.core.network.dto.LoginRequest
import com.smanbenlutu.portal.core.network.dto.StoreCatatanRequest
import com.smanbenlutu.portal.core.network.dto.SwitchRoleRequest
import com.smanbenlutu.portal.domain.model.AttendanceStatusInfo
import com.smanbenlutu.portal.domain.model.AuthSession
import com.smanbenlutu.portal.domain.model.CatatanNote
import com.smanbenlutu.portal.domain.model.DashboardSummary
import com.smanbenlutu.portal.domain.model.GuruWaliSummary
import com.smanbenlutu.portal.domain.model.MenteeStudent
import com.smanbenlutu.portal.domain.model.NotificationAlert
import com.smanbenlutu.portal.domain.model.RoleOption
import com.smanbenlutu.portal.domain.model.ScheduleItem
import com.smanbenlutu.portal.domain.model.SchoolServiceLink
import com.smanbenlutu.portal.domain.model.SchoolYearInfo
import com.smanbenlutu.portal.domain.model.TugasUtamaItem
import com.smanbenlutu.portal.domain.model.UserProfile
import com.smanbenlutu.portal.domain.repository.AttendanceRepository
import com.smanbenlutu.portal.domain.repository.AuthRepository
import com.smanbenlutu.portal.domain.repository.DashboardRepository
import com.smanbenlutu.portal.domain.repository.GuruWaliRepository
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
            404 -> "Endpoint API v2 belum tersedia di server (HTTP 404). Pastikan update backend Track A sudah di-deploy ke server smanben.sch.id."
            401 -> "Username, Email, NIP/NISN, atau password tidak valid."
            403 -> "Akun tidak memiliki akses atau sedang nonaktif."
            429 -> "Terlalu banyak percobaan login. Silakan tunggu sebentar."
            else -> "Kesalahan server (HTTP $code)."
        }
    }
    return err.message ?: fallback
}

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
            storage.saveSession(
                token = data.accessToken,
                activeRole = data.user.activeRole.ifBlank { data.user.role },
                userName = data.user.name,
                userEmail = data.user.email,
                rawRole = data.user.role,
            )
            AuthSession(
                user = UserProfile(
                    id = data.user.id,
                    name = data.user.name,
                    email = data.user.email,
                    role = data.user.role,
                    activeRole = data.user.activeRole,
                    avatarUrl = data.user.avatarUrl,
                    isGuruWali = data.user.isGuruWali,
                ),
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
            storage.setActiveRole(data.activeRole)
            AuthSession(
                user = UserProfile(
                    id = data.user.id,
                    name = data.user.name,
                    email = data.user.email,
                    role = data.user.role,
                    activeRole = data.activeRole,
                    avatarUrl = data.user.avatarUrl,
                    isGuruWali = data.user.isGuruWali,
                ),
                availableRoles = data.availableRoles.map { RoleOption(it.slug, it.name, it.desc) },
                activeYear = data.activeYear?.let { SchoolYearInfo(it.id, it.year, it.semester) },
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(it.message ?: "Sesi berakhir", it) },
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
            onFailure = { AppResult.Error(it.message ?: "Gagal mengganti peran", it) },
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
) : DashboardRepository {

    override suspend fun fetchDashboard(): AppResult<DashboardSummary> {
        return runCatching {
            val res = api.dashboard()
            val data = res.data ?: error(res.message)
            val schedules = data.todaySchedules.map {
                ScheduleItem(it.id, it.jamMulai, it.jamSelesai, it.mapel, it.kelas, it.guru)
            }
            dao.clearSchedules()
            dao.insertSchedules(
                schedules.map { ScheduleEntity(it.id, it.jamMulai, it.jamSelesai, it.mapel, it.kelas, it.guru) }
            )
            DashboardSummary(
                activeRole = data.activeRole,
                metrics = data.metrics,
                todaySchedules = schedules,
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(it.message ?: "Gagal memuat dashboard", it) },
        )
    }

    override fun observeCachedSchedules(): Flow<List<ScheduleItem>> =
        dao.observeSchedules().map { list ->
            list.map { ScheduleItem(it.id, it.jamMulai, it.jamSelesai, it.mapel, it.kelas, it.guru) }
        }

    override suspend fun fetchSchoolServices(): AppResult<List<SchoolServiceLink>> {
        return runCatching {
            val res = api.schoolServices()
            res.data.orEmpty().map { SchoolServiceLink(it.key, it.label, it.url) }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(it.message ?: "Gagal memuat layanan sekolah", it) },
        )
    }

    override suspend fun fetchNotifications(): AppResult<List<NotificationAlert>> {
        return runCatching {
            val res = api.notifications()
            res.data?.items.orEmpty().map {
                NotificationAlert(it.id, it.title, it.body, it.url, it.isRead)
            }
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(it.message ?: "Gagal memuat notifikasi", it) },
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
            onFailure = { AppResult.Error(it.message ?: "Gagal memuat ringkasan Guru Wali", it) },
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
                        warningSummary = it.earlyWarningFlags.joinToString(" • "),
                    )
                }
            )
            items
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(it.message ?: "Gagal memuat daftar siswa bimbingan", it) },
        )
    }

    override fun observeCachedMentees(): Flow<List<MenteeStudent>> =
        dao.observeMentees().map { rows ->
            rows.map {
                MenteeStudent(
                    id = it.id,
                    studentKey = it.studentKey,
                    nama = it.nama,
                    nisn = it.nisn,
                    kelas = it.kelas,
                    noWaOrtu = it.noWaOrtu,
                    catatanCount = it.catatanCount,
                    needsAttention = it.needsAttention,
                    earlyWarningFlags = if (it.warningSummary.isBlank()) emptyList() else it.warningSummary.split(" • "),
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
            onFailure = { AppResult.Error(it.message ?: "Gagal memuat catatan siswa", it) },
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
            onFailure = { AppResult.Error(it.message ?: "Gagal menyimpan catatan", it) },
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
                schoolLat = d.schoolLocation.latitude,
                schoolLng = d.schoolLocation.longitude,
                radiusMeters = d.schoolLocation.radiusMeters,
                faceEnabled = d.faceConfig.enabled,
                livenessEnabled = d.faceConfig.liveness,
                faceEnrolled = d.faceConfig.enrolled,
                todayLogsCount = d.todayLogs.size,
            )
        }.fold(
            onSuccess = { AppResult.Success(it) },
            onFailure = { AppResult.Error(it.message ?: "Gagal memuat status presensi", it) },
        )
    }
}
