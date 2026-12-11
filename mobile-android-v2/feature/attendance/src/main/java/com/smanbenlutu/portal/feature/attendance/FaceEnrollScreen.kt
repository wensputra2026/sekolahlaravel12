package com.smanbenlutu.portal.feature.attendance

import android.Manifest
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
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
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.ViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewModelScope
import com.google.accompanist.permissions.ExperimentalPermissionsApi
import com.google.accompanist.permissions.isGranted
import com.google.accompanist.permissions.rememberPermissionState
import com.smanbenlutu.portal.core.camera.FaceCameraPreview
import com.smanbenlutu.portal.core.camera.FaceScanUpdate
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.designsystem.components.*
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing
import com.smanbenlutu.portal.domain.model.FaceDirectoryItem
import com.smanbenlutu.portal.domain.model.FaceStatusFeed
import com.smanbenlutu.portal.domain.repository.AttendanceRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class FaceEnrollUiState(
    val isLoading: Boolean = true,
    val isSubmitting: Boolean = false,
    val feed: FaceStatusFeed? = null,
    val faceDetected: Boolean = false,
    val livenessPassed: Boolean = false,
    val faceHint: String = "Posisikan wajah di tengah bingkai kamera lalu kedipkan mata",
    val snapshotBase64: String? = null,
    val feedback: String? = null,
    val isError: Boolean = false,
)

@HiltViewModel
class FaceEnrollViewModel @Inject constructor(
    private val repository: AttendanceRepository,
) : ViewModel() {

    private val _uiState = MutableStateFlow(FaceEnrollUiState())
    val uiState: StateFlow<FaceEnrollUiState> = _uiState.asStateFlow()

    fun load(tab: String = "", query: String = "") {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true) }
            when (val res = repository.fetchFaceStatus(tab, query)) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, feed = res.data, isError = false) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, feedback = res.message, isError = true) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun onFaceUpdate(update: FaceScanUpdate) {
        _uiState.update { cur ->
            cur.copy(
                faceDetected = update.faceDetected,
                livenessPassed = update.livenessPassed,
                faceHint = update.statusHint,
                snapshotBase64 = update.snapshotBase64 ?: cur.snapshotBase64,
            )
        }
    }

    fun enrollSelf(tab: String, query: String) {
        val st = _uiState.value
        val photo = st.snapshotBase64
        if (!st.faceDetected || !st.livenessPassed || photo.isNullOrBlank()) {
            _uiState.update {
                it.copy(
                    feedback = "Pastikan wajah terdeteksi jelas dan kedipkan mata di kamera terlebih dahulu.",
                    isError = true,
                )
            }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, feedback = null) }
            when (val res = repository.enrollFace(photo, nativeFaceVerified = true, livenessVerified = true)) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isSubmitting = false, feedback = res.data, isError = false) }
                    load(tab, query)
                }
                is AppResult.Error -> _uiState.update { it.copy(isSubmitting = false, feedback = res.message, isError = true) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun resetTarget(item: FaceDirectoryItem, tab: String, query: String) {
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, feedback = null) }
            when (val res = repository.resetFace(item.targetType, item.id)) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isSubmitting = false, feedback = res.data, isError = false) }
                    load(tab, query)
                }
                is AppResult.Error -> _uiState.update { it.copy(isSubmitting = false, feedback = res.message, isError = true) }
                AppResult.Loading -> Unit
            }
        }
    }
}

