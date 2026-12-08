package com.smanbenlutu.portal.feature.attendance

import android.Manifest
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.AccessTime
import androidx.compose.material.icons.rounded.CheckCircle
import androidx.compose.material.icons.rounded.LocationOn
import androidx.compose.material.icons.rounded.Refresh
import androidx.compose.material.icons.rounded.Warning
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.FilterChip
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Tab
import androidx.compose.material3.TabRow
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.ViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewModelScope
import com.google.accompanist.permissions.ExperimentalPermissionsApi
import com.google.accompanist.permissions.rememberMultiplePermissionsState
import com.smanbenlutu.portal.core.camera.FaceCameraPreview
import com.smanbenlutu.portal.core.camera.FaceVerificationState
import com.smanbenlutu.portal.core.camera.LocationFetcher
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.common.GeoUtils
import com.smanbenlutu.portal.designsystem.components.SmanCard
import com.smanbenlutu.portal.designsystem.components.SmanTopBar
import com.smanbenlutu.portal.designsystem.components.StatusPill
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.domain.model.AttendanceStatusInfo
import com.smanbenlutu.portal.domain.repository.AttendanceRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject
import kotlin.math.roundToInt

data class AttendanceUiState(
    val isLoading: Boolean = true,
    val isSubmitting: Boolean = false,
    val statusInfo: AttendanceStatusInfo? = null,
    val latitude: Double = 0.0,
    val longitude: Double = 0.0,
    val distanceMeters: Double? = null,
    val isMockLocation: Boolean = false,
    val feedbackMessage: String? = null,
    val isError: Boolean = false,
)

@HiltViewModel
class AttendanceViewModel @Inject constructor(
    private val attendanceRepository: AttendanceRepository,
) : ViewModel() {
    private val _uiState = MutableStateFlow(AttendanceUiState())
    val uiState: StateFlow<AttendanceUiState> = _uiState.asStateFlow()

    init {
        loadStatus()
    }

    fun loadStatus() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true) }
            when (val res = attendanceRepository.fetchStatus()) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, statusInfo = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, feedbackMessage = res.message, isError = true) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun updateLocation(lat: Double, lng: Double, isMock: Boolean) {
        val info = _uiState.value.statusInfo ?: return
        val dist = GeoUtils.distanceMeters(lat, lng, info.schoolLat, info.schoolLng)
        _uiState.update {
            it.copy(
                latitude = lat,
                longitude = lng,
                distanceMeters = dist,
                isMockLocation = isMock,
                feedbackMessage = if (isMock) "Terdeteksi Fake GPS / Mock Location. Matikan aplikasi lokasi palsu!" else null,
                isError = isMock,
            )
        }
    }

    fun submitCheckInOut(jenis: String, faceState: FaceVerificationState) {
        val cur = _uiState.value
        if (cur.isSubmitting) return
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, feedbackMessage = null, isError = false) }
            when (
                val res = attendanceRepository.submitAttendance(
                    jenis = jenis,
                    latitude = cur.latitude,
                    longitude = cur.longitude,
                    livenessVerified = faceState.livenessPassed,
                    nativeFaceVerified = faceState.faceDetected,
                    fotoBase64 = faceState.snapshotBase64,
                    manualStatus = null,
                    keterangan = null,
                )
            ) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isSubmitting = false, feedbackMessage = res.data, isError = false) }
                    loadStatus()
                }
                is AppResult.Error -> {
                    _uiState.update { it.copy(isSubmitting = false, feedbackMessage = res.message, isError = true) }
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun submitManualReport(status: String, keterangan: String) {
        if (keterangan.isBlank()) {
            _uiState.update { it.copy(feedbackMessage = "Alasan / keterangan wajib diisi.", isError = true) }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, feedbackMessage = null, isError = false) }
            when (
                val res = attendanceRepository.submitAttendance(
                    jenis = "Masuk",
                    latitude = 0.0,
                    longitude = 0.0,
                    livenessVerified = false,
                    nativeFaceVerified = false,
                    fotoBase64 = null,
                    manualStatus = status,
                    keterangan = keterangan.trim(),
                )
            ) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isSubmitting = false, feedbackMessage = res.data, isError = false) }
                    loadStatus()
                }
                is AppResult.Error -> {
                    _uiState.update { it.copy(isSubmitting = false, feedbackMessage = res.message, isError = true) }
                }
                AppResult.Loading -> Unit
            }
        }
    }
}

