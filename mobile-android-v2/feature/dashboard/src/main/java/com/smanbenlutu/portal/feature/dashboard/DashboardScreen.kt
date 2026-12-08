package com.smanbenlutu.portal.feature.dashboard

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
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
import androidx.compose.material.icons.automirrored.rounded.Chat
import androidx.compose.material.icons.automirrored.rounded.FactCheck
import androidx.compose.material.icons.automirrored.rounded.Logout
import androidx.compose.material.icons.rounded.Assessment
import androidx.compose.material.icons.rounded.Badge
import androidx.compose.material.icons.rounded.Book
import androidx.compose.material.icons.rounded.CalendarMonth
import androidx.compose.material.icons.rounded.CameraAlt
import androidx.compose.material.icons.rounded.Chat
import androidx.compose.material.icons.rounded.Class
import androidx.compose.material.icons.rounded.Computer
import androidx.compose.material.icons.rounded.ExpandLess
import androidx.compose.material.icons.rounded.ExpandMore
import androidx.compose.material.icons.rounded.FolderShared
import androidx.compose.material.icons.rounded.Groups
import androidx.compose.material.icons.rounded.Home
import androidx.compose.material.icons.rounded.LocalLibrary
import androidx.compose.material.icons.rounded.Menu
import androidx.compose.material.icons.rounded.Notifications
import androidx.compose.material.icons.rounded.Person
import androidx.compose.material.icons.rounded.QrCodeScanner
import androidx.compose.material.icons.rounded.School
import androidx.compose.material.icons.rounded.Settings
import androidx.compose.material.icons.rounded.SwapHoriz
import androidx.compose.material3.Badge
import androidx.compose.material3.BadgedBox
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.DrawerValue
import androidx.compose.material3.FloatingActionButton
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalDrawerSheet
import androidx.compose.material3.ModalNavigationDrawer
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.NavigationDrawerItem
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.rememberDrawerState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import com.smanbenlutu.portal.designsystem.R as DesignR
import com.smanbenlutu.portal.designsystem.components.FeatureGridItem
import com.smanbenlutu.portal.designsystem.components.OfflineModeBanner
import com.smanbenlutu.portal.designsystem.components.StatMetricTile
import com.smanbenlutu.portal.designsystem.components.StatusPill
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import kotlinx.coroutines.launch

