package com.smanbenlutu.portal.core.network.dto

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

@Serializable
data class ApiEnvelope<T>(
    val success: Boolean = false,
    val message: String = "",
    val data: T? = null,
)

@Serializable
data class LoginRequest(
    val login: String,
    val password: String,
    @SerialName("device_name") val deviceName: String = "SMANBenlutuMobileV2",
    @SerialName("app_version") val appVersion: String = "2.0.0",
)

@Serializable
data class LoginResponseData(
    @SerialName("token_type") val tokenType: String = "Bearer",
    @SerialName("access_token") val accessToken: String = "",
    val user: UserDto = UserDto(),
    @SerialName("available_roles") val availableRoles: List<RoleDto> = emptyList(),
    @SerialName("active_year") val activeYear: SchoolYearDto? = null,
)

@Serializable
data class MeResponseData(
    val user: UserDto = UserDto(),
    @SerialName("available_roles") val availableRoles: List<RoleDto> = emptyList(),
    @SerialName("active_role") val activeRole: String = "gtk",
    @SerialName("active_year") val activeYear: SchoolYearDto? = null,
)

@Serializable
data class SwitchRoleRequest(val role: String)

@Serializable
data class SwitchRoleResponseData(
    @SerialName("active_role") val activeRole: String = "gtk",
    @SerialName("available_roles") val availableRoles: List<RoleDto> = emptyList(),
    val user: UserDto = UserDto(),
)

@Serializable
data class WebTokenRequest(val redirect: String = "/app")

@Serializable
data class WebTokenResponseData(
    @SerialName("sso_url") val ssoUrl: String = "",
    @SerialName("target_url") val targetUrl: String = "",
    @SerialName("expires_in") val expiresIn: Int = 120,
)

@Serializable
data class UserDto(
    val id: Long = 0,
    val name: String = "",
    val email: String = "",
    val role: String = "",
    @SerialName("active_role") val activeRole: String = "",
    @SerialName("role_label") val roleLabel: String = "",
    @SerialName("identity_label") val identityLabel: String = "ID",
    @SerialName("identity_number") val identityNumber: String = "-",
    @SerialName("sub_detail") val subDetail: String = "",
    @SerialName("avatar_url") val avatarUrl: String? = null,
    @SerialName("id_gtk") val idGtk: Long? = null,
    @SerialName("id_siswa") val idSiswa: Long? = null,
    @SerialName("is_guru_wali") val isGuruWali: Boolean = false,
    @SerialName("needs_face_enroll") val needsFaceEnroll: Boolean = false,
    @SerialName("must_change_password") val mustChangePassword: Boolean = false,
)

@Serializable
data class RoleDto(
    val slug: String = "",
    val name: String = "",
    val desc: String = "",
    val icon: String = "",
    val color: String = "",
)

@Serializable
data class SchoolYearDto(
    val id: Long = 0,
    val year: String = "",
    val semester: String = "",
    val status: String = "",
)

@Serializable
data class SchoolServiceDto(
    val key: String = "",
    val label: String = "",
    val url: String = "",
)

@Serializable
data class SchoolInfoDto(
    val name: String = "SMA Negeri Benlutu",
    val motto: String = "Ilmu Untuk Masa Depanku",
    val npsn: String? = null,
    @SerialName("logo_url") val logoUrl: String? = null,
)

@Serializable
data class MenuShortcutDto(
    val label: String = "",
    val href: String = "",
    val path: String = "",
    val icon: String = "grid",
    val tone: String = "navy",
)

@Serializable
data class MenuSectionDto(
    val heading: String = "",
    val items: List<MenuShortcutDto> = emptyList(),
)

@Serializable
data class RoleKpiDto(
    val label: String = "",
    val value: String = "0",
    val sub: String = "",
    val tone: String = "navy",
    val href: String = "",
)

