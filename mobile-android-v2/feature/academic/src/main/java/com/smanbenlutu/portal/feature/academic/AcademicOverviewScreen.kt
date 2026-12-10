package com.smanbenlutu.portal.feature.academic

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.ViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewModelScope
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.designsystem.components.*
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing
import com.smanbenlutu.portal.domain.model.ScheduleSlot
import com.smanbenlutu.portal.domain.repository.AuthRepository
import com.smanbenlutu.portal.domain.repository.DashboardRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.*
import kotlinx.coroutines.launch
import java.time.DayOfWeek
import java.time.LocalDate
import javax.inject.Inject

data class AcademicUiState(
    val isLoading: Boolean = true,
    val isOffline: Boolean = false,
    val errorMessage: String? = null,
    val schedules: List<ScheduleSlot> = emptyList(),
)

@HiltViewModel
class AcademicViewModel @Inject constructor(
    private val dashboardRepository: DashboardRepository,
    authRepository: AuthRepository,
) : ViewModel() {

    private val _uiState = MutableStateFlow(AcademicUiState())
    val uiState: StateFlow<AcademicUiState> = _uiState.asStateFlow()

    val activeRole: StateFlow<String> = authRepository.activeRole
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5_000), "")

    val cachedSchedules: StateFlow<List<ScheduleSlot>> = dashboardRepository.observeCachedSchedules()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5_000), emptyList())

    init {
        refresh()
    }

    fun refresh() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val res = dashboardRepository.fetchJadwal()) {
                is AppResult.Success -> _uiState.update {
                    it.copy(isLoading = false, isOffline = false, schedules = res.data)
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoading = false, isOffline = true, errorMessage = res.message)
                }
                AppResult.Loading -> Unit
            }
        }
    }
}

