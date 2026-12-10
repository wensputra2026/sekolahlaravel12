package com.smanbenlutu.portal.core.datastore

import android.content.Context
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyProperties
import android.util.Base64
import androidx.datastore.preferences.core.booleanPreferencesKey
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.longPreferencesKey
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.core.stringSetPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import com.smanbenlutu.portal.core.common.AppThemeMode
import dagger.hilt.android.qualifiers.ApplicationContext
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map
import java.security.KeyStore
import javax.crypto.Cipher
import javax.crypto.KeyGenerator
import javax.crypto.SecretKey
import javax.crypto.spec.GCMParameterSpec
import javax.inject.Inject
import javax.inject.Singleton

private val Context.sessionDataStore by preferencesDataStore(name = "smanben_secure_session_v2")

/**
 * Hardware-backed AES-GCM encrypted session storage backed by AndroidKeyStore + DataStore,
 * with a non-blocking @Volatile in-memory cache so HTTP interceptors NEVER block on disk/crypto I/O.
 */
@Singleton
class SessionStorage @Inject constructor(
    @ApplicationContext private val context: Context,
) {
    private val keyAlias = "smanben_portal_v2_aes_key"

    private object Keys {
        val ACCESS_TOKEN_ENC = stringPreferencesKey("access_token_enc")
        val ACTIVE_ROLE = stringPreferencesKey("active_role")
        val USER_NAME = stringPreferencesKey("user_name")
        val USER_EMAIL = stringPreferencesKey("user_email")
        val USER_AVATAR = stringPreferencesKey("user_avatar")
        val BASE_ROLE = stringPreferencesKey("base_role")
        val SEEN_NOTIF_IDS = stringSetPreferencesKey("seen_notif_ids")
        val THEME_MODE = stringPreferencesKey("theme_mode")
        val NOTIFICATIONS_ENABLED = booleanPreferencesKey("notifications_enabled")
        val REMEMBER_SESSION = booleanPreferencesKey("remember_session")
        val LAST_VERSION_CHECK_MS = longPreferencesKey("last_version_check_ms")
    }

    @Volatile
    private var cachedToken: String? = null

    @Volatile
    private var cachedActiveRole: String? = null

    @Volatile
    private var cacheHydrated: Boolean = false

    val activeRoleFlow: Flow<String> = context.sessionDataStore.data.map { prefs ->
        val role = prefs[Keys.ACTIVE_ROLE] ?: ""
        cachedActiveRole = role.ifBlank { null }
        role
    }

    val isLoggedInFlow: Flow<Boolean> = context.sessionDataStore.data.map { prefs ->
        !prefs[Keys.ACCESS_TOKEN_ENC].isNullOrBlank()
    }

    val themeModeFlow: Flow<AppThemeMode> = context.sessionDataStore.data.map { prefs ->
        AppThemeMode.fromStorage(prefs[Keys.THEME_MODE])
    }

    val notificationsEnabledFlow: Flow<Boolean> = context.sessionDataStore.data.map { prefs ->
        prefs[Keys.NOTIFICATIONS_ENABLED] ?: true
    }

    /**
     * Hydrates the in-memory credential cache once on app launch so OkHttp interceptors are O(1).
     */
    suspend fun hydrateCache(): Boolean {
        val prefs = context.sessionDataStore.data.first()
        val enc = prefs[Keys.ACCESS_TOKEN_ENC]
        val token = if (enc.isNullOrBlank()) null else decrypt(enc)
        val role = prefs[Keys.ACTIVE_ROLE]?.takeIf { it.isNotBlank() }
        cachedToken = token
        cachedActiveRole = role
        cacheHydrated = true
        return !token.isNullOrBlank()
    }

    /**
     * Non-blocking O(1) read for OkHttp AuthInterceptor.
     */
    fun peekAccessToken(): String? = cachedToken

    /**
     * Non-blocking O(1) read for OkHttp AuthInterceptor.
     */
    fun peekActiveRole(): String? = cachedActiveRole

    fun isCacheHydrated(): Boolean = cacheHydrated

    suspend fun saveSession(
        accessToken: String,
        activeRole: String,
        baseRole: String,
        userName: String,
        userEmail: String,
        avatarUrl: String?,
        rememberSession: Boolean = true,
    ) {
        cachedToken = accessToken
        cachedActiveRole = activeRole
        cacheHydrated = true

        val encrypted = encrypt(accessToken)
        context.sessionDataStore.edit { prefs ->
            prefs[Keys.ACCESS_TOKEN_ENC] = encrypted
            prefs[Keys.ACTIVE_ROLE] = activeRole
            prefs[Keys.BASE_ROLE] = baseRole
            prefs[Keys.USER_NAME] = userName
            prefs[Keys.USER_EMAIL] = userEmail
            prefs[Keys.REMEMBER_SESSION] = rememberSession
            if (!avatarUrl.isNullOrBlank()) {
                prefs[Keys.USER_AVATAR] = avatarUrl
            } else {
                prefs.remove(Keys.USER_AVATAR)
            }
        }
    }

    suspend fun getAccessToken(): String? {
        if (cacheHydrated) return cachedToken
        val enc = context.sessionDataStore.data.first()[Keys.ACCESS_TOKEN_ENC]
        val token = if (enc.isNullOrBlank()) null else decrypt(enc)
        cachedToken = token
        cacheHydrated = true
        return token
    }

    suspend fun getActiveRole(): String? {
        if (cacheHydrated && cachedActiveRole != null) return cachedActiveRole
        val role = context.sessionDataStore.data.first()[Keys.ACTIVE_ROLE]?.takeIf { it.isNotBlank() }
        cachedActiveRole = role
        return role
    }

    suspend fun shouldRememberSession(): Boolean =
        context.sessionDataStore.data.first()[Keys.REMEMBER_SESSION] ?: true

    suspend fun setActiveRole(role: String) {
        cachedActiveRole = role
        context.sessionDataStore.edit { it[Keys.ACTIVE_ROLE] = role }
    }

    suspend fun setThemeMode(mode: AppThemeMode) {
        context.sessionDataStore.edit { it[Keys.THEME_MODE] = mode.storageKey }
    }

    suspend fun setNotificationsEnabled(enabled: Boolean) {
        context.sessionDataStore.edit { it[Keys.NOTIFICATIONS_ENABLED] = enabled }
    }

    suspend fun isNotificationsEnabled(): Boolean =
        context.sessionDataStore.data.first()[Keys.NOTIFICATIONS_ENABLED] ?: true

    suspend fun getLastVersionCheckMs(): Long =
        context.sessionDataStore.data.first()[Keys.LAST_VERSION_CHECK_MS] ?: 0L

    suspend fun setLastVersionCheckMs(timestampMs: Long) {
        context.sessionDataStore.edit { it[Keys.LAST_VERSION_CHECK_MS] = timestampMs }
    }

    suspend fun getSeenNotificationIds(): Set<String> =
        context.sessionDataStore.data.first()[Keys.SEEN_NOTIF_IDS] ?: emptySet()

    suspend fun markNotificationIdsSeen(ids: Set<String>) {
        context.sessionDataStore.edit { prefs ->
            val merged = ((prefs[Keys.SEEN_NOTIF_IDS] ?: emptySet()) + ids).toList().takeLast(200).toSet()
            prefs[Keys.SEEN_NOTIF_IDS] = merged
        }
    }

    /**
     * Atomically clears session credentials & notification state while preserving user's Theme preference.
     */
    suspend fun clearSession() {
        cachedToken = null
        cachedActiveRole = null
        cacheHydrated = true
        context.sessionDataStore.edit { prefs ->
            prefs.remove(Keys.ACCESS_TOKEN_ENC)
            prefs.remove(Keys.ACTIVE_ROLE)
            prefs.remove(Keys.BASE_ROLE)
            prefs.remove(Keys.USER_NAME)
            prefs.remove(Keys.USER_EMAIL)
            prefs.remove(Keys.USER_AVATAR)
            prefs.remove(Keys.SEEN_NOTIF_IDS)
            prefs.remove(Keys.REMEMBER_SESSION)
        }
    }

    private fun getOrCreateSecretKey(): SecretKey {
        val ks = KeyStore.getInstance("AndroidKeyStore").apply { load(null) }
        val existing = ks.getEntry(keyAlias, null) as? KeyStore.SecretKeyEntry
        if (existing != null) return existing.secretKey

        val keyGen = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, "AndroidKeyStore")
        val spec = KeyGenParameterSpec.Builder(
            keyAlias,
            KeyProperties.PURPOSE_ENCRYPT or KeyProperties.PURPOSE_DECRYPT
        )
            .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
            .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
            .setKeySize(256)
            .build()
        keyGen.init(spec)
        return keyGen.generateKey()
    }

    private fun encrypt(plainText: String): String {
        val cipher = Cipher.getInstance("AES/GCM/NoPadding")
        cipher.init(Cipher.ENCRYPT_MODE, getOrCreateSecretKey())
        val iv = cipher.iv
        val encrypted = cipher.doFinal(plainText.toByteArray(Charsets.UTF_8))
        val combined = ByteArray(iv.size + encrypted.size)
        System.arraycopy(iv, 0, combined, 0, iv.size)
        System.arraycopy(encrypted, 0, combined, iv.size, encrypted.size)
        return Base64.encodeToString(combined, Base64.NO_WRAP)
    }

    private fun decrypt(cipherText: String): String? = runCatching {
        val combined = Base64.decode(cipherText, Base64.NO_WRAP)
        if (combined.size <= 12) return null
        val iv = combined.copyOfRange(0, 12)
        val payload = combined.copyOfRange(12, combined.size)
        val cipher = Cipher.getInstance("AES/GCM/NoPadding")
        cipher.init(Cipher.DECRYPT_MODE, getOrCreateSecretKey(), GCMParameterSpec(128, iv))
        String(cipher.doFinal(payload), Charsets.UTF_8)
    }.getOrNull()
}