@Composable
fun DashboardScreen(
    onOpenAttendance: () -> Unit,
    onOpenGuruWali: () -> Unit,
    onOpenLibraryScan: () -> Unit,
    onOpenSchoolServices: () -> Unit,
    onOpenAcademic: () -> Unit,
    onOpenRoleSwitcher: () -> Unit,
    onLoggedOut: () -> Unit,
    viewModel: DashboardViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val cachedSchedules by viewModel.cachedSchedules.collectAsStateWithLifecycle()
    val drawerState = rememberDrawerState(DrawerValue.Closed)
    val scope = rememberCoroutineScope()
    var guruWaliExpanded by remember { mutableStateOf(true) }

    val user = state.session?.user
    val activeRole = (state.dashboard?.activeRole ?: user?.activeRole ?: "gtk").lowercase()
    val metrics = state.dashboard?.metrics.orEmpty()
    val schedules = state.dashboard?.todaySchedules?.takeIf { it.isNotEmpty() } ?: cachedSchedules

    ModalNavigationDrawer(
        drawerState = drawerState,
        drawerContent = {
            ModalDrawerSheet {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(Brush.horizontalGradient(listOf(SmanBenColors.NavyDeep, SmanBenColors.BrandBlue)))
                        .padding(18.dp),
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Image(
                            painter = painterResource(id = DesignR.drawable.school_logo),
                            contentDescription = "Logo SMAN Benlutu",
                            contentScale = ContentScale.Fit,
                            modifier = Modifier
                                .size(44.dp)
                                .clip(CircleShape)
                                .background(Color.White)
                                .padding(4.dp),
                        )
                        Spacer(Modifier.width(12.dp))
                        Column {
                            Text(
                                text = user?.name ?: "Pengguna SMAN Benlutu",
                                color = Color.White,
                                fontWeight = FontWeight.Bold,
                                fontSize = 15.sp,
                            )
                            Text(
                                text = "Peran Aktif: ${activeRole.uppercase()}",
                                color = SmanBenColors.BrandGold,
                                fontSize = 12.sp,
                                fontWeight = FontWeight.SemiBold,
                            )
                        }
                    }
                }
                Spacer(Modifier.height(8.dp))
                NavigationDrawerItem(
                    label = { Text("Beranda") },
                    selected = true,
                    icon = { Icon(Icons.Rounded.Home, contentDescription = null) },
                    onClick = { scope.launch { drawerState.close() } },
                )
                NavigationDrawerItem(
                    label = { Text("Akademik & Jadwal") },
                    selected = false,
                    icon = { Icon(Icons.Rounded.CalendarMonth, contentDescription = null) },
                    onClick = {
                        scope.launch { drawerState.close() }
                        onOpenAcademic()
                    },
                )
                if (activeRole != "siswa") {
                    NavigationDrawerItem(
                        label = { Text("Guru Wali (8 Tugas)") },
                        selected = false,
                        icon = { Icon(Icons.Rounded.Groups, contentDescription = null) },
                        badge = {
                            Icon(
                                if (guruWaliExpanded) Icons.Rounded.ExpandLess else Icons.Rounded.ExpandMore,
                                contentDescription = null,
                            )
                        },
                        onClick = { guruWaliExpanded = !guruWaliExpanded },
                    )
                    AnimatedVisibility(visible = guruWaliExpanded) {
                        Column(modifier = Modifier.padding(start = 28.dp)) {
                            NavigationDrawerItem(
                                label = { Text("Daftar Siswa Dampingan", fontSize = 13.sp) },
                                selected = false,
                                onClick = {
                                    scope.launch { drawerState.close() }
                                    onOpenGuruWali()
                                },
                            )
                            NavigationDrawerItem(
                                label = { Text("Catatan Pendampingan", fontSize = 13.sp) },
                                selected = false,
                                onClick = {
                                    scope.launch { drawerState.close() }
                                    onOpenGuruWali()
                                },
                            )
                        }
                    }
                }
                NavigationDrawerItem(
                    label = { Text("Presensi Wajah & Lokasi") },
                    selected = false,
                    icon = { Icon(Icons.Rounded.CameraAlt, contentDescription = null) },
                    onClick = {
                        scope.launch { drawerState.close() }
                        onOpenAttendance()
                    },
                )
                NavigationDrawerItem(
                    label = { Text("Perpustakaan Scan QR") },
                    selected = false,
                    icon = { Icon(Icons.Rounded.QrCodeScanner, contentDescription = null) },
                    onClick = {
                        scope.launch { drawerState.close() }
                        onOpenLibraryScan()
                    },
                )
                NavigationDrawerItem(
                    label = { Text("Layanan Sekolah & CBT") },
                    selected = false,
                    icon = { Icon(Icons.Rounded.Computer, contentDescription = null) },
                    onClick = {
                        scope.launch { drawerState.close() }
                        onOpenSchoolServices()
                    },
                )
                HorizontalDivider(modifier = Modifier.padding(vertical = 8.dp))
                NavigationDrawerItem(
                    label = { Text("Ganti Peran Pengguna") },
                    selected = false,
                    icon = { Icon(Icons.Rounded.SwapHoriz, contentDescription = null) },
                    onClick = {
                        scope.launch { drawerState.close() }
                        onOpenRoleSwitcher()
                    },
                )
                NavigationDrawerItem(
                    label = { Text("Keluar", color = SmanBenColors.ErrorRed) },
                    selected = false,
                    icon = { Icon(Icons.AutoMirrored.Rounded.Logout, contentDescription = null, tint = SmanBenColors.ErrorRed) },
                    onClick = { viewModel.logout(onLoggedOut) },
                )
            }
        }
    ) {
        Scaffold(
            topBar = {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(Brush.horizontalGradient(listOf(SmanBenColors.NavyDeep, SmanBenColors.BrandBlue)))
                        .padding(horizontal = 12.dp, vertical = 14.dp),
                ) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        IconButton(onClick = { scope.launch { drawerState.open() } }) {
                            Icon(Icons.Rounded.Menu, contentDescription = "Menu", tint = Color.White)
                        }
                        Column(modifier = Modifier.weight(1f)) {
                            Text(
                                text = when (activeRole) {
                                    "admin" -> "Dashboard Admin"
                                    "kepala-sekolah" -> "Dashboard Kepala Sekolah"
                                    "siswa" -> "Dashboard Siswa"
                                    else -> "Beranda ${activeRole.uppercase()}"
                                },
                                color = Color.White,
                                fontWeight = FontWeight.Bold,
                                fontSize = 17.sp,
                            )
                            Text(
                                text = "${user?.name ?: "SMAN Benlutu"} • T.A. ${state.session?.activeYear?.year ?: "2026/2027"}",
                                color = Color.White.copy(alpha = 0.8f),
                                fontSize = 11.sp,
                            )
                        }
                        IconButton(onClick = onOpenRoleSwitcher) {
                            Icon(Icons.Rounded.SwapHoriz, contentDescription = "Ganti Peran", tint = Color.White)
                        }
                        BadgedBox(
                            badge = {
                                val unread = state.notifications.count { !it.isRead }
                                if (unread > 0) Badge { Text("$unread") }
                            }
                        ) {
                            IconButton(onClick = { viewModel.refresh() }) {
                                Icon(Icons.Rounded.Notifications, contentDescription = "Notifikasi", tint = Color.White)
                            }
                        }
                    }
                }
            },
            bottomBar = {
                NavigationBar {
                    NavigationBarItem(
                        selected = true,
                        onClick = {},
                        icon = { Icon(Icons.Rounded.Home, contentDescription = "Beranda") },
                        label = { Text("Beranda", fontSize = 11.sp) },
                    )
                    NavigationBarItem(
                        selected = false,
                        onClick = onOpenAcademic,
                        icon = { Icon(Icons.AutoMirrored.Rounded.FactCheck, contentDescription = "Aktivitas") },
                        label = { Text("Akademik", fontSize = 11.sp) },
                    )
                    NavigationBarItem(
                        selected = false,
                        onClick = onOpenLibraryScan,
                        icon = {
                            FloatingActionButton(
                                onClick = onOpenLibraryScan,
                                containerColor = SmanBenColors.BrandEmerald,
                                contentColor = Color.White,
                                modifier = Modifier.size(44.dp),
                            ) {
                                Icon(Icons.Rounded.QrCodeScanner, contentDescription = "Scan")
                            }
                        },
                        label = { Text("Scan", fontSize = 11.sp) },
                    )
                    NavigationBarItem(
                        selected = false,
                        onClick = onOpenSchoolServices,
                        icon = { Icon(Icons.AutoMirrored.Rounded.Chat, contentDescription = "Layanan") },
                        label = { Text("Layanan", fontSize = 11.sp) },
                    )
                    NavigationBarItem(
                        selected = false,
                        onClick = onOpenRoleSwitcher,
                        icon = { Icon(Icons.Rounded.Person, contentDescription = "Profil") },
                        label = { Text("Peran", fontSize = 11.sp) },
                    )
                }
            }
        ) { padding ->
            LazyColumn(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentPadding = PaddingValues(16.dp),
                verticalArrangement = Arrangement.spacedBy(16.dp),
            ) {
                item {
                    OfflineModeBanner(visible = state.isOffline)
                }

                // Role-adaptive Metrics Row
                item {
                    when (activeRole) {
                        "admin", "kepala-sekolah" -> {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.spacedBy(10.dp),
                            ) {
                                StatMetricTile(
                                    value = "${metrics["siswa_aktif"] ?: 0}",
                                    label = "Siswa Aktif",
                                    icon = Icons.Rounded.School,
                                    tint = SmanBenColors.BrandBlue,
                                    modifier = Modifier.weight(1f),
                                )
                                StatMetricTile(
                                    value = "${metrics["gtk_total"] ?: 0}",
                                    label = "Guru / GTK",
                                    icon = Icons.Rounded.Groups,
                                    tint = SmanBenColors.BrandGold,
                                    modifier = Modifier.weight(1f),
                                )
                                StatMetricTile(
                                    value = "${metrics["absensi_gtk_hari_ini"] ?: 0}",
                                    label = "Hadir GTK",
                                    icon = Icons.Rounded.CameraAlt,
                                    tint = SmanBenColors.BrandEmerald,
                                    modifier = Modifier.weight(1f),
                                )
                            }
                        }
                        "siswa" -> {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.spacedBy(10.dp),
                            ) {
                                StatMetricTile(
                                    value = "${metrics["hadir_bulan_ini"] ?: 0}",
                                    label = "Hadir Bulan Ini",
                                    icon = Icons.Rounded.CameraAlt,
                                    tint = SmanBenColors.BrandEmerald,
                                    modifier = Modifier.weight(1f),
                                    onClick = onOpenAttendance,
                                )
                                StatMetricTile(
                                    value = if ((metrics["guru_wali_id"] ?: 0L) > 0L) "Aktif" else "Belum",
                                    label = "Guru Wali",
                                    icon = Icons.Rounded.Groups,
                                    tint = SmanBenColors.BrandBlue,
                                    modifier = Modifier.weight(1f),
                                    onClick = onOpenGuruWali,
                                )
                            }
                        }
                        else -> {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.spacedBy(10.dp),
                            ) {
                                StatMetricTile(
                                    value = "${metrics["siswa_bimbingan"] ?: 0}",
                                    label = "Siswa Bimbingan",
                                    icon = Icons.Rounded.Groups,
                                    tint = SmanBenColors.BrandEmerald,
                                    modifier = Modifier.weight(1f),
                                    onClick = onOpenGuruWali,
                                )
                                StatMetricTile(
                                    value = "${metrics["absen_hari_ini"] ?: 0}",
                                    label = "Log Absen Hari Ini",
                                    icon = Icons.Rounded.CameraAlt,
                                    tint = SmanBenColors.BrandBlue,
                                    modifier = Modifier.weight(1f),
                                    onClick = onOpenAttendance,
                                )
                            }
                        }
                    }
                }

                // Quick Menu Grid (4 Columns matching Mockup)
                item {
                    Card(
                        shape = RoundedCornerShape(18.dp),
                        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
                    ) {
                        Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                            Text("Menu Utama", fontWeight = FontWeight.Bold, fontSize = 14.sp)
                            Row(modifier = Modifier.fillMaxWidth()) {
                                FeatureGridItem("Jadwal", Icons.Rounded.CalendarMonth, SmanBenColors.BrandBlue, onOpenAcademic, Modifier.weight(1f))
                                FeatureGridItem("Absensi", Icons.Rounded.CameraAlt, SmanBenColors.BrandEmerald, onOpenAttendance, Modifier.weight(1f))
                                FeatureGridItem("Guru Wali", Icons.Rounded.Groups, SmanBenColors.IndigoAccent, onOpenGuruWali, Modifier.weight(1f))
                                FeatureGridItem("Scan Perpus", Icons.Rounded.QrCodeScanner, SmanBenColors.TealAccent, onOpenLibraryScan, Modifier.weight(1f))
                            }
                            Row(modifier = Modifier.fillMaxWidth()) {
                                FeatureGridItem("Kelas / Jurnal", Icons.Rounded.Class, SmanBenColors.PurpleAccent, onOpenAcademic, Modifier.weight(1f))
                                FeatureGridItem("Nilai / Rapor", Icons.Rounded.Assessment, SmanBenColors.BrandGold, onOpenAcademic, Modifier.weight(1f))
                                FeatureGridItem("CBT Ujian", Icons.Rounded.Computer, SmanBenColors.ErrorRed, onOpenSchoolServices, Modifier.weight(1f))
                                FeatureGridItem("Layanan", Icons.Rounded.LocalLibrary, SmanBenColors.BrandBlueLight, onOpenSchoolServices, Modifier.weight(1f))
                            }
                        }
                    }
                }

                // Jadwal Hari Ini
                item {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text("Jadwal Hari Ini", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                        Text(
                            "Lihat Semua",
                            fontSize = 12.sp,
                            fontWeight = FontWeight.SemiBold,
                            color = MaterialTheme.colorScheme.primary,
                            modifier = Modifier.clickable(onClick = onOpenAcademic),
                        )
                    }
                }

                if (schedules.isEmpty()) {
                    item {
                        Card(shape = RoundedCornerShape(14.dp)) {
                            Text(
                                text = "Tidak ada jadwal aktif hari ini atau sedang akhir pekan.",
                                fontSize = 12.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                modifier = Modifier.padding(16.dp),
                            )
                        }
                    }
                } else {
                    items(schedules) { item ->
                        Card(
                            shape = RoundedCornerShape(14.dp),
                            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                        ) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(14.dp),
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                StatusPill(
                                    text = "${item.jamMulai.take(5)} - ${item.jamSelesai.take(5)}",
                                    containerColor = SmanBenColors.BrandBlue.copy(alpha = 0.12f),
                                    contentColor = SmanBenColors.BrandBlue,
                                )
                                Spacer(Modifier.width(12.dp))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(item.mapel, fontWeight = FontWeight.Bold, fontSize = 13.sp)
                                    val sub = item.kelas ?: item.guru ?: "-"
                                    Text(sub, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
