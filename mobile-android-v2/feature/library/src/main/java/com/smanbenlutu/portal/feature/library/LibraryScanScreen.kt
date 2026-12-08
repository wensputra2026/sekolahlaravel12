package com.smanbenlutu.portal.feature.library

import android.Manifest
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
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
import com.smanbenlutu.portal.designsystem.components.SmanCard
import com.smanbenlutu.portal.designsystem.components.SmanTopBar
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.domain.model.PerpusLookupResult
import com.smanbenlutu.portal.domain.repository.PerpustakaanRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class LibraryScanUiState(
    val kodeAnggota: String = "",
    val namaAnggota: String? = null,
    val kodeBuku: String = "",
    val judulBuku: String? = null,
    val stokBuku: Int? = null,
    val isBusy: Boolean = false,
    val message: String? = null,
    val isError: Boolean = false,
)

@HiltViewModel
class LibraryScanViewModel @Inject constructor(
    private val perpusRepository: PerpustakaanRepository,
) : ViewModel() {
    private val _uiState = MutableStateFlow(LibraryScanUiState())
    val uiState: StateFlow<LibraryScanUiState> = _uiState.asStateFlow()
    private var lastLookedUpCode: String = ""

    fun onBarcodeDetected(code: String) {
        val clean = code.trim()
        if (clean.isBlank() || clean == lastLookedUpCode || _uiState.value.isBusy) return
        lastLookedUpCode = clean
        lookupCode(clean)
    }

    fun lookupCode(code: String) {
        if (code.isBlank()) return
        viewModelScope.launch {
            _uiState.update { it.copy(isBusy = true, message = null, isError = false) }
            when (val res = perpusRepository.lookupBarcode(code.trim())) {
                is AppResult.Success -> applyLookup(res.data)
                is AppResult.Error -> _uiState.update { it.copy(isBusy = false, message = res.message, isError = true) }
                AppResult.Loading -> Unit
            }
        }
    }

    private fun applyLookup(d: PerpusLookupResult) {
        _uiState.update { cur ->
            cur.copy(
                isBusy = false,
                kodeAnggota = d.memberNumber ?: cur.kodeAnggota,
                namaAnggota = d.memberName ?: cur.namaAnggota,
                kodeBuku = d.bookCode ?: cur.kodeBuku,
                judulBuku = d.bookTitle ?: cur.judulBuku,
                stokBuku = d.bookStock ?: cur.stokBuku,
                message = "Data ditemukan dari katalog perpustakaan.",
                isError = false,
            )
        }
    }

    fun updateKodeAnggota(v: String) = _uiState.update { it.copy(kodeAnggota = v) }
    fun updateKodeBuku(v: String) = _uiState.update { it.copy(kodeBuku = v) }

    fun submitTransaksi(mode: String) {
        val s = _uiState.value
        if (s.kodeAnggota.isBlank() || s.kodeBuku.isBlank()) {
            _uiState.update { it.copy(message = "Kode anggota dan kode buku wajib diisi.", isError = true) }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isBusy = true, message = null, isError = false) }
            when (val res = perpusRepository.submitTransaksi(mode, s.kodeAnggota, s.kodeBuku)) {
                is AppResult.Success -> _uiState.update {
                    lastLookedUpCode = ""
                    it.copy(isBusy = false, message = res.data, isError = false)
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isBusy = false, message = res.message, isError = true)
                }
                AppResult.Loading -> Unit
            }
        }
    }
}

