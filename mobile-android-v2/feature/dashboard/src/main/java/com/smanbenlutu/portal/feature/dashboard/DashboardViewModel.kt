package com.smanbenlutu.portal.feature.dashboard

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.domain.model.AppReleaseStatus
import com.smanbenlutu.portal.domain.model.AuthSession
import com.smanbenlutu.portal.domain.model.DashboardSummary
import com.smanbenlutu.portal.domain.model.InformasiFeed
import com.smanbenlutu.portal.domain.model.NotificationAlert
import com.smanbenlutu.portal.domain.model.ScheduleItem
import com.smanbenlutu.portal.domain.repository.AuthRepository
import com.smanbenlutu.portal.domain.repository.DashboardRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.async
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class DashboardUiState(
    val isLoading: Boolean = true,
    val isOffline: Boolean = false,
    val errorBanner: String? = null,
    val session: AuthSession? = null,
    val dashboard: DashboardSummary? = null,
    val informasi: InformasiFeed? = null,
    val notifications: List<NotificationAlert> = emptyList(),
    val appRelease: AppReleaseStatus? = null,
)

@HiltViewModel
class DashboardViewModel @Inject constructor(
    private val authRepository: AuthRepository,
    private val dashboardRepository: DashboardRepository,
) : ViewModel() {

    private val _uiState = MutableStateFlow(DashboardUiState())
    val uiState: StateFlow<DashboardUiState> = _uiState.asStateFlow()

    val cachedSchedules: StateFlow<List<ScheduleItem>> = dashboardRepository.observeCachedSchedules()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5_000), emptyList())

    init {
        refresh()
    }

    fun refresh() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorBanner = null) }
            val meDef = async { authRepository.fetchMe() }
            val dashDef = async { dashboardRepository.fetchDashboard() }
            val notifDef = async { dashboardRepository.fetchNotifications() }
            val infoDef = async { dashboardRepository.fetchInformasi() }
            val verDef = async { dashboardRepository.checkAppVersion() }

            val me = (meDef.await() as? AppResult.Success)?.data
            val dashRes = dashDef.await()
            val notifRes = notifDef.await()
            val infoRes = infoDef.await()
            val verRes = verDef.await()

            _uiState.update { cur ->
                cur.copy(
                    isLoading = false,
                    isOffline = dashRes is AppResult.Error,
                    errorBanner = (dashRes as? AppResult.Error)?.message,
                    session = me ?: cur.session,
                    dashboard = (dashRes as? AppResult.Success)?.data ?: cur.dashboard,
                    notifications = (notifRes as? AppResult.Success)?.data ?: cur.notifications,
                    informasi = (infoRes as? AppResult.Success)?.data ?: cur.informasi,
                    appRelease = (verRes as? AppResult.Success)?.data ?: cur.appRelease,
                )
            }
        }
    }

    fun switchRole(roleSlug: String) {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true) }
            when (val res = authRepository.switchRole(roleSlug)) {
                is AppResult.Success -> refresh()
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, errorBanner = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun markNotificationRead(item: NotificationAlert) {
        viewModelScope.launch {
            dashboardRepository.markNotificationRead(item.notifKey)
            _uiState.update { cur ->
                cur.copy(
                    notifications = cur.notifications.map { n ->
                        if (n.id == item.id && n.notifKey == item.notifKey) n.copy(isRead = true) else n
                    }
                )
            }
        }
    }

    fun logout(onLoggedOut: () -> Unit) {
        viewModelScope.launch {
            authRepository.logout()
            onLoggedOut()
        }
    }
}
