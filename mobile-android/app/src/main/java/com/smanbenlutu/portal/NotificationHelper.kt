package com.smanbenlutu.portal

import android.Manifest
import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.BitmapFactory
import android.media.AudioAttributes
import android.media.RingtoneManager
import android.net.Uri
import android.os.Build
import android.webkit.CookieManager
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.ContextCompat
import org.json.JSONObject
import java.net.HttpURLConnection
import java.net.URL

/**
 * Manages high-priority native Android notifications (including dedicated loud Chat channel),
 * silent background sync channel, session cookie refresh, and trusted-host URL routing.
 */
object NotificationHelper {

    const val CHANNEL_ID = "smanben_alerts_high_v1"
    const val CHANNEL_CHAT_ID = "smanben_chat_high_v1"
    const val CHANNEL_SERVICE_ID = "smanben_bg_sync_silent_v1"

    private const val CHANNEL_NAME = "Notifikasi Sekolah (Suara & Prioritas Tinggi)"
    private const val CHANNEL_CHAT_NAME = "Pesan Chat Sekolah (Suara Real-Time)"
    private const val CHANNEL_SERVICE_NAME = "Sinkronisasi Latar Belakang"

    private const val PREF_NOTIFS = "smanben_notifs"
    private const val KEY_SEEN_IDS = "seen_ids_csv"

    fun ensureChannel(context: Context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val nm = context.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager

        val soundUri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION)

        if (nm.getNotificationChannel(CHANNEL_ID) == null) {
            val audioAttrs = AudioAttributes.Builder()
                .setUsage(AudioAttributes.USAGE_NOTIFICATION)
                .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                .build()

            val channel = NotificationChannel(
                CHANNEL_ID,
                CHANNEL_NAME,
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "Pengingat jadwal mengajar, absensi masuk, dan pengumuman resmi SMA Negeri Benlutu."
                enableLights(true)
                enableVibration(true)
                vibrationPattern = longArrayOf(0, 350, 150, 350)
                lockscreenVisibility = NotificationCompat.VISIBILITY_PUBLIC
                setSound(soundUri, audioAttrs)
            }
            nm.createNotificationChannel(channel)
        }

        if (nm.getNotificationChannel(CHANNEL_CHAT_ID) == null) {
            val chatAudioAttrs = AudioAttributes.Builder()
                .setUsage(AudioAttributes.USAGE_NOTIFICATION_COMMUNICATION_INSTANT)
                .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                .build()

            val chatChannel = NotificationChannel(
                CHANNEL_CHAT_ID,
                CHANNEL_CHAT_NAME,
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "Notifikasi suara dan getar real-time saat ada pesan chat baru dari Guru, Wali Kelas, Admin, atau Siswa."
                enableLights(true)
                enableVibration(true)
                vibrationPattern = longArrayOf(0, 300, 140, 300)
                lockscreenVisibility = NotificationCompat.VISIBILITY_PUBLIC
                setShowBadge(true)
                setSound(soundUri, chatAudioAttrs)
            }
            nm.createNotificationChannel(chatChannel)
        }

