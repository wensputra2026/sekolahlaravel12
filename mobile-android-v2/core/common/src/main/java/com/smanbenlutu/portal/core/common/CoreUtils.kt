package com.smanbenlutu.portal.core.common

import android.location.Location
import android.os.Build
import kotlin.math.atan2
import kotlin.math.cos
import kotlin.math.pow
import kotlin.math.sin
import kotlin.math.sqrt

object SchoolConfig {
    const val BASE_URL = "https://smanben.sch.id/"
    const val CBT_URL = "https://cbt.smanben.sch.id/"
    const val APP_VERSION_NAME = "2.0.1"
    const val APP_VERSION_CODE = 10
    const val USER_AGENT_TAG = "SMANBenlutuApp/2.0.1 (AndroidNative)"
}

sealed interface AppResult<out T> {
    data object Loading : AppResult<Nothing>
    data class Success<T>(val data: T) : AppResult<T>
    data class Error(val message: String, val cause: Throwable? = null) : AppResult<Nothing>
}

object GeoUtils {
    private const val EARTH_RADIUS_METERS = 6_371_000.0

    fun distanceMeters(lat1: Double, lng1: Double, lat2: Double, lng2: Double): Double {
        val dLat = Math.toRadians(lat2 - lat1)
        val dLng = Math.toRadians(lng2 - lng1)
        val a = sin(dLat / 2).pow(2) +
            cos(Math.toRadians(lat1)) * cos(Math.toRadians(lat2)) * sin(dLng / 2).pow(2)
        val c = 2 * atan2(sqrt(a), sqrt(maxOf(0.0, 1.0 - a)))
        return EARTH_RADIUS_METERS * c
    }

    fun isMockLocation(location: Location): Boolean {
        return if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            location.isMock
        } else {
            @Suppress("DEPRECATION")
            location.isFromMockProvider
        }
    }
}
