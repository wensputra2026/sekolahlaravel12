package com.smanbenlutu.portal.core.network

import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.core.common.SessionEventBus
import com.smanbenlutu.portal.core.datastore.SessionStorage
import kotlinx.coroutines.runBlocking
import okhttp3.Interceptor
import okhttp3.Response
import javax.inject.Inject
import javax.inject.Singleton

/**
 * High-performance HTTP interceptor:
 * - Reads Bearer token & X-Active-Role from SessionStorage's lock-free @Volatile cache (O(1), zero disk I/O per request).
 * - Falls back to one-time hydration only if invoked before Application startup finishes (e.g. WorkManager process cold start).
 * - Broadcasts 401 Unauthorized on protected endpoints to SessionEventBus for instant clean logout.
 */
@Singleton
class AuthInterceptor @Inject constructor(
    private val sessionStorage: SessionStorage,
) : Interceptor {

    override fun intercept(chain: Interceptor.Chain): Response {
        if (!sessionStorage.isCacheHydrated()) {
            runBlocking { sessionStorage.hydrateCache() }
        }
        val token = sessionStorage.peekAccessToken()
        val role = sessionStorage.peekActiveRole()

        val original = chain.request()
        val builder = original.newBuilder()
            .header("Accept", "application/json")
            .header("User-Agent", SchoolConfig.USER_AGENT_TAG)
            .header("X-App-Version", SchoolConfig.APP_VERSION_NAME)

        if (!token.isNullOrBlank()) {
            builder.header("Authorization", "Bearer $token")
        }
        if (!role.isNullOrBlank()) {
            builder.header("X-Active-Role", role)
        }

        val response = chain.proceed(builder.build())

        val path = original.url.encodedPath
        val isAuthRoute = path.endsWith("/auth/login") || path.endsWith("/auth/logout")
        if (response.code == 401 && !isAuthRoute && !token.isNullOrBlank()) {
            SessionEventBus.notifyExpired("Sesi login Anda telah berakhir atau dicabut. Silakan masuk kembali.")
        }

        return response
    }
}
