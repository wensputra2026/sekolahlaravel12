package com.smanbenlutu.portal.feature.dashboard

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.common.AppThemeMode
import com.smanbenlutu.portal.core.common.PortalMemoryCache
import com.smanbenlutu.portal.domain.model.*
import com.smanbenlutu.portal.domain.repository.AuthRepository
import com.smanbenlutu.portal.domain.repository.DashboardRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.*
import kotlinx.coroutines.launch
import javax.inject.Inject

data class DashboardUiState(
    val isLoading: Boolean = true,
    val isOffline: Boolean = false,
    val errorMessage: String? = null,
    val dashboard: DashboardSnapshot? = null,
    val notifications: List<NotificationEntry> = emptyList(),
    val isLoadingNotifications: Boolean = false,
    val unreadNotifications: Int = 0,
    val informasi: InformasiFeed? = null,
    val isLoadingInformasi: Boolean = false,
    val releaseStatus: AppReleaseStatus? = null,
    val isCheckingUpdate: Boolean = false,
    val isDownloadingApk: Boolean = false,
    val apkDownloadProgress: Float = 0f,
    val apkDownloadStatus: String? = null,
    val settingsMessage: String? = null,
)

@HiltViewModel
class DashboardViewModel @Inject constructor(
    private val authRepository: AuthRepository,
    private val dashboardRepository: DashboardRepository,
) : ViewModel() {

    private val _uiState = MutableStateFlow(DashboardUiState())
    val uiState: StateFlow<DashboardUiState> = _uiState.asStateFlow()

    val themeMode: StateFlow<AppThemeMode> = authRepository.themeMode
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5_000), AppThemeMode.SYSTEM)

    val notificationsEnabled: StateFlow<Boolean> = authRepository.notificationsEnabled
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5_000), true)

    init {
        refreshDashboard()
        checkForUpdates(force = false)
        viewModelScope.launch {
            PortalMemoryCache.attendanceUpdated.collect {
                refreshDashboard()
            }
        }
    }

    /**
     * Performance-optimized startup: 1 single API call (/api/v2/dashboard)
     * instead of firing 5 redundant parallel requests on every open.
     */
    fun refreshDashboard() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val res = dashboardRepository.fetchDashboard()) {
                is AppResult.Success -> _uiState.update { cur ->
                    cur.copy(
                        isLoading = false,
                        isOffline = false,
                        dashboard = res.data,
                        unreadNotifications = res.data.unreadNotifications,
                    )
                }
                is AppResult.Error -> _uiState.update { cur ->
                    cur.copy(
                        isLoading = false,
                        isOffline = true,
                        errorMessage = if (cur.dashboard == null) res.message else null,
                    )
                }
                AppResult.Loading -> Unit
            }
        }
    }

    /**
     * Lazy-loads Berita, Pengumuman & Agenda only when the user actually visits the Informasi tab.
     */
    fun ensureInformasiLoaded(force: Boolean = false) {
        if (!force && _uiState.value.informasi != null) return
        viewModelScope.launch {
            _uiState.update { it.copy(isLoadingInformasi = true) }
            when (val res = dashboardRepository.fetchInformasi()) {
                is AppResult.Success -> _uiState.update {
                    it.copy(isLoadingInformasi = false, informasi = res.data)
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoadingInformasi = false)
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadNotifications() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoadingNotifications = true) }
            when (val res = dashboardRepository.fetchNotifications()) {
                is AppResult.Success -> _uiState.update {
                    it.copy(
                        isLoadingNotifications = false,
                        unreadNotifications = res.data.first,
                        notifications = res.data.second,
                    )
                }
                is AppResult.Error -> _uiState.update { it.copy(isLoadingNotifications = false) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun markNotificationRead(item: NotificationEntry) {
        if (item.isRead) return
        // Optimistic UI update
        _uiState.update { cur ->
            val updated = cur.notifications.map { if (it.id == item.id) it.copy(isRead = true) else it }
            cur.copy(
                notifications = updated,
                unreadNotifications = updated.count { !it.isRead },
            )
        }
        viewModelScope.launch {
            dashboardRepository.markNotificationRead(item.id.toString())
        }
    }

    fun markAllNotificationsRead() {
        _uiState.update { cur ->
            cur.copy(
                notifications = cur.notifications.map { it.copy(isRead = true) },
                unreadNotifications = 0,
            )
        }
        viewModelScope.launch {
            dashboardRepository.markAllNotificationsRead()
        }
    }

    fun checkForUpdates(force: Boolean) {
        viewModelScope.launch {
            if (force) _uiState.update { it.copy(isCheckingUpdate = true, settingsMessage = null) }
            when (val res = dashboardRepository.checkAppVersion(force = force)) {
                is AppResult.Success -> {
                    val status = res.data
                    _uiState.update { cur ->
                        cur.copy(
                            isCheckingUpdate = false,
                            releaseStatus = status ?: cur.releaseStatus,
                            settingsMessage = if (force) {
                                when {
                                    status == null -> "Aplikasi Anda sudah versi terbaru."
                                    status.hasUpdate -> "Pembaruan tersedia: v${status.latestVersionName} (Build ${status.latestVersionCode})."
                                    else -> "Aplikasi Anda sudah menggunakan versi terbaru (v${status.latestVersionName})."
                                }
                            } else cur.settingsMessage,
                        )
                    }
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(
                        isCheckingUpdate = false,
                        settingsMessage = if (force) res.message else it.settingsMessage,
                    )
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun startInAppApkUpdate(context: Context, apkUrl: String, sha256: String? = null) {
        if (_uiState.value.isDownloadingApk) return
        viewModelScope.launch {
            _uiState.update {
                it.copy(
                    isDownloadingApk = true,
                    apkDownloadProgress = 0.02f,
                    apkDownloadStatus = "Memulai unduhan pembaruan...",
                    settingsMessage = null,
                )
            }
            val result = InAppApkUpdater.downloadAndInstall(
                context = context,
                apkUrl = apkUrl,
                expectedSha256 = sha256,
                onProgress = { pct, label ->
                    _uiState.update { it.copy(apkDownloadProgress = pct, apkDownloadStatus = label) }
                },
            )
            result.fold(
                onSuccess = { msg ->
                    _uiState.update {
                        it.copy(
                            isDownloadingApk = false,
                            apkDownloadProgress = 1f,
                            apkDownloadStatus = null,
                            settingsMessage = msg,
                        )
                    }
                },
                onFailure = { err ->
                    _uiState.update {
                        it.copy(
                            isDownloadingApk = false,
                            apkDownloadProgress = 0f,
                            apkDownloadStatus = null,
                            settingsMessage = err.message ?: "Gagal mengunduh pembaruan aplikasi.",
                        )
                    }
                },
            )
        }
    }

    fun setThemeMode(mode: AppThemeMode) {
        viewModelScope.launch {
            authRepository.setThemeMode(mode)
        }
    }

    fun setNotificationsEnabled(enabled: Boolean) {
        viewModelScope.launch {
            authRepository.setNotificationsEnabled(enabled)
            _uiState.update {
                it.copy(
                    settingsMessage = if (enabled) "Pengingat notifikasi diaktifkan." else "Pengingat notifikasi dinonaktifkan."
                )
            }
        }
    }

    fun clearLocalCaches() {
        viewModelScope.launch {
            authRepository.clearLocalCaches()
            _uiState.update { it.copy(settingsMessage = "Cache lokal dan data sementara berhasil dibersihkan.") }
        }
    }

    fun logout(onComplete: () -> Unit) {
        viewModelScope.launch {
            authRepository.logout()
            onComplete()
        }
    }
}