@Serializable
data class TodayAttendanceDto(
    @SerialName("checked_in") val checkedIn: Boolean = false,
    @SerialName("checked_out") val checkedOut: Boolean = false,
    val status: String = "Belum Absen Hari Ini",
    val time: String? = null,
    @SerialName("checkout_time") val checkoutTime: String? = null,
    @SerialName("is_weekend") val isWeekend: Boolean = false,
)

@Serializable
data class SiswaSeniorFlagsDto(
    @SerialName("is_xii") val isXii: Boolean = false,
    val kelulusan: Boolean = false,
    val skl: Boolean = false,
    @SerialName("e_ijazah") val eIjazah: Boolean = false,
)

@Serializable
data class BootstrapData(
    val school: SchoolInfoDto = SchoolInfoDto(),
    val user: UserDto = UserDto(),
    @SerialName("active_role") val activeRole: String = "gtk",
    @SerialName("role_label") val roleLabel: String = "",
    @SerialName("available_roles") val availableRoles: List<RoleDto> = emptyList(),
    @SerialName("active_year") val activeYear: SchoolYearDto? = null,
    @SerialName("unread_notifications") val unreadNotifications: Int = 0,
    @SerialName("chat_enabled") val chatEnabled: Boolean = true,
    @SerialName("quick_menus") val quickMenus: List<MenuShortcutDto> = emptyList(),
    @SerialName("menu_sections") val menuSections: List<MenuSectionDto> = emptyList(),
    val services: List<SchoolServiceDto> = emptyList(),
)

@Serializable
data class DashboardData(
    @SerialName("active_role") val activeRole: String = "gtk",
    @SerialName("role_label") val roleLabel: String = "",
    val user: UserDto = UserDto(),
    @SerialName("available_roles") val availableRoles: List<RoleDto> = emptyList(),
    @SerialName("active_year") val activeYear: SchoolYearDto? = null,
    @SerialName("today_attendance") val todayAttendance: TodayAttendanceDto? = null,
    val metrics: Map<String, Long> = emptyMap(),
    @SerialName("role_kpis") val roleKpis: List<RoleKpiDto> = emptyList(),
    @SerialName("today_schedules") val todaySchedules: List<ScheduleDto> = emptyList(),
    @SerialName("quick_menus") val quickMenus: List<MenuShortcutDto> = emptyList(),
    @SerialName("menu_sections") val menuSections: List<MenuSectionDto> = emptyList(),
    @SerialName("siswa_senior_flags") val siswaSeniorFlags: SiswaSeniorFlagsDto? = null,
)

@Serializable
data class ScheduleDto(
    val id: Long = 0,
    @SerialName("jam_mulai") val jamMulai: String = "",
    @SerialName("jam_selesai") val jamSelesai: String = "",
    val mapel: String = "",
    val kelas: String? = null,
    val guru: String? = null,
)

@Serializable
data class ScheduleDayDto(
    val hari: String = "",
    val items: List<ScheduleDto> = emptyList(),
)

@Serializable
data class JadwalWeeklyData(
    val days: List<ScheduleDayDto> = emptyList(),
    @SerialName("total_slots") val totalSlots: Int = 0,
)

@Serializable
data class InfoPostDto(
    val id: Long = 0,
    val title: String = "",
    val type: String = "",
    val excerpt: String = "",
    @SerialName("date_label") val dateLabel: String = "",
    val location: String = "",
    val url: String = "",
)

@Serializable
data class InformasiData(
    val berita: List<InfoPostDto> = emptyList(),
    val pengumuman: List<InfoPostDto> = emptyList(),
    val agendas: List<InfoPostDto> = emptyList(),
)

@Serializable
data class AbsensiMonthStatsDto(
    val hadir: Int = 0,
    val terlambat: Int = 0,
    val izin: Int = 0,
    val sakit: Int = 0,
    @SerialName("dinas_luar") val dinasLuar: Int = 0,
    val total: Int = 0,
)

