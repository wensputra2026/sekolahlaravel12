package com.smanbenlutu.portal

import android.app.Activity
import android.app.DownloadManager
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.net.Uri
import android.os.Build
import android.os.Environment
import android.provider.Settings
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.core.content.FileProvider
import org.json.JSONObject
import java.io.File
import java.io.FileInputStream
import java.net.HttpURLConnection
import java.net.URL
import java.security.MessageDigest
import java.util.concurrent.Executors

/**
 * Checks Laravel endpoint `/api/mobile/version` on app launch.
 * Verifies HTTPS host & SHA-256 checksum of downloaded APK before invoking installer.
 */
class AppUpdateManager(
    private val activity: Activity,
    private val onUpdateAvailable: ((UpdateInfo) -> Unit)? = null
) {

    data class UpdateInfo(
        val versionName: String,
        val versionCode: Int,
        val apkUrl: String,
        val sha256: String,
        val sizeHuman: String,
        val changelog: String,
        val forceUpdate: Boolean
    )

    private val executor = Executors.newSingleThreadExecutor()
    private var activeDownloadId: Long = -1L
    private var pendingApkFile: File? = null
    private var expectedSha256: String = ""
    private var receiverRegistered = false
    private var activeDialog: AlertDialog? = null
    @Volatile
    private var latestUpdateInfo: UpdateInfo? = null

    private val downloadReceiver = object : BroadcastReceiver() {
        override fun onReceive(context: Context, intent: Intent) {
            val id = intent.getLongExtra(DownloadManager.EXTRA_DOWNLOAD_ID, -1L)
            if (id != activeDownloadId || id == -1L) return
            unregisterReceiverSafe()

            val apkFile = pendingApkFile
            val requiredHash = expectedSha256
            if (apkFile == null || !apkFile.exists() || apkFile.length() <= 0L) {
                Toast.makeText(activity, "Unduhan pembaruan gagal. Silakan coba lagi.", Toast.LENGTH_LONG).show()
                return
            }

            executor.execute {
                val hashOk = requiredHash.isBlank() || computeSha256(apkFile).equals(requiredHash, ignoreCase = true)
                activity.runOnUiThread {
                    if (activity.isFinishing || activity.isDestroyed) return@runOnUiThread
                    if (hashOk) {
                        launchApkInstaller(apkFile)
                    } else {
                        apkFile.delete()
                        Toast.makeText(
                            activity,
                            "Verifikasi keamanan APK (SHA-256) gagal. File dihapus demi keamanan.",
                            Toast.LENGTH_LONG
                        ).show()
                    }
                }
            }
        }
    }

    fun checkForUpdate(manual: Boolean = false) {
        executor.execute {
            try {
                val url = URL("${BuildConfig.BASE_URL}/api/mobile/version")
                val conn = (url.openConnection() as HttpURLConnection).apply {
                    requestMethod = "GET"
                    connectTimeout = 8000
                    readTimeout = 8000
                    setRequestProperty("Accept", "application/json")
                    setRequestProperty("Cache-Control", "no-cache")
                }

                if (conn.responseCode != HttpURLConnection.HTTP_OK) {
                    conn.disconnect()
                    if (manual) {
                        activity.runOnUiThread {
                            Toast.makeText(activity, "Gagal mengecek pembaruan. Coba lagi nanti.", Toast.LENGTH_SHORT).show()
                        }
                    }
                    return@execute
                }

                val body = conn.inputStream.bufferedReader().use { it.readText() }
                conn.disconnect()

                val json = JSONObject(body)
                val hasApk = json.optBoolean("has_apk", false)
                val serverCode = json.optInt("version_code", 0)
                val versionName = json.optString("version_name", "")
                val apkUrl = json.optString("apk_url", "")
                val sha256 = json.optString("sha256", "").trim()
                val sizeHuman = json.optString("file_size_human", "").trim()
                val changelog = json.optString("changelog", "Pembaruan fitur dan peningkatan performa.")
                val forceUpdate = json.optBoolean("force_update", false)

                if (hasApk && isTrustedApkUrl(apkUrl) && serverCode > BuildConfig.VERSION_CODE) {
                    val info = UpdateInfo(versionName, serverCode, apkUrl, sha256, sizeHuman, changelog, forceUpdate)
                    latestUpdateInfo = info
                    NotificationHelper.notifyAppUpdateIfNew(activity.applicationContext, versionName, serverCode)
                    activity.runOnUiThread {
                        if (!activity.isFinishing && !activity.isDestroyed) {
                            onUpdateAvailable?.invoke(info)
                            showUpdateDialog(info)
                        }
                    }
                } else if (manual) {
                    activity.runOnUiThread {
                        if (!activity.isFinishing && !activity.isDestroyed) {
                            Toast.makeText(
                                activity,
                                "Aplikasi sudah versi terbaru (v${BuildConfig.VERSION_NAME} Build ${BuildConfig.VERSION_CODE}).",
                                Toast.LENGTH_LONG
                            ).show()
                        }
                    }
                }
            } catch (_: Exception) {
                if (manual) {
                    activity.runOnUiThread {
                        Toast.makeText(activity, "Tidak dapat terhubung ke server untuk cek pembaruan.", Toast.LENGTH_SHORT).show()
                    }
                }
            }
        }
    }

    fun promptLatestUpdateIfAvailable() {
        val info = latestUpdateInfo
        if (info != null) {
            activity.runOnUiThread {
                if (!activity.isFinishing && !activity.isDestroyed) {
                    showUpdateDialog(info)
                }
            }
        } else {
            checkForUpdate(manual = true)
        }
    }

    private fun isTrustedApkUrl(apkUrl: String): Boolean {
        if (apkUrl.isBlank()) return false
        val parsed = Uri.parse(apkUrl)
        val baseHost = Uri.parse(BuildConfig.BASE_URL).host.orEmpty()
        return parsed.scheme.equals("https", ignoreCase = true) &&
            parsed.host.equals(baseHost, ignoreCase = true)
    }

    private fun showUpdateDialog(info: UpdateInfo) {
        if (activeDialog?.isShowing == true) return
        val sizeSuffix = if (info.sizeHuman.isNotBlank()) " (${info.sizeHuman})" else ""
        val message = buildString {
            append("Versi terpasang : v${BuildConfig.VERSION_NAME} (Build ${BuildConfig.VERSION_CODE})\n")
            append("Versi terbaru   : v${info.versionName} (Build ${info.versionCode})$sizeSuffix\n\n")
            append("Catatan pembaruan:\n${info.changelog}")
        }
        val builder = AlertDialog.Builder(activity)
            .setTitle("Pembaruan Tersedia v${info.versionName}")
            .setMessage(message)
            .setCancelable(!info.forceUpdate)
            .setPositiveButton("Perbarui Sekarang") { _, _ ->
                startDownloadAndInstall(info.apkUrl, info.versionName, info.versionCode, info.sha256)
            }

        if (!info.forceUpdate) {
            builder.setNegativeButton("Nanti", null)
        }

        activeDialog = builder.create().also { dlg ->
            dlg.setOnDismissListener { activeDialog = null }
            dlg.show()
        }
    }

    private fun startDownloadAndInstall(apkUrl: String, versionName: String, versionCode: Int, sha256: String) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O && !activity.packageManager.canRequestPackageInstalls()) {
            Toast.makeText(
                activity,
                "Izinkan 'Pasang aplikasi tidak dikenal' untuk melanjutkan pembaruan otomatis.",
                Toast.LENGTH_LONG
            ).show()
            val settingsIntent = Intent(
                Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES,
                Uri.parse("package:${activity.packageName}")
            )
            activity.startActivity(settingsIntent)
            return
        }

        try {
            val fileName = "SMAN-Benlutu-update-v${versionName}-b${versionCode}.apk"
            val downloadDir = activity.getExternalFilesDir(Environment.DIRECTORY_DOWNLOADS)
            val targetFile = File(downloadDir, fileName)
            if (targetFile.exists()) {
                targetFile.delete()
            }
            pendingApkFile = targetFile
            expectedSha256 = sha256

            val request = DownloadManager.Request(Uri.parse(apkUrl)).apply {
                setTitle("Memperbarui SMAN Benlutu v$versionName")
                setDescription("Mengunduh paket pembaruan terverifikasi...")
                setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                setMimeType("application/vnd.android.package-archive")
                setDestinationInExternalFilesDir(activity, Environment.DIRECTORY_DOWNLOADS, fileName)
            }

            val dm = activity.getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager
            registerReceiverSafe()
            activeDownloadId = dm.enqueue(request)

            Toast.makeText(
                activity,
                "Mengunduh pembaruan v$versionName... Mohon tunggu.",
                Toast.LENGTH_LONG
            ).show()
        } catch (_: Exception) {
            val fallback = Intent(Intent.ACTION_VIEW, Uri.parse("${BuildConfig.BASE_URL}/download-apk"))
            activity.startActivity(fallback)
        }
    }

    private fun computeSha256(file: File): String {
        return try {
            val digest = MessageDigest.getInstance("SHA-256")
            FileInputStream(file).use { fis ->
                val buffer = ByteArray(8192)
                var read: Int
                while (fis.read(buffer).also { read = it } != -1) {
                    digest.update(buffer, 0, read)
                }
            }
            digest.digest().joinToString("") { "%02x".format(it) }
        } catch (_: Exception) {
            ""
        }
    }

    private fun launchApkInstaller(apkFile: File) {
        try {
            val apkUri = FileProvider.getUriForFile(
                activity,
                "${activity.packageName}.fileprovider",
                apkFile
            )
            val installIntent = Intent(Intent.ACTION_VIEW).apply {
                setDataAndType(apkUri, "application/vnd.android.package-archive")
                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
            }
            activity.startActivity(installIntent)
        } catch (_: Exception) {
            Toast.makeText(
                activity,
                "Gagal membuka pemasang otomatis. Silakan unduh dari browser.",
                Toast.LENGTH_LONG
            ).show()
        }
    }

    private fun registerReceiverSafe() {
        if (receiverRegistered) return
        val filter = IntentFilter(DownloadManager.ACTION_DOWNLOAD_COMPLETE)
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            activity.registerReceiver(downloadReceiver, filter, Context.RECEIVER_EXPORTED)
        } else {
            @Suppress("DEPRECATION")
            activity.registerReceiver(downloadReceiver, filter)
        }
        receiverRegistered = true
    }

    fun cleanup() {
        unregisterReceiverSafe()
        executor.shutdownNow()
    }

    private fun unregisterReceiverSafe() {
        if (!receiverRegistered) return
        try {
            activity.unregisterReceiver(downloadReceiver)
        } catch (_: Exception) {
        }
        receiverRegistered = false
    }
}
