package com.smanbenlutu.portal.domain.model

data class UserProfile(
    val id: Long,
    val name: String,
    val email: String,
    val role: String,
    val activeRole: String,
    val roleLabel: String,
    val identityLabel: String,
    val identityNumber: String,
    val subDetail: String,
    val avatarUrl: String?,
    val isGuruWali: Boolean,
    val needsFaceEnroll: Boolean = false,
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

data class ScheduleDayGroup(
    val hari: String,
    val items: List<ScheduleItem>,
)

data class MenuShortcut(
    val label: String,
    val href: String,
    val path: String,
    val icon: String,
    val tone: String,
)

data class MenuSection(
    val heading: String,
    val items: List<MenuShortcut>,
)

data class RoleKpiItem(
    val label: String,
    val value: String,
    val sub: String,
    val tone: String,
    val href: String,
)

data class TodayAttendanceInfo(
    val checkedIn: Boolean,
    val checkedOut: Boolean,
    val status: String,
    val time: String?,
    val checkoutTime: String?,
    val isWeekend: Boolean,
)

data class SiswaSeniorFlags(
    val isXii: Boolean,
    val kelulusan: Boolean,
    val skl: Boolean,
    val eIjazah: Boolean,
)

data class DashboardSummary(
    val activeRole: String,
    val roleLabel: String,
    val user: UserProfile,
    val availableRoles: List<RoleOption>,
    val activeYear: SchoolYearInfo?,
    val todayAttendance: TodayAttendanceInfo?,
    val metrics: Map<String, Long>,
    val roleKpis: List<RoleKpiItem>,
    val quickMenus: List<MenuShortcut>,
    val menuSections: List<MenuSection>,
    val todaySchedules: List<ScheduleItem>,
    val siswaSeniorFlags: SiswaSeniorFlags?,
)

data class SchoolServiceLink(
    val key: String,
    val label: String,
    val url: String,
)

data class InfoPostItem(
    val id: Long,
    val title: String,
    val type: String,
    val excerpt: String,
    val dateLabel: String,
    val location: String,
    val url: String,
)

data class InformasiFeed(
    val berita: List<InfoPostItem>,
    val pengumuman: List<InfoPostItem>,
    val agendas: List<InfoPostItem>,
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

data class AttendanceLogRecord(
    val id: Long,
    val tanggal: String,
    val jenis: String,
    val status: String,
    val jam: String,
    val jarak: Double,
    val statusKonfirmasi: String,
    val keterangan: String?,
)

data class AttendanceMonthStats(
    val hadir: Int,
    val terlambat: Int,
    val izin: Int,
    val sakit: Int,
    val dinasLuar: Int,
    val total: Int,
)

data class AttendanceStatusInfo(
    val serverDate: String,
    val serverTime: String,
    val isWeekend: Boolean,
    val schoolLat: Double,
    val schoolLng: Double,
    val radiusMeters: Double,
    val faceEnabled: Boolean,
    val livenessEnabled: Boolean,
    val faceEnrolled: Boolean,
    val todayLogs: List<AttendanceLogRecord>,
    val recentLogs: List<AttendanceLogRecord>,
    val monthStats: AttendanceMonthStats,
)

data class NotificationAlert(
    val id: Long,
    val notifKey: String,
    val title: String,
    val body: String,
    val url: String?,
    val isRead: Boolean,
)

data class AppReleaseStatus(
    val versionCode: Int,
    val versionName: String,
    val hasApk: Boolean,
    val apkUrl: String?,
    val fileSizeHuman: String,
    val forceUpdate: Boolean,
    val changelog: String,
)

data class PerpusLookupResult(
    val code: String,
    val bookId: Long?,
    val bookCode: String?,
    val bookTitle: String?,
    val bookAuthor: String?,
    val bookStock: Int?,
    val memberId: Long?,
    val memberNumber: String?,
    val memberName: String?,
)
