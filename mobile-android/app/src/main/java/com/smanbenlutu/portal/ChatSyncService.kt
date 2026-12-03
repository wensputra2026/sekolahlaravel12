package com.smanbenlutu.portal

import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.pm.ServiceInfo
import android.os.Build
import android.os.IBinder
import androidx.core.content.ContextCompat
import java.util.concurrent.Executors
import java.util.concurrent.ScheduledExecutorService
import java.util.concurrent.TimeUnit

/**
 * Lightweight background listener that polls `/api/mobile/notifications/poll` every 20 seconds
 * while the user is signed in, so GTK & Siswa receive loud native chat sound notifications
 * even when the APK is minimized or closed.
 */
class ChatSyncService : Service() {

    private var scheduler: ScheduledExecutorService? = null

    override fun onBind(intent: Intent?): IBinder? = null

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        if (!NotificationHelper.hasSavedSession(applicationContext)) {
            stopForegroundCompat()
            stopSelf()
            return START_NOT_STICKY
        }

        val notif = NotificationHelper.buildServiceNotification(applicationContext)
        try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
                startForeground(
                    SERVICE_NOTIF_ID,
                    notif,
                    ServiceInfo.FOREGROUND_SERVICE_TYPE_DATA_SYNC
                )
            } else {
                startForeground(SERVICE_NOTIF_ID, notif)
            }
        } catch (_: Exception) {
            stopSelf()
            return START_NOT_STICKY
        }

        startPollingLoop()
        return START_STICKY
    }

    private fun startPollingLoop() {
        if (scheduler != null && scheduler?.isShutdown == false) return
        val exec = Executors.newSingleThreadScheduledExecutor()
        exec.scheduleWithFixedDelay({
            try {
                if (!NotificationHelper.hasSavedSession(applicationContext)) {
                    stopSelf()
                } else {
                    NotificationHelper.pollAndNotify(applicationContext)
                }
            } catch (_: Exception) {
            }
        }, 2, 20, TimeUnit.SECONDS)
        scheduler = exec
    }

    override fun onTaskRemoved(rootIntent: Intent?) {
        super.onTaskRemoved(rootIntent)
        if (NotificationHelper.hasSavedSession(applicationContext)) {
            NotificationAlarmReceiver.scheduleNext(applicationContext, 8_000L)
        }
    }

    override fun onDestroy() {
        scheduler?.shutdownNow()
        scheduler = null
        super.onDestroy()
    }

    private fun stopForegroundCompat() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.N) {
            stopForeground(STOP_FOREGROUND_REMOVE)
        } else {
            @Suppress("DEPRECATION")
            stopForeground(true)
        }
    }

    companion object {
        private const val SERVICE_NOTIF_ID = 9001

        fun start(context: Context) {
            if (!NotificationHelper.hasSavedSession(context)) return
            try {
                val intent = Intent(context, ChatSyncService::class.java)
                ContextCompat.startForegroundService(context, intent)
            } catch (_: Exception) {
                // On Android 12+ background start restrictions, AlarmManager + WorkManager handle fallback cleanly
            }
        }

        fun stop(context: Context) {
            try {
                context.stopService(Intent(context, ChatSyncService::class.java))
            } catch (_: Exception) {
            }
        }
    }
}
