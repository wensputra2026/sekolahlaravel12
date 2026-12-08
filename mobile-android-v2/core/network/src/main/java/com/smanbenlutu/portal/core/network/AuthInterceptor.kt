package com.smanbenlutu.portal.core.network

import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.core.datastore.SessionStorage
import kotlinx.coroutines.runBlocking
import okhttp3.Interceptor
import okhttp3.Response
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class AuthInterceptor @Inject constructor(
    private val sessionStorage: SessionStorage,
) : Interceptor {
    override fun intercept(chain: Interceptor.Chain): Response {
        val original = chain.request()
        val (token, role) = runBlocking {
            sessionStorage.getAccessToken() to sessionStorage.getActiveRole()
        }

        val builder = original.newBuilder()
            .header("Accept", "application/json")
            .header("User-Agent", SchoolConfig.USER_AGENT_TAG)

        if (!token.isNullOrBlank()) {
            builder.header("Authorization", "Bearer $token")
        }
        if (!role.isNullOrBlank()) {
            builder.header("X-Active-Role", role)
        }

        return chain.proceed(builder.build())
    }
}
