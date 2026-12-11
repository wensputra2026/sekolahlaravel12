package com.smanbenlutu.portal.core.network

import com.smanbenlutu.portal.core.network.dto.*
import kotlinx.serialization.json.Json
import org.junit.Assert.*
import org.junit.Test

class ApiDtosDeserializationTest {

    private val json = Json {
        ignoreUnknownKeys = true
        isLenient = true
        explicitNulls = false
        coerceInputValues = true
    }

    @Test
    fun `login response deserializes Laravel available_roles using name without label`() {
        val laravelPayload = """
            {
              "success": true,
              "message": "Login berhasil.",
              "data": {
                "token_type": "Bearer",
                "access_token": "123|secretToken",
                "user": {
                  "id": 1,
                  "name": "Wens Putra",
                  "email": "ens_putra@yahoo.com",
                  "role": "admin",
                  "active_role": "admin",
                  "role_label": "Administrator"
                },
                "available_roles": [
                  {
                    "slug": "admin",
                    "name": "Administrator",
                    "desc": "Kontrol penuh sistem",
                    "icon": "bi-shield",
                    "color": "bg-slate-500/10"
                  },
                  {
                    "slug": "gtk",
                    "name": "Guru / GTK"
                  }
                ],
                "active_year": {
                  "id": 12,
                  "year": "2026/2027",
                  "semester": "Ganjil",
                  "status": "Aktif"
                }
              }
            }
        """.trimIndent()

        val envelope = json.decodeFromString<ApiEnvelope<LoginResponseDto>>(laravelPayload)
        assertTrue(envelope.success)
        val data = requireNotNull(envelope.data)
        assertEquals(2, data.availableRoles.size)
        assertEquals("Administrator", data.availableRoles[0].displayLabel())
        assertEquals("Guru / GTK", data.availableRoles[1].displayLabel())
        assertEquals("123|secretToken", data.accessToken)
    }

    @Test
    fun `absensi submit response deserializes numeric id and jarak cleanly`() {
        val payload = """
            {
              "success": true,
              "message": "Absensi Masuk (Tepat Waktu) berhasil dicatat ke database.",
              "data": {
                "id": 4521,
                "tanggal": "2026-12-10",
                "jenis": "Masuk",
                "status": "Hadir",
                "jam": "07:12",
                "jarak": 24.75,
                "status_konfirmasi": "Disetujui"
              }
            }
        """.trimIndent()

        val envelope = json.decodeFromString<ApiEnvelope<AbsensiSubmitResponseDto>>(payload)
        assertTrue(envelope.success)
        assertEquals(4521L, envelope.data?.id)
        assertEquals(24.75, envelope.data?.jarak ?: 0.0, 0.001)
    }

    @Test
    fun `native portal modules payloads deserialize cleanly`() {
        val nilaiJson = """
            {"success":true,"message":"OK","data":{"total_asesmen":2,"rata_rata":86.5,"remedial_count":0,"items":[{"id":1,"mapel":"Matematika","judul":"UH 1","jenis":"Sumatif","nilai":86.5,"status":"Sudah Dinilai","tanggal":"2026-12-09","guru":"Pak Budi","kode_tp":"TP.1"}]}}
        """.trimIndent()
        val nilaiEnv = json.decodeFromString<ApiEnvelope<NilaiResponseDto>>(nilaiJson)
        assertEquals(86.5, nilaiEnv.data?.rataRata ?: 0.0, 0.01)
        assertEquals(1, nilaiEnv.data?.items?.size)

        val actJson = """
            {"success":true,"message":"OK","data":{"total":10,"today":2,"is_admin_scope":true,"items":[{"id":5,"action":"login","actor_name":"Wens Putra","description":"Masuk via Mobile 2.0","ip_address":"127.0.0.1","created_at":"2026-12-10 09:00:00"}]}}
        """.trimIndent()
        val actEnv = json.decodeFromString<ApiEnvelope<ActivityLogResponseDto>>(actJson)
        assertEquals(10, actEnv.data?.total)
        assertEquals(true, actEnv.data?.isAdminScope)
        assertEquals("Wens Putra", actEnv.data?.items?.first()?.actorName)
        assertEquals("login", actEnv.data?.items?.first()?.action)
    }

