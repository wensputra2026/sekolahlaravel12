package com.smanbenlutu.portal.feature.auth

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.domain.model.AuthSession
import com.smanbenlutu.portal.domain.repository.AuthRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class AuthUiState(
    val isLoading: Boolean = false,
    val session: AuthSession? = null,
    val errorMessage: String? = null,
    val isCheckingSession: Boolean = true,
)

@HiltViewModel
class AuthViewModel @Inject constructor(
    private val authRepository: AuthRepository,
) : ViewModel() {

    private val _uiState = MutableStateFlow(AuthUiState())
    val uiState: StateFlow<AuthUiState> = _uiState.asStateFlow()

    init {
        checkExistingSession()
    }

    fun checkExistingSession() {
        viewModelScope.launch {
            _uiState.update { it.copy(isCheckingSession = true, errorMessage = null) }
            when (val res = authRepository.fetchMe()) {
                is AppResult.Success -> _uiState.update {
                    it.copy(isCheckingSession = false, session = res.data)
                }
                else -> _uiState.update {
                    it.copy(isCheckingSession = false, session = null)
                }
            }
        }
    }

    fun login(loginInput: String, password: String, onSuccess: (AuthSession) -> Unit) {
        if (loginInput.isBlank() || password.isBlank()) {
            _uiState.update { it.copy(errorMessage = "Username/NISN/NIP dan kata sandi wajib diisi.") }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val res = authRepository.login(loginInput, password)) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isLoading = false, session = res.data) }
                    onSuccess(res.data)
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoading = false, errorMessage = res.message)
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun selectRole(roleSlug: String, onSwitched: (String) -> Unit) {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val res = authRepository.switchRole(roleSlug)) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isLoading = false) }
                    onSwitched(res.data)
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoading = false, errorMessage = res.message)
                }
                AppResult.Loading -> Unit
            }
        }
    }
}