@Serializable
data class AbsensiStatusData(
    @SerialName("server_date") val serverDate: String = "",
    @SerialName("server_time") val serverTime: String = "",
    @SerialName("is_weekend") val isWeekend: Boolean = false,
    @SerialName("school_location") val schoolLocation: SchoolLocationDto = SchoolLocationDto(),
    @SerialName("face_config") val faceConfig: FaceConfigDto = FaceConfigDto(),
    @SerialName("today_logs") val todayLogs: List<AbsensiLogDto> = emptyList(),
    @SerialName("recent_logs") val recentLogs: List<AbsensiLogDto> = emptyList(),
    @SerialName("month_stats") val monthStats: AbsensiMonthStatsDto = AbsensiMonthStatsDto(),
)

@Serializable
data class AbsensiRekapData(
    val bulan: String = "",
    val stats: AbsensiMonthStatsDto = AbsensiMonthStatsDto(),
    val logs: List<AbsensiLogDto> = emptyList(),
)

@Serializable
data class AbsensiSubmitRequest(
    val jenis: String = "Masuk",
    val latitude: Double = 0.0,
    val longitude: Double = 0.0,
    @SerialName("liveness_verified") val livenessVerified: Int = 0,
    @SerialName("native_face_verified") val nativeFaceVerified: Int = 0,
    @SerialName("foto_base64") val fotoBase64: String? = null,
    @SerialName("manual_status") val manualStatus: String? = null,
    val keterangan: String? = null,
)

@Serializable
data class AbsensiSubmitResponseData(
    val id: Long = 0,
    val tanggal: String = "",
    val jenis: String = "",
    val status: String = "",
    val jam: String = "",
    val jarak: Double = 0.0,
    @SerialName("status_konfirmasi") val statusKonfirmasi: String = "",
)

@Serializable
data class SchoolLocationDto(
    val latitude: Double = 0.0,
    val longitude: Double = 0.0,
    @SerialName("radius_meters") val radiusMeters: Double = 100.0,
)

@Serializable
data class FaceConfigDto(
    val enabled: Boolean = true,
    val liveness: Boolean = true,
    val threshold: Double = 0.50,
    val enrolled: Boolean = false,
)

@Serializable
data class AbsensiLogDto(
    val id: Long = 0,
    val tanggal: String = "",
    val jenis: String = "",
    val status: String = "",
    val jam: String = "",
    val jarak: Double = 0.0,
    @SerialName("status_konfirmasi") val statusKonfirmasi: String? = null,
    val keterangan: String? = null,
)

@Serializable
data class PerpusBookDto(
    val id: Long = 0,
    @SerialName("kode_buku") val kodeBuku: String = "",
    val isbn: String? = null,
    val judul: String = "",
    val pengarang: String? = null,
    val stok: Int = 0,
)

@Serializable
data class PerpusMemberDto(
    val id: Long = 0,
    @SerialName("nomor_anggota") val nomorAnggota: String = "",
    val nama: String = "",
    val jenis: String? = null,
)

@Serializable
data class PerpusLookupData(
    val code: String = "",
    val buku: PerpusBookDto? = null,
    val anggota: PerpusMemberDto? = null,
)

@Serializable
data class PerpusTransaksiRequest(
    val mode: String = "pinjam",
    @SerialName("kode_anggota") val kodeAnggota: String,
    @SerialName("kode_buku") val kodeBuku: String,
)

@Serializable
data class GuruWaliSummaryData(
    @SerialName("active_year") val activeYear: SchoolYearDto? = null,
    val policy: GuruWaliPolicyDto = GuruWaliPolicyDto(),
    val sk: GuruWaliSkDto? = null,
    @SerialName("total_students") val totalStudents: Int = 0,
    @SerialName("early_warning_students") val earlyWarningStudents: Int = 0,
    @SerialName("total_notes") val totalNotes: Int = 0,
    @SerialName("tugas_utama") val tugasUtama: List<TugasUtamaDto> = emptyList(),
)

