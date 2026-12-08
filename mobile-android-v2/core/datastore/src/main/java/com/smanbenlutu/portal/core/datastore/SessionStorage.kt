package com.smanbenlutu.portal.core.datastore

import android.content.Context
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyProperties
import android.util.Base64
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.longPreferencesKey
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import dagger.hilt.android.qualifiers.ApplicationContext
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map
import java.nio.charset.StandardCharsets
import java.security.KeyStore
import javax.crypto.Cipher
import javax.crypto.KeyGenerator
import javax.crypto.SecretKey
import javax.crypto.spec.GCMParameterSpec
import javax.inject.Inject
import javax.inject.Singleton

private val Context.sessionDataStore: DataStore<Preferences> by preferencesDataStore(name = "smanben_v2_session")

@Singleton
class SessionStorage @Inject constructor(
    @ApplicationContext private val context: Context,
) {
    private val keyToken = stringPreferencesKey("enc_bearer_token_v2")
    private val keyActiveRole = stringPreferencesKey("active_role")
    private val keyUserName = stringPreferencesKey("user_name")
    private val keyUserEmail = stringPreferencesKey("user_email")
    private val keyUserRole = stringPreferencesKey("user_role")
    private val keyRoleLabel = stringPreferencesKey("user_role_label")
    private val keyAvatarUrl = stringPreferencesKey("user_avatar_url")
    private val keyIdentityLabel = stringPreferencesKey("user_identity_label")
    private val keyIdentityNumber = stringPreferencesKey("user_identity_number")
    private val keySubDetail = stringPreferencesKey("user_sub_detail")
    private val keySeenNotifIds = stringPreferencesKey("seen_notif_ids")
    private val keyLastSyncMs = longPreferencesKey("last_sync_ms")

    val accessTokenFlow: Flow<String?> = context.sessionDataStore.data.map { prefs ->
        prefs[keyToken]?.let(::decryptString)
    }

    val activeRoleFlow: Flow<String?> = context.sessionDataStore.data.map { prefs ->
        prefs[keyActiveRole]
    }

    val userSummaryFlow: Flow<Pair<String?, String?>> = context.sessionDataStore.data.map { prefs ->
        prefs[keyUserName] to prefs[keyUserRole]
    }

    suspend fun getAccessToken(): String? = accessTokenFlow.first()

    suspend fun getActiveRole(): String? = activeRoleFlow.first()

    suspend fun saveSession(
        token: String,
        activeRole: String,
        userName: String,
        userEmail: String,
        rawRole: String,
        roleLabel: String = "",
        avatarUrl: String? = null,
        identityLabel: String = "ID",
        identityNumber: String = "-",
        subDetail: String = "",
    ) {
        context.sessionDataStore.edit { prefs ->
            prefs[keyToken] = encryptString(token)
            prefs[keyActiveRole] = activeRole
            prefs[keyUserName] = userName
            prefs[keyUserEmail] = userEmail
            prefs[keyUserRole] = rawRole
            prefs[keyRoleLabel] = roleLabel
            if (!avatarUrl.isNullOrBlank()) prefs[keyAvatarUrl] = avatarUrl else prefs.remove(keyAvatarUrl)
            prefs[keyIdentityLabel] = identityLabel
            prefs[keyIdentityNumber] = identityNumber
            prefs[keySubDetail] = subDetail
            prefs[keyLastSyncMs] = System.currentTimeMillis()
        }
    }

    suspend fun updateProfileCache(
        activeRole: String,
        userName: String,
        roleLabel: String,
        avatarUrl: String?,
        identityLabel: String,
        identityNumber: String,
        subDetail: String,
    ) {
        context.sessionDataStore.edit { prefs ->
            prefs[keyActiveRole] = activeRole
            prefs[keyUserName] = userName
            prefs[keyRoleLabel] = roleLabel
            if (!avatarUrl.isNullOrBlank()) prefs[keyAvatarUrl] = avatarUrl else prefs.remove(keyAvatarUrl)
            prefs[keyIdentityLabel] = identityLabel
            prefs[keyIdentityNumber] = identityNumber
            prefs[keySubDetail] = subDetail
        }
    }

    suspend fun setActiveRole(roleSlug: String) {
        context.sessionDataStore.edit { prefs ->
            prefs[keyActiveRole] = roleSlug
        }
    }

    suspend fun clearSession() {
        context.sessionDataStore.edit { prefs ->
            prefs.remove(keyToken)
            prefs.remove(keyActiveRole)
            prefs.remove(keyUserName)
            prefs.remove(keyUserEmail)
            prefs.remove(keyUserRole)
            prefs.remove(keyRoleLabel)
            prefs.remove(keyAvatarUrl)
            prefs.remove(keyIdentityLabel)
            prefs.remove(keyIdentityNumber)
            prefs.remove(keySubDetail)
        }
    }

    suspend fun getSeenNotificationIds(): Set<String> {
        val raw = context.sessionDataStore.data.first()[keySeenNotifIds].orEmpty()
        if (raw.isBlank()) return emptySet()
        return raw.split('|').filter { it.isNotBlank() }.toSet()
    }

    suspend fun markNotificationsSeen(ids: Collection<String>) {
        if (ids.isEmpty()) return
        context.sessionDataStore.edit { prefs ->
            val current = prefs[keySeenNotifIds].orEmpty().split('|').filter { it.isNotBlank() }.toMutableList()
            ids.forEach { if (!current.contains(it)) current.add(it) }
            val trimmed = if (current.size > 250) current.takeLast(250) else current
            prefs[keySeenNotifIds] = trimmed.joinToString("|")
        }
    }

    private fun getOrCreateKey(): SecretKey {
        val ks = KeyStore.getInstance(KEYSTORE_PROVIDER).apply { load(null) }
        val existing = ks.getKey(KEY_ALIAS, null) as? SecretKey
        if (existing != null) return existing
        val kg = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, KEYSTORE_PROVIDER)
        val spec = KeyGenParameterSpec.Builder(
            KEY_ALIAS,
            KeyProperties.PURPOSE_ENCRYPT or KeyProperties.PURPOSE_DECRYPT
        )
            .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
            .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
            .setKeySize(256)
            .build()
        kg.init(spec)
        return kg.generateKey()
    }

    private fun encryptString(plain: String): String {
        val cipher = Cipher.getInstance(TRANSFORMATION)
        cipher.init(Cipher.ENCRYPT_MODE, getOrCreateKey())
        val iv = cipher.iv
        val enc = cipher.doFinal(plain.toByteArray(StandardCharsets.UTF_8))
        return Base64.encodeToString(iv + enc, Base64.NO_WRAP)
    }

    private fun decryptString(encoded: String): String? {
        return runCatching {
            val bytes = Base64.decode(encoded, Base64.NO_WRAP)
            if (bytes.size <= GCM_IV_LENGTH) return null
            val iv = bytes.copyOfRange(0, GCM_IV_LENGTH)
            val cipherText = bytes.copyOfRange(GCM_IV_LENGTH, bytes.size)
            val cipher = Cipher.getInstance(TRANSFORMATION)
            cipher.init(Cipher.DECRYPT_MODE, getOrCreateKey(), GCMParameterSpec(GCM_TAG_BITS, iv))
            String(cipher.doFinal(cipherText), StandardCharsets.UTF_8)
        }.getOrNull()
    }

    companion object {
        private const val KEYSTORE_PROVIDER = "AndroidKeyStore"
        private const val KEY_ALIAS = "smanben_v2_token_aes"
        private const val TRANSFORMATION = "AES/GCM/NoPadding"
        private const val GCM_IV_LENGTH = 12
        private const val GCM_TAG_BITS = 128
    }
}
