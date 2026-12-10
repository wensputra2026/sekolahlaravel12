package com.smanbenlutu.portal.feature.attendance

import android.Manifest
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.OpenInNew
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.ViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewModelScope
import com.google.accompanist.permissions.ExperimentalPermissionsApi
import com.google.accompanist.permissions.rememberMultiplePermissionsState
import com.smanbenlutu.portal.core.camera.FaceCameraPreview
import com.smanbenlutu.portal.core.camera.FaceScanUpdate
import com.smanbenlutu.portal.core.camera.LocationFetcher
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.common.GeoUtils
import com.smanbenlutu.portal.designsystem.components.*
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing
import com.smanbenlutu.portal.domain.model.AttendanceLogRecord
import com.smanbenlutu.portal.domain.model.AttendanceMonthStats
import com.smanbenlutu.portal.domain.model.AttendanceStatusInfo
import com.smanbenlutu.portal.domain.repository.AttendanceRepository
import com.smanbenlutu.portal.domain.repository.AuthRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.*
import kotlinx.coroutines.launch
import java.time.YearMonth
import java.time.format.DateTimeFormatter
import java.util.Locale
import javax.inject.Inject

data class AttendanceUiState(
    val isLoading: Boolean = true,
    val isSubmitting: Boolean = false,
    val isLoadingRekap: Boolean = false,
    val status: AttendanceStatusInfo? = null,
    val currentLat: Double? = null,
    val currentLng: Double? = null,
    val distanceMeters: Double? = null,
    val isMockLocation: Boolean = false,
    val faceDetected: Boolean = false,
    val livenessPassed: Boolean = false,
    val faceHint: String = "Posisikan wajah di tengah bingkai kamera",
    val snapshotBase64: String? = null,
    val feedbackMessage: String? = null,
    val isErrorFeedback: Boolean = false,
    val selectedMonth: YearMonth = YearMonth.now(),
    val rekapStats: AttendanceMonthStats? = null,
    val rekapLogs: List<AttendanceLogRecord> = emptyList(),
)

