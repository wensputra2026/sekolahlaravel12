package com.smanbenlutu.portal.core.network.dto

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

@Serializable
data class ApiEnvelope<T>(
    val success: Boolean = true,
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
data class RoleOptionDto(
    val slug: String = "",
    val label: String = "",
    val name: String = "",
    val desc: String = "",
) {
    fun displayLabel(): String = label.ifBlank { name }.ifBlank { slug }
}

@Serializable
data class ActiveYearDto(
    val id: Long = 0,
    val year: String = "",
    val semester: String = "",
    val status: String = "",
)

@Serializable
data class UserDto(
    val id: Long = 0,
    val name: String = "",
    val email: String = "",
    val role: String = "",
    @SerialName("active_role") val activeRole: String = "",
    @SerialName("role_label") val roleLabel: String = "",
    @SerialName("identity_label") val identityLabel: String = "Akun",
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
data class LoginResponseDto(
    @SerialName("token_type") val tokenType: String = "Bearer",
    @SerialName("access_token") val accessToken: String = "",
    val user: UserDto = UserDto(),
    @SerialName("available_roles") val availableRoles: List<RoleOptionDto> = emptyList(),
    @SerialName("active_year") val activeYear: ActiveYearDto? = null,
)

@Serializable
data class MeResponseDto(
    val user: UserDto = UserDto(),
    @SerialName("available_roles") val availableRoles: List<RoleOptionDto> = emptyList(),
    @SerialName("active_role") val activeRole: String = "",
    @SerialName("active_year") val activeYear: ActiveYearDto? = null,
)

@Serializable
data class SwitchRoleRequest(val role: String)

@Serializable
data class SwitchRoleResponseDto(
    @SerialName("active_role") val activeRole: String = "",
    @SerialName("available_roles") val availableRoles: List<RoleOptionDto> = emptyList(),
    val user: UserDto? = null,
)

@Serializable
data class WebTokenRequest(val redirect: String = "/app")

@Serializable
data class WebTokenResponseDto(
    @SerialName("sso_url") val ssoUrl: String = "",
    @SerialName("target_url") val targetUrl: String = "",
    @SerialName("expires_in") val expiresIn: Int = 120,
)

@Serializable
data class MenuItemDto(
    val label: String = "",
    val href: String = "",
    val path: String = "",
    val icon: String = "grid",
    val tone: String = "navy",
)

@Serializable
data class MenuSectionDto(
    val heading: String = "",
    val items: List<MenuItemDto> = emptyList(),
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
    val status: String = "",
    val time: String? = null,
    @SerialName("checkout_time") val checkoutTime: String? = null,
    @SerialName("is_weekend") val isWeekend: Boolean = false,
)

@Serializable
data class SiswaSeniorFlagsDto(
    @SerialName("is_kelas_xii") val isKelasXii: Boolean = false,
    val kelulusan: Boolean = false,
    val skl: Boolean = false,
    @SerialName("e_ijazah") val eIjazah: Boolean = false,
)

@Serializable
data class ScheduleItemDto(
    val id: Long = 0,
    @SerialName("jam_mulai") val jamMulai: String = "",
    @SerialName("jam_selesai") val jamSelesai: String = "",
    val mapel: String = "",
    val kelas: String? = null,
    val guru: String? = null,
)

@Serializable
data class VideoGuideItemDto(
    val key: String = "",
    val badge: String = "",
    val title: String = "",
    val desc: String = "",
    @SerialName("yt_id") val ytId: String = "",
    @SerialName("watch_url") val watchUrl: String = "",
    @SerialName("thumb_url") val thumbUrl: String = "",
    @SerialName("embed_url") val embedUrl: String = "",
)

@Serializable
data class DashboardDataDto(
    @SerialName("active_role") val activeRole: String = "",
    @SerialName("role_label") val roleLabel: String = "",
    val user: UserDto? = null,
    @SerialName("available_roles") val availableRoles: List<RoleOptionDto> = emptyList(),
    @SerialName("active_year") val activeYear: ActiveYearDto? = null,
    @SerialName("unread_notifications") val unreadNotifications: Int = 0,
    @SerialName("chat_enabled") val chatEnabled: Boolean = true,
    @SerialName("unread_chat_count") val unreadChatCount: Int = 0,
    @SerialName("today_attendance") val todayAttendance: TodayAttendanceDto? = null,
    val metrics: Map<String, Int> = emptyMap(),
    @SerialName("role_kpis") val roleKpis: List<RoleKpiDto> = emptyList(),
    @SerialName("today_schedules") val todaySchedules: List<ScheduleItemDto> = emptyList(),
    @SerialName("quick_menus") val quickMenus: List<MenuItemDto> = emptyList(),
    @SerialName("menu_sections") val menuSections: List<MenuSectionDto> = emptyList(),
    @SerialName("siswa_senior_flags") val siswaSeniorFlags: SiswaSeniorFlagsDto? = null,
    @SerialName("video_guides_enabled") val videoGuidesEnabled: Boolean = false,
    @SerialName("video_guide_page_url") val videoGuidePageUrl: String? = null,
    @SerialName("video_guides") val videoGuides: List<VideoGuideItemDto> = emptyList(),
)

@Serializable
data class ScheduleDayDto(
    val hari: String = "",
    val items: List<ScheduleItemDto> = emptyList(),
)

@Serializable
data class JadwalResponseDto(
    val days: List<ScheduleDayDto> = emptyList(),
    @SerialName("total_slots") val totalSlots: Int = 0,
)

@Serializable
data class NotificationItemDto(
    val id: Long = 0,
    @SerialName("notif_key") val notifKey: String = "",
    val title: String = "",
    val body: String = "",
    val url: String? = null,
    @SerialName("is_read") val isRead: Boolean = false,
)

@Serializable
data class NotificationsResponseDto(
    @SerialName("unread_count") val unreadCount: Int = 0,
    val items: List<NotificationItemDto> = emptyList(),
)

@Serializable
data class MarkNotificationReadRequest(
    val id: String? = null,
    @SerialName("mark_all") val markAll: Boolean = false,
)

@Serializable
data class InfoPostDto(
    val id: Long = 0,
    val title: String = "",
    val type: String = "",
    val excerpt: String = "",
    @SerialName("date_label") val dateLabel: String = "",
    val location: String = "",
    @SerialName("image_url") val imageUrl: String? = null,
    val url: String = "",
)

@Serializable
data class InformasiResponseDto(
    val berita: List<InfoPostDto> = emptyList(),
    val pengumuman: List<InfoPostDto> = emptyList(),
    val agendas: List<InfoPostDto> = emptyList(),
)

@Serializable
data class SchoolServiceDto(
    val key: String = "",
    val label: String = "",
    val url: String = "",
)

@Serializable
data class AppVersionDto(
    @SerialName("app_name") val appName: String = "",
    @SerialName("version_code") val versionCode: Int = 1,
    @SerialName("version_name") val versionName: String = "1.0.0",
    @SerialName("has_apk") val hasApk: Boolean = false,
    @SerialName("apk_url") val apkUrl: String? = null,
    @SerialName("file_size_human") val fileSizeHuman: String? = null,
    val sha256: String? = null,
    @SerialName("force_update") val forceUpdate: Boolean = false,
    val changelog: String? = null,
)

@Serializable
data class GuruWaliTugasDto(
    @SerialName("tugas_ke") val tugasKe: Int = 0,
    val kode: String = "",
    val judul: String = "",
    val ringkas: String = "",
    @SerialName("jumlah_catatan") val jumlahCatatan: Int = 0,
)

@Serializable
data class GuruWaliPolicyDto(
    @SerialName("mode_penugasan") val modePenugasan: String = "tahunan",
    @SerialName("default_jtm") val defaultJtm: Int = 2,
    @SerialName("min_pertemuan_per_semester") val minPertemuan: Int = 2,
)

@Serializable
data class GuruWaliSkDto(
    @SerialName("nomor_sk") val nomorSk: String? = null,
    @SerialName("tanggal_sk") val tanggalSk: String? = null,
    @SerialName("tahun_pelajaran") val tahunPelajaran: String? = null,
)

@Serializable
data class GuruWaliSummaryDto(
    val policy: GuruWaliPolicyDto? = null,
    val sk: GuruWaliSkDto? = null,
    @SerialName("total_students") val totalStudents: Int = 0,
    @SerialName("early_warning_students") val earlyWarningStudents: Int = 0,
    @SerialName("total_notes") val totalNotes: Int = 0,
    @SerialName("tugas_utama") val tugasUtama: List<GuruWaliTugasDto> = emptyList(),
)

@Serializable
data class MenteeStudentDto(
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
    @SerialName("status_tindak_lanjut") val statusTindakLanjut: String? = "selesai",
    @SerialName("nama_guru_wali") val namaGuruWali: String? = null,
    @SerialName("nama_program_prioritas") val namaProgramPrioritas: String? = null,
)

@Serializable
data class StudentCatatanResponseDto(
    @SerialName("can_write") val canWrite: Boolean = false,
    val notes: List<CatatanNoteDto> = emptyList(),
)

@Serializable
data class StoreCatatanRequest(
    @SerialName("siswa_id") val siswaId: Long,
    val tanggal: String,
    val topik: String,
    @SerialName("tugas_ke") val tugasKe: Int = 1,
    val metode: String = "tatap_muka",
    val permasalahan: String? = null,
    @SerialName("solusi_tindakan") val solusiTindakan: String? = null,
    @SerialName("status_tindak_lanjut") val statusTindakLanjut: String = "selesai",
    @SerialName("visibilitas_siswa") val visibilitasSiswa: Boolean = true,
)

@Serializable
data class SchoolLocationDto(
    val latitude: Double = -9.8565,
    val longitude: Double = 124.2830,
    @SerialName("radius_meters") val radiusMeters: Double = 100.0,
    @SerialName("allow_outside") val allowOutside: Boolean = false,
)

@Serializable
data class FaceConfigDto(
    val enabled: Boolean = true,
    val liveness: Boolean = true,
    val threshold: Double = 0.55,
    val enrolled: Boolean = false,
)

@Serializable
data class AttendanceLogDto(
    val id: Long = 0,
    val tanggal: String = "",
    val jenis: String = "",
    val status: String = "",
    val jam: String = "",
    val jarak: Double? = 0.0,
    @SerialName("status_konfirmasi") val statusKonfirmasi: String? = "Disetujui",
    val keterangan: String? = null,
)

@Serializable
data class AttendanceMonthStatsDto(
    val hadir: Int = 0,
    val terlambat: Int = 0,
    val izin: Int = 0,
    val sakit: Int = 0,
    @SerialName("dinas_luar") val dinasLuar: Int = 0,
    val total: Int = 0,
)

@Serializable
data class AttendanceStatusResponseDto(
    @SerialName("server_date") val serverDate: String = "",
    @SerialName("server_time") val serverTime: String = "",
    @SerialName("is_weekend") val isWeekend: Boolean = false,
    @SerialName("school_location") val schoolLocation: SchoolLocationDto = SchoolLocationDto(),
    @SerialName("face_config") val faceConfig: FaceConfigDto = FaceConfigDto(),
    @SerialName("today_logs") val todayLogs: List<AttendanceLogDto> = emptyList(),
    @SerialName("recent_logs") val recentLogs: List<AttendanceLogDto> = emptyList(),
    @SerialName("month_stats") val monthStats: AttendanceMonthStatsDto = AttendanceMonthStatsDto(),
)

@Serializable
data class AttendanceRekapResponseDto(
    val bulan: String = "",
    val stats: AttendanceMonthStatsDto = AttendanceMonthStatsDto(),
    val logs: List<AttendanceLogDto> = emptyList(),
)

@Serializable
data class AbsensiSubmitRequest(
    val jenis: String = "Masuk",
    val latitude: Double = 0.0,
    val longitude: Double = 0.0,
    @SerialName("liveness_verified") val livenessVerified: Int = 0,
    @SerialName("native_face_verified") val nativeFaceVerified: Int = 0,
    @SerialName("is_mock_location") val isMockLocation: Int = 0,
    @SerialName("client_request_id") val clientRequestId: String? = null,
    @SerialName("foto_base64") val fotoBase64: String? = null,
    @SerialName("manual_status") val manualStatus: String? = null,
    val keterangan: String? = null,
)

@Serializable
data class AbsensiSubmitResponseDto(
    val id: Long = 0,
    val tanggal: String = "",
    val jenis: String = "",
    val status: String = "",
    val jam: String = "",
    val jarak: Double? = null,
    @SerialName("status_konfirmasi") val statusKonfirmasi: String = "",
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
data class PerpusLookupResponseDto(
    val code: String = "",
    val buku: PerpusBookDto? = null,
    val anggota: PerpusMemberDto? = null,
)

@Serializable
data class PerpusTransaksiRequest(
    val mode: String,
    @SerialName("kode_anggota") val kodeAnggota: String,
    @SerialName("kode_buku") val kodeBuku: String,
)

// Native Chat v2 DTOs
@Serializable
data class ChatConversationDto(
    val id: Long = 0,
    val type: String = "direct",
    @SerialName("is_group") val isGroup: Boolean = false,
    val name: String = "",
    val subtitle: String = "",
    val avatar: String? = null,
    @SerialName("is_online") val isOnline: Boolean = false,
    @SerialName("last_message") val lastMessage: String = "",
    @SerialName("last_time") val lastTime: String = "",
    @SerialName("unread_count") val unreadCount: Int = 0,
    @SerialName("member_count") val memberCount: Int = 2,
)

@Serializable
data class ChatConversationsResponseDto(
    val conversations: List<ChatConversationDto> = emptyList(),
)

@Serializable
data class ChatContactDto(
    val id: Long = 0,
    val name: String = "",
    val subtitle: String = "",
    val avatar: String? = null,
    @SerialName("is_online") val isOnline: Boolean = false,
)

@Serializable
data class ChatContactsResponseDto(
    val contacts: List<ChatContactDto> = emptyList(),
)

@Serializable
data class ChatMessageDto(
    val id: Long = 0,
    @SerialName("sender_id") val senderId: Long = 0,
    @SerialName("sender_name") val senderName: String = "",
    @SerialName("sender_avatar") val senderAvatar: String? = null,
    @SerialName("is_mine") val isMine: Boolean = false,
    val body: String = "",
    @SerialName("attachment_url") val attachmentUrl: String? = null,
    @SerialName("attachment_name") val attachmentName: String? = null,
    @SerialName("is_image") val isImage: Boolean = false,
    val time: String = "",
    @SerialName("date_label") val dateLabel: String = "",
)

@Serializable
data class ChatMessagesResponseDto(
    @SerialName("conversation_id") val conversationId: Long = 0,
    val messages: List<ChatMessageDto> = emptyList(),
)

@Serializable
data class ChatStartDirectRequest(
    @SerialName("user_id") val userId: Long,
)

@Serializable
data class ChatSendRequest(
    val body: String,
)

@Serializable
data class ChatSendResponseDto(
    val message: ChatMessageDto? = null,
)

// Native Daily Modules v2 DTOs (Activity, Article Reader, Jurnal, Materi, Remedial, Perangkat, Nilai, Bimbingan, Monitoring, Directory)
@Serializable
data class ActivityLogItemDto(
    val id: Long = 0,
    val action: String = "",
    @SerialName("actor_name") val actorName: String = "",
    val description: String = "",
    @SerialName("ip_address") val ipAddress: String = "",
    @SerialName("created_at") val createdAt: String = "",
)

@Serializable
data class ActivityLogResponseDto(
    val total: Int = 0,
    val today: Int = 0,
    @SerialName("is_admin_scope") val isAdminScope: Boolean = false,
    val items: List<ActivityLogItemDto> = emptyList(),
)

@Serializable
data class InformasiDetailDto(
    val id: Long = 0,
    val title: String = "",
    val type: String = "berita",
    @SerialName("date_label") val dateLabel: String = "",
    @SerialName("image_url") val imageUrl: String? = null,
    @SerialName("content_text") val contentText: String = "",
    val url: String = "",
)

@Serializable
data class JurnalItemDto(
    val id: Long = 0,
    val tanggal: String = "",
    @SerialName("jam_mulai") val jamMulai: String = "",
    @SerialName("jam_selesai") val jamSelesai: String = "",
    @SerialName("tempat_kegiatan") val tempatKegiatan: String = "",
    val materi: String = "",
    val metode: String = "",
    val catatan: String = "",
    val mapel: String = "",
    val kelas: String = "",
    val guru: String = "",
    @SerialName("tp_kode") val tpKode: String = "",
    @SerialName("kehadiran_summary") val kehadiranSummary: String = "",
)

@Serializable
data class SimpleOptionDto(
    val id: Long = 0,
    val label: String = "",
)

@Serializable
data class StringOptionDto(
    val value: String = "",
    val label: String = "",
)

@Serializable
data class RosterStudentDto(
    val id: Long = 0,
    val nama: String = "",
)

@Serializable
data class GuruMapelOptionDto(
    val id: Long = 0,
    val label: String = "",
    val tps: List<SimpleOptionDto> = emptyList(),
    val students: List<RosterStudentDto> = emptyList(),
)

@Serializable
data class JurnalIndexResponseDto(
    val items: List<JurnalItemDto> = emptyList(),
    @SerialName("guru_mapel_options") val guruMapelOptions: List<GuruMapelOptionDto> = emptyList(),
)

@Serializable
data class StoreJurnalRequest(
    val mode: String = "kbm",
    @SerialName("guru_mapel_id") val guruMapelId: Long? = null,
    @SerialName("tujuan_pembelajaran_id") val tujuanPembelajaranId: Long? = null,
    val tanggal: String,
    @SerialName("jam_mulai") val jamMulai: String? = null,
    @SerialName("jam_selesai") val jamSelesai: String? = null,
    @SerialName("tempat_kegiatan") val tempatKegiatan: String,
    val materi: String,
    val metode: String? = null,
    val catatan: String? = null,
    val kehadiran: Map<String, String> = emptyMap(),
)

@Serializable
data class MateriItemDto(
    val id: Long = 0,
    val judul: String = "",
    val mapel: String = "",
    val guru: String = "",
    val kelas: String = "",
    @SerialName("deskripsi_text") val deskripsiText: String = "",
    @SerialName("file_url") val fileUrl: String? = null,
    @SerialName("link_url") val linkUrl: String? = null,
    @SerialName("date_label") val dateLabel: String = "",
)

@Serializable
data class MateriResponseDto(
    @SerialName("can_create") val canCreate: Boolean = false,
    @SerialName("default_semester") val defaultSemester: String = "Ganjil",
    @SerialName("mapel_options") val mapelOptions: List<SimpleOptionDto> = emptyList(),
    @SerialName("kelas_options") val kelasOptions: List<StringOptionDto> = emptyList(),
    val items: List<MateriItemDto> = emptyList(),
)

@Serializable
data class StoreMateriRequest(
    val judul: String,
    @SerialName("mata_pelajaran_id") val mataPelajaranId: Long,
    @SerialName("kelas_target") val kelasTarget: String = "",
    val semester: String = "Ganjil",
    @SerialName("link_url") val linkUrl: String? = null,
    val deskripsi: String,
)

@Serializable
data class RemedialItemDto(
    val id: Long = 0,
    val siswa: String = "",
    val kelas: String = "",
    val mapel: String = "",
    val jenis: String = "Remedial",
    @SerialName("bentuk_kegiatan") val bentukKegiatan: String = "",
    @SerialName("nilai_awal") val nilaiAwal: Double? = null,
    @SerialName("nilai_hasil") val nilaiHasil: Double? = null,
    val tanggal: String = "",
)

@Serializable
data class RemedialResponseDto(
    val items: List<RemedialItemDto> = emptyList(),
    @SerialName("penilaian_options") val penilaianOptions: List<SimpleOptionDto> = emptyList(),
)

@Serializable
data class StoreRemedialRequest(
    @SerialName("penilaian_siswa_id") val penilaianSiswaId: Long,
    val jenis: String = "Remedial",
    @SerialName("bentuk_kegiatan") val bentukKegiatan: String,
    @SerialName("nilai_hasil") val nilaiHasil: Double,
    @SerialName("tanggal_pelaksanaan") val tanggalPelaksanaan: String? = null,
)

@Serializable
data class PerangkatItemDto(
    val id: Long = 0,
    @SerialName("jenis_perangkat") val jenisPerangkat: String = "",
    val status: String = "Pending",
    @SerialName("catatan_verifikasi") val catatanVerifikasi: String = "",
    @SerialName("link_url") val linkUrl: String? = null,
    val tanggal: String = "",
)

@Serializable
data class PendukungItemDto(
    val id: Long = 0,
    val jenis: String = "",
    val nama: String = "",
    @SerialName("link_url") val linkUrl: String? = null,
    val tanggal: String = "",
)

@Serializable
data class PerangkatResponseDto(
    val perangkat: List<PerangkatItemDto> = emptyList(),
    val pendukung: List<PendukungItemDto> = emptyList(),
    @SerialName("standard_types") val standardTypes: List<String> = emptyList(),
)

@Serializable
data class StorePerangkatRequest(
    @SerialName("jenis_perangkat") val jenisPerangkat: String,
    @SerialName("link_drive") val linkDrive: String,
)

@Serializable
data class NilaiItemDto(
    val id: Long = 0,
    val mapel: String = "",
    val judul: String = "",
    val jenis: String = "",
    val nilai: Double? = null,
    val status: String = "",
    val tanggal: String = "",
    val guru: String = "",
    @SerialName("kode_tp") val kodeTp: String = "",
)

@Serializable
data class NilaiResponseDto(
    @SerialName("total_asesmen") val totalAsesmen: Int = 0,
    @SerialName("rata_rata") val rataRata: Double = 0.0,
    @SerialName("remedial_count") val remedialCount: Int = 0,
    val items: List<NilaiItemDto> = emptyList(),
)

@Serializable
data class SiswaBimbinganGuruDto(
    val id: Long = 0,
    val nama: String = "",
    val nip: String? = null,
    val nuptk: String? = null,
    val hp: String? = null,
)

@Serializable
data class SiswaBimbinganResponseDto(
    @SerialName("guru_wali") val guruWali: SiswaBimbinganGuruDto? = null,
    val notes: List<CatatanNoteDto> = emptyList(),
    @SerialName("total_poin_tata_tertib") val totalPoinTataTertib: Int = 0,
)

@Serializable
data class ChangePasswordRequest(
    @SerialName("current_password") val currentPassword: String,
    @SerialName("new_password") val newPassword: String,
    @SerialName("new_password_confirmation") val newPasswordConfirmation: String,
)

@Serializable
data class MonitoringAbsensiItemDto(
    val id: Long = 0,
    val nama: String = "",
    val tipe: String = "",
    val jenis: String = "",
    val status: String = "",
    val jam: String = "",
    @SerialName("status_konfirmasi") val statusKonfirmasi: String = "",
)

@Serializable
data class MonitoringAbsensiResponseDto(
    val tanggal: String = "",
    @SerialName("gtk_count") val gtkCount: Int = 0,
    @SerialName("siswa_count") val siswaCount: Int = 0,
    val items: List<MonitoringAbsensiItemDto> = emptyList(),
)

@Serializable
data class DirectoryItemDto(
    val id: Long = 0,
    val nama: String = "",
    val kode: String = "",
    val sub: String = "",
    val kontak: String = "",
)

@Serializable
data class DirectoryResponseDto(
    val total: Int = 0,
    val items: List<DirectoryItemDto> = emptyList(),
)

// Native Face Enrollment v2
@Serializable
data class FaceStatsDto(
    @SerialName("total_gtk") val totalGtk: Int = 0,
    @SerialName("enrolled_gtk") val enrolledGtk: Int = 0,
    @SerialName("total_siswa") val totalSiswa: Int = 0,
    @SerialName("enrolled_siswa") val enrolledSiswa: Int = 0,
)

@Serializable
data class FaceDirectoryItemDto(
    val id: Long = 0,
    @SerialName("target_type") val targetType: String = "siswa",
    val nama: String = "",
    val sub: String = "",
    val enrolled: Boolean = false,
    @SerialName("enrolled_at") val enrolledAt: String = "",
)

@Serializable
data class FaceStatusResponseDto(
    @SerialName("face_enabled") val faceEnabled: Boolean = true,
    @SerialName("liveness_enabled") val livenessEnabled: Boolean = true,
    @SerialName("self_enrolled") val selfEnrolled: Boolean = false,
    @SerialName("self_enrolled_at") val selfEnrolledAt: String = "",
    @SerialName("self_enrolled_by") val selfEnrolledBy: String = "",
    @SerialName("can_self_enroll") val canSelfEnroll: Boolean = false,
    @SerialName("can_manage") val canManage: Boolean = false,
    @SerialName("is_admin") val isAdmin: Boolean = false,
    val stats: FaceStatsDto = FaceStatsDto(),
    val directory: List<FaceDirectoryItemDto> = emptyList(),
)

@Serializable
data class FaceEnrollRequest(
    @SerialName("foto_base64") val fotoBase64: String,
    @SerialName("native_face_verified") val nativeFaceVerified: Int = 1,
    @SerialName("liveness_verified") val livenessVerified: Int = 1,
)

@Serializable
data class FaceEnrollResponseDto(
    val enrolled: Boolean = true,
    @SerialName("enrolled_at") val enrolledAt: String = "",
)

@Serializable
data class FaceResetRequest(
    @SerialName("target_type") val targetType: String,
    @SerialName("target_id") val targetId: Long,
)

// Native GTK Asesmen & Nilai v2
@Serializable
data class AsesmenItemDto(
    val id: Long = 0,
    val siswa: String = "",
    val kelas: String = "",
    val mapel: String = "",
    val judul: String = "",
    val jenis: String = "",
    val nilai: Double? = null,
    val kkm: Int = 75,
    val tanggal: String = "",
)

@Serializable
data class AsesmenResponseDto(
    @SerialName("total_nilai") val totalNilai: Int = 0,
    @SerialName("rata_rata") val rataRata: Double = 0.0,
    @SerialName("di_bawah_kktp") val diBawahKktp: Int = 0,
    @SerialName("jenis_options") val jenisOptions: List<String> = emptyList(),
    @SerialName("guru_mapel_options") val guruMapelOptions: List<GuruMapelOptionDto> = emptyList(),
    val items: List<AsesmenItemDto> = emptyList(),
)

@Serializable
data class AsesmenScoreEntryDto(
    @SerialName("siswa_id") val siswaId: Long,
    val nilai: Double,
)

@Serializable
data class StoreAsesmenRequest(
    @SerialName("guru_mapel_id") val guruMapelId: Long,
    @SerialName("tujuan_pembelajaran_id") val tujuanPembelajaranId: Long? = null,
    @SerialName("judul_asesmen") val judulAsesmen: String,
    @SerialName("jenis_nilai") val jenisNilai: String,
    @SerialName("tanggal_asesmen") val tanggalAsesmen: String? = null,
    val scores: List<AsesmenScoreEntryDto>,
)
