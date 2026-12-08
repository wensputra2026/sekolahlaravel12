package com.smanbenlutu.portal.feature.attendance

import android.Manifest
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.ArrowBack
import androidx.compose.material.icons.rounded.AccessTime
import androidx.compose.material.icons.rounded.CheckCircle
import androidx.compose.material.icons.rounded.LocationOn
import androidx.compose.material.icons.rounded.Warning
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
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
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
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
    val statusInfo: AttendanceStatusInfo? = null,
    val distanceMeters: Double? = null,
    val isMockLocation: Boolean = false,
    val message: String? = null,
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
            when (val res = attendanceRepository.fetchStatus()) {
                is AppResult.Success -> _uiState.update { it.copy(statusInfo = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(message = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun updateLocation(lat: Double, lng: Double, isMock: Boolean) {
        val info = _uiState.value.statusInfo ?: return
        val dist = GeoUtils.distanceMeters(lat, lng, info.schoolLat, info.schoolLng)
        _uiState.update {
            it.copy(
                distanceMeters = dist,
                isMockLocation = isMock,
                message = if (isMock) "Terdeteksi Fake GPS / Mock Location. Matikan aplikasi lokasi palsu!" else null,
            )
        }
    }
}

@OptIn(ExperimentalPermissionsApi::class)
@Composable
fun AttendanceScreen(
    onBack: () -> Unit,
    viewModel: AttendanceViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var selectedTab by remember { mutableIntStateOf(0) }
    var faceState by remember { mutableStateOf(FaceVerificationState()) }
    var confirmResult by remember { mutableStateOf<String?>(null) }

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
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .background(Brush.horizontalGradient(listOf(SmanBenColors.NavyDeep, SmanBenColors.BrandBlue)))
                    .padding(horizontal = 8.dp, vertical = 12.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                IconButton(onClick = onBack) {
                    Icon(Icons.AutoMirrored.Rounded.ArrowBack, contentDescription = "Kembali", tint = Color.White)
                }
                Text("Presensi", color = Color.White, fontWeight = FontWeight.Bold, fontSize = 18.sp)
            }
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp),
        ) {
            TabRow(selectedTabIndex = selectedTab) {
                Tab(selected = selectedTab == 0, onClick = { selectedTab = 0 }, text = { Text("Masuk") })
                Tab(selected = selectedTab == 1, onClick = { selectedTab = 1 }, text = { Text("Pulang") })
            }

            if (!permState.allPermissionsGranted) {
                Card(shape = RoundedCornerShape(16.dp)) {
                    Column(modifier = Modifier.padding(18.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Izin Kamera & Lokasi Diperlukan", fontWeight = FontWeight.Bold)
                        Text(
                            "Aplikasi membutuhkan akses Kamera dan GPS untuk memverifikasi wajah dan radius lokasi sekolah.",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                        Button(
                            onClick = { permState.launchMultiplePermissionRequest() },
                            colors = ButtonDefaults.buttonColors(containerColor = SmanBenColors.BrandEmerald),
                        ) {
                            Text("Izinkan Kamera & GPS")
                        }
                    }
                }
            } else {
                // CameraX Face Frame (matching mockup green frame + "Wajah Terverifikasi")
                Surface(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(260.dp),
                    shape = RoundedCornerShape(20.dp),
                    border = BorderStroke(
                        3.dp,
                        if (faceState.faceDetected && faceState.livenessPassed) SmanBenColors.BrandEmerald else SmanBenColors.BrandGold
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

                Card(shape = RoundedCornerShape(16.dp)) {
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
                                    distance != null -> "Lokasi: ${distance.roundToInt()} m dari sekolah (Radius ${radiusLimit.roundToInt()} m)"
                                    else -> "Mencari koordinat GPS sekolah..."
                                },
                                fontSize = 13.sp,
                                fontWeight = FontWeight.SemiBold,
                            )
                        }
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Icon(Icons.Rounded.AccessTime, contentDescription = null, tint = SmanBenColors.BrandBlue)
                            Spacer(Modifier.width(8.dp))
                            Text(
                                text = "Waktu Server: ${state.statusInfo?.serverTime ?: "--:--"} WITA",
                                fontSize = 13.sp,
                            )
                        }
                    }
                }

                confirmResult?.let { msg ->
                    Surface(
                        shape = RoundedCornerShape(12.dp),
                        color = SmanBenColors.BrandEmerald.copy(alpha = 0.14f),
                    ) {
                        Text(msg, modifier = Modifier.padding(12.dp), color = SmanBenColors.BrandEmeraldDark, fontWeight = FontWeight.SemiBold, fontSize = 12.sp)
                    }
                }

                Button(
                    onClick = {
                        val modeLabel = if (selectedTab == 0) "Masuk" else "Pulang"
                        confirmResult = "Verifikasi lokal ($modeLabel) lulus! Siap dikirim ke endpoint submit presensi Laravel."
                    },
                    enabled = faceState.faceDetected && !state.isMockLocation,
                    shape = RoundedCornerShape(14.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = SmanBenColors.BrandEmerald),
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(50.dp),
                ) {
                    Text("Simpan Presensi", fontWeight = FontWeight.Bold, fontSize = 15.sp, color = Color.White)
                }
            }
        }
    }
}