@Serializable
data class GuruWaliPolicyDto(
    @SerialName("assignment_mode") val assignmentMode: String = "tahunan",
    @SerialName("default_jtm") val defaultJtm: Int = 2,
    @SerialName("ew_alpha_threshold") val ewAlphaThreshold: Int = 3,
    @SerialName("ew_terlambat_threshold") val ewTerlambatThreshold: Int = 5,
)

@Serializable
data class GuruWaliSkDto(
    val id: Long = 0,
    @SerialName("nomor_sk") val nomorSk: String = "",
    @SerialName("tanggal_sk") val tanggalSk: String = "",
    val judul: String = "",
    @SerialName("ekuivalensi_jtm") val ekuivalensiJtm: Int = 2,
)

@Serializable
data class TugasUtamaDto(
    @SerialName("tugas_ke") val tugasKe: Int = 1,
    val kode: String = "",
    val judul: String = "",
    val ringkas: String = "",
    @SerialName("jumlah_catatan") val jumlahCatatan: Int = 0,
)

@Serializable
data class MenteeDto(
    val id: Long = 0,
    @SerialName("student_key") val studentKey: String = "",
    val nama: String = "",
    val nisn: String? = null,
    val nipd: String? = null,
    val jk: String? = null,
    val kelas: String = "-",
    val hp: String? = null,
    @SerialName("no_wa_ortu") val noWaOrtu: String? = null,
    @SerialName("catatan_count") val catatanCount: Int = 0,
    @SerialName("open_tindak_lanjut") val openTindakLanjut: Int = 0,
    @SerialName("alpha_count") val alphaCount: Int = 0,
    @SerialName("terlambat_count") val terlambatCount: Int = 0,
    @SerialName("poin_pelanggaran") val poinPelanggaran: Int = 0,
    @SerialName("needs_attention") val needsAttention: Boolean = false,
    @SerialName("early_warning_flags") val earlyWarningFlags: List<String> = emptyList(),
)

@Serializable
data class CatatanNoteDto(
    val id: Long = 0,
    val tanggal: String = "",
    @SerialName("tugas_ke") val tugasKe: Int = 1,
    val topik: String = "",
    val permasalahan: String? = null,
    @SerialName("solusi_tindakan") val solusiTindakan: String? = null,
    @SerialName("status_tindak_lanjut") val statusTindakLanjut: String? = null,
    @SerialName("nama_guru_wali") val namaGuruWali: String? = null,
    @SerialName("nama_program_prioritas") val namaProgramPrioritas: String? = null,
)

@Serializable
data class StudentCatatanDetailData(
    @SerialName("can_write") val canWrite: Boolean = false,
    val notes: List<CatatanNoteDto> = emptyList(),
)

@Serializable
data class StoreCatatanRequest(
    @SerialName("siswa_id") val siswaId: Long,
    val tanggal: String,
    val topik: String,
    @SerialName("tugas_ke") val tugasKe: Int = 1,
    val permasalahan: String? = null,
    @SerialName("solusi_tindakan") val solusiTindakan: String? = null,
    @SerialName("visibilitas_siswa") val visibilitasSiswa: Boolean = true,
)

@Serializable
data class NotificationItemDto(
    val id: Long = 0,
    @SerialName("notif_key") val notifKey: String? = null,
    val title: String = "",
    val body: String = "",
    val url: String? = null,
    @SerialName("is_read") val isRead: Boolean = false,
)

@Serializable
data class NotificationsData(
    @SerialName("unread_count") val unreadCount: Int = 0,
    val items: List<NotificationItemDto> = emptyList(),
)

@Serializable
data class AppVersionDto(
    @SerialName("version_code") val versionCode: Int = 1,
    @SerialName("version_name") val versionName: String = "2.0.0",
    @SerialName("has_apk") val hasApk: Boolean = false,
    @SerialName("apk_url") val apkUrl: String? = null,
    @SerialName("file_size_human") val fileSizeHuman: String = "",
    val sha256: String = "",
    @SerialName("force_update") val forceUpdate: Boolean = false,
    val changelog: String = "",
)
