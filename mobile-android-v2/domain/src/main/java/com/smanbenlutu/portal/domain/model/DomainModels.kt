package com.smanbenlutu.portal.domain.model

data class UserProfile(
    val id: Long,
    val name: String,
    val email: String,
    val role: String,
    val activeRole: String,
    val avatarUrl: String?,
    val isGuruWali: Boolean,
)

data class RoleOption(
    val slug: String,
    val name: String,
    val desc: String,
)

data class SchoolYearInfo(
    val id: Long,
    val year: String,
    val semester: String,
)

data class AuthSession(
    val user: UserProfile,
    val availableRoles: List<RoleOption>,
    val activeYear: SchoolYearInfo?,
)

data class ScheduleItem(
    val id: Long,
    val jamMulai: String,
    val jamSelesai: String,
    val mapel: String,
    val kelas: String?,
    val guru: String?,
)

data class DashboardSummary(
    val activeRole: String,
    val metrics: Map<String, Long>,
    val todaySchedules: List<ScheduleItem>,
)

data class SchoolServiceLink(
    val key: String,
    val label: String,
    val url: String,
)

data class TugasUtamaItem(
    val tugasKe: Int,
    val kode: String,
    val judul: String,
    val ringkas: String,
    val jumlahCatatan: Int,
)

data class GuruWaliSummary(
    val modePenugasan: String,
    val defaultJtm: Int,
    val nomorSk: String?,
    val totalStudents: Int,
    val earlyWarningStudents: Int,
    val totalNotes: Int,
    val tugasUtama: List<TugasUtamaItem>,
)

data class MenteeStudent(
    val id: Long,
    val studentKey: String,
    val nama: String,
    val nisn: String?,
    val kelas: String,
    val noWaOrtu: String?,
    val catatanCount: Int,
    val needsAttention: Boolean,
    val earlyWarningFlags: List<String>,
)

data class CatatanNote(
    val id: Long,
    val tanggal: String,
    val tugasKe: Int,
    val topik: String,
    val permasalahan: String?,
    val solusiTindakan: String?,
    val statusTindakLanjut: String?,
    val namaGuruWali: String?,
    val namaProgramPrioritas: String?,
)

data class AttendanceStatusInfo(
    val serverDate: String,
    val serverTime: String,
    val schoolLat: Double,
    val schoolLng: Double,
    val radiusMeters: Double,
    val faceEnabled: Boolean,
    val livenessEnabled: Boolean,
    val faceEnrolled: Boolean,
    val todayLogsCount: Int,
)

data class NotificationAlert(
    val id: Long,
    val title: String,
    val body: String,
    val url: String?,
    val isRead: Boolean,
)
