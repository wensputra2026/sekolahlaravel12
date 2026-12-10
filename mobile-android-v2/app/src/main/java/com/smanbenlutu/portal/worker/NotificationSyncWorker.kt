package com.smanbenlutu.portal.worker

import android.Manifest
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.ContextCompat
import androidx.hilt.work.HiltWorker
import androidx.work.CoroutineWorker
import androidx.work.WorkerParameters
import com.smanbenlutu.portal.MainActivity
import com.smanbenlutu.portal.R
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.datastore.SessionStorage
import com.smanbenlutu.portal.domain.repository.DashboardRepository
import dagger.assisted.Assisted
import dagger.assisted.AssistedInject

@HiltWorker
class NotificationSyncWorker @AssistedInject constructor(
    @Assisted private val appContext: Context,
    @Assisted params: WorkerParameters,
    private val sessionStorage: SessionStorage,
    private val dashboardRepository: DashboardRepository,
) : CoroutineWorker(appContext, params) {

    override suspend fun doWork(): Result {
        if (!sessionStorage.isNotificationsEnabled()) return Result.success()
        val token = sessionStorage.getAccessToken()
        if (token.isNullOrBlank()) return Result.success()

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
            ContextCompat.checkSelfPermission(appContext, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            return Result.success()
        }

        val res = dashboardRepository.fetchNotifications()
        if (res is AppResult.Success) {
            val seen = sessionStorage.getSeenNotificationIds()
            val fresh = res.data.second.filter { !it.isRead && it.notifKey !in seen }
            if (fresh.isNotEmpty()) {
                val nm = NotificationManagerCompat.from(appContext)
                fresh.take(4).forEach { item ->
                    val stableId = (item.notifKey.hashCode() and 0x7FFFFFFF).coerceAtLeast(1000)
                    val intent = Intent(appContext, MainActivity::class.java).apply {
                        flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP
                        putExtra(EXTRA_TARGET_URL, item.url.orEmpty())
                        putExtra(EXTRA_TARGET_TITLE, item.title)
                    }
                    val pi = PendingIntent.getActivity(
                        appContext,
                        stableId,
                        intent,
                        PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
                    )
                    val notif = NotificationCompat.Builder(appContext, CHANNEL_ALERTS)
                        .setSmallIcon(R.drawable.ic_stat_notification)
                        .setContentTitle(item.title)
                        .setContentText(item.body)
                        .setStyle(NotificationCompat.BigTextStyle().bigText(item.body))
                        .setPriority(NotificationCompat.PRIORITY_HIGH)
                        .setAutoCancel(true)
                        .setContentIntent(pi)
                        .build()
                    runCatching { nm.notify(stableId, notif) }
                }
                sessionStorage.markNotificationIdsSeen(fresh.map { it.notifKey }.toSet())
            }
        }
        return Result.success()
    }

    companion object {
        const val CHANNEL_ALERTS = "smanben_alerts_v2"
        const val UNIQUE_WORK_NAME = "smanben_notif_periodic_sync_v2"
        const val EXTRA_TARGET_URL = "smanben_target_url"
        const val EXTRA_TARGET_TITLE = "smanben_target_title"
    }
}
