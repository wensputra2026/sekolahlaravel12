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
import java.net.HttpURLConnection
import java.net.URL
import java.util.concurrent.Executors

/**
 * Checks Laravel endpoint `/api/mobile/version` on app launch.
 * When server `version_code` > `BuildConfig.VERSION_CODE`, prompts the user
 * and downloads + installs the new APK automatically via Android DownloadManager.
 */
class AppUpdateManager(private val activity: Activity) {

    private val executor = Executors.newSingleThreadExecutor()
    private var activeDownloadId: Long = -1L
    private var pendingApkFile: File? = null
    private var receiverRegistered = false

    private val downloadReceiver = object : BroadcastReceiver() {
        override fun onReceive(context: Context, intent: Intent) {
            val id = intent.getLongExtra(DownloadManager.EXTRA_DOWNLOAD_ID, -1L)
            if (id != activeDownloadId || id == -1L) return
            unregisterReceiverSafe()

            val apkFile = pendingApkFile
            if (apkFile != null && apkFile.exists() && apkFile.length() > 0) {
                launchApkInstaller(apkFile)
            } else {
                Toast.makeText(
                    activity,
                    "Unduhan pembaruan gagal. Silakan coba lagi.",
                    Toast.LENGTH_LONG
                ).show()
            }
        }
    }

    fun checkForUpdate() {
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
                    return@execute
                }

                val body = conn.inputStream.bufferedReader().use { it.readText() }
                conn.disconnect()

                val json = JSONObject(body)
                val hasApk = json.optBoolean("has_apk", false)
                val serverCode = json.optInt("version_code", 0)
                val versionName = json.optString("version_name", "")
                val apkUrl = json.optString("apk_url", "")
                val changelog = json.optString("changelog", "Pembaruan fitur dan peningkatan performa.")
                val forceUpdate = json.optBoolean("force_update", false)

                if (hasApk && apkUrl.isNotBlank() && serverCode > BuildConfig.VERSION_CODE) {
                    activity.runOnUiThread {
                        if (!activity.isFinishing && !activity.isDestroyed) {
                            showUpdateDialog(versionName, serverCode, apkUrl, changelog, forceUpdate)
                        }
                    }
                }
            } catch (_: Exception) {
                // Silent failure when offline or endpoint unreachable
            }
        }
    }

    private fun showUpdateDialog(
        versionName: String,
        versionCode: Int,
        apkUrl: String,
        changelog: String,
        forceUpdate: Boolean
    ) {
        val builder = AlertDialog.Builder(activity)
            .setTitle("Pembaruan Tersedia (v$versionName)")
            .setMessage("Versi terbaru aplikasi Portal SMAN Benlutu sudah tersedia.\n\nCatatan pembaruan:\n$changelog")
            .setCancelable(!forceUpdate)
            .setPositiveButton("Perbarui Sekarang") { _, _ ->
                startDownloadAndInstall(apkUrl, versionName, versionCode)
            }

        if (!forceUpdate) {
            builder.setNegativeButton("Nanti", null)
        }

        builder.show()
    }

    private fun startDownloadAndInstall(apkUrl: String, versionName: String, versionCode: Int) {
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

            val request = DownloadManager.Request(Uri.parse(apkUrl)).apply {
                setTitle("Memperbarui Portal SMAN Benlutu v$versionName")
                setDescription("Mengunduh paket pembaruan aplikasi...")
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
        } catch (e: Exception) {
            // Fallback: open download page in default browser
            val fallback = Intent(Intent.ACTION_VIEW, Uri.parse("${BuildConfig.BASE_URL}/download-apk"))
            activity.startActivity(fallback)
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
