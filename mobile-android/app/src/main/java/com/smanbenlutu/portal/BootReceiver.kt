package com.smanbenlutu.portal

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent

/**
 * Automatically restores background chat & school notification listeners after phone reboot or app update.
 */
class BootReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent?) {
        val action = intent?.action.orEmpty()
        if (action == Intent.ACTION_BOOT_COMPLETED ||
            action == Intent.ACTION_MY_PACKAGE_REPLACED ||
            action == "android.intent.action.QUICKBOOT_POWERON"
        ) {
            NotificationHelper.ensureChannel(context)
            NotificationWorker.schedule(context)
            if (NotificationHelper.hasSavedSession(context)) {
                NotificationAlarmReceiver.schedule(context)
                ChatSyncService.start(context)
            }
        }
    }
}
