package com.smanbenlutu.portal.feature.dashboard

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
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
import androidx.compose.material.icons.automirrored.rounded.KeyboardArrowRight
import androidx.compose.material.icons.automirrored.rounded.Logout
import androidx.compose.material.icons.rounded.CalendarMonth
import androidx.compose.material.icons.rounded.Campaign
import androidx.compose.material.icons.rounded.CameraAlt
import androidx.compose.material.icons.rounded.CheckCircle
import androidx.compose.material.icons.rounded.GridView
import androidx.compose.material.icons.rounded.History
import androidx.compose.material.icons.rounded.Home
import androidx.compose.material.icons.rounded.Language
import androidx.compose.material.icons.rounded.LockReset
import androidx.compose.material.icons.rounded.Notifications
import androidx.compose.material.icons.rounded.Person
import androidx.compose.material.icons.rounded.Refresh
import androidx.compose.material.icons.rounded.Schedule
import androidx.compose.material.icons.rounded.Search
import androidx.compose.material.icons.rounded.SwapHoriz
import androidx.compose.material.icons.rounded.SystemUpdate
import androidx.compose.material3.Badge
import androidx.compose.material3.BadgedBox
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.FilterChip
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Tab
import androidx.compose.material3.TabRow
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.designsystem.R as DesignR
import com.smanbenlutu.portal.designsystem.components.KpiMetricCard
import com.smanbenlutu.portal.designsystem.components.MenuGridTile
import com.smanbenlutu.portal.designsystem.components.OfflineModeBanner
import com.smanbenlutu.portal.designsystem.components.SmanCard
import com.smanbenlutu.portal.designsystem.components.SmanTopBar
import com.smanbenlutu.portal.designsystem.components.StatusPill
import com.smanbenlutu.portal.designsystem.components.UserAvatar
import com.smanbenlutu.portal.designsystem.components.mapMenuIcon
import com.smanbenlutu.portal.designsystem.components.mapToneColor
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.domain.model.MenuShortcut
import com.smanbenlutu.portal.domain.model.ScheduleItem

