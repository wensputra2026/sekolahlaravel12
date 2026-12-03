package com.smanbenlutu.portal

import android.app.AlarmManager
import android.app.PendingIntent
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.os.Build
import java.util.concurrent.Executors

/**
 * Doze-resilient alarm backup firing every 2 minutes when the APK is closed or backgrounded,
 * ensuring chat messages and school alerts ring promptly even if OEM battery savers stop services.
 */
class NotificationAlarmReceiver : BroadcastReceiver() {

    override fun onReceive(context: Context, intent: Intent?) {
        val pendingResult = goAsync()
        Executors.newSingleThreadExecutor().execute {
            try {
                if (NotificationHelper.hasSavedSession(context)) {
                    NotificationHelper.pollAndNotify(context)
                    scheduleNext(context, INTERVAL_MS)
                }
            } catch (_: Exception) {
            } finally {
                pendingResult.finish()
            }
        }
    }

    companion object {
        private const val REQ_CODE = 9002
        private const val INTERVAL_MS = 120_000L // 2 minutes Doze-safe backup

        fun schedule(context: Context) {
            if (!NotificationHelper.hasSavedSession(context)) return
            scheduleNext(context, INTERVAL_MS)
        }

        fun scheduleNext(context: Context, delayMs: Long = INTERVAL_MS) {
            try {
                val am = context.getSystemService(Context.ALARM_SERVICE) as? AlarmManager ?: return
                val intent = Intent(context, NotificationAlarmReceiver::class.java)
                val pi = PendingIntent.getBroadcast(
                    context,
                    REQ_CODE,
                    intent,
                    PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
                )
                val triggerAt = System.currentTimeMillis() + delayMs
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                    am.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, triggerAt, pi)
                } else {
                    am.set(AlarmManager.RTC_WAKEUP, triggerAt, pi)
                }
            } catch (_: Exception) {
            }
        }

        fun cancel(context: Context) {
            try {
                val am = context.getSystemService(Context.ALARM_SERVICE) as? AlarmManager ?: return
                val intent = Intent(context, NotificationAlarmReceiver::class.java)
                val pi = PendingIntent.getBroadcast(
                    context,
                    REQ_CODE,
                    intent,
                    PendingIntent.FLAG_NO_CREATE or PendingIntent.FLAG_IMMUTABLE
                ) ?: return
                am.cancel(pi)
            } catch (_: Exception) {
            }
        }
    }
}
