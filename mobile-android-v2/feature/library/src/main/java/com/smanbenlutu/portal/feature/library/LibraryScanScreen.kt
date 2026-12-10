package com.smanbenlutu.portal.feature.library

import android.Manifest
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.ViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewModelScope
import com.google.accompanist.permissions.ExperimentalPermissionsApi
import com.google.accompanist.permissions.isGranted
import com.google.accompanist.permissions.rememberPermissionState
import com.smanbenlutu.portal.core.camera.BarcodeCameraPreview
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.designsystem.components.*
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing
import com.smanbenlutu.portal.domain.repository.PerpustakaanRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class LibraryScanUiState(
    val isLoading: Boolean = false,
    val lastCode: String = "",
    val scannedBookCode: String = "",
    val scannedBookTitle: String = "",
    val scannedBookStock: Int? = null,
    val scannedMemberCode: String = "",
    val scannedMemberName: String = "",
    val feedback: String? = null,
    val isError: Boolean = false,
)

@HiltViewModel
class LibraryScanViewModel @Inject constructor(
    private val repository: PerpustakaanRepository,
) : ViewModel() {

    private val _uiState = MutableStateFlow(LibraryScanUiState())
    val uiState: StateFlow<LibraryScanUiState> = _uiState.asStateFlow()

    fun onCodeScanned(code: String) {
        val clean = code.trim()
        if (clean.isEmpty() || _uiState.value.isLoading) return
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, lastCode = clean, feedback = null, isError = false) }
            when (val res = repository.lookupBarcode(clean)) {
                is AppResult.Success -> {
                    val d = res.data
                    _uiState.update { cur ->
                        cur.copy(
                            isLoading = false,
                            scannedBookCode = d.bookCode ?: cur.scannedBookCode,
                            scannedBookTitle = d.bookTitle ?: cur.scannedBookTitle,
                            scannedBookStock = d.bookStock ?: cur.scannedBookStock,
                            scannedMemberCode = d.memberNumber ?: cur.scannedMemberCode,
                            scannedMemberName = d.memberName ?: cur.scannedMemberName,
                            feedback = buildString {
                                if (!d.bookTitle.isNullOrBlank()) append("Buku ditemukan: ${d.bookTitle}")
                                if (!d.memberName.isNullOrBlank()) {
                                    if (isNotEmpty()) append(" • ")
                                    append("Anggota: ${d.memberName}")
                                }
                            }.ifBlank { "Barcode $clean ditemukan." },
                            isError = false,
                        )
                    }
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoading = false, feedback = res.message, isError = true)
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun submitTransaksi(mode: String) {
        val st = _uiState.value
        if (st.scannedMemberCode.isBlank() || st.scannedBookCode.isBlank()) {
            _uiState.update {
                it.copy(feedback = "Pindai atau cari kode Anggota dan kode Buku terlebih dahulu.", isError = true)
            }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, feedback = null) }
            when (val res = repository.submitTransaksi(mode, st.scannedMemberCode, st.scannedBookCode)) {
                is AppResult.Success -> _uiState.update {
                    it.copy(
                        isLoading = false,
                        feedback = res.data,
                        isError = false,
                        scannedBookCode = "",
                        scannedBookTitle = "",
                        scannedBookStock = null,
                    )
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoading = false, feedback = res.message, isError = true)
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun clearAll() {
        _uiState.value = LibraryScanUiState()
    }
}

@OptIn(ExperimentalPermissionsApi::class)
@Composable
fun LibraryScanScreen(
    onBack: () -> Unit,
    viewModel: LibraryScanViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val camPerm = rememberPermissionState(Manifest.permission.CAMERA)
    var mode by remember { mutableStateOf("pinjam") }
    var manualCode by remember { mutableStateOf("") }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Perpustakaan",
                subtitle = "Scan Barcode Buku & Kartu Anggota",
                onBack = onBack,
                actions = {
                    if (state.scannedBookCode.isNotBlank() || state.scannedMemberCode.isNotBlank()) {
                        IconButton(onClick = { viewModel.clearAll() }) {
                            Icon(Icons.Rounded.RestartAlt, contentDescription = "Reset", tint = Color.White)
                        }
                    }
                },
            )
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.md),
        ) {
            // Mode Switch: Pinjam / Kembali
            SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
                listOf("pinjam" to "Peminjaman", "kembali" to "Pengembalian").forEachIndexed { idx, (key, label) ->
                    SegmentedButton(
                        selected = mode == key,
                        onClick = { mode = key },
                        shape = SegmentedButtonDefaults.itemShape(index = idx, count = 2),
                        label = { Text(label) },
                    )
                }
            }

            // Camera Scanner Card
            if (camPerm.status.isGranted) {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(224.dp)
                        .clip(RoundedCornerShape(SmanRadius.lg))
                        .background(SmanBenColors.Navy950),
                    contentAlignment = Alignment.Center,
                ) {
                    BarcodeCameraPreview(
                        modifier = Modifier.fillMaxSize(),
                        onBarcodeDetected = viewModel::onCodeScanned,
                    )
                    Box(
                        modifier = Modifier
                            .fillMaxWidth(0.76f)
                            .height(110.dp)
                            .border(2.dp, SmanBenColors.AccentBlueLight, RoundedCornerShape(SmanRadius.md))
                    )
                    Surface(
                        modifier = Modifier
                            .align(Alignment.BottomCenter)
                            .padding(SmanSpacing.xs),
                        color = SmanBenColors.Navy950.copy(alpha = 0.8f),
                        shape = RoundedCornerShape(SmanRadius.pill),
                    ) {
                        Text(
                            text = "Arahkan barcode/QR buku atau kartu anggota ke kotak",
                            color = Color.White,
                            style = MaterialTheme.typography.labelSmall,
                            modifier = Modifier.padding(horizontal = 12.dp, vertical = 5.dp),
                        )
                    }
                }
            } else {
                SmanCard(modifier = Modifier.fillMaxWidth()) {
                    Column(
                        modifier = Modifier.padding(SmanSpacing.lg),
                        horizontalAlignment = Alignment.CenterHorizontally,
                        verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                    ) {
                        Icon(Icons.Rounded.QrCodeScanner, contentDescription = null, tint = SmanBenColors.AccentBlue, modifier = Modifier.size(36.dp))
                        Text("Aktifkan Kamera Pemindai", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                        Text(
                            "Berikan izin kamera untuk memindai barcode buku & kartu anggota, atau ketik kode secara manual di bawah.",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            textAlign = TextAlign.Center,
                        )
                        SmanPrimaryButton(
                            text = "Izinkan Kamera",
                            icon = Icons.Rounded.CameraAlt,
                            onClick = { camPerm.launchPermissionRequest() },
                            modifier = Modifier.fillMaxWidth(),
                        )
                    }
                }
            }

            // Manual Lookup Bar
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                SmanTextField(
                    value = manualCode,
                    onValueChange = { manualCode = it },
                    label = "Cari Kode / ISBN / Nama",
                    leadingIcon = Icons.Rounded.Search,
                    modifier = Modifier.weight(1f),
                )
                SmanPrimaryButton(
                    text = "Cari",
                    onClick = {
                        if (manualCode.isNotBlank()) {
                            viewModel.onCodeScanned(manualCode)
                            manualCode = ""
                        }
                    },
                    isLoading = state.isLoading,
                )
            }

            state.feedback?.let { msg ->
                val tone = if (state.isError) SmanBenColors.Error else SmanBenColors.Success
                val soft = if (state.isError) SmanBenColors.ErrorSoft else SmanBenColors.SuccessSoft
                Surface(
                    color = soft,
                    shape = RoundedCornerShape(SmanRadius.md),
                    border = BorderStroke(1.dp, tone.copy(alpha = 0.25f)),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Text(
                        text = msg,
                        color = tone,
                        style = MaterialTheme.typography.bodySmall,
                        fontWeight = FontWeight.Medium,
                        modifier = Modifier.padding(SmanSpacing.sm),
                    )
                }
            }

            // Scanned Member & Book Summary
            SmanCard(modifier = Modifier.fillMaxWidth()) {
                Column(
                    modifier = Modifier.padding(SmanSpacing.md),
                    verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                ) {
                    Text("Ringkasan Sirkulasi", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                        Icon(Icons.Rounded.Badge, contentDescription = null, tint = SmanBenColors.AccentBlue)
                        Column(modifier = Modifier.weight(1f)) {
                            Text("Anggota Perpustakaan", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            Text(
                                text = if (state.scannedMemberName.isNotBlank()) "${state.scannedMemberName} (${state.scannedMemberCode})" else "Belum dipindai",
                                style = MaterialTheme.typography.bodyMedium,
                                fontWeight = FontWeight.SemiBold,
                            )
                        }
                    }
                    HorizontalDivider()
                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                        Icon(Icons.Rounded.MenuBook, contentDescription = null, tint = SmanBenColors.Navy800)
                        Column(modifier = Modifier.weight(1f)) {
                            Text("Buku Katalog", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            Text(
                                text = if (state.scannedBookTitle.isNotBlank()) "${state.scannedBookTitle} (${state.scannedBookCode})" else "Belum dipindai",
                                style = MaterialTheme.typography.bodyMedium,
                                fontWeight = FontWeight.SemiBold,
                            )
                            state.scannedBookStock?.let { stok ->
                                Text("Stok tersedia: $stok eksemplar", style = MaterialTheme.typography.labelSmall, color = SmanBenColors.Success)
                            }
                        }
                    }
                }
            }

            SmanPrimaryButton(
                text = if (mode == "pinjam") "Proses Peminjaman Buku" else "Proses Pengembalian Buku",
                icon = Icons.Rounded.CheckCircle,
                isLoading = state.isLoading,
                enabled = state.scannedMemberCode.isNotBlank() && state.scannedBookCode.isNotBlank(),
                onClick = { viewModel.submitTransaksi(mode) },
                modifier = Modifier.fillMaxWidth(),
            )
        }
    }
}