@HiltViewModel
class AttendanceViewModel @Inject constructor(
    private val repository: AttendanceRepository,
    authRepository: AuthRepository,
) : ViewModel() {

    private val _uiState = MutableStateFlow(AttendanceUiState())
    val uiState: StateFlow<AttendanceUiState> = _uiState.asStateFlow()

    val activeRole: StateFlow<String> = authRepository.activeRole
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5_000), "")

    init {
        refresh()
    }

    fun refresh() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true) }
            when (val res = repository.fetchStatus()) {
                is AppResult.Success -> {
                    val info = res.data
                    _uiState.update { cur ->
                        val dist = if (cur.currentLat != null && cur.currentLng != null) {
                            GeoUtils.distanceMeters(cur.currentLat, cur.currentLng, info.schoolLat, info.schoolLng)
                        } else cur.distanceMeters
                        cur.copy(
                            isLoading = false,
                            status = info,
                            distanceMeters = dist,
                            rekapStats = cur.rekapStats ?: info.monthStats,
                            rekapLogs = cur.rekapLogs.ifEmpty { info.recentLogs },
                        )
                    }
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoading = false, feedbackMessage = res.message, isErrorFeedback = true)
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadMonthRekap(month: YearMonth) {
        val bulanParam = month.format(DateTimeFormatter.ofPattern("yyyy-MM"))
        viewModelScope.launch {
            _uiState.update { it.copy(selectedMonth = month, isLoadingRekap = true) }
            when (val res = repository.fetchMonthlyRekap(bulanParam)) {
                is AppResult.Success -> _uiState.update {
                    it.copy(isLoadingRekap = false, rekapStats = res.data.first, rekapLogs = res.data.second)
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoadingRekap = false, feedbackMessage = res.message, isErrorFeedback = true)
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun updateLocation(lat: Double, lng: Double, isMock: Boolean) {
        val info = _uiState.value.status
        val dist = if (info != null && GeoUtils.isValidCoordinate(lat, lng)) {
            GeoUtils.distanceMeters(lat, lng, info.schoolLat, info.schoolLng)
        } else null
        _uiState.update {
            it.copy(
                currentLat = lat,
                currentLng = lng,
                distanceMeters = dist,
                isMockLocation = isMock,
            )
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

    fun resetFaceCapture() {
        _uiState.update {
            it.copy(
                faceDetected = false,
                livenessPassed = false,
                snapshotBase64 = null,
                faceHint = "Posisikan wajah di tengah bingkai kamera",
            )
        }
    }

    fun submitLive(jenis: String) {
        val st = _uiState.value
        val info = st.status
        if (st.isMockLocation) {
            _uiState.update {
                it.copy(
                    feedbackMessage = "Lokasi GPS palsu (mock location) terdeteksi. Nonaktifkan aplikasi pengubah lokasi terlebih dahulu.",
                    isErrorFeedback = true,
                )
            }
            return
        }
        val lat = st.currentLat ?: 0.0
        val lng = st.currentLng ?: 0.0
        if (info != null && !info.allowOutside && !GeoUtils.isValidCoordinate(lat, lng)) {
            _uiState.update {
                it.copy(feedbackMessage = "Koordinat GPS belum terkunci. Tekan tombol Segarkan GPS.", isErrorFeedback = true)
            }
            return
        }
        if (info?.faceEnabled == true && (!st.faceDetected || (info.livenessEnabled && !st.livenessPassed))) {
            _uiState.update {
                it.copy(feedbackMessage = "Selesaikan verifikasi wajah & kedipan mata di kamera terlebih dahulu.", isErrorFeedback = true)
            }
            return
        }

        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, feedbackMessage = null) }
            when (
                val res = repository.submitAttendance(
                    jenis = jenis,
                    latitude = lat,
                    longitude = lng,
                    livenessVerified = st.livenessPassed || (info?.livenessEnabled == false),
                    nativeFaceVerified = st.faceDetected || (info?.faceEnabled == false),
                    isMockLocation = st.isMockLocation,
                    fotoBase64 = st.snapshotBase64,
                )
            ) {
                is AppResult.Success -> {
                    _uiState.update {
                        it.copy(isSubmitting = false, feedbackMessage = res.data, isErrorFeedback = false)
                    }
                    refresh()
                    loadMonthRekap(_uiState.value.selectedMonth)
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isSubmitting = false, feedbackMessage = res.message, isErrorFeedback = true)
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun submitManual(statusManual: String, keterangan: String) {
        if (keterangan.trim().length < 5) {
            _uiState.update {
                it.copy(feedbackMessage = "Tuliskan alasan/keterangan minimal 5 karakter.", isErrorFeedback = true)
            }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, feedbackMessage = null) }
            when (
                val res = repository.submitAttendance(
                    jenis = "Masuk",
                    latitude = 0.0,
                    longitude = 0.0,
                    livenessVerified = false,
                    nativeFaceVerified = false,
                    isMockLocation = false,
                    fotoBase64 = null,
                    manualStatus = statusManual,
                    keterangan = keterangan.trim(),
                )
            ) {
                is AppResult.Success -> {
                    _uiState.update {
                        it.copy(isSubmitting = false, feedbackMessage = res.data, isErrorFeedback = false)
                    }
                    refresh()
                    loadMonthRekap(_uiState.value.selectedMonth)
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isSubmitting = false, feedbackMessage = res.message, isErrorFeedback = true)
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
    onOpenFullRekap: (path: String) -> Unit,
    onBack: () -> Unit,
    viewModel: AttendanceViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val activeRole by viewModel.activeRole.collectAsStateWithLifecycle()
    val isSiswa = activeRole.equals("siswa", ignoreCase = true)

    var selectedTab by remember(initialTab) { mutableIntStateOf(initialTab.coerceIn(0, 2)) }
    LaunchedEffect(initialTab) {
        if (initialTab == 2) viewModel.loadMonthRekap(state.selectedMonth)
    }
    var jenis by remember { mutableStateOf("Masuk") }
    var manualStatus by remember { mutableStateOf("Izin") }
    var manualNote by remember { mutableStateOf("") }
    var gpsTrigger by remember { mutableIntStateOf(0) }
    var cameraSessionKey by remember { mutableIntStateOf(0) }

    val perms = rememberMultiplePermissionsState(
        listOf(
            Manifest.permission.CAMERA,
            Manifest.permission.ACCESS_FINE_LOCATION,
            Manifest.permission.ACCESS_COARSE_LOCATION,
        )
    )

    LaunchedEffect(perms.allPermissionsGranted, gpsTrigger) {
        if (perms.allPermissionsGranted) {
            val loc = LocationFetcher.getCurrentLocation(context)
            if (loc != null) {
                viewModel.updateLocation(loc.latitude, loc.longitude, loc.isMock)
            }
        }
    }

    LaunchedEffect(state.status?.todayLogs) {
        val logs = state.status?.todayLogs.orEmpty()
        val hasMasuk = logs.any { it.jenis.equals("Masuk", true) }
        val hasPulang = logs.any { it.jenis.equals("Pulang", true) }
        if (hasMasuk && !hasPulang) jenis = "Pulang"
    }

    val statusInfo = state.status
    val hasMasuk = statusInfo?.todayLogs?.any { it.jenis.equals("Masuk", true) } == true
    val hasPulang = statusInfo?.todayLogs?.any { it.jenis.equals("Pulang", true) } == true

    val monthFormatter = remember { DateTimeFormatter.ofPattern("MMMM yyyy", Locale("id", "ID")) }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Presensi Digital",
                subtitle = if (statusInfo != null) "${statusInfo.serverDate} • ${statusInfo.serverTime.take(5)} WITA" else "GPS & Verifikasi Wajah",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.refresh(); gpsTrigger++ }) {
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
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.md),
        ) {
            // Segmented Tabs
            item {
                SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
                    listOf("Presensi", "Izin / Sakit", "Riwayat").forEachIndexed { idx, label ->
                        SegmentedButton(
                            selected = selectedTab == idx,
                            onClick = {
                                selectedTab = idx
                                if (idx == 2) viewModel.loadMonthRekap(state.selectedMonth)
                            },
                            shape = SegmentedButtonDefaults.itemShape(index = idx, count = 3),
                            label = { Text(label, maxLines = 1, style = MaterialTheme.typography.labelMedium) },
                        )
                    }
                }
            }

            // Feedback Banner
            state.feedbackMessage?.let { msg ->
                item {
                    val tone = if (state.isErrorFeedback) SmanBenColors.Error else SmanBenColors.Success
                    val soft = if (state.isErrorFeedback) SmanBenColors.ErrorSoft else SmanBenColors.SuccessSoft
                    Surface(
                        color = soft,
                        shape = RoundedCornerShape(SmanRadius.md),
                        border = BorderStroke(1.dp, tone.copy(alpha = 0.25f)),
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Row(
                            modifier = Modifier.padding(SmanSpacing.sm),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Icon(
                                if (state.isErrorFeedback) Icons.Rounded.ErrorOutline else Icons.Rounded.CheckCircle,
                                contentDescription = null,
                                tint = tone,
                                modifier = Modifier.size(20.dp),
                            )
                            Spacer(Modifier.width(SmanSpacing.xs))
                            Text(msg, style = MaterialTheme.typography.bodySmall, color = tone, fontWeight = FontWeight.Medium)
                        }
                    }
                }
            }

            // TAB 0: Live GPS + Biometric Attendance
            if (selectedTab == 0) {
                if (statusInfo?.isWeekend == true) {
                    item {
                        SmanEmptyState(
                            icon = Icons.Rounded.Weekend,
                            title = "Hari Libur Akhir Pekan",
                            subtitle = "Sekolah menerapkan 5 hari kerja (Senin–Jumat). Presensi dibuka kembali pada hari Senin.",
                        )
                    }
                } else if (!perms.allPermissionsGranted) {
                    item {
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Column(
                                modifier = Modifier.padding(SmanSpacing.lg),
                                horizontalAlignment = Alignment.CenterHorizontally,
                                verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                            ) {
                                Icon(Icons.Rounded.VerifiedUser, contentDescription = null, tint = SmanBenColors.AccentBlue, modifier = Modifier.size(40.dp))
                                Text("Izin Kamera & Lokasi GPS", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                                Text(
                                    "Presensi digital memerlukan kamera depan untuk verifikasi wajah dan lokasi GPS untuk memvalidasi radius sekolah.",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    textAlign = TextAlign.Center,
                                )
                                SmanPrimaryButton(
                                    text = "Berikan Izin Sekarang",
                                    icon = Icons.Rounded.Security,
                                    onClick = { perms.launchMultiplePermissionRequest() },
                                    modifier = Modifier.fillMaxWidth(),
                                )
                            }
                        }
                    }
                } else {
                    // Step 1: GPS Radius Verification Card
                    item {
                        val dist = state.distanceMeters
                        val radius = statusInfo?.radiusMeters ?: 100.0
                        val allowOutside = statusInfo?.allowOutside == true
                        val inRadius = allowOutside || (dist != null && dist <= radius)

                        SmanCard(
                            modifier = Modifier.fillMaxWidth(),
                            borderColor = when {
                                state.isMockLocation -> SmanBenColors.Error
                                inRadius -> SmanBenColors.Success.copy(alpha = 0.4f)
                                else -> SmanBenColors.Warning.copy(alpha = 0.45f)
                            },
                        ) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(SmanSpacing.md),
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                Box(
                                    modifier = Modifier
                                        .size(42.dp)
                                        .clip(RoundedCornerShape(SmanRadius.md))
                                        .background(
                                            when {
                                                state.isMockLocation -> SmanBenColors.ErrorSoft
                                                inRadius -> SmanBenColors.SuccessSoft
                                                else -> SmanBenColors.WarningSoft
                                            }
                                        ),
                                    contentAlignment = Alignment.Center,
                                ) {
                                    Icon(
                                        imageVector = if (state.isMockLocation) Icons.Rounded.GpsOff else Icons.Rounded.MyLocation,
                                        contentDescription = null,
                                        tint = when {
                                            state.isMockLocation -> SmanBenColors.Error
                                            inRadius -> SmanBenColors.Success
                                            else -> SmanBenColors.Warning
                                        },
                                    )
                                }
                                Spacer(Modifier.width(SmanSpacing.sm))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(
                                        text = when {
                                            state.isMockLocation -> "GPS Palsu Terdeteksi"
                                            allowOutside -> "Izin Presensi Luar Radius Aktif"
                                            dist == null -> "Mengunci Sinyal GPS..."
                                            inRadius -> "Di Dalam Area Sekolah (${GeoUtils.formatDistance(dist)})"
                                            else -> "Di Luar Radius (${GeoUtils.formatDistance(dist)} / ${radius.toInt()} m)"
                                        },
                                        style = MaterialTheme.typography.titleSmall,
                                        fontWeight = FontWeight.Bold,
                                    )
                                    Text(
                                        text = if (state.isMockLocation) {
                                            "Matikan aplikasi mock GPS untuk melakukan presensi."
                                        } else {
                                            "Validasi koordinat tetap diverifikasi ulang di server."
                                        },
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                }
                                IconButton(onClick = { gpsTrigger++ }) {
                                    Icon(Icons.Rounded.GpsFixed, contentDescription = "Perbarui GPS", tint = SmanBenColors.AccentBlue)
                                }
                            }
                        }
                    }

                    // Step 2: Live Camera + Face Verification Frame
                    item {
                        val faceReady = state.faceDetected && (state.livenessPassed || statusInfo?.livenessEnabled == false)
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Column(
                                modifier = Modifier.padding(SmanSpacing.md),
                                verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                            ) {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Text(
                                        text = "Verifikasi Wajah & Liveness",
                                        style = MaterialTheme.typography.titleSmall,
                                        fontWeight = FontWeight.Bold,
                                    )
                                    StatusPill(
                                        text = if (faceReady) "Terverifikasi" else "Menunggu",
                                        containerColor = if (faceReady) SmanBenColors.SuccessSoft else SmanBenColors.AccentBlueSoft,
                                        contentColor = if (faceReady) SmanBenColors.Success else SmanBenColors.AccentBlue,
                                    )
                                }

                                Box(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .height(276.dp)
                                        .clip(RoundedCornerShape(SmanRadius.lg))
                                        .background(SmanBenColors.Navy950),
                                    contentAlignment = Alignment.Center,
                                ) {
                                    key(cameraSessionKey) {
                                        FaceCameraPreview(
                                            modifier = Modifier.fillMaxSize(),
                                            requireLiveness = statusInfo?.livenessEnabled ?: true,
                                            onUpdate = viewModel::onFaceUpdate,
                                        )
                                    }
                                    Box(
                                        modifier = Modifier
                                            .size(180.dp)
                                            .border(
                                                width = 2.5.dp,
                                                color = if (faceReady) SmanBenColors.SuccessLight else Color.White.copy(alpha = 0.8f),
                                                shape = CircleShape,
                                            )
                                    )
                                    Surface(
                                        modifier = Modifier
                                            .align(Alignment.BottomCenter)
                                            .padding(SmanSpacing.sm),
                                        color = SmanBenColors.Navy950.copy(alpha = 0.82f),
                                        shape = RoundedCornerShape(SmanRadius.pill),
                                    ) {
                                        Text(
                                            text = state.faceHint,
                                            color = Color.White,
                                            style = MaterialTheme.typography.labelMedium,
                                            modifier = Modifier.padding(horizontal = 14.dp, vertical = 6.dp),
                                        )
                                    }
                                }

                                // Mode Switch: Masuk / Pulang (resets liveness cleanly!)
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                                ) {
                                    listOf("Masuk", "Pulang").forEach { mode ->
                                        val isSelected = jenis == mode
                                        val alreadyDone = (mode == "Masuk" && hasMasuk) || (mode == "Pulang" && hasPulang)
                                        FilterChip(
                                            selected = isSelected,
                                            onClick = {
                                                if (jenis != mode) {
                                                    jenis = mode
                                                    viewModel.resetFaceCapture()
                                                    cameraSessionKey++
                                                }
                                            },
                                            modifier = Modifier.weight(1f),
                                            label = {
                                                Text(
                                                    text = if (alreadyDone) "$mode ✓" else "Absen $mode",
                                                    modifier = Modifier.fillMaxWidth(),
                                                    textAlign = TextAlign.Center,
                                                )
                                            },
                                        )
                                    }
                                }

                                val currentModeDone = (jenis == "Masuk" && hasMasuk) || (jenis == "Pulang" && hasPulang)
                                SmanPrimaryButton(
                                    text = when {
                                        state.isSubmitting -> "Mengirim Presensi..."
                                        currentModeDone -> "Absen $jenis Hari Ini Sudah Tercatat"
                                        else -> "Kirim Presensi $jenis Sekarang"
                                    },
                                    icon = Icons.Rounded.CameraAlt,
                                    enabled = !currentModeDone && !state.isMockLocation,
                                    isLoading = state.isSubmitting,
                                    onClick = { viewModel.submitLive(jenis) },
                                    modifier = Modifier.fillMaxWidth(),
                                )
                            }
                        }
                    }
                }
            }

            // TAB 1: Manual Absence Request (Izin / Sakit / Dinas Luar)
            if (selectedTab == 1) {
                val options = if (isSiswa) listOf("Izin", "Sakit") else listOf("Izin", "Sakit", "Dinas Luar")
                item {
                    SmanCard(modifier = Modifier.fillMaxWidth()) {
                        Column(
                            modifier = Modifier.padding(SmanSpacing.lg),
                            verticalArrangement = Arrangement.spacedBy(SmanSpacing.md),
                        ) {
                            Column(verticalArrangement = Arrangement.spacedBy(SmanSpacing.xxs)) {
                                Text("Pengajuan Ketidakhadiran", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                                Text(
                                    "Pengajuan akan tercatat dengan status Menunggu Verifikasi oleh sekolah.",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }

                            Row(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                                options.forEach { st ->
                                    FilterChip(
                                        selected = manualStatus == st,
                                        onClick = { manualStatus = st },
                                        label = { Text(st) },
                                    )
                                }
                            }

                            SmanTextField(
                                value = manualNote,
                                onValueChange = { manualNote = it },
                                label = "Alasan / Keterangan *",
                                placeholder = "Tuliskan alasan izin, sakit, atau nomor surat tugas...",
                                singleLine = false,
                                minLines = 3,
                            )

                            SmanPrimaryButton(
                                text = if (state.isSubmitting) "Mengirim Pengajuan..." else "Kirim Laporan $manualStatus",
                                icon = Icons.Rounded.Send,
                                isLoading = state.isSubmitting,
                                onClick = {
                                    viewModel.submitManual(manualStatus, manualNote)
                                    if (manualNote.trim().length >= 5) manualNote = ""
                                },
                                modifier = Modifier.fillMaxWidth(),
                            )
                        }
                    }
                }
            }

            // TAB 2: Monthly Rekap & History (wired to /api/v2/absensi/rekap?bulan=YYYY-MM)
            if (selectedTab == 2) {
                item {
                    SmanCard(modifier = Modifier.fillMaxWidth()) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = SmanSpacing.sm, vertical = SmanSpacing.xs),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.SpaceBetween,
                        ) {
                            IconButton(
                                onClick = { viewModel.loadMonthRekap(state.selectedMonth.minusMonths(1)) },
                            ) {
                                Icon(Icons.Rounded.ChevronLeft, contentDescription = "Bulan sebelumnya")
                            }
                            Text(
                                text = state.selectedMonth.format(monthFormatter).replaceFirstChar { it.uppercase() },
                                style = MaterialTheme.typography.titleMedium,
                                fontWeight = FontWeight.Bold,
                            )
                            IconButton(
                                enabled = state.selectedMonth < YearMonth.now(),
                                onClick = { viewModel.loadMonthRekap(state.selectedMonth.plusMonths(1)) },
                            ) {
                                Icon(Icons.Rounded.ChevronRight, contentDescription = "Bulan berikutnya")
                            }
                        }
                    }
                }

                state.rekapStats?.let { ms ->
                    item {
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                            MiniStatBox("Hadir", "${ms.hadir}", SmanBenColors.Success, Modifier.weight(1f))
                            MiniStatBox("Telat", "${ms.terlambat}", SmanBenColors.Warning, Modifier.weight(1f))
                            MiniStatBox("Izin", "${ms.izin}", SmanBenColors.Info, Modifier.weight(1f))
                            MiniStatBox("Sakit", "${ms.sakit}", SmanBenColors.Error, Modifier.weight(1f))
                        }
                    }
                }

                if (state.isLoadingRekap) {
                    item { SmanLoadingState("Memuat rekap bulan ini...") }
                } else if (state.rekapLogs.isEmpty()) {
                    item {
                        SmanEmptyState(
                            icon = Icons.Rounded.EventNote,
                            title = "Belum Ada Catatan Presensi",
                            subtitle = "Tidak ada log kehadiran yang tercatat pada bulan ini.",
                        )
                    }
                } else {
                    items(state.rekapLogs, key = { "${it.id}_${it.tanggal}_${it.jam}" }) { log ->
                        val isLateOrPending = log.status.contains("Terlambat", true) || log.statusKonfirmasi.equals("Pending", true)
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(SmanSpacing.md),
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                                    Text(
                                        text = "${log.tanggal} • ${log.jenis}",
                                        style = MaterialTheme.typography.titleSmall,
                                        fontWeight = FontWeight.SemiBold,
                                    )
                                    Text(
                                        text = "Pukul ${log.jam.take(5)} WITA" + (log.jarak?.takeIf { it > 0 }?.let { " • ${GeoUtils.formatDistance(it)}" } ?: ""),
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
                                StatusPill(
                                    text = log.status,
                                    containerColor = if (isLateOrPending) SmanBenColors.WarningSoft else SmanBenColors.SuccessSoft,
                                    contentColor = if (isLateOrPending) SmanBenColors.Warning else SmanBenColors.Success,
                                )
                            }
                        }
                    }
                }

                item {
                    SmanSecondaryButton(
                        text = "Buka Rekap Lengkap di Portal Web",
                        icon = Icons.AutoMirrored.Rounded.OpenInNew,
                        onClick = { onOpenFullRekap(if (isSiswa) "/siswa/absensi" else "/gtk/absensi/rekap") },
                        modifier = Modifier.fillMaxWidth(),
                    )
                }
            }
        }
    }
}

@Composable
private fun MiniStatBox(label: String, value: String, color: Color, modifier: Modifier = Modifier) {
    SmanCard(modifier = modifier, cornerRadius = SmanRadius.md) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(vertical = SmanSpacing.sm, horizontal = SmanSpacing.xs),
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            Text(value, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold, color = color)
            Text(label, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}