@OptIn(ExperimentalPermissionsApi::class)
@Composable
fun FaceEnrollScreen(
    onBack: () -> Unit,
    onHome: () -> Unit,
    viewModel: FaceEnrollViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val cameraPerm = rememberPermissionState(Manifest.permission.CAMERA)
    var dirTab by remember { mutableStateOf("gtk") }
    var search by remember { mutableStateOf("") }
    var confirmResetItem by remember { mutableStateOf<FaceDirectoryItem?>(null) }

    LaunchedEffect(dirTab) { viewModel.load(dirTab, search) }

    val feed = state.feed

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Daftar Wajah Biometrik",
                subtitle = "Verifikasi Wajah Native Presensi Digital",
                onBack = onBack,
                onHome = onHome,
                actions = {
                    IconButton(onClick = { viewModel.load(dirTab, search) }) {
                        Icon(Icons.Rounded.Refresh, contentDescription = "Segarkan", tint = Color.White)
                    }
                },
            )
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        LazyColumn(
            modifier = Modifier.fillMaxSize().padding(padding),
            contentPadding = PaddingValues(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.md),
        ) {
            state.feedback?.let { msg ->
                item {
                    val fg = if (state.isError) SmanBenColors.Error else SmanBenColors.Success
                    val bg = if (state.isError) SmanBenColors.ErrorSoft else SmanBenColors.SuccessSoft
                    Surface(
                        color = bg,
                        shape = RoundedCornerShape(SmanRadius.md),
                        border = BorderStroke(1.dp, fg.copy(alpha = 0.25f)),
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Text(msg, color = fg, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, modifier = Modifier.padding(SmanSpacing.sm))
                    }
                }
            }

            if (state.isLoading && feed == null) {
                item { SmanLoadingState("Memuat status biometrik wajah...") }
            } else if (feed != null) {
                // Self Enrollment Section (for GTK & Siswa)
                if (!feed.isAdmin || feed.selfEnrolled || feed.canSelfEnroll) {
                    item {
                        if (feed.selfEnrolled) {
                            SmanCard(
                                modifier = Modifier.fillMaxWidth(),
                                borderColor = SmanBenColors.Success.copy(alpha = 0.4f),
                            ) {
                                Column(
                                    modifier = Modifier.padding(SmanSpacing.lg),
                                    horizontalAlignment = Alignment.CenterHorizontally,
                                    verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                                ) {
                                    Box(
                                        modifier = Modifier
                                            .size(64.dp)
                                            .clip(RoundedCornerShape(20.dp))
                                            .background(SmanBenColors.SuccessSoft),
                                        contentAlignment = Alignment.Center,
                                    ) {
                                        Icon(Icons.Rounded.VerifiedUser, contentDescription = null, tint = SmanBenColors.Success, modifier = Modifier.size(36.dp))
                                    }
                                    Text("Wajah Sudah Terdaftar & Terkunci", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                                    if (feed.selfEnrolledAt.isNotBlank()) {
                                        StatusPill(
                                            text = "Terdaftar: ${feed.selfEnrolledAt.take(16)}",
                                            containerColor = SmanBenColors.SuccessSoft,
                                            contentColor = SmanBenColors.Success,
                                        )
                                    }
                                    Text(
                                        text = "Data wajah Anda sudah aktif untuk presensi harian. Demi keamanan, pendaftaran ulang hanya dapat direset oleh Administrator.",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        textAlign = TextAlign.Center,
                                    )
                                }
                            }
                        } else if (feed.canSelfEnroll) {
                            SmanCard(modifier = Modifier.fillMaxWidth()) {
                                Column(
                                    modifier = Modifier.padding(SmanSpacing.md),
                                    verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                                ) {
                                    Text("Pendaftaran Wajah Mandiri", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                                    Text(
                                        text = "Hadapkan wajah ke kamera depan di tempat terang lalu kedipkan mata. Data wajah otomatis dikunci setelah berhasil didaftarkan.",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                    if (!cameraPerm.status.isGranted) {
                                        SmanPrimaryButton(
                                            text = "Izinkan Kamera Depan",
                                            icon = Icons.Rounded.PhotoCamera,
                                            onClick = { cameraPerm.launchPermissionRequest() },
                                            modifier = Modifier.fillMaxWidth(),
                                        )
                                    } else {
                                        Box(
                                            modifier = Modifier
                                                .fillMaxWidth()
                                                .height(280.dp)
                                                .clip(RoundedCornerShape(SmanRadius.lg)),
                                        ) {
                                            FaceCameraPreview(
                                                requireLiveness = true,
                                                onUpdate = viewModel::onFaceUpdate,
                                                modifier = Modifier.fillMaxSize(),
                                            )
                                        }
                                        val ready = state.faceDetected && state.livenessPassed
                                        StatusPill(
                                            text = state.faceHint,
                                            containerColor = if (ready) SmanBenColors.SuccessSoft else SmanBenColors.WarningSoft,
                                            contentColor = if (ready) SmanBenColors.Success else SmanBenColors.Warning,
                                        )
                                        SmanPrimaryButton(
                                            text = if (state.isSubmitting) "Mendaftarkan Wajah..." else "Daftarkan & Kunci Wajah Saya",
                                            icon = Icons.Rounded.FaceRetouchingNatural,
                                            enabled = ready,
                                            isLoading = state.isSubmitting,
                                            onClick = { viewModel.enrollSelf(dirTab, search) },
                                            modifier = Modifier.fillMaxWidth(),
                                        )
                                    }
                                }
                            }
                        }
                    }
                }

                // Admin & Wali Kelas Management Directory
                if (feed.canManage) {
                    item {
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                            if (feed.isAdmin) {
                                StatMetricTile("${feed.enrolledGtk}/${feed.totalGtk}", "GTK Terdaftar", Icons.Rounded.Groups, SmanBenColors.Emerald, modifier = Modifier.weight(1f))
                            }
                            StatMetricTile("${feed.enrolledSiswa}/${feed.totalSiswa}", "Siswa Terdaftar", Icons.Rounded.School, SmanBenColors.AccentBlue, modifier = Modifier.weight(1f))
                        }
                    }

                    if (feed.isAdmin) {
                        item {
                            SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
                                listOf("gtk" to "GTK", "siswa" to "Siswa").forEachIndexed { idx, (key, label) ->
                                    SegmentedButton(
                                        selected = dirTab == key,
                                        onClick = { dirTab = key },
                                        shape = SegmentedButtonDefaults.itemShape(index = idx, count = 2),
                                        label = { Text(label) },
                                    )
                                }
                            }
                        }
                    }

                    item {
                        SmanTextField(
                            value = search,
                            onValueChange = { search = it; viewModel.load(dirTab, it) },
                            label = "Cari nama atau NIP/NISN...",
                            leadingIcon = Icons.Rounded.Search,
                        )
                    }

                    if (feed.directory.isEmpty()) {
                        item {
                            SmanEmptyState(
                                icon = Icons.Rounded.FaceRetouchingNatural,
                                title = "Tidak Ada Data Ditemukan",
                                subtitle = "Ubah kata kunci pencarian Anda.",
                            )
                        }
                    } else {
                        items(feed.directory, key = { "${it.targetType}_${it.id}" }) { row ->
                            SmanCard(modifier = Modifier.fillMaxWidth()) {
                                Row(
                                    modifier = Modifier.fillMaxWidth().padding(SmanSpacing.md),
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                                ) {
                                    UserAvatar(name = row.nama, avatarUrl = null, size = 40.dp)
                                    Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                                        Text(row.nama, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                                        Text(row.sub, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                        StatusPill(
                                            text = if (row.enrolled) "Terdaftar" else "Belum Daftar",
                                            containerColor = if (row.enrolled) SmanBenColors.SuccessSoft else SmanBenColors.WarningSoft,
                                            contentColor = if (row.enrolled) SmanBenColors.Success else SmanBenColors.Warning,
                                        )
                                    }
                                    if (row.enrolled) {
                                        OutlinedButton(
                                            onClick = { confirmResetItem = row },
                                            contentPadding = PaddingValues(horizontal = 10.dp, vertical = 6.dp),
                                        ) {
                                            Text("Reset", style = MaterialTheme.typography.labelSmall, color = SmanBenColors.Error)
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    confirmResetItem?.let { item ->
        AlertDialog(
            onDismissRequest = { confirmResetItem = null },
            shape = RoundedCornerShape(SmanRadius.lg),
            title = { Text("Reset Wajah Biometrik?", fontWeight = FontWeight.Bold) },
            text = { Text("Data wajah ${item.nama} akan dihapus sehingga yang bersangkutan perlu mendaftar ulang lewat kamera.") },
            confirmButton = {
                SmanPrimaryButton(
                    text = "Ya, Reset",
                    containerColor = SmanBenColors.Error,
                    onClick = {
                        confirmResetItem = null
                        viewModel.resetTarget(item, dirTab, search)
                    },
                )
            },
            dismissButton = {
                TextButton(onClick = { confirmResetItem = null }) { Text("Batal") }
            },
        )
    }
}
