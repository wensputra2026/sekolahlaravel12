package com.smanbenlutu.portal

import android.Manifest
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
 * Manages high-priority native Android notifications with monochrome status icon,
 * sound, vibration, and trusted-host URL validation.
 */
object NotificationHelper {

    const val CHANNEL_ID = "smanben_alerts_high_v1"
    private const val CHANNEL_NAME = "Notifikasi Sekolah (Suara & Prioritas Tinggi)"
    private const val PREF_NOTIFS = "smanben_notifs"
    private const val KEY_SEEN_IDS = "seen_ids_csv"

    fun ensureChannel(context: Context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val nm = context.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
        if (nm.getNotificationChannel(CHANNEL_ID) != null) return

        val soundUri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION)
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

    fun showNotification(
        context: Context,
        uniqueKey: String,
        title: String,
        body: String,
        targetPath: String? = null
    ) {
        ensureChannel(context)

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
            ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            return
        }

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

        val builder = NotificationCompat.Builder(context, CHANNEL_ID)
            .setSmallIcon(R.drawable.ic_stat_notification)
            .setColor(ContextCompat.getColor(context, R.color.brand_primary))
            .setLargeIcon(largeIcon)
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setCategory(NotificationCompat.CATEGORY_REMINDER)
            .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
            .setSound(soundUri)
            .setVibrate(longArrayOf(0, 350, 150, 350))
            .setDefaults(NotificationCompat.DEFAULT_LIGHTS)
            .setAutoCancel(true)
            .setContentIntent(pendingIntent)

        try {
            NotificationManagerCompat.from(context).notify(notifId, builder.build())
        } catch (_: SecurityException) {
            // Permission revoked at runtime
        }
    }

    /**
     * Fetches `/api/mobile/notifications/poll` using encrypted persisted session cookies
     * and rings once for each unseen notification.
     */
    fun pollAndNotify(context: Context) {
        val cookieHeader = resolveCookies(context)
        if (cookieHeader.isBlank()) return

        try {
            val url = URL("${BuildConfig.BASE_URL}/api/mobile/notifications/poll")
            val conn = (url.openConnection() as HttpURLConnection).apply {
                requestMethod = "GET"
                connectTimeout = 8000
                readTimeout = 8000
                setRequestProperty("Accept", "application/json")
                setRequestProperty("Cache-Control", "no-cache")
                setRequestProperty("Cookie", cookieHeader)
                setRequestProperty("User-Agent", "SMANBenlutuApp/${BuildConfig.VERSION_NAME}")
            }

            if (conn.responseCode != HttpURLConnection.HTTP_OK) {
                conn.disconnect()
                return
            }

            val bodyText = conn.inputStream.bufferedReader().use { it.readText() }
            conn.disconnect()

            val json = JSONObject(bodyText)
            if (!json.optBoolean("authenticated", false)) return

            val arr = json.optJSONArray("notifications") ?: return
            if (arr.length() == 0) return

            val seen = loadSeenIds(context)
            var changed = false

            for (i in 0 until arr.length()) {
                val item = arr.optJSONObject(i) ?: continue
                val id = item.optString("id", "").trim()
                val title = item.optString("title", "SMAN Benlutu Mobile").trim()
                val body = item.optString("body", "").trim()
                val targetUrl = item.optString("url", "/app").trim()

                if (id.isEmpty() || body.isEmpty() || seen.contains(id)) continue

                showNotification(context, id, title, body, targetUrl)
                seen.add(id)
                changed = true
            }

            if (changed) {
                saveSeenIds(context, seen)
            }
        } catch (_: Exception) {
            // Silent when offline or server temporarily unreachable
        }
    }

    private fun resolveCookies(context: Context): String {
        val encryptedCached = SecurePrefs.getAuthCookies(context)
        return try {
            val live = CookieManager.getInstance().getCookie(BuildConfig.BASE_URL).orEmpty()
            if (live.isNotBlank()) live else encryptedCached
        } catch (_: Exception) {
            encryptedCached
        }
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