    @Test
    fun `jurnal, materi, remedial, and perangkat payloads deserialize cleanly`() {
        val jurnalJson = """
            {
              "success": true,
              "message": "OK",
              "data": {
                "items": [
                  {
                    "id": 91,
                    "tanggal": "2026-12-10",
                    "jam_mulai": "07:15",
                    "jam_selesai": "08:45",
                    "tempat_kegiatan": "Di Dalam Kelas",
                    "materi": "Bab 1",
                    "metode": "Diskusi",
                    "catatan": "",
                    "mapel": "Pendidikan Agama Katolik",
                    "kelas": "X Merdeka 1",
                    "guru": "Pak Wens",
                    "tp_kode": "TP.10.1",
                    "kehadiran_summary": "H:12 • S:1"
                  }
                ],
                "guru_mapel_options": [
                  {
                    "id": 44,
                    "label": "X Merdeka 1 • Pendidikan Agama Katolik",
                    "tps": [{"id": 3, "label": "TP.10.1 — Memahami..."}],
                    "students": [{"id": 101, "nama": "Maria Goreti"}]
                  }
                ]
              }
            }
        """.trimIndent()
        val jurnalEnv = json.decodeFromString<ApiEnvelope<JurnalIndexResponseDto>>(jurnalJson)
        assertEquals("TP.10.1", jurnalEnv.data?.items?.first()?.tpKode)
        assertEquals(1, jurnalEnv.data?.guruMapelOptions?.first()?.tps?.size)
        assertEquals("Maria Goreti", jurnalEnv.data?.guruMapelOptions?.first()?.students?.first()?.nama)

        val materiJson = """
            {
              "success": true,
              "message": "OK",
              "data": {
                "can_create": true,
                "default_semester": "Ganjil",
                "mapel_options": [{"id": 7, "label": "Informatika"}],
                "kelas_options": [{"value": "tingkat:X", "label": "Semua Kelas Tingkat X"}],
                "items": [{"id": 12, "judul": "Algoritma", "mapel": "Informatika", "guru": "Pak A", "kelas": "X Merdeka 1", "deskripsi_text": "Ringkasan", "date_label": "10 Des 2026"}]
              }
            }
        """.trimIndent()
        val materiEnv = json.decodeFromString<ApiEnvelope<MateriResponseDto>>(materiJson)
        assertEquals(true, materiEnv.data?.canCreate)
        assertEquals("tingkat:X", materiEnv.data?.kelasOptions?.first()?.value)

        val remedialJson = """
            {
              "success": true,
              "message": "OK",
              "data": {
                "items": [{"id": 5, "siswa": "Yohanes", "kelas": "XI Merdeka 1", "mapel": "Matematika", "jenis": "Remedial", "bentuk_kegiatan": "Tes Ulang", "nilai_awal": 60.0, "nilai_hasil": 82.0, "tanggal": "2026-12-10"}],
                "penilaian_options": [{"id": 88, "label": "Yohanes (XI Merdeka 1) • Matematika • Nilai: 60"}]
              }
            }
        """.trimIndent()
        val remedialEnv = json.decodeFromString<ApiEnvelope<RemedialResponseDto>>(remedialJson)
        assertEquals(82.0, remedialEnv.data?.items?.first()?.nilaiHasil ?: 0.0, 0.01)
        assertEquals(88L, remedialEnv.data?.penilaianOptions?.first()?.id)

        val perangkatJson = """
            {
              "success": true,
              "message": "OK",
              "data": {
                "perangkat": [{"id": 21, "jenis_perangkat": "Modul Ajar / RPP", "status": "Disetujui", "catatan_verifikasi": "Lengkap", "link_url": "https://drive.google.com/file/d/abc", "tanggal": "2026-12-10"}],
                "pendukung": [{"id": 9, "jenis": "SK Mengajar", "nama": "SK Pembagian Tugas", "link_url": "https://smanben.sch.id/uploads/sk.pdf", "tanggal": "2026-12-10"}],
                "standard_types": ["ATP / Alur Tujuan Pembelajaran", "Modul Ajar / RPP"]
              }
            }
        """.trimIndent()
        val perangkatEnv = json.decodeFromString<ApiEnvelope<PerangkatResponseDto>>(perangkatJson)
        assertEquals("Disetujui", perangkatEnv.data?.perangkat?.first()?.status)
        assertEquals(2, perangkatEnv.data?.standardTypes?.size)
    }

