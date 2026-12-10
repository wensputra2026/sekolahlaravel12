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
            {"success":true,"message":"OK","data":{"total":10,"today":2,"items":[{"id":5,"action":"login","description":"Masuk via Mobile 2.0","ip_address":"127.0.0.1","created_at":"2026-12-10 09:00:00"}]}}
        """.trimIndent()
        val actEnv = json.decodeFromString<ApiEnvelope<ActivityLogResponseDto>>(actJson)
        assertEquals(10, actEnv.data?.total)
        assertEquals("login", actEnv.data?.items?.first()?.action)
    }
}
