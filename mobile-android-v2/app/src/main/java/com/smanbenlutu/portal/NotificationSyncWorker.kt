package com.smanbenlutu.portal

import android.Manifest
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.content.ContextCompat
import androidx.hilt.work.HiltWorker
import androidx.work.CoroutineWorker
import androidx.work.WorkerParameters
import com.smanbenlutu.portal.core.datastore.SessionStorage
import com.smanbenlutu.portal.core.network.SmanBenApiService
import dagger.assisted.Assisted
import dagger.assisted.AssistedInject

@HiltWorker
class NotificationSyncWorker @AssistedInject constructor(
    @Assisted private val context: Context,
    @Assisted workerParams: WorkerParameters,
    private val api: SmanBenApiService,
    private val storage: SessionStorage,
) : CoroutineWorker(context, workerParams) {

    override suspend fun doWork(): Result {
        if (storage.getAccessToken().isNullOrBlank()) return Result.success()
        return runCatching {
            val res = api.notifications()
            val unread = res.data?.items.orEmpty().filter { !it.isRead }
            val seen = storage.getSeenNotificationIds()
            val fresh = unread.filter { !seen.contains(it.id.toString()) }
            if (fresh.isNotEmpty()) {
                showNotifications(fresh.map { it.id.toString() to (it.title to it.body) })
                storage.markNotificationsSeen(fresh.map { it.id.toString() })
            }
            Result.success()
        }.getOrElse { Result.retry() }
    }

    private fun showNotifications(items: List<Pair<String, Pair<String, String>>>) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
            ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            return
        }
        val nm = context.getSystemService(NotificationManager::class.java) ?: return
        val pi = PendingIntent.getActivity(
            context,
            0,
            Intent(context, MainActivity::class.java),
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )
        items.take(3).forEachIndexed { idx, (_, pair) ->
            val notif = NotificationCompat.Builder(context, SmanBenApp.CHANNEL_ALERTS)
                .setSmallIcon(R.drawable.ic_stat_notification)
                .setContentTitle(pair.first)
                .setContentText(pair.second)
                .setAutoCancel(true)
                .setContentIntent(pi)
                .build()
            nm.notify(2000 + idx, notif)
        }
    }
}