@OptIn(ExperimentalPermissionsApi::class)
@Composable
fun LibraryScanScreen(
    onOpenFullLibrary: () -> Unit = {},
    onBack: () -> Unit,
    viewModel: LibraryScanViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val cameraPermission = rememberPermissionState(Manifest.permission.CAMERA)
    var manualInput by remember { mutableStateOf("") }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Sirkulasi & Scan Perpus",
                subtitle = "Scan Barcode Buku & Kartu Anggota",
                onBack = onBack,
            )
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        LazyColumn(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding),
            contentPadding = PaddingValues(16.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp),
        ) {
            item {
                if (!cameraPermission.status.isGranted) {
                    SmanCard(modifier = Modifier.fillMaxWidth()) {
                        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                            Text("Izin Kamera Diperlukan", style = MaterialTheme.typography.titleSmall)
                            Button(onClick = { cameraPermission.launchPermissionRequest() }) {
                                Text("Aktifkan Kamera Scanner")
                            }
                        }
                    }
                } else {
                    BarcodeCameraPreview(
                        modifier = Modifier
                            .fillMaxWidth()
                            .height(240.dp)
                            .clip(RoundedCornerShape(18.dp)),
                        onBarcodeScanned = viewModel::onBarcodeDetected,
                    )
                }
            }

            item {
                SmanCard(modifier = Modifier.fillMaxWidth()) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Cari Kode Manual", style = MaterialTheme.typography.titleSmall)
                        Row(modifier = Modifier.fillMaxWidth()) {
                            OutlinedTextField(
                                value = manualInput,
                                onValueChange = { manualInput = it },
                                label = { Text("No. Anggota / Kode Buku / ISBN") },
                                singleLine = true,
                                modifier = Modifier.weight(1f),
                            )
                            Spacer(Modifier.width(8.dp))
                            Button(
                                onClick = { viewModel.lookupCode(manualInput) },
                                enabled = !state.isBusy,
                                modifier = Modifier.padding(top = 6.dp),
                            ) {
                                Text("Cari")
                            }
                        }
                    }
                }
            }

            item {
                SmanCard(modifier = Modifier.fillMaxWidth()) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Form Peminjaman / Pengembalian", style = MaterialTheme.typography.titleSmall)
                        OutlinedTextField(
                            value = state.kodeAnggota,
                            onValueChange = viewModel::updateKodeAnggota,
                            label = { Text("Nomor Anggota${state.namaAnggota?.let { " ($it)" } ?: ""}") },
                            singleLine = true,
                            modifier = Modifier.fillMaxWidth(),
                        )
                        OutlinedTextField(
                            value = state.kodeBuku,
                            onValueChange = viewModel::updateKodeBuku,
                            label = { Text("Kode Buku / ISBN${state.judulBuku?.let { " ($it)" } ?: ""}") },
                            singleLine = true,
                            modifier = Modifier.fillMaxWidth(),
                        )

                        state.message?.let { msg ->
                            Surface(
                                shape = RoundedCornerShape(12.dp),
                                color = if (state.isError) SmanBenColors.ErrorSoft else SmanBenColors.BrandEmeraldSoft,
                            ) {
                                Text(
                                    text = msg,
                                    color = if (state.isError) SmanBenColors.ErrorRed else SmanBenColors.BrandEmeraldDark,
                                    style = MaterialTheme.typography.bodySmall,
                                    fontWeight = FontWeight.SemiBold,
                                    modifier = Modifier.padding(12.dp),
                                )
                            }
                        }

                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                            Button(
                                onClick = { viewModel.submitTransaksi("pinjam") },
                                enabled = !state.isBusy,
                                modifier = Modifier.weight(1f),
                                colors = ButtonDefaults.buttonColors(containerColor = SmanBenColors.BrandEmerald),
                            ) {
                                Text("Proses Pinjam", color = Color.White)
                            }
                            OutlinedButton(
                                onClick = { viewModel.submitTransaksi("kembali") },
                                enabled = !state.isBusy,
                                modifier = Modifier.weight(1f),
                            ) {
                                Text("Kembalikan")
                            }
                        }
                    }
                }
            }

            item {
                OutlinedButton(
                    onClick = onOpenFullLibrary,
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(14.dp),
                ) {
                    Text("Buka Katalog & Laporan Perpustakaan Lengkap")
                }
            }
        }
    }
}
