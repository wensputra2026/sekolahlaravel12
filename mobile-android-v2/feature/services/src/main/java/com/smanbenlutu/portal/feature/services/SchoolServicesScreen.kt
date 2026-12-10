package com.smanbenlutu.portal.feature.services

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.ViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewModelScope
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.designsystem.components.SmanCard
import com.smanbenlutu.portal.designsystem.components.SmanLoadingState
import com.smanbenlutu.portal.designsystem.components.SmanTopBar
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing
import com.smanbenlutu.portal.domain.model.SchoolServiceLink
import com.smanbenlutu.portal.domain.repository.DashboardRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class SchoolServicesUiState(
    val isLoading: Boolean = true,
    val items: List<SchoolServiceLink> = emptyList(),
)

@HiltViewModel
class SchoolServicesViewModel @Inject constructor(
    private val dashboardRepository: DashboardRepository,
) : ViewModel() {
    private val _uiState = MutableStateFlow(SchoolServicesUiState())
    val uiState: StateFlow<SchoolServicesUiState> = _uiState.asStateFlow()

    init {
        load()
    }

    fun load() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true) }
            val items = when (val res = dashboardRepository.fetchSchoolServices()) {
                is AppResult.Success -> res.data
                else -> listOf(
                    SchoolServiceLink("website", "Website Sekolah", SchoolConfig.BASE_URL),
                    SchoolServiceLink("ppdb", "PPDB Online", "${SchoolConfig.BASE_URL}ppdb"),
                    SchoolServiceLink("cbt", "CBT / Ujian", SchoolConfig.CBT_URL),
                    SchoolServiceLink("dokumen", "Dokumen & Unduhan", "${SchoolConfig.BASE_URL}unduhan"),
                )
            }
            _uiState.update { it.copy(isLoading = false, items = items) }
        }
    }
}

private fun serviceIconAndTint(key: String): Pair<ImageVector, Color> = when (key.lowercase()) {
    "website" -> Icons.Rounded.Language to SmanBenColors.AccentBlue
    "ppdb" -> Icons.Rounded.HowToReg to SmanBenColors.Success
    "perpustakaan" -> Icons.Rounded.MenuBook to SmanBenColors.Navy800
    "elearning" -> Icons.Rounded.School to SmanBenColors.Indigo
    "cbt" -> Icons.Rounded.Computer to SmanBenColors.Error
    "dokumen" -> Icons.Rounded.Description to SmanBenColors.Teal
    "galeri" -> Icons.Rounded.Collections to SmanBenColors.Info
    else -> Icons.Rounded.ContactPhone to SmanBenColors.Navy800
}

@Composable
fun SchoolServicesScreen(
    onOpenInPortal: (title: String, url: String) -> Unit,
    onBack: () -> Unit,
    viewModel: SchoolServicesViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Layanan Sekolah",
                subtitle = "Portal Terintegrasi SMAN Benlutu",
                onBack = onBack,
            )
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        if (state.isLoading) {
            Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                SmanLoadingState("Memuat layanan sekolah...")
            }
        } else {
            LazyVerticalGrid(
                columns = GridCells.Fixed(2),
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentPadding = PaddingValues(SmanSpacing.md),
                verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
            ) {
                items(state.items, key = { it.key }) { item ->
                    val (icon, tint) = serviceIconAndTint(item.key)
                    SmanCard(
                        modifier = Modifier.fillMaxWidth(),
                        onClick = {
                            if (item.key.equals("cbt", ignoreCase = true)) {
                                runCatching { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(item.url))) }
                            } else {
                                onOpenInPortal(item.label, item.url)
                            }
                        },
                    ) {
                        Column(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(SmanSpacing.md),
                            horizontalAlignment = Alignment.CenterHorizontally,
                        ) {
                            Box(
                                modifier = Modifier
                                    .size(48.dp)
                                    .clip(RoundedCornerShape(SmanRadius.md))
                                    .background(tint.copy(alpha = 0.12f)),
                                contentAlignment = Alignment.Center,
                            ) {
                                Icon(icon, contentDescription = item.label, tint = tint, modifier = Modifier.size(24.dp))
                            }
                            Spacer(Modifier.height(SmanSpacing.sm))
                            Text(
                                text = item.label,
                                style = MaterialTheme.typography.titleSmall,
                                fontWeight = FontWeight.SemiBold,
                                textAlign = TextAlign.Center,
                            )
                        }
                    }
                }
            }
        }
    }
}
