package com.smanbenlutu.portal.feature.academic

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.Refresh
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.ViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewModelScope
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.designsystem.components.OfflineModeBanner
import com.smanbenlutu.portal.designsystem.components.SmanCard
import com.smanbenlutu.portal.designsystem.components.SmanTopBar
import com.smanbenlutu.portal.designsystem.components.StatusPill
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.domain.model.ScheduleDayGroup
import com.smanbenlutu.portal.domain.repository.DashboardRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class ScheduleUiState(
    val isLoading: Boolean = true,
    val days: List<ScheduleDayGroup> = emptyList(),
    val error: String? = null,
)

@HiltViewModel
class ScheduleViewModel @Inject constructor(
    private val dashboardRepository: DashboardRepository,
) : ViewModel() {
    private val _uiState = MutableStateFlow(ScheduleUiState())
    val uiState: StateFlow<ScheduleUiState> = _uiState.asStateFlow()

    init {
        refresh()
    }

    fun refresh() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = dashboardRepository.fetchWeeklySchedule()) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, days = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }
}

@Composable
fun AcademicOverviewScreen(
    onOpenInPortal: (title: String, path: String) -> Unit = { _, _ -> },
    onBack: () -> Unit,
    viewModel: ScheduleViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var selectedDay by remember(state.days) { mutableStateOf(state.days.firstOrNull()?.hari ?: "") }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Jadwal Mingguan",
                subtitle = "Terhubung Langsung ke Database Sekolah",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.refresh() }) {
                        Icon(Icons.Rounded.Refresh, contentDescription = "Segarkan", tint = Color.White)
                    }
                },
            )
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        if (state.isLoading && state.days.isEmpty()) {
            Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = SmanBenColors.BrandNavy)
            }
        } else {
            LazyColumn(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentPadding = PaddingValues(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp),
            ) {
                if (state.error != null) {
                    item {
                        OfflineModeBanner(visible = true, message = state.error ?: "Gagal memuat jadwal")
                    }
                }

                if (state.days.isEmpty()) {
                    item {
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Column(modifier = Modifier.padding(18.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                                Text("Belum Ada Jadwal Terdaftar", style = MaterialTheme.typography.titleSmall)
                                Text(
                                    "Slot jadwal pelajaran pada tahun ajaran aktif belum ditemukan untuk akun Anda.",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                        }
                    }
                } else {
                    item {
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            items(state.days) { d ->
                                FilterChip(
                                    selected = d.hari == selectedDay,
                                    onClick = { selectedDay = d.hari },
                                    label = { Text("${d.hari} (${d.items.size})") },
                                )
                            }
                        }
                    }

                    val activeItems = state.days.firstOrNull { it.hari == selectedDay }?.items
                        ?: state.days.firstOrNull()?.items.orEmpty()

                    items(activeItems) { item ->
                        SmanCard(
                            modifier = Modifier.fillMaxWidth(),
                            cornerRadius = 16.dp,
                            onClick = { onOpenInPortal(item.mapel, "/gtk/jurnal") },
                        ) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(14.dp),
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                StatusPill(
                                    text = "${item.jamMulai.take(5)} – ${item.jamSelesai.take(5)}",
                                    containerColor = SmanBenColors.BrandNavy.copy(alpha = 0.10f),
                                    contentColor = SmanBenColors.BrandNavy,
                                )
                                Spacer(Modifier.width(12.dp))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(item.mapel, style = MaterialTheme.typography.titleSmall)
                                    val sub = item.kelas?.let { "Kelas $it" } ?: item.guru ?: "-"
                                    Text(
                                        sub,
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
