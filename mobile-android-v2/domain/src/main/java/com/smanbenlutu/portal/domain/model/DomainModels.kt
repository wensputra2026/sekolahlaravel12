package com.smanbenlutu.portal.domain.model

data class RoleOption(
    val slug: String,
    val label: String,
)

data class ActiveYear(
    val id: Long,
    val year: String,
    val semester: String,
)

data class UserProfile(
    val id: Long,
    val name: String,
    val email: String,
    val baseRole: String,
    val activeRole: String,
    val roleLabel: String,
    val identityLabel: String,
    val identityNumber: String,
    val subDetail: String,
    val avatarUrl: String?,
    val idGtk: Long?,
    val idSiswa: Long?,
    val isGuruWali: Boolean,
    val needsFaceEnroll: Boolean,
    val mustChangePassword: Boolean,
)

data class SessionInfo(
    val user: UserProfile,
    val availableRoles: List<RoleOption>,
    val activeYear: ActiveYear?,
)

data class QuickMenuItem(
    val label: String,
    val href: String,
    val path: String,
    val icon: String,
    val tone: String,
)

data class MenuSection(
    val heading: String,
    val items: List<QuickMenuItem>,
)

data class RoleKpi(
    val label: String,
    val value: String,
    val sub: String,
    val tone: String,
    val href: String,
)

data class TodayAttendanceSummary(
    val checkedIn: Boolean,
    val checkedOut: Boolean,
    val status: String,
    val time: String?,
    val checkoutTime: String?,
    val isWeekend: Boolean,
)

data class SiswaSeniorFlags(
    val isKelasXii: Boolean,
    val kelulusan: Boolean,
    val skl: Boolean,
    val eIjazah: Boolean,
)

data class ScheduleSlot(
    val id: Long,
    val hari: String,
    val jamMulai: String,
    val jamSelesai: String,
    val mapel: String,
    val kelas: String?,
    val guru: String?,
)

data class VideoGuideItem(
    val key: String,
    val badge: String,
    val title: String,
    val desc: String,
    val ytId: String,
    val watchUrl: String,
    val thumbUrl: String,
    val embedUrl: String,
)

data class DashboardSnapshot(
    val activeRole: String,
    val roleLabel: String,
    val user: UserProfile?,
    val availableRoles: List<RoleOption>,
    val activeYear: ActiveYear?,
    val unreadNotifications: Int,
    val chatEnabled: Boolean,
    val unreadChatCount: Int,
    val todayAttendance: TodayAttendanceSummary?,
    val metrics: Map<String, Int>,
    val roleKpis: List<RoleKpi>,
    val todaySchedules: List<ScheduleSlot>,
    val quickMenus: List<QuickMenuItem>,
    val menuSections: List<MenuSection>,
    val siswaSeniorFlags: SiswaSeniorFlags?,
    val videoGuidesEnabled: Boolean = false,
    val videoGuidePageUrl: String? = null,
    val videoGuides: List<VideoGuideItem> = emptyList(),
)

data class NotificationEntry(
    val id: Long,
    val notifKey: String,
    val title: String,
    val body: String,
    val url: String?,
    val isRead: Boolean,
)

data class InfoPostItem(
    val id: Long,
    val title: String,
    val type: String,
    val excerpt: String,
    val dateLabel: String,
    val location: String,
    val imageUrl: String?,
    val url: String,
)

data class InformasiFeed(
    val berita: List<InfoPostItem>,
    val pengumuman: List<InfoPostItem>,
    val agendas: List<InfoPostItem>,
)

data class SchoolServiceLink(
    val key: String,
    val label: String,
    val url: String,
)

data class AppReleaseStatus(
    val latestVersionCode: Int,
    val latestVersionName: String,
    val hasUpdate: Boolean,
    val forceUpdate: Boolean,
    val apkUrl: String?,
    val fileSizeHuman: String?,
    val sha256: String?,
    val isTrustedDownload: Boolean,
    val changelog: String?,
)

data class GuruWaliTugasItem(
    val tugasKe: Int,
    val kode: String,
    val judul: String,
    val ringkas: String,
    val jumlahCatatan: Int,
)