@OptIn(ExperimentalPermissionsApi::class)
@Composable
fun AttendanceScreen(
    initialTab: Int = 0,
    onOpenFullRekap: () -> Unit = {},
    onBack: () -> Unit,
    viewModel: AttendanceViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var mainTab by remember { mutableIntStateOf(initialTab.coerceIn(0, 2)) }
    var checkMode by remember { mutableStateOf("Masuk") }
    var manualStatus by remember { mutableStateOf("Izin") }
    var manualNote by remember { mutableStateOf("") }
    var faceState by remember { mutableStateOf(FaceVerificationState()) }

    val permState = rememberMultiplePermissionsState(
        listOf(
            Manifest.permission.CAMERA,
            Manifest.permission.ACCESS_FINE_LOCATION,
            Manifest.permission.ACCESS_COARSE_LOCATION,
        )
    )

    LaunchedEffect(permState.allPermissionsGranted, state.statusInfo) {
        if (permState.allPermissionsGranted && state.statusInfo != null) {
            val loc = LocationFetcher.getCurrentLocation(context)
            if (loc != null) {
                viewModel.updateLocation(loc.latitude, loc.longitude, GeoUtils.isMockLocation(loc))
            }
        }
    }

    val radiusLimit = state.statusInfo?.radiusMeters ?: 100.0
    val distance = state.distanceMeters
    val withinRadius = distance != null && distance <= radiusLimit && !state.isMockLocation

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Presensi & Riwayat",
                subtitle = state.statusInfo?.serverDate ?: "Memuat status...",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.loadStatus() }) {
                        Icon(Icons.Rounded.Refresh, contentDescription = "Segarkan", tint = Color.White)
                    }
                },
            )
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding),
        ) {
            TabRow(selectedTabIndex = mainTab) {
                Tab(selected = mainTab == 0, onClick = { mainTab = 0 }, text = { Text("Presensi") })
                Tab(selected = mainTab == 1, onClick = { mainTab = 1 }, text = { Text("Izin / Sakit") })
                Tab(selected = mainTab == 2, onClick = { mainTab = 2 }, text = { Text("Riwayat") })
            }

            LazyColumn(
                modifier = Modifier.fillMaxSize(),
                contentPadding = PaddingValues(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp),
            ) {
                state.feedbackMessage?.let { msg ->
                    item {
                        Surface(
                            modifier = Modifier.fillMaxWidth(),
                            shape = RoundedCornerShape(14.dp),
                            color = if (state.isError) SmanBenColors.ErrorSoft else SmanBenColors.BrandEmeraldSoft,
                            border = BorderStroke(
                                1.dp,
                                if (state.isError) SmanBenColors.ErrorRed.copy(alpha = 0.35f) else SmanBenColors.BrandEmerald.copy(alpha = 0.35f)
                            ),
                        ) {
                            Text(
                                text = msg,
                                color = if (state.isError) SmanBenColors.ErrorRed else SmanBenColors.BrandEmeraldDark,
                                style = MaterialTheme.typography.bodySmall,
                                fontWeight = FontWeight.SemiBold,
                                modifier = Modifier.padding(14.dp),
                            )
                        }
                    }
                }

                when (mainTab) {
                    0 -> {
                        item {
                            Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                                FilterChip(
                                    selected = checkMode == "Masuk",
                                    onClick = { checkMode = "Masuk" },
                                    label = { Text("Absen Masuk") },
                                )
                                FilterChip(
                                    selected = checkMode == "Pulang",
                                    onClick = { checkMode = "Pulang" },
                                    label = { Text("Absen Pulang") },
                                )
                            }
                        }

                        if (!permState.allPermissionsGranted) {
                            item {
                                SmanCard(modifier = Modifier.fillMaxWidth()) {
                                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                                        Text("Izin Kamera & Lokasi Diperlukan", style = MaterialTheme.typography.titleSmall)
                                        Text(
                                            "Aplikasi membutuhkan akses Kamera dan GPS untuk memverifikasi wajah dan radius lokasi sekolah.",
                                            style = MaterialTheme.typography.bodySmall,
                                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        )
                                        Button(
                                            onClick = { permState.launchMultiplePermissionRequest() },
                                            colors = ButtonDefaults.buttonColors(containerColor = SmanBenColors.BrandEmerald),
                                        ) {
                                            Text("Izinkan Kamera & GPS", color = Color.White)
                                        }
                                    }
                                }
                            }
                        } else {
                            item {
                                Surface(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .height(250.dp),
                                    shape = RoundedCornerShape(18.dp),
                                    border = BorderStroke(
                                        2.5.dp,
                                        if (faceState.faceDetected && faceState.livenessPassed) SmanBenColors.BrandEmerald else SmanBenColors.BrandGoldBright
                                    ),
                                ) {
                                    Box(modifier = Modifier.fillMaxSize()) {
                                        FaceCameraPreview(
                                            modifier = Modifier.fillMaxSize(),
                                            onFaceStateChanged = { faceState = it },
                                        )
                                        Surface(
                                            modifier = Modifier
                                                .align(Alignment.BottomCenter)
                                                .padding(12.dp),
                                            shape = CircleShape,
                                            color = if (faceState.livenessPassed) SmanBenColors.BrandEmerald else Color.Black.copy(alpha = 0.65f),
                                        ) {
                                            Row(
                                                modifier = Modifier.padding(horizontal = 14.dp, vertical = 6.dp),
                                                verticalAlignment = Alignment.CenterVertically,
                                            ) {
                                                Icon(
                                                    if (faceState.livenessPassed) Icons.Rounded.CheckCircle else Icons.Rounded.Warning,
                                                    contentDescription = null,
                                                    tint = Color.White,
                                                    modifier = Modifier.size(16.dp),
                                                )
                                                Spacer(Modifier.width(6.dp))
                                                Text(faceState.statusText, color = Color.White, fontSize = 12.sp, fontWeight = FontWeight.Bold)
                                            }
                                        }
                                    }
                                }
                            }

                            item {
                                SmanCard(modifier = Modifier.fillMaxWidth()) {
                                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                        Row(verticalAlignment = Alignment.CenterVertically) {
                                            Icon(
                                                Icons.Rounded.LocationOn,
                                                contentDescription = null,
                                                tint = if (withinRadius) SmanBenColors.BrandEmerald else SmanBenColors.ErrorRed,
                                            )
                                            Spacer(Modifier.width(8.dp))
                                            Text(
                                                text = when {
                                                    state.isMockLocation -> "Fake GPS Terdeteksi (Ditolak)"
                                                    distance != null -> "Jarak: ${distance.roundToInt()} m dari sekolah (Batas ${radiusLimit.roundToInt()} m)"
                                                    else -> "Mencari koordinat GPS..."
                                                },
                                                style = MaterialTheme.typography.bodySmall,
                                                fontWeight = FontWeight.SemiBold,
                                            )
                                        }
                                        Row(verticalAlignment = Alignment.CenterVertically) {
                                            Icon(Icons.Rounded.AccessTime, contentDescription = null, tint = SmanBenColors.BrandBlue)
                                            Spacer(Modifier.width(8.dp))
                                            Text(
                                                text = "Waktu Server: ${state.statusInfo?.serverTime ?: "--:--"} WITA",
                                                style = MaterialTheme.typography.bodySmall,
                                            )
                                        }
                                    }
                                }
                            }

                            item {
                                Button(
                                    onClick = { viewModel.submitCheckInOut(checkMode, faceState) },
                                    enabled = !state.isSubmitting && faceState.faceDetected && !state.isMockLocation,
                                    shape = RoundedCornerShape(14.dp),
                                    colors = ButtonDefaults.buttonColors(containerColor = SmanBenColors.BrandEmerald),
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .height(50.dp),
                                ) {
                                    if (state.isSubmitting) {
                                        CircularProgressIndicator(modifier = Modifier.size(20.dp), color = Color.White, strokeWidth = 2.dp)
                                    } else {
                                        Text("Kirim Presensi $checkMode", fontWeight = FontWeight.Bold, color = Color.White)
                                    }
                                }
                            }
                        }
                    }

                    1 -> {
                        item {
                            SmanCard(modifier = Modifier.fillMaxWidth()) {
                                Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                                    Text("Pengajuan Ketidakhadiran", style = MaterialTheme.typography.titleMedium)
                                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                        listOf("Izin", "Sakit", "Dinas Luar").forEach { opt ->
                                            FilterChip(
                                                selected = manualStatus == opt,
                                                onClick = { manualStatus = opt },
                                                label = { Text(opt) },
                                            )
                                        }
                                    }
                                    OutlinedTextField(
                                        value = manualNote,
                                        onValueChange = { manualNote = it },
                                        label = { Text("Alasan / Keterangan") },
                                        minLines = 3,
                                        modifier = Modifier.fillMaxWidth(),
                                    )
                                    Button(
                                        onClick = { viewModel.submitManualReport(manualStatus, manualNote) },
                                        enabled = !state.isSubmitting && manualNote.isNotBlank(),
                                        shape = RoundedCornerShape(14.dp),
                                        colors = ButtonDefaults.buttonColors(containerColor = SmanBenColors.BrandNavy),
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .height(48.dp),
                                    ) {
                                        Text("Kirim Pengajuan $manualStatus", color = Color.White, fontWeight = FontWeight.Bold)
                                    }
                                }
                            }
                        }
                    }

                    else -> {
                        val stats = state.statusInfo?.monthStats
                        item {
                            SmanCard(modifier = Modifier.fillMaxWidth()) {
                                Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                                    Text("Ringkasan Bulan Ini", style = MaterialTheme.typography.titleSmall)
                                    Row(
                                        modifier = Modifier.fillMaxWidth(),
                                        horizontalArrangement = Arrangement.SpaceBetween,
                                    ) {
                                        StatChipCount("Hadir", stats?.hadir ?: 0, SmanBenColors.BrandEmerald)
                                        StatChipCount("Telat", stats?.terlambat ?: 0, SmanBenColors.BrandGold)
                                        StatChipCount("Izin", stats?.izin ?: 0, SmanBenColors.BrandBlue)
                                        StatChipCount("Sakit", stats?.sakit ?: 0, SmanBenColors.ErrorRed)
                                    }
                                    HorizontalDivider()
                                    OutlinedButton(
                                        onClick = onOpenFullRekap,
                                        modifier = Modifier.fillMaxWidth(),
                                        shape = RoundedCornerShape(12.dp),
                                    ) {
                                        Text("Buka Rekap Lengkap / Cetak PDF & Excel")
                                    }
                                }
                            }
                        }

                        val logs = state.statusInfo?.recentLogs.orEmpty()
                        if (logs.isEmpty()) {
                            item {
                                SmanCard(modifier = Modifier.fillMaxWidth()) {
                                    Text(
                                        text = if (state.isLoading) "Memuat riwayat absensi..." else "Belum ada catatan absensi pada periode ini.",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        modifier = Modifier.padding(16.dp),
                                    )
                                }
                            }
                        } else {
                            items(logs) { log ->
                                SmanCard(modifier = Modifier.fillMaxWidth(), cornerRadius = 14.dp) {
                                    Row(
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .padding(14.dp),
                                        verticalAlignment = Alignment.CenterVertically,
                                    ) {
                                        Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                                            Text(
                                                text = "${log.tanggal} • ${log.jenis}",
                                                style = MaterialTheme.typography.titleSmall,
                                            )
                                            Text(
                                                text = "Pukul ${log.jam.take(5)} WITA • Jarak ${log.jarak.roundToInt()} m",
                                                style = MaterialTheme.typography.bodySmall,
                                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                            )
                                            if (!log.keterangan.isNullOrBlank()) {
                                                Text(
                                                    text = log.keterangan!!,
                                                    style = MaterialTheme.typography.labelSmall,
                                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                                )
                                            }
                                        }
                                        val isPositive = log.status.contains("Hadir", true) || log.status.contains("Tepat", true)
                                        StatusPill(
                                            text = log.status,
                                            containerColor = if (isPositive) SmanBenColors.BrandEmeraldSoft else SmanBenColors.BrandGoldSoft,
                                            contentColor = if (isPositive) SmanBenColors.BrandEmeraldDark else SmanBenColors.BrandGold,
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
}

@Composable
private fun StatChipCount(label: String, count: Int, tint: Color) {
    Column(horizontalAlignment = Alignment.CenterHorizontally) {
        Text(text = "$count", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.ExtraBold, color = tint)
        Text(text = label, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
    }
}
