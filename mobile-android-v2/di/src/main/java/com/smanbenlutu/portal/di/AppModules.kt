package com.smanbenlutu.portal.di

import android.content.Context
import androidx.room.Room
import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.core.database.SmanBenDao
import com.smanbenlutu.portal.core.database.SmanBenDatabase
import com.smanbenlutu.portal.core.network.AuthInterceptor
import com.smanbenlutu.portal.core.network.SmanBenApiService
import com.smanbenlutu.portal.data.repository.AttendanceRepositoryImpl
import com.smanbenlutu.portal.data.repository.AuthRepositoryImpl
import com.smanbenlutu.portal.data.repository.ChatRepositoryImpl
import com.smanbenlutu.portal.data.repository.DashboardRepositoryImpl
import com.smanbenlutu.portal.data.repository.GuruWaliRepositoryImpl
import com.smanbenlutu.portal.data.repository.PerpustakaanRepositoryImpl
import com.smanbenlutu.portal.data.repository.PortalModulesRepositoryImpl
import com.smanbenlutu.portal.domain.repository.AttendanceRepository
import com.smanbenlutu.portal.domain.repository.AuthRepository
import com.smanbenlutu.portal.domain.repository.ChatRepository
import com.smanbenlutu.portal.domain.repository.DashboardRepository
import com.smanbenlutu.portal.domain.repository.GuruWaliRepository
import com.smanbenlutu.portal.domain.repository.PerpustakaanRepository
import com.smanbenlutu.portal.domain.repository.PortalModulesRepository
import dagger.Binds
import dagger.Module
import dagger.Provides
import dagger.hilt.InstallIn
import dagger.hilt.android.qualifiers.ApplicationContext
import dagger.hilt.components.SingletonComponent
import kotlinx.serialization.json.Json
import okhttp3.Cache
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.kotlinx.serialization.asConverterFactory
import java.io.File
import java.util.concurrent.TimeUnit
import javax.inject.Singleton

@Module
@InstallIn(SingletonComponent::class)
object NetworkAndDatabaseModule {

    @Provides
    @Singleton
    fun provideJson(): Json = Json {
        ignoreUnknownKeys = true
        isLenient = true
        explicitNulls = false
        coerceInputValues = true
    }

    @Provides
    @Singleton
    fun provideHttpCache(@ApplicationContext context: Context): Cache {
        val dir = File(context.cacheDir, "smanben_http_cache")
        return Cache(dir, 10L * 1024L * 1024L) // 10 MB bounded disk cache
    }

    @Provides
    @Singleton
    fun provideOkHttpClient(
        authInterceptor: AuthInterceptor,
        httpCache: Cache,
    ): OkHttpClient {
        val builder = OkHttpClient.Builder()
            .cache(httpCache)
            .addInterceptor(authInterceptor)
            .connectTimeout(15, TimeUnit.SECONDS)
            .readTimeout(25, TimeUnit.SECONDS)
            .writeTimeout(25, TimeUnit.SECONDS)
            .callTimeout(35, TimeUnit.SECONDS)
            .retryOnConnectionFailure(true)

        // Never log HTTP traffic in release builds; redact sensitive auth headers even in debug
        if (BuildConfig.DEBUG) {
            val logging = HttpLoggingInterceptor().apply {
                level = HttpLoggingInterceptor.Level.BASIC
                redactHeader("Authorization")
                redactHeader("Cookie")
                redactHeader("Set-Cookie")
            }
            builder.addInterceptor(logging)
        }

        return builder.build()
    }

    @Provides
    @Singleton
    fun provideRetrofit(client: OkHttpClient, json: Json): Retrofit = Retrofit.Builder()
        .baseUrl(SchoolConfig.API_V2_BASE_URL)
        .client(client)
        .addConverterFactory(json.asConverterFactory("application/json".toMediaType()))
        .build()

    @Provides
    @Singleton
    fun provideApiService(retrofit: Retrofit): SmanBenApiService =
        retrofit.create(SmanBenApiService::class.java)

    @Provides
    @Singleton
    fun provideDatabase(@ApplicationContext context: Context): SmanBenDatabase =
        Room.databaseBuilder(context, SmanBenDatabase::class.java, "smanben_v2.db")
            .fallbackToDestructiveMigration()
            .build()

    @Provides
    fun provideDao(db: SmanBenDatabase): SmanBenDao = db.dao()
}

@Module
@InstallIn(SingletonComponent::class)
abstract class RepositoryBindingsModule {
    @Binds
    abstract fun bindAuthRepo(impl: AuthRepositoryImpl): AuthRepository

    @Binds
    abstract fun bindDashboardRepo(impl: DashboardRepositoryImpl): DashboardRepository

    @Binds
    abstract fun bindGuruWaliRepo(impl: GuruWaliRepositoryImpl): GuruWaliRepository

    @Binds
    abstract fun bindAttendanceRepo(impl: AttendanceRepositoryImpl): AttendanceRepository

    @Binds
    abstract fun bindPerpustakaanRepo(impl: PerpustakaanRepositoryImpl): PerpustakaanRepository

    @Binds
    abstract fun bindChatRepo(impl: ChatRepositoryImpl): ChatRepository

    @Binds
    abstract fun bindPortalModulesRepo(impl: PortalModulesRepositoryImpl): PortalModulesRepository
}
