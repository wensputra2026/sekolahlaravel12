package com.smanbenlutu.portal.feature.services

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.Book
import androidx.compose.material.icons.rounded.Collections
import androidx.compose.material.icons.rounded.Computer
import androidx.compose.material.icons.rounded.ContactPhone
import androidx.compose.material.icons.rounded.Description
import androidx.compose.material.icons.rounded.HowToReg
import androidx.compose.material.icons.rounded.Language
import androidx.compose.material.icons.rounded.School
import androidx.compose.material3.CircularProgressIndicator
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
import com.smanbenlutu.portal.designsystem.components.SmanTopBar
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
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
    "website" -> Icons.Rounded.Language to SmanBenColors.BrandBlue
    "ppdb" -> Icons.Rounded.HowToReg to SmanBenColors.BrandEmerald
    "perpustakaan" -> Icons.Rounded.Book to SmanBenColors.BrandGold
    "elearning" -> Icons.Rounded.School to SmanBenColors.IndigoAccent
    "cbt" -> Icons.Rounded.Computer to SmanBenColors.ErrorRed
    "dokumen" -> Icons.Rounded.Description to SmanBenColors.TealAccent
    "galeri" -> Icons.Rounded.Collections to SmanBenColors.PurpleAccent
    else -> Icons.Rounded.ContactPhone to SmanBenColors.SkyAccent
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
                CircularProgressIndicator(color = SmanBenColors.BrandNavy)
            }
        } else {
            LazyVerticalGrid(
                columns = GridCells.Fixed(2),
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentPadding = PaddingValues(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp),
                horizontalArrangement = Arrangement.spacedBy(12.dp),
            ) {
                items(state.items) { item ->
                    val (icon, tint) = serviceIconAndTint(item.key)
                    SmanCard(
                        modifier = Modifier.fillMaxWidth(),
                        cornerRadius = 16.dp,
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
                                .padding(16.dp),
                            horizontalAlignment = Alignment.CenterHorizontally,
                        ) {
                            Box(
                                modifier = Modifier
                                    .size(48.dp)
                                    .clip(RoundedCornerShape(14.dp))
                                    .background(tint.copy(alpha = 0.13f)),
                                contentAlignment = Alignment.Center,
                            ) {
                                Icon(icon, contentDescription = item.label, tint = tint, modifier = Modifier.size(25.dp))
                            }
                            Spacer(Modifier.height(10.dp))
                            Text(
                                text = item.label,
                                style = MaterialTheme.typography.titleSmall,
                                fontWeight = FontWeight.Bold,
                                textAlign = TextAlign.Center,
                            )
                        }
                    }
                }
            }
        }
    }
}
