package com.smanbenlutu.portal.core.network

import com.smanbenlutu.portal.core.network.dto.*
import okhttp3.MultipartBody
import okhttp3.RequestBody
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.Multipart
import retrofit2.http.POST
import retrofit2.http.Part
import retrofit2.http.Path
import retrofit2.http.Query

interface SmanBenApiService {
    @POST("auth/login")
    suspend fun login(@Body request: LoginRequest): ApiEnvelope<LoginResponseDto>

    @GET("auth/me")
    suspend fun me(): ApiEnvelope<MeResponseDto>

    @POST("auth/switch-role")
    suspend fun switchRole(@Body request: SwitchRoleRequest): ApiEnvelope<SwitchRoleResponseDto>

    @POST("auth/web-token")
    suspend fun createWebToken(@Body request: WebTokenRequest): ApiEnvelope<WebTokenResponseDto>

    @POST("auth/logout")
    suspend fun logout(): ApiEnvelope<Unit?>

    @GET("dashboard")
    suspend fun dashboard(): ApiEnvelope<DashboardDataDto>

    @GET("jadwal")
    suspend fun jadwal(): ApiEnvelope<JadwalResponseDto>

    @GET("informasi")
    suspend fun informasi(): ApiEnvelope<InformasiResponseDto>

    @GET("school-services")
    suspend fun schoolServices(): ApiEnvelope<List<SchoolServiceDto>>

    @GET("notifications")
    suspend fun notifications(): ApiEnvelope<NotificationsResponseDto>

    @POST("notifications/read")
    suspend fun markNotificationRead(@Body payload: MarkNotificationReadRequest): ApiEnvelope<Unit?>

    @GET("https://smanben.sch.id/api/mobile/version")
    suspend fun appVersion(): AppVersionDto

    @GET("guru-wali/summary")
    suspend fun guruWaliSummary(): ApiEnvelope<GuruWaliSummaryDto>

    @GET("guru-wali/students")
    suspend fun guruWaliStudents(): ApiEnvelope<List<MenteeStudentDto>>

    @GET("guru-wali/students/{siswaId}/catatan")
    suspend fun guruWaliStudentCatatan(@Path("siswaId") siswaId: Long): ApiEnvelope<StudentCatatanResponseDto>

    @POST("guru-wali/catatan")
    suspend fun storeGuruWaliCatatan(@Body request: StoreCatatanRequest): ApiEnvelope<Map<String, Long>>

    @GET("absensi/status")
    suspend fun absensiStatus(): ApiEnvelope<AttendanceStatusResponseDto>

    @GET("absensi/rekap")
    suspend fun absensiRekap(@Query("bulan") bulan: String): ApiEnvelope<AttendanceRekapResponseDto>

    @GET("absensi/face-status")
    suspend fun faceStatus(
        @Query("tab") tab: String = "",
        @Query("q") query: String = "",
    ): ApiEnvelope<FaceStatusResponseDto>

    @POST("absensi/face-enroll")
    suspend fun faceEnroll(@Body request: FaceEnrollRequest): ApiEnvelope<FaceEnrollResponseDto>

    @POST("absensi/face-reset")
    suspend fun faceReset(@Body request: FaceResetRequest): ApiEnvelope<Unit?>

    @POST("absensi/submit")
    suspend fun absensiSubmit(@Body request: AbsensiSubmitRequest): ApiEnvelope<AbsensiSubmitResponseDto>

    @POST("perpustakaan/lookup")
    suspend fun perpusLookup(@Body payload: Map<String, String>): ApiEnvelope<PerpusLookupResponseDto>

    @POST("perpustakaan/transaksi")
    suspend fun perpusTransaksi(@Body request: PerpusTransaksiRequest): ApiEnvelope<Map<String, Int>>

    // Native Chat v2
    @GET("chat/conversations")
    suspend fun chatConversations(): ApiEnvelope<ChatConversationsResponseDto>

    @GET("chat/contacts")
    suspend fun chatContacts(@Query("q") query: String = ""): ApiEnvelope<ChatContactsResponseDto>

    @POST("chat/direct")
    suspend fun chatStartDirect(@Body request: ChatStartDirectRequest): ApiEnvelope<ChatMessagesResponseDto>

    @GET("chat/{conversationId}/messages")
    suspend fun chatMessages(
        @Path("conversationId") conversationId: Long,
        @Query("after_id") afterId: Long = 0L,
    ): ApiEnvelope<ChatMessagesResponseDto>

    @POST("chat/{conversationId}/send")
    suspend fun chatSend(
        @Path("conversationId") conversationId: Long,
        @Body request: ChatSendRequest,
    ): ApiEnvelope<ChatSendResponseDto>

    @Multipart
    @POST("chat/{conversationId}/send")
    suspend fun chatSendMultipart(
        @Path("conversationId") conversationId: Long,
        @Part("body") body: RequestBody?,
        @Part attachment: MultipartBody.Part?,
    ): ApiEnvelope<ChatSendResponseDto>

    // Native Daily Modules v2
    @GET("activity")
    suspend fun activityLogs(
        @Query("category") category: String = "",
        @Query("scope") scope: String = "",
        @Query("q") query: String = "",
    ): ApiEnvelope<ActivityLogResponseDto>

    @GET("informasi/{id}")
    suspend fun informasiDetail(@Path("id") id: Long): ApiEnvelope<InformasiDetailDto>

    @GET("jurnal")
    suspend fun jurnalList(): ApiEnvelope<JurnalIndexResponseDto>

    @POST("jurnal")
    suspend fun jurnalStore(@Body request: StoreJurnalRequest): ApiEnvelope<Map<String, Long>>

    @GET("materi")
    suspend fun materiList(@Query("q") query: String = ""): ApiEnvelope<MateriResponseDto>

    @POST("materi")
    suspend fun materiStore(@Body request: StoreMateriRequest): ApiEnvelope<Map<String, Int>>

    @GET("remedial")
    suspend fun remedialList(): ApiEnvelope<RemedialResponseDto>

    @POST("remedial")
    suspend fun remedialStore(@Body request: StoreRemedialRequest): ApiEnvelope<Map<String, Long>>

    @GET("perangkat")
    suspend fun perangkatList(): ApiEnvelope<PerangkatResponseDto>

    @POST("perangkat")
    suspend fun perangkatStore(@Body request: StorePerangkatRequest): ApiEnvelope<Map<String, Long>>

    @GET("asesmen")
    suspend fun asesmenList(@Query("guru_mapel_id") guruMapelId: Long? = null): ApiEnvelope<AsesmenResponseDto>

    @POST("asesmen")
    suspend fun asesmenStore(@Body request: StoreAsesmenRequest): ApiEnvelope<Map<String, Int>>

    @GET("nilai")
    suspend fun nilaiList(): ApiEnvelope<NilaiResponseDto>

    @GET("siswa/bimbingan")
    suspend fun siswaBimbingan(): ApiEnvelope<SiswaBimbinganResponseDto>

    @POST("profile/password")
    suspend fun changePassword(@Body request: ChangePasswordRequest): ApiEnvelope<Unit?>

    @GET("monitoring/absensi")
    suspend fun monitoringAbsensi(
        @Query("tanggal") tanggal: String = "",
        @Query("target") target: String = "all",
    ): ApiEnvelope<MonitoringAbsensiResponseDto>

    @GET("directory/{type}")
    suspend fun directory(
        @Path("type") type: String,
        @Query("q") query: String = "",
    ): ApiEnvelope<DirectoryResponseDto>
}