@Composable
fun DashboardScreen(
    onOpenAttendance: (initialTab: Int) -> Unit,
    onOpenGuruWali: () -> Unit,
    onOpenLibraryScan: () -> Unit,
    onOpenSchoolServices: () -> Unit,
    onOpenAcademic: () -> Unit,
    onOpenRoleSwitcher: () -> Unit,
    onOpenPortalWeb: (title: String, urlOrPath: String) -> Unit,
    onLoggedOut: () -> Unit,
    viewModel: DashboardViewModel = hiltViewModel(),
) {
    var selectedTab by rememberSaveable { mutableIntStateOf(0) }
    var infoSubTab by rememberSaveable { mutableIntStateOf(0) }
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val cachedSchedules by viewModel.cachedSchedules.collectAsStateWithLifecycle()

    val user = state.dashboard?.user ?: state.session?.user
    val activeRole = (state.dashboard?.activeRole ?: user?.activeRole ?: "gtk").lowercase()
    val roleLabel = state.dashboard?.roleLabel?.ifBlank { user?.roleLabel.orEmpty() }
        ?: activeRole.replace("-", " ").uppercase()
    val availableRoles = state.dashboard?.availableRoles?.takeIf { it.isNotEmpty() }
        ?: state.session?.availableRoles.orEmpty()
    val unreadNotifCount = state.notifications.count { !it.isRead }

    val handleMenuClick: (MenuShortcut) -> Unit = { menu ->
        val p = menu.path.lowercase()
        when {
            p == "/app/menu" -> selectedTab = 1
            p == "/app/informasi" || p.startsWith("/app/informasi?") -> {
                infoSubTab = if (p.contains("pengumuman")) 1 else 0
                selectedTab = 2
            }
            p == "/app/profil" -> selectedTab = 3
            p == "/gtk/absensi" || p == "/siswa/absensi" -> onOpenAttendance(0)
            p == "/gtk/absensi/rekap" -> onOpenAttendance(2)
            p == "/gtk/jadwal" || p == "/siswa/jadwal" -> onOpenAcademic()
            p == "/gtk/guru-wali" || p == "/gtk/guru_wali" -> onOpenGuruWali()
            p == "/gtk/perpustakaan/scan" -> onOpenLibraryScan()
            else -> onOpenPortalWeb(menu.label, menu.href.ifBlank { menu.path })
        }
    }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = when (selectedTab) {
                    0 -> "SMA Negeri Benlutu"
                    1 -> "Menu $roleLabel"
                    2 -> "Informasi & Pesan"
                    else -> "Profil Pengguna"
                },
                subtitle = when (selectedTab) {
                    0 -> "${roleLabel} • T.A. ${state.dashboard?.activeYear?.year ?: state.session?.activeYear?.year ?: "2026/2027"}"
                    1 -> "Fitur sesuai hak akses peran aktif"
                    2 -> "Berita, pengumuman, agenda & notifikasi"
                    else -> "${user?.identityLabel ?: "ID"}: ${user?.identityNumber ?: "-"}"
                },
                leadingContent = if (selectedTab == 0) {
                    {
                        Box(
                            modifier = Modifier
                                .size(34.dp)
                                .clip(RoundedCornerShape(10.dp))
                                .background(Color.White)
                                .padding(3.dp),
                            contentAlignment = Alignment.Center,
                        ) {
                            Image(
                                painter = painterResource(id = DesignR.drawable.school_logo),
                                contentDescription = "Logo SMAN Benlutu",
                                contentScale = ContentScale.Fit,
                                modifier = Modifier.fillMaxSize(),
                            )
                        }
                    }
                } else null,
                actions = {
                    if (availableRoles.size > 1 && selectedTab == 0) {
                        IconButton(onClick = onOpenRoleSwitcher) {
                            Icon(Icons.Rounded.SwapHoriz, contentDescription = "Ganti Peran", tint = Color.White)
                        }
                    }
                    IconButton(onClick = { viewModel.refresh() }) {
                        Icon(Icons.Rounded.Refresh, contentDescription = "Segarkan", tint = Color.White)
                    }
                    BadgedBox(
                        badge = {
                            if (unreadNotifCount > 0) Badge { Text("$unreadNotifCount") }
                        }
                    ) {
                        IconButton(onClick = {
                            infoSubTab = 3
                            selectedTab = 2
                        }) {
                            Icon(Icons.Rounded.Notifications, contentDescription = "Notifikasi", tint = Color.White)
                        }
                    }
                },
            )
        },
        bottomBar = {
            NavigationBar(
                containerColor = MaterialTheme.colorScheme.surface,
                tonalElevation = 3.dp,
            ) {
                NavigationBarItem(
                    selected = selectedTab == 0,
                    onClick = { selectedTab = 0 },
                    icon = { Icon(Icons.Rounded.Home, contentDescription = "Beranda") },
                    label = { Text("Beranda", maxLines = 1, overflow = TextOverflow.Ellipsis) },
                )
                NavigationBarItem(
                    selected = selectedTab == 1,
                    onClick = { selectedTab = 1 },
                    icon = { Icon(Icons.Rounded.GridView, contentDescription = "Menu") },
                    label = { Text("Menu", maxLines = 1, overflow = TextOverflow.Ellipsis) },
                )
                NavigationBarItem(
                    selected = selectedTab == 2,
                    onClick = { selectedTab = 2 },
                    icon = {
                        BadgedBox(badge = { if (unreadNotifCount > 0) Badge { Text("$unreadNotifCount") } }) {
                            Icon(Icons.Rounded.Campaign, contentDescription = "Informasi")
                        }
                    },
                    label = { Text("Informasi", maxLines = 1, overflow = TextOverflow.Ellipsis) },
                )
                NavigationBarItem(
                    selected = selectedTab == 3,
                    onClick = { selectedTab = 3 },
                    icon = { Icon(Icons.Rounded.Person, contentDescription = "Profil") },
                    label = { Text("Profil", maxLines = 1, overflow = TextOverflow.Ellipsis) },
                )
            }
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        when (selectedTab) {
            0 -> HomeTabContent(
                modifier = Modifier.padding(padding),
                state = state,
                cachedSchedules = cachedSchedules,
                roleLabel = roleLabel,
                onOpenAttendance = onOpenAttendance,
                onOpenAcademic = onOpenAcademic,
                onOpenRoleSwitcher = onOpenRoleSwitcher,
                onOpenProfileTab = { selectedTab = 3 },
                onOpenPortalWeb = onOpenPortalWeb,
                onMenuClick = handleMenuClick,
            )
            1 -> MenuDirectoryTabContent(
                modifier = Modifier.padding(padding),
                state = state,
                roleLabel = roleLabel,
                availableRoles = availableRoles,
                activeRole = activeRole,
                onSwitchRole = viewModel::switchRole,
                onMenuClick = handleMenuClick,
                onOpenSchoolServices = onOpenSchoolServices,
            )
            2 -> InformasiTabContent(
                modifier = Modifier.padding(padding),
                state = state,
                subTab = infoSubTab,
                onSubTabChange = { infoSubTab = it },
                onOpenPortalWeb = onOpenPortalWeb,
                onClickNotification = { item ->
                    viewModel.markNotificationRead(item)
                    if (!item.url.isNullOrBlank()) {
                        onOpenPortalWeb(item.title, item.url!!)
                    }
                },
            )
            else -> ProfileTabContent(
                modifier = Modifier.padding(padding),
                state = state,
                roleLabel = roleLabel,
                activeRole = activeRole,
                availableRoles = availableRoles,
                onSwitchRole = viewModel::switchRole,
                onOpenAttendance = onOpenAttendance,
                onOpenAcademic = onOpenAcademic,
                onOpenSchoolServices = onOpenSchoolServices,
                onOpenPortalWeb = onOpenPortalWeb,
                onLogout = { viewModel.logout(onLoggedOut) },
            )
        }
    }
}

