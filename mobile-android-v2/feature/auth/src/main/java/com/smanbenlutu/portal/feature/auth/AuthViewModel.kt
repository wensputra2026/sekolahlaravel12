package com.smanbenlutu.portal.feature.auth

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.domain.model.RoleOption
import com.smanbenlutu.portal.domain.model.SessionInfo
import com.smanbenlutu.portal.domain.repository.AuthRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class AuthUiState(
    val isCheckingSession: Boolean = true,
    val isLoading: Boolean = false,
    val isAuthenticated: Boolean = false,
    val session: SessionInfo? = null,
    val errorMessage: String? = null,
    val availableRoles: List<RoleOption> = emptyList(),
)

@HiltViewModel
class AuthViewModel @Inject constructor(
    private val authRepository: AuthRepository,
) : ViewModel() {

    private val _uiState = MutableStateFlow(AuthUiState())
    val uiState: StateFlow<AuthUiState> = _uiState.asStateFlow()

    fun checkExistingSession(onAuthenticated: (needsRolePicker: Boolean) -> Unit, onUnauthenticated: () -> Unit) {
        viewModelScope.launch {
            _uiState.update { it.copy(isCheckingSession = true, errorMessage = null) }
            val hasStoredToken = authRepository.hydrateSession()
            if (!hasStoredToken) {
                _uiState.update { it.copy(isCheckingSession = false, isAuthenticated = false) }
                onUnauthenticated()
                return@launch
            }

            when (val me = authRepository.fetchMe()) {
                is AppResult.Success -> {
                    _uiState.update {
                        it.copy(
                            isCheckingSession = false,
                            isAuthenticated = true,
                            session = me.data,
                            availableRoles = me.data.availableRoles,
                        )
                    }
                    onAuthenticated(false)
                }
                is AppResult.Error -> {
                    // Distinguish auth rejection from temporary offline state
                    val isAuthError = me.message.contains("Sesi", ignoreCase = true) ||
                        me.message.contains("401", ignoreCase = true)
                    if (isAuthError) {
                        authRepository.logout()
                        _uiState.update { it.copy(isCheckingSession = false, isAuthenticated = false) }
                        onUnauthenticated()
                    } else {
                        // Offline with valid encrypted local token -> allow offline access to cached dashboard/schedules
                        _uiState.update { it.copy(isCheckingSession = false, isAuthenticated = true) }
                        onAuthenticated(false)
                    }
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadRoles() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val res = authRepository.fetchMe()) {
                is AppResult.Success -> _uiState.update {
                    it.copy(
                        isLoading = false,
                        session = res.data,
                        availableRoles = res.data.availableRoles,
                    )
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoading = false, errorMessage = res.message)
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun login(loginInput: String, password: String, rememberSession: Boolean, onSuccess: (needsRolePicker: Boolean) -> Unit) {
        val cleanLogin = loginInput.trim()
        if (cleanLogin.isEmpty() || password.isBlank()) {
            _uiState.update { it.copy(errorMessage = "Masukkan NISN/NIP/Email dan kata sandi Anda.") }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val res = authRepository.login(cleanLogin, password, rememberSession)) {
                is AppResult.Success -> {
                    val info = res.data
                    val needsPicker = info.availableRoles.size > 1 && info.user.baseRole != "admin"
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            isAuthenticated = true,
                            session = info,
                            availableRoles = info.availableRoles,
                        )
                    }
                    onSuccess(needsPicker)
                }
                is AppResult.Error -> {
                    _uiState.update { it.copy(isLoading = false, errorMessage = res.message) }
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun selectRole(slug: String, onComplete: () -> Unit) {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val res = authRepository.switchRole(slug)) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isLoading = false, session = res.data) }
                    onComplete()
                }
                is AppResult.Error -> {
                    _uiState.update { it.copy(isLoading = false, errorMessage = res.message) }
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun clearError() {
        _uiState.update { it.copy(errorMessage = null) }
    }
}
