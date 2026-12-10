package com.smanbenlutu.portal.feature.guruwali

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.domain.model.CatatanNote
import com.smanbenlutu.portal.domain.model.GuruWaliSummary
import com.smanbenlutu.portal.domain.model.MenteeStudent
import com.smanbenlutu.portal.domain.repository.GuruWaliRepository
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

data class GuruWaliUiState(
    val isLoading: Boolean = true,
    val isSubmitting: Boolean = false,
    val isOffline: Boolean = false,
    val summary: GuruWaliSummary? = null,
    val mentees: List<MenteeStudent> = emptyList(),
    val selectedNotes: List<CatatanNote> = emptyList(),
    val canWriteSelected: Boolean = false,
    val feedbackMessage: String? = null,
    val isErrorFeedback: Boolean = false,
)

@HiltViewModel
class GuruWaliViewModel @Inject constructor(
    private val repository: GuruWaliRepository,
) : ViewModel() {

    private val _uiState = MutableStateFlow(GuruWaliUiState())
    val uiState: StateFlow<GuruWaliUiState> = _uiState.asStateFlow()

    val cachedMentees: StateFlow<List<MenteeStudent>> = repository.observeCachedMentees()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5_000), emptyList())

    init {
        refresh()
    }

    fun refresh() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, feedbackMessage = null) }
            val sumDef = async { repository.fetchSummary() }
            val stuDef = async { repository.fetchMentees() }
            val sumRes = sumDef.await()
            val stuRes = stuDef.await()
            _uiState.update { cur ->
                cur.copy(
                    isLoading = false,
                    isOffline = sumRes is AppResult.Error || stuRes is AppResult.Error,
                    summary = (sumRes as? AppResult.Success)?.data ?: cur.summary,
                    mentees = (stuRes as? AppResult.Success)?.data ?: cur.mentees,
                )
            }
        }
    }

    fun loadStudentCatatan(siswaId: Long) {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, feedbackMessage = null) }
            when (val res = repository.fetchStudentCatatan(siswaId)) {
                is AppResult.Success -> _uiState.update {
                    it.copy(
                        isLoading = false,
                        canWriteSelected = res.data.first,
                        selectedNotes = res.data.second,
                    )
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoading = false, feedbackMessage = res.message, isErrorFeedback = true)
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun submitCatatan(
        siswaId: Long,
        tanggal: String,
        topik: String,
        tugasKe: Int,
        metode: String,
        permasalahan: String,
        solusi: String,
        statusTindakLanjut: String,
        visibilitasSiswa: Boolean,
    ) {
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, feedbackMessage = null) }
            when (
                val res = repository.createCatatan(
                    siswaId = siswaId,
                    tanggal = tanggal,
                    topik = topik,
                    tugasKe = tugasKe,
                    metode = metode,
                    permasalahan = permasalahan,
                    solusiTindakan = solusi,
                    statusTindakLanjut = statusTindakLanjut,
                    visibilitasSiswa = visibilitasSiswa,
                )
            ) {
                is AppResult.Success -> {
                    _uiState.update {
                        it.copy(
                            isSubmitting = false,
                            feedbackMessage = "Catatan pendampingan berhasil disimpan.",
                            isErrorFeedback = false,
                        )
                    }
                    loadStudentCatatan(siswaId)
                    refresh()
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isSubmitting = false, feedbackMessage = res.message, isErrorFeedback = true)
                }
                AppResult.Loading -> Unit
            }
        }
    }
}