        if (nm.getNotificationChannel(CHANNEL_SERVICE_ID) == null) {
            val serviceChannel = NotificationChannel(
                CHANNEL_SERVICE_ID,
                CHANNEL_SERVICE_NAME,
                NotificationManager.IMPORTANCE_MIN
            ).apply {
                description = "Menjaga notifikasi chat sekolah tetap berbunyi meski aplikasi tidak dibuka."
                enableLights(false)
                enableVibration(false)
                setShowBadge(false)
                setSound(null, null)
            }
            nm.createNotificationChannel(serviceChannel)
        }
    }

    fun buildServiceNotification(context: Context): Notification {
        ensureChannel(context)
        val openIntent = Intent(context, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP
            putExtra(MainActivity.EXTRA_OPEN_URL, "${BuildConfig.BASE_URL}/chat")
        }
        val pi = PendingIntent.getActivity(
            context,
            9001,
            openIntent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        return NotificationCompat.Builder(context, CHANNEL_SERVICE_ID)
            .setSmallIcon(R.drawable.ic_stat_notification)
            .setColor(ContextCompat.getColor(context, R.color.brand_primary))
            .setContentTitle("SMAN BENLUTU MOBILE")
            .setContentText("Siaga notifikasi pesan chat & pengingat sekolah")
            .setPriority(NotificationCompat.PRIORITY_MIN)
            .setOngoing(true)
            .setSilent(true)
            .setShowWhen(false)
            .setContentIntent(pi)
            .build()
    }

    fun showNotification(
        context: Context,
        uniqueKey: String,
        title: String,
        body: String,
        targetPath: String? = null,
        isChat: Boolean = false
    ) {
        ensureChannel(context)

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
            ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            return
        }

        val chatMode = isChat || uniqueKey.startsWith("chat_msg_")
        val baseHost = Uri.parse(BuildConfig.BASE_URL).host.orEmpty()
        val fullUrl = when {
            targetPath.isNullOrBlank() -> "${BuildConfig.BASE_URL}/app"
            targetPath.startsWith("https://") -> {
                val parsed = Uri.parse(targetPath)
                if (parsed.host.equals(baseHost, ignoreCase = true)) targetPath else "${BuildConfig.BASE_URL}/app"
            }
            targetPath.startsWith("http://") -> "${BuildConfig.BASE_URL}/app"
            else -> "${BuildConfig.BASE_URL}/${targetPath.trimStart('/')}"
        }

        val intent = Intent(context, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP
            putExtra(MainActivity.EXTRA_OPEN_URL, fullUrl)
        }

        val notifId = uniqueKey.hashCode() and 0x7FFFFFFF
        val pendingIntent = PendingIntent.getActivity(
            context,
            notifId,
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        val soundUri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION)
        val largeIcon = BitmapFactory.decodeResource(context.resources, R.drawable.school_logo)
        val channelId = if (chatMode) CHANNEL_CHAT_ID else CHANNEL_ID
        val category = if (chatMode) NotificationCompat.CATEGORY_MESSAGE else NotificationCompat.CATEGORY_REMINDER

        val builder = NotificationCompat.Builder(context, channelId)
            .setSmallIcon(R.drawable.ic_stat_notification)
            .setColor(ContextCompat.getColor(context, R.color.brand_primary))
            .setLargeIcon(largeIcon)
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setCategory(category)
            .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
            .setSound(soundUri)
            .setVibrate(if (chatMode) longArrayOf(0, 300, 140, 300) else longArrayOf(0, 350, 150, 350))
            .setDefaults(NotificationCompat.DEFAULT_LIGHTS)
            .setAutoCancel(true)
            .setContentIntent(pendingIntent)

        if (chatMode) {
            builder.setGroup("smanben_chat_group")
        }

        try {
            NotificationManagerCompat.from(context).notify(notifId, builder.build())
        } catch (_: SecurityException) {
            // Permission revoked at runtime
        }
    }

    /**
     * Fetches `/api/mobile/notifications/poll` using encrypted persisted session cookies,
     * refreshes rotated session cookies back into SecurePrefs, and rings loudly for each unseen notification.
     */
    fun pollAndNotify(context: Context) {
        val cookieHeader = resolveCookies(context)
        if (cookieHeader.isBlank()) return

        var conn: HttpURLConnection? = null
        try {
            val url = URL("${BuildConfig.BASE_URL}/api/mobile/notifications/poll")
            conn = (url.openConnection() as HttpURLConnection).apply {
                requestMethod = "GET"
                connectTimeout = 8000
                readTimeout = 8000
                useCaches = false
                setRequestProperty("Accept", "application/json")
                setRequestProperty("Cache-Control", "no-cache")
                setRequestProperty("Cookie", cookieHeader)
                setRequestProperty("User-Agent", "SMANBenlutuApp/${BuildConfig.VERSION_NAME}")
            }

            if (conn.responseCode != HttpURLConnection.HTTP_OK) {
                return
            }

            // Persist any refreshed Laravel session / remember_web cookies returned by server
            val setCookies = conn.headerFields?.get("Set-Cookie")
            if (!setCookies.isNullOrEmpty()) {
                val merged = mergeCookieStrings(cookieHeader, setCookies)
                if (merged.isNotBlank() && merged != cookieHeader) {
                    SecurePrefs.saveAuthCookies(context, merged)
                }
            }

            val bodyText = conn.inputStream.bufferedReader().use { it.readText() }
            val json = JSONObject(bodyText)
            if (!json.optBoolean("authenticated", false)) return

            val arr = json.optJSONArray("notifications") ?: return
            if (arr.length() == 0) return

            val seen = loadSeenIds(context)
            var changed = false

            for (i in 0 until arr.length()) {
                val item = arr.optJSONObject(i) ?: continue
                val id = item.optString("id", "").trim()
                val type = item.optString("type", "").trim()
                val title = item.optString("title", "SMAN Benlutu Mobile").trim()
                val body = item.optString("body", "").trim()
                val targetUrl = item.optString("url", "/app").trim()

                if (id.isEmpty() || body.isEmpty() || seen.contains(id)) continue

                val isChat = type.equals("chat", ignoreCase = true) || id.startsWith("chat_msg_")
                showNotification(context, id, title, body, targetUrl, isChat)
                seen.add(id)
                changed = true
            }

            if (changed) {
                saveSeenIds(context, seen)
            }
        } catch (_: Exception) {
            // Silent when offline or server temporarily unreachable
        } finally {
            conn?.disconnect()
        }
    }

    fun hasSavedSession(context: Context): Boolean {
        return resolveCookies(context).isNotBlank()
    }

    /**
     * Fires a high-priority Android status-bar notification once per new APK version_code
     * so users immediately know whenever Admin publishes an updated APK.
     */
    fun notifyAppUpdateIfNew(context: Context, versionName: String, versionCode: Int) {
        if (versionCode <= BuildConfig.VERSION_CODE || versionName.isBlank()) return
        val prefs = context.getSharedPreferences(PREF_NOTIFS, Context.MODE_PRIVATE)
        val lastNotified = prefs.getInt("last_notified_apk_code", 0)
        if (lastNotified >= versionCode) return

        prefs.edit().putInt("last_notified_apk_code", versionCode).apply()
        showNotification(
            context,
            "apk_update_v$versionCode",
            "Pembaruan SMAN Benlutu Mobile v$versionName",
            "Versi terpasang v${BuildConfig.VERSION_NAME}. Ketuk untuk memperbarui aplikasi sekarang.",
            "/app",
            false
        )
    }

    /**
     * Background check invoked by NotificationWorker so even when the app is closed,
     * users are alerted immediately when a newer APK is uploaded on the server.
     */
    fun checkAppUpdateInBackground(context: Context) {
        var conn: HttpURLConnection? = null
        try {
            val endpoint = URL("${BuildConfig.BASE_URL}/api/mobile/version")
            conn = (endpoint.openConnection() as HttpURLConnection).apply {
                requestMethod = "GET"
                connectTimeout = 8000
                readTimeout = 8000
                setRequestProperty("Accept", "application/json")
                setRequestProperty("Cache-Control", "no-cache")
            }
            if (conn.responseCode != HttpURLConnection.HTTP_OK) return
            val body = conn.inputStream.bufferedReader().use { it.readText() }
            val json = JSONObject(body)
            val hasApk = json.optBoolean("has_apk", false)
            val serverCode = json.optInt("version_code", 0)
            val versionName = json.optString("version_name", "").trim()
            if (hasApk && serverCode > BuildConfig.VERSION_CODE && versionName.isNotBlank()) {
                notifyAppUpdateIfNew(context, versionName, serverCode)
            }
        } catch (_: Exception) {
            // Silent when offline
        } finally {
            conn?.disconnect()
        }
    }

    private fun resolveCookies(context: Context): String {
        val encryptedCached = SecurePrefs.getAuthCookies(context)
        val live = try {
            CookieManager.getInstance().getCookie(BuildConfig.BASE_URL).orEmpty()
        } catch (_: Exception) {
            ""
        }
        if (live.isNotBlank() && encryptedCached.isNotBlank()) {
            return mergeRawCookieHeaders(encryptedCached, live)
        }
        return if (live.isNotBlank()) live else encryptedCached
    }

    private fun mergeRawCookieHeaders(older: String, newer: String): String {
        val map = LinkedHashMap<String, String>()
        listOf(older, newer).forEach { header ->
            header.split(";").forEach { part ->
                val trimmed = part.trim()
                val eq = trimmed.indexOf('=')
                if (eq > 0) {
                    val k = trimmed.substring(0, eq).trim()
                    val v = trimmed.substring(eq + 1).trim()
                    if (k.isNotEmpty() && v.isNotEmpty()) {
                        map[k] = v
                    }
                }
            }
        }
        return map.entries.joinToString("; ") { "${it.key}=${it.value}" }
    }

    private fun mergeCookieStrings(existingHeader: String, setCookieHeaders: List<String>): String {
        val map = LinkedHashMap<String, String>()
        existingHeader.split(";").forEach { part ->
            val trimmed = part.trim()
            val eq = trimmed.indexOf('=')
            if (eq > 0) {
                map[trimmed.substring(0, eq).trim()] = trimmed.substring(eq + 1).trim()
            }
        }
        setCookieHeaders.forEach { raw ->
            val firstPair = raw.substringBefore(";").trim()
            val eq = firstPair.indexOf('=')
            if (eq > 0) {
                val k = firstPair.substring(0, eq).trim()
                val v = firstPair.substring(eq + 1).trim()
                if (v.equals("deleted", ignoreCase = true) || v.isEmpty()) {
                    map.remove(k)
                } else {
                    map[k] = v
                }
            }
        }
        return map.entries.joinToString("; ") { "${it.key}=${it.value}" }
    }

    private fun loadSeenIds(context: Context): LinkedHashSet<String> {
        val raw = context.getSharedPreferences(PREF_NOTIFS, Context.MODE_PRIVATE)
            .getString(KEY_SEEN_IDS, "")
            .orEmpty()
        val set = LinkedHashSet<String>()
        raw.split(",").map { it.trim() }.filter { it.isNotEmpty() }.forEach { set.add(it) }
        return set
    }

    private fun saveSeenIds(context: Context, seen: LinkedHashSet<String>) {
        val trimmed = seen.toList().takeLast(200)
        context.getSharedPreferences(PREF_NOTIFS, Context.MODE_PRIVATE)
            .edit()
            .putString(KEY_SEEN_IDS, trimmed.joinToString(","))
            .apply()
    }
}