@Composable
private fun HomeTabContent(
    modifier: Modifier,
    state: DashboardUiState,
    cachedSchedules: List<ScheduleItem>,
    roleLabel: String,
    onOpenAttendance: (Int) -> Unit,
    onOpenAcademic: () -> Unit,
    onOpenRoleSwitcher: () -> Unit,
    onOpenProfileTab: () -> Unit,
    onOpenPortalWeb: (String, String) -> Unit,
    onMenuClick: (MenuShortcut) -> Unit,
) {
    val dash = state.dashboard
    val user = dash?.user ?: state.session?.user
    val activeRole = (dash?.activeRole ?: user?.activeRole ?: "gtk").lowercase()
    val schedules = dash?.todaySchedules?.takeIf { it.isNotEmpty() } ?: cachedSchedules
    val availableRoles = dash?.availableRoles ?: state.session?.availableRoles.orEmpty()

    LazyColumn(
        modifier = modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp),
    ) {
        if (state.isOffline && state.errorBanner != null) {
            item {
                OfflineModeBanner(
                    visible = true,
                    message = state.errorBanner ?: "Gagal terhubung ke server sekolah.",
                )
            }
        }

        // 1. User Identity Hero Card with Real DB Avatar (EASN + v1.4.2 style)
        item {
            SmanCard(
                modifier = Modifier.fillMaxWidth(),
                onClick = onOpenProfileTab,
                cornerRadius = 18.dp,
            ) {
                Column(
                    modifier = Modifier.padding(16.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp),
                ) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(14.dp),
                    ) {
                        UserAvatar(
                            avatarUrl = user?.avatarUrl,
                            name = user?.name ?: "SMAN Benlutu",
                            size = 56.dp,
                        )
                        Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                            StatusPill(
                                text = roleLabel,
                                containerColor = SmanBenColors.BrandGoldSoft,
                                contentColor = SmanBenColors.BrandGold,
                            )
                            Text(
                                text = user?.name ?: "Memuat profil...",
                                style = MaterialTheme.typography.titleMedium,
                                fontWeight = FontWeight.Bold,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                            )
                            Text(
                                text = user?.subDetail?.ifBlank { user.email } ?: user?.email.orEmpty(),
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                            )
                        }
                        if (availableRoles.size > 1) {
                            Surface(
                                shape = RoundedCornerShape(10.dp),
                                color = MaterialTheme.colorScheme.primaryContainer,
                                modifier = Modifier.clickable(onClick = onOpenRoleSwitcher),
                            ) {
                                Row(
                                    modifier = Modifier.padding(horizontal = 10.dp, vertical = 6.dp),
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Icon(
                                        Icons.Rounded.SwapHoriz,
                                        contentDescription = "Ganti Peran",
                                        tint = MaterialTheme.colorScheme.onPrimaryContainer,
                                        modifier = Modifier.size(16.dp),
                                    )
                                }
                            }
                        }
                    }

                    HorizontalDivider(color = MaterialTheme.colorScheme.outline)

                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text(
                            text = "${user?.identityLabel ?: "ID"}: ${user?.identityNumber ?: "-"}",
                            style = MaterialTheme.typography.labelMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                        Text(
                            text = "T.A. ${dash?.activeYear?.year ?: state.session?.activeYear?.year ?: "2026/2027"}",
                            style = MaterialTheme.typography.labelMedium,
                            fontWeight = FontWeight.Bold,
                            color = SmanBenColors.BrandEmerald,
                        )
                    }
                }
            }
        }

        // 2. Today's Attendance Status Card (GTK & Siswa)
        val att = dash?.todayAttendance
        if (att != null && activeRole != "admin") {
            item {
                val bgTint = when {
                    att.isWeekend && !att.checkedIn -> MaterialTheme.colorScheme.primaryContainer
                    att.checkedIn -> SmanBenColors.BrandEmeraldSoft
                    else -> SmanBenColors.BrandGoldSoft
                }
                val fgTint = when {
                    att.isWeekend && !att.checkedIn -> MaterialTheme.colorScheme.onPrimaryContainer
                    att.checkedIn -> SmanBenColors.BrandEmeraldDark
                    else -> SmanBenColors.BrandGold
                }
                Surface(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clickable { onOpenAttendance(0) },
                    shape = RoundedCornerShape(16.dp),
                    color = bgTint,
                    border = BorderStroke(1.dp, fgTint.copy(alpha = 0.28f)),
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Box(
                            modifier = Modifier
                                .size(38.dp)
                                .clip(RoundedCornerShape(12.dp))
                                .background(fgTint.copy(alpha = 0.16f)),
                            contentAlignment = Alignment.Center,
                        ) {
                            Icon(
                                if (att.checkedIn) Icons.Rounded.CheckCircle else Icons.Rounded.CameraAlt,
                                contentDescription = null,
                                tint = fgTint,
                                modifier = Modifier.size(20.dp),
                            )
                        }
                        Spacer(Modifier.width(12.dp))
                        Column(modifier = Modifier.weight(1f)) {
                            Text(
                                text = if (att.checkedIn) "Absensi Hari Ini: ${att.status}" else att.status,
                                style = MaterialTheme.typography.titleSmall,
                                color = fgTint,
                                fontWeight = FontWeight.Bold,
                            )
                            val detailText = when {
                                att.checkedIn && !att.checkoutTime.isNullOrBlank() ->
                                    "Masuk ${att.time ?: "-"} • Pulang ${att.checkoutTime} WITA"
                                att.checkedIn ->
                                    "Masuk ${att.time ?: "-"} WITA • Ketuk untuk Pulang / Riwayat"
                                att.isWeekend ->
                                    "5 hari kerja (Senin–Jumat) • Ketuk untuk Riwayat"
                                else ->
                                    "Ketuk untuk absensi GPS & Wajah atau lihat Riwayat"
                            }
                            Text(
                                text = detailText,
                                style = MaterialTheme.typography.bodySmall,
                                color = fgTint.copy(alpha = 0.85f),
                            )
                        }
                        Icon(Icons.AutoMirrored.Rounded.KeyboardArrowRight, contentDescription = null, tint = fgTint)
                    }
                }
            }
        }

        // 3. Kelas XII Special Highlight (when enabled by Admin)
        val flags = dash?.siswaSeniorFlags
        if (activeRole == "siswa" && flags != null && (flags.kelulusan || flags.skl || flags.eIjazah)) {
            item {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(18.dp))
                        .background(Brush.horizontalGradient(listOf(SmanBenColors.NavyDeep, SmanBenColors.BrandNavy)))
                        .padding(16.dp),
                ) {
                    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        StatusPill(
                            text = "KHUSUS KELAS XII",
                            containerColor = SmanBenColors.BrandGoldBright.copy(alpha = 0.22f),
                            contentColor = Color(0xFFFDE68A),
                        )
                        Text(
                            text = "Pengumuman Kelulusan & Dokumen Akhir",
                            color = Color.White,
                            style = MaterialTheme.typography.titleMedium,
                        )
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            if (flags.kelulusan) {
                                Button(
                                    onClick = { onOpenPortalWeb("Info Kelulusan", "/siswa/kelulusan") },
                                    colors = ButtonDefaults.buttonColors(containerColor = SmanBenColors.BrandGoldBright),
                                ) {
                                    Text("Amplop Kelulusan", color = SmanBenColors.NavyDeep, fontWeight = FontWeight.Bold, fontSize = 12.sp)
                                }
                            }
                            if (flags.skl) {
                                OutlinedButton(onClick = { onOpenPortalWeb("SKL Digital", "/siswa/skl") }) {
                                    Text("SKL", color = Color.White, fontSize = 12.sp)
                                }
                            }
                            if (flags.eIjazah) {
                                OutlinedButton(onClick = { onOpenPortalWeb("e-Ijazah", "/siswa/e_ijazah") }) {
                                    Text("e-Ijazah", color = Color.White, fontSize = 12.sp)
                                }
                            }
                        }
                    }
                }
            }
        }

        // 4. Role-Specific Live KPI Grid from Database (All 13 Roles)
        val kpis = dash?.roleKpis.orEmpty()
        if (kpis.isNotEmpty()) {
            item {
                Text(
                    text = "Ringkasan $roleLabel",
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.Bold,
                )
            }
            items(kpis.chunked(2)) { pair ->
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                ) {
                    pair.forEach { kpi ->
                        val tint = mapToneColor(kpi.tone)
                        KpiMetricCard(
                            value = kpi.value,
                            label = kpi.label,
                            subtitle = kpi.sub,
                            icon = mapMenuIcon(
                                when {
                                    kpi.label.contains("Absen", true) || kpi.label.contains("Hadir", true) -> "calendar-check"
                                    kpi.label.contains("Siswa", true) || kpi.label.contains("GTK", true) -> "users"
                                    kpi.label.contains("Jurnal", true) || kpi.label.contains("Buku", true) -> "book"
                                    kpi.label.contains("Surat", true) -> "mail"
                                    kpi.label.contains("Pemasukan", true) || kpi.label.contains("Pengeluaran", true) -> "wallet"
                                    else -> "chart"
                                }
                            ),
                            tint = tint,
                            modifier = Modifier.weight(1f),
                            onClick = {
                                if (kpi.href.contains("/absensi/rekap") || kpi.href.contains("/siswa/absensi")) {
                                    onOpenAttendance(2)
                                } else if (kpi.href.isNotBlank()) {
                                    onOpenPortalWeb(kpi.label, kpi.href)
                                }
                            },
                        )
                    }
                    if (pair.size == 1) {
                        Spacer(Modifier.weight(1f))
                    }
                }
            }
        }

        // 5. Role-Specific Quick Menu Grid (4 columns — strict from DB MobileMenuRegistry)
        val quickMenus = dash?.quickMenus.orEmpty()
        if (quickMenus.isNotEmpty()) {
            item {
                SmanCard(modifier = Modifier.fillMaxWidth(), cornerRadius = 18.dp) {
                    Column(
                        modifier = Modifier.padding(14.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp),
                    ) {
                        Text(
                            text = "Layanan Cepat ($roleLabel)",
                            style = MaterialTheme.typography.titleSmall,
                            fontWeight = FontWeight.Bold,
                        )
                        quickMenus.chunked(4).forEach { rowItems ->
                            Row(modifier = Modifier.fillMaxWidth()) {
                                rowItems.forEach { item ->
                                    MenuGridTile(
                                        title = item.label,
                                        iconKey = item.icon,
                                        toneKey = item.tone,
                                        onClick = { onMenuClick(item) },
                                        modifier = Modifier.weight(1f),
                                    )
                                }
                                repeat(4 - rowItems.size) {
                                    Spacer(Modifier.weight(1f))
                                }
                            }
                        }
                    }
                }
            }
        }

        // 6. Today's Class / Teaching Schedule (not relevant for pure Admin)
        if (activeRole != "admin") {
            item {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Text("Jadwal Hari Ini", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                    Text(
                        text = "Jadwal Mingguan",
                        style = MaterialTheme.typography.labelLarge,
                        color = MaterialTheme.colorScheme.primary,
                        modifier = Modifier.clickable(onClick = onOpenAcademic),
                    )
                }
            }

            if (schedules.isEmpty()) {
                item {
                    SmanCard(modifier = Modifier.fillMaxWidth(), cornerRadius = 16.dp, onClick = onOpenAcademic) {
                        Row(
                            modifier = Modifier.padding(16.dp),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Icon(Icons.Rounded.Schedule, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
                            Spacer(Modifier.width(10.dp))
                            Text(
                                text = "Tidak ada jam pelajaran hari ini. Ketuk untuk lihat jadwal seminggu.",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    }
                }
            } else {
                items(schedules) { item ->
                    SmanCard(
                        modifier = Modifier.fillMaxWidth(),
                        cornerRadius = 14.dp,
                        onClick = {
                            if (activeRole == "siswa") onOpenAcademic() else onOpenPortalWeb(item.mapel, "/gtk/jurnal")
                        },
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(14.dp),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            StatusPill(
                                text = "${item.jamMulai.take(5)} – ${item.jamSelesai.take(5)}",
                                containerColor = MaterialTheme.colorScheme.primaryContainer,
                                contentColor = MaterialTheme.colorScheme.onPrimaryContainer,
                            )
                            Spacer(Modifier.width(12.dp))
                            Column(modifier = Modifier.weight(1f)) {
                                Text(item.mapel, style = MaterialTheme.typography.titleSmall)
                                val sub = item.kelas?.let { "Kelas $it" } ?: item.guru ?: "-"
                                Text(sub, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            }
                            Icon(Icons.AutoMirrored.Rounded.KeyboardArrowRight, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                    }
                }
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun MenuDirectoryTabContent(
    modifier: Modifier,
    state: DashboardUiState,
    roleLabel: String,
    availableRoles: List<com.smanbenlutu.portal.domain.model.RoleOption>,
    activeRole: String,
    onSwitchRole: (String) -> Unit,
    onMenuClick: (MenuShortcut) -> Unit,
    onOpenSchoolServices: () -> Unit,
) {
    var query by remember { mutableStateOf("") }
    val sections = state.dashboard?.menuSections.orEmpty()

    LazyColumn(
        modifier = modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp),
    ) {
        item {
            OutlinedTextField(
                value = query,
                onValueChange = { query = it },
                placeholder = { Text("Cari menu atau fitur ($roleLabel)...") },
                leadingIcon = { Icon(Icons.Rounded.Search, contentDescription = null) },
                singleLine = true,
                shape = RoundedCornerShape(14.dp),
                modifier = Modifier.fillMaxWidth(),
            )
        }

        if (availableRoles.size > 1) {
            item {
                SmanCard(modifier = Modifier.fillMaxWidth(), cornerRadius = 16.dp) {
                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Text("Ganti Peran / Tugas Tambahan", style = MaterialTheme.typography.labelLarge)
                        FlowRow(
                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                            verticalArrangement = Arrangement.spacedBy(4.dp),
                        ) {
                            availableRoles.forEach { role ->
                                FilterChip(
                                    selected = role.slug.equals(activeRole, ignoreCase = true),
                                    onClick = { onSwitchRole(role.slug) },
                                    label = { Text(role.name, fontSize = 12.sp) },
                                )
                            }
                        }
                    }
                }
            }
        }

        if (sections.isEmpty()) {
            item {
                SmanCard(modifier = Modifier.fillMaxWidth()) {
                    Text(
                        text = if (state.isLoading) "Memuat daftar menu dari server..." else "Menu tidak tersedia. Tarik / klik segarkan di kanan atas.",
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(16.dp),
                    )
                }
            }
        } else {
            sections.forEach { sec ->
                val filtered = if (query.isBlank()) {
                    sec.items
                } else {
                    sec.items.filter { it.label.contains(query, ignoreCase = true) }
                }
                if (filtered.isNotEmpty()) {
                    item {
                        Text(
                            text = sec.heading,
                            style = MaterialTheme.typography.titleSmall,
                            fontWeight = FontWeight.Bold,
                            color = MaterialTheme.colorScheme.primary,
                        )
                    }
                    item {
                        SmanCard(modifier = Modifier.fillMaxWidth(), cornerRadius = 16.dp) {
                            Column(modifier = Modifier.padding(10.dp)) {
                                filtered.chunked(3).forEach { rowItems ->
                                    Row(modifier = Modifier.fillMaxWidth()) {
                                        rowItems.forEach { item ->
                                            MenuGridTile(
                                                title = item.label,
                                                iconKey = item.icon,
                                                toneKey = item.tone,
                                                onClick = { onMenuClick(item) },
                                                modifier = Modifier.weight(1f),
                                            )
                                        }
                                        repeat(3 - rowItems.size) {
                                            Spacer(Modifier.weight(1f))
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        item {
            OutlinedButton(
                onClick = onOpenSchoolServices,
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(14.dp),
            ) {
                Icon(Icons.Rounded.Language, contentDescription = null, modifier = Modifier.size(18.dp))
                Spacer(Modifier.width(8.dp))
                Text("Buka Portal Publik & CBT Sekolah")
            }
        }
    }
}

@Composable
private fun InformasiTabContent(
    modifier: Modifier,
    state: DashboardUiState,
    subTab: Int,
    onSubTabChange: (Int) -> Unit,
    onOpenPortalWeb: (String, String) -> Unit,
    onClickNotification: (com.smanbenlutu.portal.domain.model.NotificationAlert) -> Unit,
) {
    val feed = state.informasi
    Column(modifier = modifier.fillMaxSize()) {
        TabRow(selectedTabIndex = subTab.coerceIn(0, 3)) {
            Tab(selected = subTab == 0, onClick = { onSubTabChange(0) }, text = { Text("Berita") })
            Tab(selected = subTab == 1, onClick = { onSubTabChange(1) }, text = { Text("Info") })
            Tab(selected = subTab == 2, onClick = { onSubTabChange(2) }, text = { Text("Agenda") })
            Tab(selected = subTab == 3, onClick = { onSubTabChange(3) }, text = { Text("Notif") })
        }

        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            contentPadding = PaddingValues(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            item {
                SmanCard(
                    modifier = Modifier.fillMaxWidth(),
                    cornerRadius = 16.dp,
                    onClick = { onOpenPortalWeb("Ruang Chat Sekolah", "/chat") },
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Box(
                            modifier = Modifier
                                .size(40.dp)
                                .clip(RoundedCornerShape(12.dp))
                                .background(SmanBenColors.BrandEmeraldSoft),
                            contentAlignment = Alignment.Center,
                        ) {
                            Icon(Icons.AutoMirrored.Rounded.Chat, contentDescription = null, tint = SmanBenColors.BrandEmerald)
                        }
                        Spacer(Modifier.width(12.dp))
                        Column(modifier = Modifier.weight(1f)) {
                            Text("Pesan & Ruang Chat Sekolah", style = MaterialTheme.typography.titleSmall)
                            Text("Diskusi Guru, Wali Kelas, Guru Wali & Siswa", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        Icon(Icons.AutoMirrored.Rounded.KeyboardArrowRight, contentDescription = null)
                    }
                }
            }

            when (subTab) {
                0 -> {
                    val rows = feed?.berita.orEmpty()
                    if (rows.isEmpty()) {
                        item { EmptyInfoBox("Belum ada berita sekolah terbaru.") }
                    } else {
                        items(rows) { post ->
                            SmanCard(
                                modifier = Modifier.fillMaxWidth(),
                                cornerRadius = 16.dp,
                                onClick = { onOpenPortalWeb(post.title, post.url) },
                            ) {
                                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                    Text(post.dateLabel, style = MaterialTheme.typography.labelSmall, color = SmanBenColors.BrandEmerald)
                                    Text(post.title, style = MaterialTheme.typography.titleSmall)
                                    if (post.excerpt.isNotBlank()) {
                                        Text(post.excerpt, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 2, overflow = TextOverflow.Ellipsis)
                                    }
                                }
                            }
                        }
                    }
                }
                1 -> {
                    val rows = feed?.pengumuman.orEmpty()
                    if (rows.isEmpty()) {
                        item { EmptyInfoBox("Belum ada pengumuman sekolah terbaru.") }
                    } else {
                        items(rows) { post ->
                            SmanCard(
                                modifier = Modifier.fillMaxWidth(),
                                cornerRadius = 16.dp,
                                onClick = { onOpenPortalWeb(post.title, post.url) },
                            ) {
                                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                    Text(post.dateLabel, style = MaterialTheme.typography.labelSmall, color = SmanBenColors.BrandGold)
                                    Text(post.title, style = MaterialTheme.typography.titleSmall)
                                    if (post.excerpt.isNotBlank()) {
                                        Text(post.excerpt, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 2, overflow = TextOverflow.Ellipsis)
                                    }
                                }
                            }
                        }
                    }
                }
                2 -> {
                    val rows = feed?.agendas.orEmpty()
                    if (rows.isEmpty()) {
                        item { EmptyInfoBox("Belum ada agenda kegiatan terdaftar.") }
                    } else {
                        items(rows) { ev ->
                            SmanCard(
                                modifier = Modifier.fillMaxWidth(),
                                cornerRadius = 16.dp,
                                onClick = { onOpenPortalWeb(ev.title, ev.url) },
                            ) {
                                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                    Text("${ev.dateLabel} • ${ev.location}", style = MaterialTheme.typography.labelSmall, color = SmanBenColors.BrandBlue)
                                    Text(ev.title, style = MaterialTheme.typography.titleSmall)
                                }
                            }
                        }
                    }
                }
                else -> {
                    if (state.notifications.isEmpty()) {
                        item { EmptyInfoBox("Belum ada notifikasi baru.") }
                    } else {
                        items(state.notifications) { item ->
                            SmanCard(
                                modifier = Modifier.fillMaxWidth(),
                                cornerRadius = 16.dp,
                                onClick = { onClickNotification(item) },
                            ) {
                                Row(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .padding(14.dp),
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Box(
                                        modifier = Modifier
                                            .size(10.dp)
                                            .clip(CircleShape)
                                            .background(if (item.isRead) Color.LightGray else SmanBenColors.BrandGoldBright),
                                    )
                                    Spacer(Modifier.width(12.dp))
                                    Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                                        Text(item.title, style = MaterialTheme.typography.titleSmall)
                                        if (item.body.isNotBlank()) {
                                            Text(item.body, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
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
}

@Composable
private fun EmptyInfoBox(text: String) {
    SmanCard(modifier = Modifier.fillMaxWidth()) {
        Text(
            text = text,
            style = MaterialTheme.typography.bodySmall,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.padding(18.dp),
        )
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun ProfileTabContent(
    modifier: Modifier,
    state: DashboardUiState,
    roleLabel: String,
    activeRole: String,
    availableRoles: List<com.smanbenlutu.portal.domain.model.RoleOption>,
    onSwitchRole: (String) -> Unit,
    onOpenAttendance: (Int) -> Unit,
    onOpenAcademic: () -> Unit,
    onOpenSchoolServices: () -> Unit,
    onOpenPortalWeb: (String, String) -> Unit,
    onLogout: () -> Unit,
) {
    val context = LocalContext.current
    val user = state.dashboard?.user ?: state.session?.user
    val release = state.appRelease
    val needsUpdate = release != null && release.versionCode > SchoolConfig.APP_VERSION_CODE && release.hasApk

    LazyColumn(
        modifier = modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp),
    ) {
        // Profile Header Card with Real Avatar
        item {
            SmanCard(modifier = Modifier.fillMaxWidth(), cornerRadius = 18.dp) {
                Column(
                    modifier = Modifier.padding(18.dp),
                    verticalArrangement = Arrangement.spacedBy(10.dp),
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(14.dp)) {
                        UserAvatar(
                            avatarUrl = user?.avatarUrl,
                            name = user?.name ?: "SMAN Benlutu",
                            size = 66.dp,
                        )
                        Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            StatusPill(
                                text = roleLabel,
                                containerColor = SmanBenColors.BrandGoldSoft,
                                contentColor = SmanBenColors.BrandGold,
                            )
                            Text(user?.name ?: "-", style = MaterialTheme.typography.titleLarge)
                            Text(
                                text = user?.subDetail?.ifBlank { user.email } ?: user?.email.orEmpty(),
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                            Text(
                                text = "${user?.identityLabel ?: "ID"}: ${user?.identityNumber ?: "-"}",
                                style = MaterialTheme.typography.labelSmall,
                                color = SmanBenColors.BrandEmerald,
                                fontWeight = FontWeight.Bold,
                            )
                        }
                    }
                }
            }
        }

        if (availableRoles.size > 1) {
            item {
                SmanCard(modifier = Modifier.fillMaxWidth(), cornerRadius = 16.dp) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Text("Peran / Tugas Tambahan", style = MaterialTheme.typography.titleSmall)
                        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            availableRoles.forEach { role ->
                                FilterChip(
                                    selected = role.slug.equals(activeRole, ignoreCase = true),
                                    onClick = { onSwitchRole(role.slug) },
                                    label = { Text(role.name, fontSize = 12.sp) },
                                )
                            }
                        }
                    }
                }
            }
        }

        item {
            SmanCard(modifier = Modifier.fillMaxWidth(), cornerRadius = 16.dp) {
                Column {
                    if (activeRole != "admin") {
                        ProfileActionRow(
                            icon = Icons.Rounded.History,
                            title = "Riwayat & Rekap Absensi",
                            subtitle = "Lihat catatan absen masuk, pulang, izin & rekap bulan ini",
                            onClick = { onOpenAttendance(2) },
                        )
                        HorizontalDivider()
                        ProfileActionRow(
                            icon = Icons.Rounded.CalendarMonth,
                            title = "Jadwal Pelajaran / Mengajar",
                            subtitle = "Lihat daftar jadwal mingguan dari database",
                            onClick = onOpenAcademic,
                        )
                        HorizontalDivider()
                    }
                    ProfileActionRow(
                        icon = Icons.Rounded.LockReset,
                        title = "Ubah Profil & Kata Sandi",
                        subtitle = "Perbarui biodata akun, foto & password",
                        onClick = {
                            val target = when {
                                activeRole == "admin" -> "/profile"
                                activeRole == "siswa" -> "/siswa/profil"
                                else -> "/gtk/profile"
                            }
                            onOpenPortalWeb("Ubah Profil", target)
                        },
                    )
                    if (activeRole != "admin" && activeRole != "siswa") {
                        HorizontalDivider()
                        ProfileActionRow(
                            icon = Icons.Rounded.CameraAlt,
                            title = "Daftar Wajah Biometrik",
                            subtitle = if (user?.needsFaceEnroll == true) "Status: Belum Terdaftar" else "Status: Sudah Terdaftar",
                            onClick = { onOpenPortalWeb("Daftar Wajah Mandiri", "/gtk/wajah-mandiri") },
                        )
                    }
                    HorizontalDivider()
                    ProfileActionRow(
                        icon = Icons.Rounded.Language,
                        title = "Buka Tampilan Web Lengkap",
                        subtitle = "Akses seluruh portal web resmi dalam aplikasi",
                        onClick = {
                            val target = when (activeRole) {
                                "admin" -> "/admin/dashboard"
                                "siswa" -> "/siswa/dashboard"
                                "gtk" -> "/gtk/dashboard"
                                else -> "/gtk/$activeRole"
                            }
                            onOpenPortalWeb("Portal Web $roleLabel", target)
                        },
                    )
                    HorizontalDivider()
                    ProfileActionRow(
                        icon = Icons.Rounded.SystemUpdate,
                        title = "Versi Aplikasi Android",
                        subtitle = buildString {
                            append("Terpasang: v${SchoolConfig.APP_VERSION_NAME} (Build #${SchoolConfig.APP_VERSION_CODE})")
                            if (release != null) {
                                append(" • Server: v${release.versionName} (Build #${release.versionCode})")
                            }
                        },
                        onClick = {
                            if (needsUpdate && !release?.apkUrl.isNullOrBlank()) {
                                runCatching { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(release!!.apkUrl))) }
                            } else {
                                onOpenSchoolServices()
                            }
                        },
                    )
                }
            }
        }

        item {
            OutlinedButton(
                onClick = onLogout,
                modifier = Modifier
                    .fillMaxWidth()
                    .height(48.dp),
                shape = RoundedCornerShape(14.dp),
                border = BorderStroke(1.dp, SmanBenColors.ErrorRed.copy(alpha = 0.45f)),
            ) {
                Icon(Icons.AutoMirrored.Rounded.Logout, contentDescription = null, tint = SmanBenColors.ErrorRed, modifier = Modifier.size(18.dp))
                Spacer(Modifier.width(8.dp))
                Text("Keluar dari Akun", color = SmanBenColors.ErrorRed, fontWeight = FontWeight.Bold)
            }
        }
    }
}

@Composable
private fun ProfileActionRow(
    icon: ImageVector,
    title: String,
    subtitle: String,
    onClick: () -> Unit,
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .padding(horizontal = 16.dp, vertical = 14.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Icon(icon, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(22.dp))
        Spacer(Modifier.width(14.dp))
        Column(modifier = Modifier.weight(1f)) {
            Text(title, style = MaterialTheme.typography.titleSmall)
            Text(subtitle, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
        Icon(Icons.AutoMirrored.Rounded.KeyboardArrowRight, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
    }
}
