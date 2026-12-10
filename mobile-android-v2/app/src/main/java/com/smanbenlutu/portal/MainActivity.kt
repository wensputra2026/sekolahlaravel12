package com.smanbenlutu.portal

import android.content.Intent
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.runtime.*
import androidx.core.splashscreen.SplashScreen.Companion.installSplashScreen
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import com.smanbenlutu.portal.core.common.AppThemeMode
import com.smanbenlutu.portal.core.common.SessionEventBus
import com.smanbenlutu.portal.designsystem.theme.SmanBenTheme
import com.smanbenlutu.portal.domain.repository.AuthRepository
import com.smanbenlutu.portal.navigation.SmanBenNavHost
import com.smanbenlutu.portal.worker.NotificationSyncWorker
import dagger.hilt.android.AndroidEntryPoint
import kotlinx.coroutines.flow.MutableStateFlow
import javax.inject.Inject

@AndroidEntryPoint
class MainActivity : ComponentActivity() {

    @Inject
    lateinit var authRepository: AuthRepository

    private val incomingDeepLink = MutableStateFlow<Pair<String, String>?>(null)

    override fun onCreate(savedInstanceState: Bundle?) {
        installSplashScreen()
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        parseIntentTarget(intent)

        setContent {
            val themeMode by authRepository.themeMode.collectAsStateWithLifecycle(initialValue = AppThemeMode.SYSTEM)
            val deepLink by incomingDeepLink.collectAsStateWithLifecycle()
            var expiredNotice by remember { mutableStateOf<String?>(null) }

            LaunchedEffect(Unit) {
                SessionEventBus.sessionExpired.collect { reason ->
                    authRepository.logout()
                    expiredNotice = reason
                }
            }

            SmanBenTheme(themeMode = themeMode) {
                SmanBenNavHost(
                    sessionExpiredNotice = expiredNotice,
                    onConsumeExpiredNotice = { expiredNotice = null },
                    deepLinkTarget = deepLink,
                    onConsumeDeepLink = { incomingDeepLink.value = null },
                )
            }
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        parseIntentTarget(intent)
    }

    private fun parseIntentTarget(intent: Intent?) {
        if (intent == null) return
        val notifUrl = intent.getStringExtra(NotificationSyncWorker.EXTRA_TARGET_URL)?.trim()
        if (!notifUrl.isNullOrBlank()) {
            val title = intent.getStringExtra(NotificationSyncWorker.EXTRA_TARGET_TITLE)?.trim().orEmpty()
            incomingDeepLink.value = title to notifUrl
            return
        }

        val data = intent.data
        if (data != null && data.scheme == "smanben" && data.host == "open") {
            val path = data.path?.trim().orEmpty()
            if (path.isNotBlank()) {
                incomingDeepLink.value = "Portal Sekolah" to path
            }
        }
    }
}
