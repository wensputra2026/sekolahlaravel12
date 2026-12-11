package com.smanbenlutu.portal.feature.dashboard

import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.provider.Settings
import androidx.core.content.FileProvider
import com.smanbenlutu.portal.core.common.UrlSecurityValidator
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import java.io.File
import java.io.FileOutputStream
import java.net.HttpURLConnection
import java.net.URL
import java.security.MessageDigest

/**
 * Direct In-App APK Auto-Updater:
 * Downloads the verified APK directly inside the app with live progress
 * and launches Android's native Package Installer without opening an external browser.
 */
object InAppApkUpdater {

    suspend fun downloadAndInstall(
        context: Context,
        apkUrl: String,
        expectedSha256: String? = null,
        onProgress: (progress: Float, statusText: String) -> Unit,
    ): Result<String> = withContext(Dispatchers.IO) {
        runCatching {
            if (!UrlSecurityValidator.isTrustedApkDownloadUrl(apkUrl)) {
                error("URL pembaruan APK tidak berasal dari domain resmi sekolah.")
            }

            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O && !context.packageManager.canRequestPackageInstalls()) {
                withContext(Dispatchers.Main) {
                    val permIntent = Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES).apply {
                        data = Uri.parse("package:${context.packageName}")
                        addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                    }
                    runCatching { context.startActivity(permIntent) }
                }
                error("Aktifkan izin 'Instal aplikasi dari sumber ini' di Pengaturan, lalu ketuk Perbarui lagi.")
            }

            withContext(Dispatchers.Main) { onProgress(0.02f, "Menghubungkan ke server pembaruan...") }

            val updatesDir = File(context.cacheDir, "apk_updates").apply { mkdirs() }
            val outFile = File(updatesDir, "smanben-update.apk")
            if (outFile.exists()) outFile.delete()

            val conn = (URL(apkUrl).openConnection() as HttpURLConnection).apply {
                connectTimeout = 20_000
                readTimeout = 30_000
                instanceFollowRedirects = true
                setRequestProperty("User-Agent", "SMANBenlutuMobile/2.0")
            }

            try {
                conn.connect()
                if (conn.responseCode !in 200..299) {
                    error("Server mengembalikan kode HTTP ${conn.responseCode}.")
                }
                val totalBytes = conn.contentLengthLong.coerceAtLeast(-1L)
                val digest = MessageDigest.getInstance("SHA-256")
                var downloaded = 0L
                var lastEmit = 0L

                conn.inputStream.use { input ->
                    FileOutputStream(outFile).use { output ->
                        val buffer = ByteArray(16 * 1024)
                        while (true) {
                            val n = input.read(buffer)
                            if (n <= 0) break
                            output.write(buffer, 0, n)
                            digest.update(buffer, 0, n)
                            downloaded += n
                            val now = System.currentTimeMillis()
                            if (now - lastEmit >= 120L) {
                                lastEmit = now
                                val mb = downloaded / (1024f * 1024f)
                                val pct = if (totalBytes > 0L) (downloaded.toFloat() / totalBytes.toFloat()).coerceIn(0f, 1f) else 0.5f
                                val label = if (totalBytes > 0L) {
                                    String.format("Mengunduh pembaruan %.0f%% (%.1f MB)...", pct * 100f, mb)
                                } else {
                                    String.format("Mengunduh pembaruan %.1f MB...", mb)
                                }
                                withContext(Dispatchers.Main) { onProgress(pct, label) }
                            }
                        }
                    }
                }

                if (!expectedSha256.isNullOrBlank()) {
                    val actualHex = digest.digest().joinToString("") { "%02x".format(it) }
                    if (!actualHex.equals(expectedSha256.trim(), ignoreCase = true)) {
                        outFile.delete()
                        error("Verifikasi integritas SHA-256 pembaruan gagal. Unduhan dibatalkan demi keamanan.")
                    }
                }
            } finally {
                conn.disconnect()
            }

            withContext(Dispatchers.Main) { onProgress(1f, "Membuka pemasang pembaruan Android...") }

            val apkUri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", outFile)
            val installIntent = Intent(Intent.ACTION_VIEW).apply {
                setDataAndType(apkUri, "application/vnd.android.package-archive")
                addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            }
            withContext(Dispatchers.Main) {
                context.startActivity(installIntent)
            }
            "Pembaruan siap dipasang. Ketuk 'Perbarui / Instal' pada dialog sistem Android."
        }
    }
}
