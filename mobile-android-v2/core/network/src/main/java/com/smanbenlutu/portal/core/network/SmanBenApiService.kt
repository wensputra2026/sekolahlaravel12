package com.smanbenlutu.portal.core.network

import com.smanbenlutu.portal.core.network.dto.AbsensiRekapData
import com.smanbenlutu.portal.core.network.dto.AbsensiStatusData
import com.smanbenlutu.portal.core.network.dto.AbsensiSubmitRequest
import com.smanbenlutu.portal.core.network.dto.AbsensiSubmitResponseData
import com.smanbenlutu.portal.core.network.dto.ApiEnvelope
import com.smanbenlutu.portal.core.network.dto.AppVersionDto
import com.smanbenlutu.portal.core.network.dto.BootstrapData
import com.smanbenlutu.portal.core.network.dto.DashboardData
import com.smanbenlutu.portal.core.network.dto.GuruWaliSummaryData
import com.smanbenlutu.portal.core.network.dto.InformasiData
import com.smanbenlutu.portal.core.network.dto.JadwalWeeklyData
import com.smanbenlutu.portal.core.network.dto.LoginRequest
import com.smanbenlutu.portal.core.network.dto.LoginResponseData
import com.smanbenlutu.portal.core.network.dto.MeResponseData
import com.smanbenlutu.portal.core.network.dto.MenteeDto
import com.smanbenlutu.portal.core.network.dto.NotificationsData
import com.smanbenlutu.portal.core.network.dto.PerpusLookupData
import com.smanbenlutu.portal.core.network.dto.PerpusTransaksiRequest
import com.smanbenlutu.portal.core.network.dto.SchoolServiceDto
import com.smanbenlutu.portal.core.network.dto.StoreCatatanRequest
import com.smanbenlutu.portal.core.network.dto.StudentCatatanDetailData
import com.smanbenlutu.portal.core.network.dto.SwitchRoleRequest
import com.smanbenlutu.portal.core.network.dto.SwitchRoleResponseData
import com.smanbenlutu.portal.core.network.dto.WebTokenRequest
import com.smanbenlutu.portal.core.network.dto.WebTokenResponseData
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Path
import retrofit2.http.Query

interface SmanBenApiService {
    @POST("api/v2/auth/login")
    suspend fun login(@Body body: LoginRequest): ApiEnvelope<LoginResponseData>

    @GET("api/v2/auth/me")
    suspend fun me(): ApiEnvelope<MeResponseData>

    @POST("api/v2/auth/switch-role")
    suspend fun switchRole(@Body body: SwitchRoleRequest): ApiEnvelope<SwitchRoleResponseData>

    @POST("api/v2/auth/web-token")
    suspend fun webToken(@Body body: WebTokenRequest): ApiEnvelope<WebTokenResponseData>

    @POST("api/v2/auth/logout")
    suspend fun logout(): ApiEnvelope<Unit?>

    @GET("api/v2/bootstrap")
    suspend fun bootstrap(): ApiEnvelope<BootstrapData>

    @GET("api/v2/dashboard")
    suspend fun dashboard(): ApiEnvelope<DashboardData>

    @GET("api/v2/jadwal")
    suspend fun jadwal(): ApiEnvelope<JadwalWeeklyData>

    @GET("api/v2/informasi")
    suspend fun informasi(): ApiEnvelope<InformasiData>

    @GET("api/v2/notifications")
    suspend fun notifications(): ApiEnvelope<NotificationsData>

    @POST("api/v2/notifications/read")
    suspend fun markNotificationRead(@Body body: Map<String, String>): ApiEnvelope<Unit?>

    @GET("api/v2/school-services")
    suspend fun schoolServices(): ApiEnvelope<List<SchoolServiceDto>>

    @GET("api/v2/absensi/status")
    suspend fun absensiStatus(): ApiEnvelope<AbsensiStatusData>

    @GET("api/v2/absensi/rekap")
    suspend fun absensiRekap(@Query("bulan") bulan: String): ApiEnvelope<AbsensiRekapData>

    @POST("api/v2/absensi/submit")
    suspend fun absensiSubmit(@Body body: AbsensiSubmitRequest): ApiEnvelope<AbsensiSubmitResponseData>

    @POST("api/v2/perpustakaan/lookup")
    suspend fun perpusLookup(@Body body: Map<String, String>): ApiEnvelope<PerpusLookupData>

    @POST("api/v2/perpustakaan/transaksi")
    suspend fun perpusTransaksi(@Body body: PerpusTransaksiRequest): ApiEnvelope<Map<String, Int>?>

    @GET("api/v2/guru-wali/summary")
    suspend fun guruWaliSummary(): ApiEnvelope<GuruWaliSummaryData>

    @GET("api/v2/guru-wali/students")
    suspend fun guruWaliStudents(): ApiEnvelope<List<MenteeDto>>

    @GET("api/v2/guru-wali/students/{siswaId}/catatan")
    suspend fun guruWaliStudentCatatan(@Path("siswaId") siswaId: Long): ApiEnvelope<StudentCatatanDetailData>

    @POST("api/v2/guru-wali/catatan")
    suspend fun storeGuruWaliCatatan(@Body body: StoreCatatanRequest): ApiEnvelope<Map<String, Long>>

    @GET("api/mobile/version")
    suspend fun checkAppVersion(): AppVersionDto
}
