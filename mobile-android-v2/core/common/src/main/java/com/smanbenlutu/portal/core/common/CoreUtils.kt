package com.smanbenlutu.portal.core.common

import kotlinx.coroutines.flow.MutableSharedFlow
import kotlinx.coroutines.flow.SharedFlow
import kotlinx.coroutines.flow.asSharedFlow
import java.net.URI
import kotlin.math.atan2
import kotlin.math.cos
import kotlin.math.roundToInt
import kotlin.math.sin
import kotlin.math.sqrt

/**
 * Shared typed result wrapper across domain & feature modules.
 */
sealed interface AppResult<out T> {
    data class Success<T>(val data: T) : AppResult<T>
    data class Error(val message: String, val cause: Throwable? = null) : AppResult<Nothing>
    data object Loading : AppResult<Nothing>
}

object SchoolConfig {
    const val BASE_URL = "https://smanben.sch.id/"
    const val API_V2_BASE_URL = "https://smanben.sch.id/api/v2/"
    const val CBT_URL = "https://cbt.smanben.sch.id/"
    const val SCHOOL_NAME = "SMA Negeri Benlutu"
    const val SCHOOL_SHORT_NAME = "SMAN Benlutu"
    const val SCHOOL_MOTTO = "Ilmu Untuk Masa Depanku"
    const val SCHOOL_REGION = "Timor Tengah Selatan, Nusa Tenggara Timur"
    const val APP_VERSION_NAME = "2.0.0"
    const val APP_VERSION_CODE = 10
    const val USER_AGENT_TAG = "SMANBenlutuMobile/2.0 (Android; Native)"
    const val UPDATE_CHECK_INTERVAL_MS = 6L * 60L * 60L * 1000L // 6 hours

    val ALLOWED_PORTAL_HOSTS: Set<String> = setOf(
        "smanben.sch.id",
        "www.smanben.sch.id",
        "cbt.smanben.sch.id",
        "server.smanben.sch.id",
    )

    val ALLOWED_APK_HOSTS: Set<String> = setOf(
        "smanben.sch.id",
        "www.smanben.sch.id",
    )
}

/**
 * Process-wide event bus for immediate 401 session expiration handling.
 */
object SessionEventBus {
    private val _sessionExpired = MutableSharedFlow<String>(extraBufferCapacity = 1)
    val sessionExpired: SharedFlow<String> = _sessionExpired.asSharedFlow()

    fun notifyExpired(reason: String = "Sesi Anda telah berakhir. Silakan masuk kembali.") {
        _sessionExpired.tryEmit(reason)
    }
}

/**
 * Strict security validator for WebView navigation, deep links, and APK auto-updates.
 * Pure Kotlin (no android.net.Uri dependency) so it runs in fast JVM unit tests.
 */
object UrlSecurityValidator {
    private val SHA256_REGEX = Regex("^[a-fA-F0-9]{64}$")

    fun isTrustedPortalUrl(rawUrl: String): Boolean {
        val trimmed = rawUrl.trim()
        if (trimmed.isEmpty()) return false
        if (trimmed.startsWith("/") && !trimmed.startsWith("//")) return true
        return runCatching {
            val uri = URI(trimmed)
            val scheme = uri.scheme?.lowercase().orEmpty()
            val host = uri.host?.lowercase().orEmpty()
            scheme == "https" && host in SchoolConfig.ALLOWED_PORTAL_HOSTS
        }.getOrDefault(false)
    }

    fun isTrustedApkDownloadUrl(rawUrl: String?): Boolean {
        val trimmed = rawUrl?.trim().orEmpty()
        if (trimmed.isEmpty()) return false
        return runCatching {
            val uri = URI(trimmed)
            val scheme = uri.scheme?.lowercase().orEmpty()
            val host = uri.host?.lowercase().orEmpty()
            scheme == "https" && host in SchoolConfig.ALLOWED_APK_HOSTS
        }.getOrDefault(false)
    }

    fun isValidSha256(hash: String?): Boolean {
        val trimmed = hash?.trim().orEmpty()
        return trimmed.isNotEmpty() && SHA256_REGEX.matches(trimmed)
    }

    fun resolveSafePortalPath(rawUrlOrPath: String): String {
        val trimmed = rawUrlOrPath.trim()
        if (trimmed.isEmpty()) return "${SchoolConfig.BASE_URL}app"
        if (trimmed.startsWith("/") && !trimmed.startsWith("//")) {
            return "${SchoolConfig.BASE_URL}${trimmed.trimStart('/')}"
        }
        return if (isTrustedPortalUrl(trimmed)) trimmed else "${SchoolConfig.BASE_URL}app"
    }
}

enum class AppThemeMode(val storageKey: String, val label: String) {
    SYSTEM("system", "Ikuti Sistem"),
    LIGHT("light", "Mode Terang"),
    DARK("dark", "Mode Gelap");

    companion object {
        fun fromStorage(raw: String?): AppThemeMode =
            entries.firstOrNull { it.storageKey.equals(raw, ignoreCase = true) } ?: SYSTEM
    }
}

object GeoUtils {
    private const val EARTH_RADIUS_METERS = 6371000.0

    fun isValidCoordinate(lat: Double, lng: Double): Boolean {
        if (lat.isNaN() || lng.isNaN()) return false
        if (lat < -90.0 || lat > 90.0 || lng < -180.0 || lng > 180.0) return false
        return kotlin.math.abs(lat) >= 0.0001 || kotlin.math.abs(lng) >= 0.0001
    }

    fun distanceMeters(lat1: Double, lng1: Double, lat2: Double, lng2: Double): Double {
        val dLat = Math.toRadians(lat2 - lat1)
        val dLng = Math.toRadians(lng2 - lng1)
        val a = sin(dLat / 2) * sin(dLat / 2) +
            cos(Math.toRadians(lat1)) * cos(Math.toRadians(lat2)) *
            sin(dLng / 2) * sin(dLng / 2)
        val c = 2 * atan2(sqrt(a), sqrt(1 - a))
        return EARTH_RADIUS_METERS * c
    }

    fun formatDistance(meters: Double): String {
        val rounded = meters.roundToInt().coerceAtLeast(0)
        return if (rounded >= 1000) {
            val km = rounded / 1000.0
            String.format("%.2f km", km)
        } else {
            "$rounded m"
        }
    }
}