private val DAYS_ORDER = listOf("Semua", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu")

private fun todayIndoDay(): String = when (runCatching { LocalDate.now().dayOfWeek }.getOrNull()) {
    DayOfWeek.MONDAY -> "Senin"
    DayOfWeek.TUESDAY -> "Selasa"
    DayOfWeek.WEDNESDAY -> "Rabu"
    DayOfWeek.THURSDAY -> "Kamis"
    DayOfWeek.FRIDAY -> "Jumat"
    DayOfWeek.SATURDAY -> "Sabtu"
    else -> "Semua"
}

@Composable
fun AcademicOverviewScreen(
    onOpenInPortal: (title: String, path: String) -> Unit,
    onBack: () -> Unit,
    viewModel: AcademicViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val cached by viewModel.cachedSchedules.collectAsStateWithLifecycle()
    val activeRole by viewModel.activeRole.collectAsStateWithLifecycle()
    val isSiswa = activeRole.equals("siswa", ignoreCase = true)

    val list = state.schedules.ifEmpty { cached }
    var selectedDay by remember { mutableStateOf(todayIndoDay()) }

    val filteredList = remember(list, selectedDay) {
        if (selectedDay == "Semua") list
        else list.filter { it.hari.equals(selectedDay, ignoreCase = true) }
    }
    val grouped = remember(filteredList) { filteredList.groupBy { it.hari } }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = if (isSiswa) "Jadwal Pelajaran" else "Jadwal Mengajar",
                subtitle = "Tahun Ajaran Aktif • ${list.size} sesi/minggu",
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
        LazyColumn(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding),
            contentPadding = PaddingValues(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            if (state.isOffline) {
                item { OfflineModeBanner(visible = true) }
            }

            // Day Filter Chips (auto-selected to today)
            item {
                LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                    items(DAYS_ORDER) { day ->
                        val count = if (day == "Semua") list.size else list.count { it.hari.equals(day, ignoreCase = true) }
                        val selected = selectedDay == day
                        FilterChip(
                            selected = selected,
                            onClick = { selectedDay = day },
                            label = {
                                Text(
                                    text = if (count > 0 && day != "Semua") "$day ($count)" else day,
                                    style = MaterialTheme.typography.labelMedium,
                                    fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
                                )
                            },
                            colors = FilterChipDefaults.filterChipColors(
                                selectedContainerColor = SmanBenColors.Navy900,
                                selectedLabelColor = Color.White,
                            ),
                        )
                    }
                }
            }

            if (state.isLoading && list.isEmpty()) {
                item { SmanLoadingState("Memuat jadwal akademik...") }
            } else if (filteredList.isEmpty()) {
                item {
                    SmanEmptyState(
                        icon = Icons.Rounded.EventBusy,
                        title = if (selectedDay == "Semua") "Jadwal Belum Tersedia" else "Tidak Ada Jadwal di Hari $selectedDay",
                        subtitle = if (selectedDay == "Semua") {
                            "Jadwal pelajaran belum dipublikasikan untuk tahun ajaran aktif."
                        } else {
                            "Pilih hari lain atau tab Semua untuk melihat seluruh jadwal mingguan."
                        },
                        actionLabel = if (selectedDay != "Semua") "Lihat Semua Hari" else "Muat Ulang",
                        onAction = {
                            if (selectedDay != "Semua") selectedDay = "Semua" else viewModel.refresh()
                        },
                    )
                }
            } else {
                grouped.forEach { (hari, slots) ->
                    item {
                        SmanSectionHeader(
                            title = hari,
                            subtitle = "${slots.size} sesi pembelajaran",
                            modifier = Modifier.padding(top = SmanSpacing.xs),
                        )
                    }
                    items(slots, key = { "${it.hari}_${it.id}_${it.jamMulai}" }) { slot ->
                        SmanCard(
                            modifier = Modifier.fillMaxWidth(),
                            onClick = {
                                val targetPath = if (isSiswa) "/siswa/materi" else "/gtk/jurnal"
                                val targetTitle = if (isSiswa) "Materi ${slot.mapel}" else "Jurnal ${slot.mapel}"
                                onOpenInPortal(targetTitle, targetPath)
                            },
                        ) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(SmanSpacing.md),
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                // Time Pill Block
                                Column(
                                    modifier = Modifier
                                        .width(74.dp)
                                        .clip(RoundedCornerShape(SmanRadius.sm))
                                        .background(SmanBenColors.AccentBlueSoft)
                                        .padding(vertical = 8.dp, horizontal = 6.dp),
                                    horizontalAlignment = Alignment.CenterHorizontally,
                                ) {
                                    Text(
                                        text = slot.jamMulai.take(5),
                                        style = MaterialTheme.typography.titleSmall,
                                        fontWeight = FontWeight.Bold,
                                        color = SmanBenColors.Navy900,
                                    )
                                    Text(
                                        text = slot.jamSelesai.take(5),
                                        style = MaterialTheme.typography.labelSmall,
                                        color = SmanBenColors.AccentBlue,
                                    )
                                }
                                Spacer(Modifier.width(SmanSpacing.sm))
                                Column(
                                    modifier = Modifier.weight(1f),
                                    verticalArrangement = Arrangement.spacedBy(3.dp),
                                ) {
                                    Text(
                                        text = slot.mapel,
                                        style = MaterialTheme.typography.titleMedium,
                                        fontWeight = FontWeight.SemiBold,
                                    )
                                    val detail = buildString {
                                        if (!slot.kelas.isNullOrBlank()) append("Kelas ${slot.kelas}")
                                        if (!slot.guru.isNullOrBlank()) {
                                            if (isNotEmpty()) append(" • ")
                                            append(slot.guru)
                                        }
                                    }
                                    if (detail.isNotBlank()) {
                                        Text(
                                            text = detail,
                                            style = MaterialTheme.typography.bodySmall,
                                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        )
                                    }
                                    Text(
                                        text = if (isSiswa) "Ketuk untuk buka materi pelajaran" else "Ketuk untuk isi jurnal mengajar",
                                        style = MaterialTheme.typography.labelSmall,
                                        color = SmanBenColors.AccentBlue,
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