    @Test
    fun `dashboard response deserializes role-scoped video guides cleanly`() {
        val dashJson = """
            {
              "success": true,
              "message": "OK",
              "data": {
                "active_role": "gtk",
                "role_label": "Guru / GTK",
                "video_guides_enabled": true,
                "video_guide_page_url": "https://smanben.sch.id/uploads/panduan-video/Panduan-Sosialisasi-Lengkap-SMAN-Benlutu.html?level=gtk",
                "video_guides": [
                  {
                    "key": "gtk",
                    "badge": "Seri 2 • Guru / GTK",
                    "title": "Panduan Lengkap Guru & e-Rapor",
                    "desc": "Absensi GPS/Wajah dan Jurnal KBM",
                    "yt_id": "shB2zfR2gsw",
                    "watch_url": "https://youtu.be/shB2zfR2gsw",
                    "thumb_url": "https://i.ytimg.com/vi/shB2zfR2gsw/hqdefault.jpg",
                    "embed_url": "https://www.youtube-nocookie.com/embed/shB2zfR2gsw?autoplay=1"
                  }
                ]
              }
            }
        """.trimIndent()
        val env = json.decodeFromString<ApiEnvelope<DashboardDataDto>>(dashJson)
        assertTrue(env.data?.videoGuidesEnabled == true)
        assertEquals(1, env.data?.videoGuides?.size)
        assertEquals("shB2zfR2gsw", env.data?.videoGuides?.first()?.ytId)
    }

    @Test
    fun `face status and gtk asesmen payloads deserialize cleanly`() {
        val faceJson = """
            {
              "success": true,
              "message": "OK",
              "data": {
                "face_enabled": true,
                "liveness_enabled": true,
                "self_enrolled": true,
                "self_enrolled_at": "2026-12-11 08:00:00",
                "can_self_enroll": false,
                "can_manage": true,
                "is_admin": true,
                "stats": {"total_gtk": 45, "enrolled_gtk": 38, "total_siswa": 410, "enrolled_siswa": 320},
                "directory": [{"id": 1, "target_type": "gtk", "nama": "Adrian J. Nenoliu", "sub": "Guru", "enrolled": true, "enrolled_at": "2026-12-10 08:12"}]
              }
            }
        """.trimIndent()
        val faceEnv = json.decodeFromString<ApiEnvelope<FaceStatusResponseDto>>(faceJson)
        assertTrue(faceEnv.data?.selfEnrolled == true)
        assertEquals(38, faceEnv.data?.stats?.enrolledGtk)
        assertEquals("Adrian J. Nenoliu", faceEnv.data?.directory?.first()?.nama)

        val asesmenJson = """
            {
              "success": true,
              "message": "OK",
              "data": {
                "total_nilai": 24,
                "rata_rata": 83.4,
                "di_bawah_kktp": 2,
                "jenis_options": ["Formatif", "Sumatif Lingkup Materi"],
                "guru_mapel_options": [{"id": 9, "label": "X Merdeka 1 • Matematika", "tps": [], "students": [{"id": 5, "nama": "Budi"}]}],
                "items": [{"id": 100, "siswa": "Budi", "kelas": "X Merdeka 1", "mapel": "Matematika", "judul": "UH 1", "jenis": "Formatif", "nilai": 88.0, "kkm": 75, "tanggal": "2026-12-11"}]
              }
            }
        """.trimIndent()
        val asesmenEnv = json.decodeFromString<ApiEnvelope<AsesmenResponseDto>>(asesmenJson)
        assertEquals(83.4, asesmenEnv.data?.rataRata ?: 0.0, 0.01)
        assertEquals("UH 1", asesmenEnv.data?.items?.first()?.judul)
    }
}