data class GuruWaliSummary(
    val modePenugasan: String,
    val defaultJtm: Int,
    val minPertemuan: Int,
    val nomorSk: String?,
    val totalStudents: Int,
    val earlyWarningStudents: Int,
    val totalNotes: Int,
    val tugasUtama: List<GuruWaliTugasItem>,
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
    val jarak: Double?,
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
    val allowOutside: Boolean,
    val faceEnabled: Boolean,
    val livenessEnabled: Boolean,
    val faceEnrolled: Boolean,
    val todayLogs: List<AttendanceLogRecord>,
    val recentLogs: List<AttendanceLogRecord>,
    val monthStats: AttendanceMonthStats,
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

data class ChatConversation(
    val id: Long,
    val type: String,
    val isGroup: Boolean,
    val name: String,
    val subtitle: String,
    val avatar: String?,
    val isOnline: Boolean,
    val lastMessage: String,
    val lastTime: String,
    val unreadCount: Int,
    val memberCount: Int,
)

data class ChatContact(
    val id: Long,
    val name: String,
    val subtitle: String,
    val avatar: String?,
    val isOnline: Boolean,
)

data class ChatMessage(
    val id: Long,
    val senderId: Long,
    val senderName: String,
    val senderAvatar: String?,
    val isMine: Boolean,
    val body: String,
    val attachmentUrl: String?,
    val attachmentName: String?,
    val isImage: Boolean,
    val time: String,
    val dateLabel: String,
)

data class ActivityLogEntry(
    val id: Long,
    val action: String,
    val actorName: String,
    val description: String,
    val ipAddress: String,
    val createdAt: String,
)

data class ActivityLogFeed(
    val total: Int,
    val today: Int,
    val isAdminScope: Boolean,
    val items: List<ActivityLogEntry>,
)

data class ArticleDetail(
    val id: Long,
    val title: String,
    val type: String,
    val dateLabel: String,
    val imageUrl: String?,
    val contentText: String,
    val url: String,
)

data class JurnalEntry(
    val id: Long,
    val tanggal: String,
    val jamMulai: String,
    val jamSelesai: String,
    val tempatKegiatan: String,
    val materi: String,
    val metode: String,
    val catatan: String,
    val mapel: String,
    val kelas: String,
    val guru: String,
    val tpKode: String,
    val kehadiranSummary: String,
)

data class SimpleOption(
    val id: Long,
    val label: String,
)

data class StringOption(
    val value: String,
    val label: String,
)

data class RosterStudent(
    val id: Long,
    val nama: String,
)

data class GuruMapelOption(
    val id: Long,
    val label: String,
    val tps: List<SimpleOption>,
    val students: List<RosterStudent>,
)

data class JurnalFeed(
    val items: List<JurnalEntry>,
    val guruMapelOptions: List<GuruMapelOption>,
)

data class MateriItem(
    val id: Long,
    val judul: String,
    val mapel: String,
    val guru: String,
    val kelas: String,
    val deskripsiText: String,
    val fileUrl: String?,
    val linkUrl: String?,
    val dateLabel: String,
)

data class MateriFeed(
    val canCreate: Boolean,
    val defaultSemester: String,
    val mapelOptions: List<SimpleOption>,
    val kelasOptions: List<StringOption>,
    val items: List<MateriItem>,
)

data class RemedialItem(
    val id: Long,
    val siswa: String,
    val kelas: String,
    val mapel: String,
    val jenis: String,
    val bentukKegiatan: String,
    val nilaiAwal: Double?,
    val nilaiHasil: Double?,
    val tanggal: String,
)

data class RemedialFeed(
    val items: List<RemedialItem>,
    val penilaianOptions: List<SimpleOption>,
)

data class PerangkatItem(
    val id: Long,
    val jenisPerangkat: String,
    val status: String,
    val catatanVerifikasi: String,
    val linkUrl: String?,
    val tanggal: String,
)

data class PendukungItem(
    val id: Long,
    val jenis: String,
    val nama: String,
    val linkUrl: String?,
    val tanggal: String,
)

data class PerangkatFeed(
    val perangkat: List<PerangkatItem>,
    val pendukung: List<PendukungItem>,
    val standardTypes: List<String>,
)

data class NilaiItem(
    val id: Long,
    val mapel: String,
    val judul: String,
    val jenis: String,
    val nilai: Double?,
    val status: String,
    val tanggal: String,
    val guru: String,
    val kodeTp: String,
)

data class NilaiFeed(
    val totalAsesmen: Int,
    val rataRata: Double,
    val remedialCount: Int,
    val items: List<NilaiItem>,
)

data class SiswaBimbinganFeed(
    val guruWaliNama: String?,
    val guruWaliNip: String?,
    val guruWaliHp: String?,
    val totalPoinTataTertib: Int,
    val notes: List<CatatanNote>,
)

data class MonitoringAbsensiItem(
    val id: Long,
    val nama: String,
    val tipe: String,
    val jenis: String,
    val status: String,
    val jam: String,
    val statusKonfirmasi: String,
)

data class MonitoringAbsensiFeed(
    val tanggal: String,
    val gtkCount: Int,
    val siswaCount: Int,
    val items: List<MonitoringAbsensiItem>,
)

data class DirectoryItem(
    val id: Long,
    val nama: String,
    val kode: String,
    val sub: String,
    val kontak: String,
)

data class DirectoryFeed(
    val total: Int,
    val items: List<DirectoryItem>,
)

data class FaceDirectoryItem(
    val id: Long,
    val targetType: String,
    val nama: String,
    val sub: String,
    val enrolled: Boolean,
    val enrolledAt: String,
)

data class FaceStatusFeed(
    val faceEnabled: Boolean,
    val livenessEnabled: Boolean,
    val selfEnrolled: Boolean,
    val selfEnrolledAt: String,
    val selfEnrolledBy: String,
    val canSelfEnroll: Boolean,
    val canManage: Boolean,
    val isAdmin: Boolean,
    val totalGtk: Int,
    val enrolledGtk: Int,
    val totalSiswa: Int,
    val enrolledSiswa: Int,
    val directory: List<FaceDirectoryItem>,
)

data class AsesmenItem(
    val id: Long,
    val siswa: String,
    val kelas: String,
    val mapel: String,
    val judul: String,
    val jenis: String,
    val nilai: Double?,
    val kkm: Int,
    val tanggal: String,
)

data class AsesmenFeed(
    val totalNilai: Int,
    val rataRata: Double,
    val diBawahKktp: Int,
    val jenisOptions: List<String>,
    val guruMapelOptions: List<GuruMapelOption>,
    val items: List<AsesmenItem>,
)
