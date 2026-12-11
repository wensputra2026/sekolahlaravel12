package com.smanbenlutu.portal.feature.dashboard

import android.annotation.SuppressLint
import android.content.Intent
import android.net.Uri
import android.webkit.WebChromeClient
import android.webkit.WebView
import androidx.activity.compose.BackHandler
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.Chat
import androidx.compose.material.icons.automirrored.rounded.KeyboardArrowRight
import androidx.compose.material.icons.automirrored.rounded.Logout
import androidx.compose.material.icons.automirrored.rounded.OpenInNew
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import coil.compose.AsyncImage
import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.core.common.UrlSecurityValidator
import com.smanbenlutu.portal.designsystem.R as DesignR
import com.smanbenlutu.portal.designsystem.components.*
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing
import com.smanbenlutu.portal.domain.model.*
import java.util.Calendar

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun DashboardScreen(
    onOpenAttendance: (initialTab: Int) -> Unit,
    onOpenFaceEnroll: () -> Unit,
    onOpenGuruWali: () -> Unit,
    onOpenAcademic: () -> Unit,
    onOpenLibraryScan: () -> Unit,
    onOpenServices: () -> Unit,
    onOpenRoleSwitcher: () -> Unit,
    onOpenSettings: () -> Unit,
    onOpenChatThread: (conversationId: Long, title: String) -> Unit,
    onOpenActivityLog: () -> Unit,
    onOpenArticleReader: (postId: Long, title: String) -> Unit,
    onOpenJurnal: () -> Unit,
    onOpenMateri: () -> Unit,
    onOpenRemedial: () -> Unit,
    onOpenPerangkat: () -> Unit,
    onOpenGtkAsesmen: () -> Unit,
    onOpenNilai: () -> Unit,
    onOpenSiswaBimbingan: () -> Unit,
    onOpenChangePassword: () -> Unit,
    onOpenMonitoringAbsensi: () -> Unit,
    onOpenDirectory: (type: String) -> Unit,
    onOpenInPortal: (title: String, urlOrPath: String) -> Unit,
    onLoggedOut: () -> Unit,
    viewModel: DashboardViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var activeTab by rememberSaveable { mutableStateOf("home") }
    var showNotificationsSheet by remember { mutableStateOf(false) }
    var showLogoutDialog by remember { mutableStateOf(false) }

    val dashboard = state.dashboard
    val user = dashboard?.user
    val activeRole = dashboard?.activeRole.orEmpty().ifBlank { user?.activeRole.orEmpty() }
    val isAdmin = activeRole.equals("admin", ignoreCase = true)
    val isSiswa = activeRole.equals("siswa", ignoreCase = true)

    // Tombol kembali sistem pada tab selain Beranda langsung kembali ke Home
    BackHandler(enabled = activeTab != "home") {
        activeTab = "home"
    }

    // Lazy-load Informasi only when user switches to Informasi tab
    LaunchedEffect(activeTab) {
        if (activeTab == "info") {
            viewModel.ensureInformasiLoaded()
        }
    }

    val dispatchRoute: (String, String) -> Unit = { label, rawPath ->
        val p = rawPath.lowercase().substringBefore('?')
        when {
            p.endsWith("/gtk/absensi") || p.endsWith("/siswa/absensi") -> onOpenAttendance(0)
            p.endsWith("/gtk/absensi/rekap") || p.endsWith("/siswa/absensi/rekap") -> onOpenAttendance(2)
            p.endsWith("/gtk/wajah-mandiri") || p.endsWith("/admin/absensi/wajah") || p.endsWith("/gtk/wali-kelas/wajah") || p.contains("/wajah") -> onOpenFaceEnroll()
            p.endsWith("/gtk/jadwal") || p.endsWith("/siswa/jadwal") -> onOpenAcademic()
            p.endsWith("/gtk/guru-wali") || p.endsWith("/gtk/guru_wali") -> onOpenGuruWali()
            p.endsWith("/siswa/bimbingan") || p.endsWith("/siswa/bk") -> onOpenSiswaBimbingan()
            p.endsWith("/gtk/jurnal") || p.endsWith("/admin/jurnal") -> onOpenJurnal()
            p.endsWith("/gtk/materi") || p.endsWith("/siswa/materi") || p.endsWith("/admin/materi") -> onOpenMateri()
            p.endsWith("/gtk/remedial") || p.endsWith("/gtk/tata-usaha/remedial") -> onOpenRemedial()
            p.endsWith("/gtk/perangkat") || p.endsWith("/gtk/perangkat-ajar") || p.endsWith("/gtk/perangkat_ajar") -> onOpenPerangkat()
            p.endsWith("/gtk/asesmen") || p.contains("/erapor-nilai") || p.endsWith("/gtk/tata-usaha/asesmen") -> onOpenGtkAsesmen()
            p.endsWith("/siswa/nilai") -> onOpenNilai()
            p.endsWith("/admin/activity") || p.endsWith("/gtk/activity_log") || p.endsWith("/siswa/activity_log") || p.endsWith("/gtk/aktivitas") || p.endsWith("/siswa/aktivitas") || p.endsWith("/app/aktivitas") -> onOpenActivityLog()
            p.endsWith("/admin/absensi/logs") || p.endsWith("/gtk/kepala-sekolah/monitoring-absensi") || p.endsWith("/gtk/tata-usaha/rekap-absen-gtk") || p.endsWith("/gtk/tata-usaha/rekap-absen-siswa") || p.endsWith("/gtk/wali-kelas/rekap-harian") || p.endsWith("/gtk/wali-kelas/rekap_harian") -> onOpenMonitoringAbsensi()
            p.endsWith("/admin/master/gtk") || p.endsWith("/gtk/tata-usaha/gtk") -> onOpenDirectory("gtk")
            p.endsWith("/admin/master/siswa") || p.endsWith("/gtk/tata-usaha/siswa") -> onOpenDirectory("siswa")
            p.contains("/perpustakaan/scan") || p.endsWith("/gtk/perpustakaan/pinjam") -> onOpenLibraryScan()
            p.endsWith("/app/menu") -> activeTab = "menu"
            p.endsWith("/app/informasi") -> activeTab = "info"
            p.endsWith("/app/pesan") || p.endsWith("/chat") -> activeTab = "chat"
            p.endsWith("/app/profil") -> activeTab = "profile"
            else -> onOpenInPortal(label, rawPath)
        }
    }

    val navItems = remember(dashboard?.unreadChatCount) {
        listOf(
            SmanNavDestination("home", "Beranda", Icons.Rounded.Home),
            SmanNavDestination("menu", "Menu", Icons.Rounded.GridView),
            SmanNavDestination("chat", "Pesan", Icons.AutoMirrored.Rounded.Chat, badgeCount = dashboard?.unreadChatCount ?: 0),
            SmanNavDestination("info", "Informasi", Icons.Rounded.Campaign),
            SmanNavDestination("profile", "Profil", Icons.Rounded.Person),
        )
    }

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        bottomBar = {
            SmanBottomBar(
                items = navItems,
                selectedId = activeTab,
                onSelect = { activeTab = it },
            )
        },
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding),
        ) {
            when (activeTab) {
                "home" -> HomeTab(
                    state = state,
                    isAdmin = isAdmin,
                    isSiswa = isSiswa,
                    onRefresh = viewModel::refreshDashboard,
                    onOpenNotifications = {
                        showNotificationsSheet = true
                        viewModel.loadNotifications()
                    },
                    onOpenSettings = onOpenSettings,
                    onOpenRoleSwitcher = onOpenRoleSwitcher,
                    onOpenAttendance = { onOpenAttendance(0) },
                    onOpenAcademic = onOpenAcademic,
                    onOpenServices = onOpenServices,
                    onDispatchRoute = dispatchRoute,
                    onOpenUpdateUrl = { url ->
                        viewModel.startInAppApkUpdate(context, url, state.releaseStatus?.sha256)
                    },
                )

                "menu" -> MenuTab(
                    dashboard = dashboard,
                    isAdmin = isAdmin,
                    isSiswa = isSiswa,
                    onOpenAttendance = { onOpenAttendance(0) },
                    onOpenAcademic = onOpenAcademic,
                    onOpenGuruWali = onOpenGuruWali,
                    onOpenLibraryScan = onOpenLibraryScan,
                    onOpenServices = onOpenServices,
                    onDispatchRoute = dispatchRoute,
                )

                "chat" -> ChatInboxTab(
                    chatEnabled = dashboard?.chatEnabled ?: true,
                    onOpenConversation = onOpenChatThread,
                )

                "info" -> InformasiTab(
                    isLoading = state.isLoadingInformasi,
                    feed = state.informasi,
                    onRefresh = { viewModel.ensureInformasiLoaded(force = true) },
                    onOpenPost = { post ->
                        if (post.type.equals("agenda", ignoreCase = true) || post.id <= 0L) {
                            onOpenInPortal(post.title, post.url)
                        } else {
                            onOpenArticleReader(post.id, post.title)
                        }
                    },
                )

                "profile" -> ProfileTab(
                    dashboard = dashboard,
                    onOpenRoleSwitcher = onOpenRoleSwitcher,
                    onOpenSettings = onOpenSettings,
                    onOpenActivityLog = onOpenActivityLog,
                    onOpenChangePassword = onOpenChangePassword,
                    onOpenServices = onOpenServices,
                    onRequestLogout = { showLogoutDialog = true },
                )
            }
        }
    }

    if (showNotificationsSheet) {
        ModalBottomSheet(
            onDismissRequest = { showNotificationsSheet = false },
            containerColor = MaterialTheme.colorScheme.surface,
        ) {
            NotificationsSheetContent(
                isLoading = state.isLoadingNotifications,
                items = state.notifications,
                unreadCount = state.unreadNotifications,
                onMarkAllRead = viewModel::markAllNotificationsRead,
                onItemClick = { notif ->
                    viewModel.markNotificationRead(notif)
                    showNotificationsSheet = false
                    val url = notif.url
                    if (!url.isNullOrBlank()) {
                        dispatchRoute(notif.title, url)
                    }
                },
            )
        }
    }

    if (showLogoutDialog) {
        SmanConfirmDialog(
            title = "Keluar dari Akun?",
            message = "Sesi terenkripsi dan seluruh data cache lokal di perangkat ini akan dibersihkan secara aman.",
            confirmLabel = "Keluar",
            isDestructive = true,
            onConfirm = {
                showLogoutDialog = false
                viewModel.logout(onLoggedOut)
            },
            onDismiss = { showLogoutDialog = false },
        )
    }
}

private fun greetingByHour(): String {
    val hour = Calendar.getInstance().get(Calendar.HOUR_OF_DAY)
    return when {
        hour < 11 -> "Selamat Pagi"
        hour < 15 -> "Selamat Siang"
        hour < 18 -> "Selamat Sore"
        else -> "Selamat Malam"
    }
}

@Composable
private fun HomeTab(
    state: DashboardUiState,
    isAdmin: Boolean,
    isSiswa: Boolean,
    onRefresh: () -> Unit,
    onOpenNotifications: () -> Unit,
    onOpenSettings: () -> Unit,
    onOpenRoleSwitcher: () -> Unit,
    onOpenAttendance: () -> Unit,
    onOpenAcademic: () -> Unit,
    onOpenServices: () -> Unit,
    onDispatchRoute: (String, String) -> Unit,
    onOpenUpdateUrl: (String) -> Unit,
) {
    val dashboard = state.dashboard
    val user = dashboard?.user
    val canSwitchRole = (dashboard?.availableRoles?.size ?: 0) > 1

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(bottom = SmanSpacing.xl),
        verticalArrangement = Arrangement.spacedBy(SmanSpacing.md),
    ) {
        // Minimalist Institutional Navy Top Header
        item {
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .background(SmanBenColors.Navy900)
                    .statusBarsPadding()
                    .padding(horizontal = SmanSpacing.md, vertical = SmanSpacing.md),
                verticalArrangement = Arrangement.spacedBy(SmanSpacing.md),
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    UserAvatar(
                        name = user?.name ?: SchoolConfig.SCHOOL_SHORT_NAME,
                        avatarUrl = user?.avatarUrl,
                        size = 46.dp,
                    )
                    Spacer(Modifier.width(SmanSpacing.sm))
                    Column(modifier = Modifier.weight(1f)) {
                        Text(
                            text = greetingByHour(),
                            style = MaterialTheme.typography.labelSmall,
                            color = Color.White.copy(alpha = 0.72f),
                        )
                        Text(
                            text = user?.name ?: "Memuat profil...",
                            style = MaterialTheme.typography.titleMedium,
                            fontWeight = FontWeight.Bold,
                            color = Color.White,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                        )
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                        ) {
                            Surface(
                                color = Color.White.copy(alpha = 0.14f),
                                shape = RoundedCornerShape(SmanRadius.pill),
                                modifier = Modifier.clickable(enabled = canSwitchRole) { onOpenRoleSwitcher() },
                            ) {
                                Row(
                                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp),
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Text(
                                        text = dashboard?.roleLabel?.ifBlank { user?.roleLabel } ?: "Portal Sekolah",
                                        style = MaterialTheme.typography.labelSmall,
                                        color = Color.White,
                                        fontWeight = FontWeight.Medium,
                                    )
                                    if (canSwitchRole) {
                                        Spacer(Modifier.width(2.dp))
                                        Icon(Icons.Rounded.ExpandMore, contentDescription = "Ganti Peran", tint = Color.White, modifier = Modifier.size(14.dp))
                                    }
                                }
                            }
                            dashboard?.activeYear?.let { yr ->
                                Text(
                                    text = "${yr.year} ${yr.semester}",
                                    style = MaterialTheme.typography.labelSmall,
                                    color = Color.White.copy(alpha = 0.68f),
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis,
                                )
                            }
                        }
                    }

                    IconButton(onClick = onOpenNotifications) {
                        if (state.unreadNotifications > 0) {
                            BadgedBox(
                                badge = {
                                    Badge(containerColor = SmanBenColors.Error, contentColor = Color.White) {
                                        Text("${state.unreadNotifications.coerceAtMost(99)}")
                                    }
                                }
                            ) {
                                Icon(Icons.Rounded.Notifications, contentDescription = "Notifikasi", tint = Color.White)
                            }
                        } else {
                            Icon(Icons.Rounded.Notifications, contentDescription = "Notifikasi", tint = Color.White)
                        }
                    }

                    IconButton(onClick = onOpenSettings) {
                        Icon(Icons.Rounded.Settings, contentDescription = "Pengaturan", tint = Color.White)
                    }
                }
            }
        }

        // Offline / Error Banner
        if (state.isOffline) {
            item {
                Box(Modifier.padding(horizontal = SmanSpacing.md)) {
                    OfflineModeBanner(visible = true)
                }
            }
        }

        if (state.errorMessage != null && dashboard == null) {
            item {
                Box(Modifier.padding(horizontal = SmanSpacing.md)) {
                    SmanErrorState(message = state.errorMessage, onRetry = onRefresh)
                }
            }
        }

        // Verified Update Banner (only when server has newer trusted HTTPS APK)
        state.releaseStatus?.takeIf { it.hasUpdate && it.isTrustedDownload && !it.apkUrl.isNullOrBlank() }?.let { rel ->
            item {
                Box(Modifier.padding(horizontal = SmanSpacing.md)) {
                    SmanCard(
                        modifier = Modifier.fillMaxWidth(),
                        borderColor = SmanBenColors.AccentBlue.copy(alpha = 0.45f),
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(SmanSpacing.md),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Box(
                                modifier = Modifier
                                    .size(40.dp)
                                    .clip(RoundedCornerShape(SmanRadius.md))
                                    .background(SmanBenColors.AccentBlueSoft),
                                contentAlignment = Alignment.Center,
                            ) {
                                Icon(Icons.Rounded.SystemUpdate, contentDescription = null, tint = SmanBenColors.AccentBlue)
                            }
                            Spacer(Modifier.width(SmanSpacing.sm))
                            Column(modifier = Modifier.weight(1f)) {
                                Text(
                                    text = "Pembaruan v${rel.latestVersionName} Tersedia",
                                    style = MaterialTheme.typography.titleSmall,
                                    fontWeight = FontWeight.Bold,
                                )
                                Text(
                                    text = rel.changelog?.take(80) ?: "Peningkatan performa, keamanan, dan stabilitas.",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    maxLines = 2,
                                    overflow = TextOverflow.Ellipsis,
                                )
                            }
                            Spacer(Modifier.width(SmanSpacing.xs))
                            if (state.isDownloadingApk) {
                                CircularProgressIndicator(modifier = Modifier.size(20.dp), strokeWidth = 2.dp, color = SmanBenColors.AccentBlue)
                            } else {
                                TextButton(onClick = { onOpenUpdateUrl(rel.apkUrl!!) }) {
                                    Text("Perbarui", fontWeight = FontWeight.Bold, color = SmanBenColors.AccentBlue)
                                }
                            }
                        }
                        if (state.isDownloadingApk) {
                            Column(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(horizontal = SmanSpacing.md)
                                    .padding(bottom = SmanSpacing.sm),
                                verticalArrangement = Arrangement.spacedBy(4.dp),
                            ) {
                                LinearProgressIndicator(
                                    progress = { state.apkDownloadProgress.coerceIn(0f, 1f) },
                                    modifier = Modifier.fillMaxWidth(),
                                    color = SmanBenColors.AccentBlue,
                                )
                                Text(
                                    text = state.apkDownloadStatus ?: "Mengunduh pembaruan...",
                                    style = MaterialTheme.typography.labelSmall,
                                    color = SmanBenColors.AccentBlue,
                                )
                            }
                        }
                    }
                }
            }
        }

        // Loading Placeholder on First Load
        if (state.isLoading && dashboard == null) {
            item { SmanLoadingState("Menyiapkan dasbor ${SchoolConfig.SCHOOL_SHORT_NAME}...") }
        } else if (dashboard != null) {
            // 1. Live Attendance Card — ONLY for GTK & Siswa (Hidden for Admin!)
            dashboard.todayAttendance?.takeIf { !isAdmin }?.let { att ->
                item {
                    Box(Modifier.padding(horizontal = SmanSpacing.md)) {
                        AttendanceHighlightCard(
                            attendance = att,
                            onOpenAttendance = onOpenAttendance,
                        )
                    }
                }
            }

            // 2. Kelas XII Graduation Banner (ONLY for Senior Students when active)
            dashboard.siswaSeniorFlags?.takeIf { isSiswa && it.isKelasXii && (it.kelulusan || it.skl || it.eIjazah) }?.let { flags ->
                item {
                    Box(Modifier.padding(horizontal = SmanSpacing.md)) {
                        SmanCard(
                            modifier = Modifier.fillMaxWidth(),
                            borderColor = SmanBenColors.AccentBlue.copy(alpha = 0.4f),
                            onClick = {
                                val target = when {
                                    flags.kelulusan -> "/siswa/kelulusan"
                                    flags.skl -> "/siswa/skl"
                                    else -> "/siswa/e-ijazah"
                                }
                                onDispatchRoute("Info Kelulusan Kelas XII", target)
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
                                        .background(SmanBenColors.NavySoft),
                                    contentAlignment = Alignment.Center,
                                ) {
                                    Icon(Icons.Rounded.EmojiEvents, contentDescription = null, tint = SmanBenColors.Navy900)
                                }
                                Spacer(Modifier.width(SmanSpacing.sm))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text("Layanan Kelulusan Kelas XII", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                                    Text(
                                        "Cek pengumuman kelulusan, SKL, dan dokumen e-Ijazah Anda.",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                }
                                Icon(Icons.AutoMirrored.Rounded.KeyboardArrowRight, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
                            }
                        }
                    }
                }
            }

            // 3. Role-Tailored KPI Summary Grid (2 columns, clean spacing)
            if (dashboard.roleKpis.isNotEmpty()) {
                item {
                    Column(
                        modifier = Modifier.padding(horizontal = SmanSpacing.md),
                        verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                    ) {
                        SmanSectionHeader(
                            title = "Ringkasan ${dashboard.roleLabel.ifBlank { "Hari Ini" }}",
                            actionText = "Segarkan",
                            onAction = onRefresh,
                        )
                        dashboard.roleKpis.chunked(2).forEach { rowKpis ->
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                            ) {
                                rowKpis.forEach { kpi ->
                                    StatMetricTile(
                                        value = kpi.value,
                                        label = kpi.label,
                                        subLabel = kpi.sub,
                                        icon = if (kpi.label.contains("Absen", true) || kpi.label.contains("Hadir", true)) {
                                            Icons.Rounded.FactCheck
                                        } else if (kpi.label.contains("Buku", true) || kpi.label.contains("Pinjam", true)) {
                                            Icons.Rounded.MenuBook
                                        } else if (kpi.label.contains("Pemasukan", true) || kpi.label.contains("Pengeluaran", true)) {
                                            Icons.Rounded.AccountBalanceWallet
                                        } else {
                                            Icons.Rounded.Analytics
                                        },
                                        tint = mapToneColor(kpi.tone),
                                        onClick = kpi.href.takeIf { it.isNotBlank() }?.let { href ->
                                            { onDispatchRoute(kpi.label, href) }
                                        },
                                        modifier = Modifier.weight(1f),
                                    )
                                }
                                if (rowKpis.size == 1) Spacer(Modifier.weight(1f))
                            }
                        }
                    }
                }
            }

            // 4. Role Quick Menus (Clean 4-column minimalist grid)
            if (dashboard.quickMenus.isNotEmpty()) {
                item {
                    Column(
                        modifier = Modifier.padding(horizontal = SmanSpacing.md),
                        verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                    ) {
                        SmanSectionHeader(
                            title = "Akses Cepat",
                        )
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Column(
                                modifier = Modifier.padding(SmanSpacing.sm),
                                verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                            ) {
                                dashboard.quickMenus.take(8).chunked(4).forEach { rowItems ->
                                    Row(modifier = Modifier.fillMaxWidth()) {
                                        rowItems.forEach { item ->
                                            MenuGridTile(
                                                title = item.label,
                                                iconKey = item.icon,
                                                toneKey = item.tone,
                                                onClick = { onDispatchRoute(item.label, item.path) },
                                                modifier = Modifier.weight(1f),
                                            )
                                        }
                                        repeat(4 - rowItems.size) { Spacer(Modifier.weight(1f)) }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // 5. Today's Schedule (Shown for GTK & Siswa; hidden for Admin)
            if (!isAdmin) {
                item {
                    Column(
                        modifier = Modifier.padding(horizontal = SmanSpacing.md),
                        verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                    ) {
                        SmanSectionHeader(
                            title = if (isSiswa) "Jadwal Pelajaran Hari Ini" else "Jadwal Mengajar Hari Ini",
                            actionText = "Semua Jadwal",
                            onAction = onOpenAcademic,
                        )
                        if (dashboard.todaySchedules.isEmpty()) {
                            SmanCard(modifier = Modifier.fillMaxWidth(), onClick = onOpenAcademic) {
                                Row(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .padding(SmanSpacing.md),
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Icon(Icons.Rounded.CalendarToday, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
                                    Spacer(Modifier.width(SmanSpacing.sm))
                                    Text(
                                        text = "Tidak ada sesi jadwal hari ini. Ketuk untuk lihat jadwal mingguan.",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                }
                            }
                        } else {
                            SmanCard(modifier = Modifier.fillMaxWidth()) {
                                Column(modifier = Modifier.padding(SmanSpacing.md)) {
                                    dashboard.todaySchedules.take(5).forEachIndexed { idx, slot ->
                                        if (idx > 0) HorizontalDivider(modifier = Modifier.padding(vertical = SmanSpacing.xs))
                                        Row(
                                            modifier = Modifier
                                                .fillMaxWidth()
                                                .clickable { onOpenAcademic() },
                                            verticalAlignment = Alignment.CenterVertically,
                                        ) {
                                            Text(
                                                text = "${slot.jamMulai.take(5)}–${slot.jamSelesai.take(5)}",
                                                style = MaterialTheme.typography.labelMedium,
                                                fontWeight = FontWeight.Bold,
                                                color = SmanBenColors.AccentBlue,
                                                modifier = Modifier.width(88.dp),
                                            )
                                            Column(modifier = Modifier.weight(1f)) {
                                                Text(
                                                    text = slot.mapel,
                                                    style = MaterialTheme.typography.titleSmall,
                                                    fontWeight = FontWeight.SemiBold,
                                                    maxLines = 1,
                                                    overflow = TextOverflow.Ellipsis,
                                                )
                                                val sub = slot.kelas?.let { "Kelas $it" } ?: slot.guru.orEmpty()
                                                if (sub.isNotBlank()) {
                                                    Text(
                                                        text = sub,
                                                        style = MaterialTheme.typography.bodySmall,
                                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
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

            // 6. Video Panduan Penggunaan Aplikasi (Otomatis mengikuti sakelar & level peran dari Admin)
            if (dashboard.videoGuidesEnabled && dashboard.videoGuides.isNotEmpty()) {
                item {
                    Box(modifier = Modifier.padding(horizontal = SmanSpacing.md)) {
                        VideoGuideDashboardCard(
                            videos = dashboard.videoGuides,
                            guidePageUrl = dashboard.videoGuidePageUrl,
                        )
                    }
                }
            }
        }
    }
}

@SuppressLint("SetJavaScriptEnabled")
@Composable
private fun VideoGuideDashboardCard(
    videos: List<VideoGuideItem>,
    guidePageUrl: String?,
) {
    val context = LocalContext.current
    var activeIndex by rememberSaveable(videos.size) { mutableIntStateOf(0) }
    var collapsed by rememberSaveable { mutableStateOf(false) }
    var isPlayingInline by rememberSaveable { mutableStateOf(false) }
    val current = videos.getOrNull(activeIndex) ?: videos.first()

    SmanCard(
        modifier = Modifier.fillMaxWidth(),
        borderColor = SmanBenColors.AccentBlue.copy(alpha = 0.28f),
    ) {
        Column(modifier = Modifier.fillMaxWidth()) {
            // Header strip
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .background(SmanBenColors.AccentBlueSoft.copy(alpha = 0.45f))
                    .padding(horizontal = SmanSpacing.md, vertical = SmanSpacing.sm),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
            ) {
                Box(
                    modifier = Modifier
                        .size(34.dp)
                        .clip(RoundedCornerShape(SmanRadius.sm))
                        .background(SmanBenColors.Rose),
                    contentAlignment = Alignment.Center,
                ) {
                    Icon(
                        imageVector = Icons.Rounded.PlayArrow,
                        contentDescription = null,
                        tint = Color.White,
                        modifier = Modifier.size(20.dp),
                    )
                }
                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = "Video Panduan Aplikasi",
                        style = MaterialTheme.typography.titleSmall,
                        fontWeight = FontWeight.Bold,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                    )
                    Text(
                        text = current.badge.ifBlank { current.title },
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                    )
                }
                TextButton(
                    onClick = {
                        collapsed = !collapsed
                        if (collapsed) isPlayingInline = false
                    },
                    contentPadding = PaddingValues(horizontal = 8.dp, vertical = 2.dp),
                ) {
                    Text(
                        text = if (collapsed) "Tampilkan" else "Sembunyikan",
                        style = MaterialTheme.typography.labelMedium,
                        fontWeight = FontWeight.SemiBold,
                    )
                }
            }

            if (!collapsed) {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(SmanSpacing.md),
                    verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                ) {
                    // 16:9 Inline Video Player (Direct in APK!) or Thumbnail Preview
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .aspectRatio(16f / 9f)
                            .clip(RoundedCornerShape(SmanRadius.md))
                            .background(SmanBenColors.Navy950),
                    ) {
                        if (isPlayingInline && current.ytId.isNotBlank()) {
                            val embedHtml = remember(current.ytId) {
                                """
                                <!DOCTYPE html>
                                <html>
                                <head>
                                  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
                                  <style>html,body{margin:0;padding:0;width:100%;height:100%;background:#071426;overflow:hidden;}iframe{width:100%;height:100%;border:0;}</style>
                                </head>
                                <body>
                                  <iframe
                                    src="https://www.youtube-nocookie.com/embed/${current.ytId}?autoplay=1&playsinline=1&rel=0&modestbranding=1"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen>
                                  </iframe>
                                </body>
                                </html>
                                """.trimIndent()
                            }
                            val webViewHolder = remember { arrayOfNulls<WebView>(1) }
                            DisposableEffect(current.ytId) {
                                onDispose {
                                    runCatching {
                                        webViewHolder[0]?.stopLoading()
                                        webViewHolder[0]?.loadUrl("about:blank")
                                        webViewHolder[0]?.destroy()
                                        webViewHolder[0] = null
                                    }
                                }
                            }
                            AndroidView(
                                factory = { ctx ->
                                    WebView(ctx).apply {
                                        webViewHolder[0] = this
                                        settings.javaScriptEnabled = true
                                        settings.domStorageEnabled = true
                                        settings.mediaPlaybackRequiresUserGesture = false
                                        webChromeClient = WebChromeClient()
                                        loadDataWithBaseURL("https://www.youtube-nocookie.com", embedHtml, "text/html", "utf-8", null)
                                    }
                                },
                                update = { wv ->
                                    if (wv.tag != current.ytId) {
                                        wv.tag = current.ytId
                                        wv.loadDataWithBaseURL("https://www.youtube-nocookie.com", embedHtml, "text/html", "utf-8", null)
                                    }
                                },
                                modifier = Modifier.fillMaxSize(),
                            )
                        } else {
                            Box(
                                modifier = Modifier
                                    .fillMaxSize()
                                    .clickable { isPlayingInline = true },
                            ) {
                                if (current.thumbUrl.isNotBlank()) {
                                    AsyncImage(
                                        model = current.thumbUrl,
                                        contentDescription = current.title,
                                        contentScale = ContentScale.Crop,
                                        modifier = Modifier.fillMaxSize(),
                                    )
                                }
                                Box(
                                    modifier = Modifier
                                        .fillMaxSize()
                                        .background(
                                            Brush.verticalGradient(
                                                colors = listOf(
                                                    Color.Black.copy(alpha = 0.15f),
                                                    Color.Black.copy(alpha = 0.35f),
                                                    Color.Black.copy(alpha = 0.85f),
                                                ),
                                            ),
                                        ),
                                )
                                Surface(
                                    shape = CircleShape,
                                    color = SmanBenColors.Rose,
                                    border = BorderStroke(3.dp, Color.White.copy(alpha = 0.5f)),
                                    shadowElevation = 6.dp,
                                    modifier = Modifier
                                        .size(56.dp)
                                        .align(Alignment.Center),
                                ) {
                                    Box(contentAlignment = Alignment.Center) {
                                        Icon(
                                            imageVector = Icons.Rounded.PlayArrow,
                                            contentDescription = "Putar Video di Aplikasi",
                                            tint = Color.White,
                                            modifier = Modifier.size(32.dp),
                                        )
                                    }
                                }
                                Column(
                                    modifier = Modifier
                                        .align(Alignment.BottomStart)
                                        .fillMaxWidth()
                                        .padding(SmanSpacing.sm),
                                    verticalArrangement = Arrangement.spacedBy(4.dp),
                                ) {
                                    if (current.badge.isNotBlank()) {
                                        Surface(
                                            color = SmanBenColors.WarningLight,
                                            shape = RoundedCornerShape(50),
                                        ) {
                                            Text(
                                                text = current.badge.uppercase(),
                                                style = MaterialTheme.typography.labelSmall,
                                                fontWeight = FontWeight.ExtraBold,
                                                color = SmanBenColors.Navy950,
                                                modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp),
                                            )
                                        }
                                    }
                                    Text(
                                        text = current.title,
                                        style = MaterialTheme.typography.titleSmall,
                                        fontWeight = FontWeight.Bold,
                                        color = Color.White,
                                        maxLines = 2,
                                        overflow = TextOverflow.Ellipsis,
                                    )
                                }
                            }
                        }
                    }

                    if (current.desc.isNotBlank()) {
                        Text(
                            text = current.desc,
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }

                    // Multi-series switcher (e.g., Seri Guru + Seri APK)
                    if (videos.size > 1) {
                        Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                            Text(
                                text = "Pilih Seri Panduan",
                                style = MaterialTheme.typography.labelSmall,
                                fontWeight = FontWeight.Bold,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                            videos.forEachIndexed { idx, vid ->
                                val selected = idx == activeIndex
                                Surface(
                                    shape = RoundedCornerShape(SmanRadius.md),
                                    color = if (selected) SmanBenColors.AccentBlueSoft.copy(alpha = 0.7f) else MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.45f),
                                    border = BorderStroke(
                                        width = if (selected) 1.5.dp else 1.dp,
                                        color = if (selected) SmanBenColors.AccentBlue else MaterialTheme.colorScheme.outline.copy(alpha = 0.45f),
                                    ),
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .clickable {
                                            activeIndex = idx
                                            isPlayingInline = true
                                        },
                                ) {
                                    Row(
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .padding(horizontal = SmanSpacing.sm, vertical = 9.dp),
                                        verticalAlignment = Alignment.CenterVertically,
                                        horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                                    ) {
                                        Column(modifier = Modifier.weight(1f)) {
                                            Text(
                                                text = vid.badge,
                                                style = MaterialTheme.typography.labelSmall,
                                                fontWeight = FontWeight.Bold,
                                                color = if (selected) SmanBenColors.AccentBlue else MaterialTheme.colorScheme.onSurfaceVariant,
                                            )
                                            Text(
                                                text = vid.title,
                                                style = MaterialTheme.typography.bodySmall,
                                                fontWeight = FontWeight.SemiBold,
                                                maxLines = 1,
                                                overflow = TextOverflow.Ellipsis,
                                            )
                                        }
                                        StatusPill(
                                            text = if (selected) "Aktif" else "Putar",
                                            containerColor = if (selected) SmanBenColors.AccentBlue else MaterialTheme.colorScheme.surface,
                                            contentColor = if (selected) Color.White else MaterialTheme.colorScheme.onSurfaceVariant,
                                        )
                                    }
                                }
                            }
                        }
                    }

                    // Action Buttons: Play Inline in APK + Explicit YouTube Button
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                    ) {
                        SmanPrimaryButton(
                            text = if (isPlayingInline) "Tutup Pemutar" else "Putar di Aplikasi",
                            icon = if (isPlayingInline) Icons.Rounded.Stop else Icons.Rounded.PlayArrow,
                            containerColor = if (isPlayingInline) SmanBenColors.Navy800 else SmanBenColors.AccentBlue,
                            onClick = { isPlayingInline = !isPlayingInline },
                            modifier = Modifier.weight(1f),
                        )
                        SmanSecondaryButton(
                            text = "YouTube",
                            icon = Icons.AutoMirrored.Rounded.OpenInNew,
                            onClick = {
                                if (current.watchUrl.isNotBlank()) {
                                    runCatching {
                                        context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(current.watchUrl)))
                                    }
                                }
                            },
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun AttendanceHighlightCard(
    attendance: TodayAttendanceSummary,
    onOpenAttendance: () -> Unit,
) {
    val isComplete = attendance.checkedIn && attendance.checkedOut
    val statusColor = when {
        attendance.isWeekend -> SmanBenColors.Info
        isComplete -> SmanBenColors.Success
        attendance.checkedIn -> SmanBenColors.AccentBlue
        else -> SmanBenColors.Warning
    }
    val statusSoft = when {
        attendance.isWeekend -> SmanBenColors.InfoSoft
        isComplete -> SmanBenColors.SuccessSoft
        attendance.checkedIn -> SmanBenColors.AccentBlueSoft
        else -> SmanBenColors.WarningSoft
    }

    SmanCard(
        modifier = Modifier.fillMaxWidth(),
        borderColor = statusColor.copy(alpha = 0.35f),
        onClick = onOpenAttendance,
    ) {
        Column(
            modifier = Modifier.padding(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.SpaceBetween,
            ) {
                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                    Icon(Icons.Rounded.Fingerprint, contentDescription = null, tint = statusColor, modifier = Modifier.size(20.dp))
                    Text("Presensi Hari Ini", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                }
                StatusPill(
                    text = when {
                        attendance.isWeekend -> "Akhir Pekan"
                        isComplete -> "Selesai"
                        attendance.checkedIn -> "Masuk ${attendance.time ?: ""}".trim()
                        else -> "Belum Absen"
                    },
                    containerColor = statusSoft,
                    contentColor = statusColor,
                )
            }

            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = attendance.status.ifBlank { "Belum tercatat hari ini" },
                        style = MaterialTheme.typography.bodyMedium,
                        fontWeight = FontWeight.Medium,
                    )
                    if (attendance.checkoutTime != null) {
                        Text(
                            text = "Masuk ${attendance.time ?: "-"} • Pulang ${attendance.checkoutTime}",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    } else if (attendance.checkedIn) {
                        Text(
                            text = "Jangan lupa mencatat presensi pulang sesuai jam sekolah.",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                }
                if (!attendance.isWeekend && !isComplete) {
                    Spacer(Modifier.width(SmanSpacing.xs))
                    SmanPrimaryButton(
                        text = if (attendance.checkedIn) "Pulang" else "Absen",
                        onClick = onOpenAttendance,
                    )
                }
            }
        }
    }
}

@Composable
private fun MenuTab(
    dashboard: DashboardSnapshot?,
    isAdmin: Boolean,
    isSiswa: Boolean,
    onOpenAttendance: () -> Unit,
    onOpenAcademic: () -> Unit,
    onOpenGuruWali: () -> Unit,
    onOpenLibraryScan: () -> Unit,
    onOpenServices: () -> Unit,
    onDispatchRoute: (String, String) -> Unit,
) {
    var search by remember { mutableStateOf("") }
    val sections = dashboard?.menuSections.orEmpty()
    val q = search.trim()

    val filteredSections = remember(sections, q) {
        if (q.isEmpty()) sections
        else sections.mapNotNull { sec ->
            val items = sec.items.filter { it.label.contains(q, ignoreCase = true) }
            if (items.isEmpty()) null else sec.copy(items = items)
        }
    }

    Column(modifier = Modifier.fillMaxSize()) {
        SmanTopBar(
            title = "Menu & Layanan",
            subtitle = dashboard?.roleLabel ?: "Semua Fitur Sekolah",
        )
        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            contentPadding = PaddingValues(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.md),
        ) {
            item {
                SmanTextField(
                    value = search,
                    onValueChange = { search = it },
                    label = "Cari menu atau layanan...",
                    leadingIcon = Icons.Rounded.Search,
                    trailingContent = if (search.isNotEmpty()) {
                        {
                            IconButton(onClick = { search = "" }) {
                                Icon(Icons.Rounded.Close, contentDescription = "Hapus")
                            }
                        }
                    } else null,
                )
            }

            if (filteredSections.isEmpty()) {
                item {
                    SmanEmptyState(
                        icon = Icons.Rounded.SearchOff,
                        title = "Menu Tidak Ditemukan",
                        subtitle = "Coba kata kunci lain untuk mencari fitur yang Anda butuhkan.",
                    )
                }
            } else {
                items(filteredSections, key = { it.heading }) { section ->
                    Column(verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        Text(
                            text = section.heading,
                            style = MaterialTheme.typography.titleSmall,
                            fontWeight = FontWeight.Bold,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Column(
                                modifier = Modifier.padding(SmanSpacing.sm),
                                verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                            ) {
                                section.items.chunked(4).forEach { row ->
                                    Row(modifier = Modifier.fillMaxWidth()) {
                                        row.forEach { item ->
                                            MenuGridTile(
                                                title = item.label,
                                                iconKey = item.icon,
                                                toneKey = item.tone,
                                                onClick = { onDispatchRoute(item.label, item.path) },
                                                modifier = Modifier.weight(1f),
                                            )
                                        }
                                        repeat(4 - row.size) { Spacer(Modifier.weight(1f)) }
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
private fun NativeShortcutChip(
    label: String,
    icon: androidx.compose.ui.graphics.vector.ImageVector,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
) {
    SmanCard(modifier = modifier, cornerRadius = SmanRadius.md, onClick = onClick) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(vertical = 12.dp, horizontal = 6.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(6.dp),
        ) {
            Icon(icon, contentDescription = label, tint = SmanBenColors.AccentBlue, modifier = Modifier.size(22.dp))
            Text(label, style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.SemiBold, maxLines = 1, overflow = TextOverflow.Ellipsis)
        }
    }
}

@Composable
private fun InformasiTab(
    isLoading: Boolean,
    feed: InformasiFeed?,
    onRefresh: () -> Unit,
    onOpenPost: (InfoPostItem) -> Unit,
) {
    var selectedSegment by rememberSaveable { mutableIntStateOf(0) }
    val items = when (selectedSegment) {
        1 -> feed?.pengumuman.orEmpty()
        2 -> feed?.agendas.orEmpty()
        else -> feed?.berita.orEmpty()
    }

    Column(modifier = Modifier.fillMaxSize()) {
        SmanTopBar(
            title = "Informasi Sekolah",
            subtitle = "Berita, Pengumuman & Agenda Resmi",
            actions = {
                IconButton(onClick = onRefresh) {
                    Icon(Icons.Rounded.Refresh, contentDescription = "Segarkan", tint = Color.White)
                }
            },
        )
        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            contentPadding = PaddingValues(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            item {
                SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
                    listOf("Berita", "Pengumuman", "Agenda").forEachIndexed { idx, label ->
                        SegmentedButton(
                            selected = selectedSegment == idx,
                            onClick = { selectedSegment = idx },
                            shape = SegmentedButtonDefaults.itemShape(index = idx, count = 3),
                            label = { Text(label) },
                        )
                    }
                }
            }

            if (isLoading && items.isEmpty()) {
                item { SmanLoadingState("Memuat informasi sekolah...") }
            } else if (items.isEmpty()) {
                item {
                    SmanEmptyState(
                        icon = Icons.Rounded.Campaign,
                        title = "Belum Ada Informasi",
                        subtitle = "Belum ada publikasi pada kategori ini.",
                        actionLabel = "Muat Ulang",
                        onAction = onRefresh,
                    )
                }
            } else {
                items(items, key = { "${it.type}_${it.id}" }) { post ->
                    SmanCard(
                        modifier = Modifier.fillMaxWidth(),
                        onClick = { onOpenPost(post) },
                    ) {
                        Column(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(SmanSpacing.md),
                            verticalArrangement = Arrangement.spacedBy(6.dp),
                        ) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.SpaceBetween,
                            ) {
                                StatusPill(
                                    text = when (selectedSegment) {
                                        1 -> "Pengumuman"
                                        2 -> "Agenda"
                                        else -> "Berita"
                                    },
                                    containerColor = SmanBenColors.AccentBlueSoft,
                                    contentColor = SmanBenColors.AccentBlue,
                                )
                                Text(
                                    text = post.dateLabel.ifBlank { "SMAN Benlutu" },
                                    style = MaterialTheme.typography.labelSmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                            Text(
                                text = post.title,
                                style = MaterialTheme.typography.titleMedium,
                                fontWeight = FontWeight.Bold,
                                maxLines = 2,
                                overflow = TextOverflow.Ellipsis,
                            )
                            if (post.excerpt.isNotBlank()) {
                                Text(
                                    text = post.excerpt,
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    maxLines = 3,
                                    overflow = TextOverflow.Ellipsis,
                                )
                            } else if (post.location.isNotBlank()) {
                                Text(
                                    text = post.location,
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                            Row(
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(4.dp),
                            ) {
                                Text(
                                    text = "Baca selengkapnya",
                                    style = MaterialTheme.typography.labelSmall,
                                    fontWeight = FontWeight.SemiBold,
                                    color = SmanBenColors.AccentBlue,
                                )
                                Icon(
                                    imageVector = Icons.AutoMirrored.Rounded.KeyboardArrowRight,
                                    contentDescription = null,
                                    tint = SmanBenColors.AccentBlue,
                                    modifier = Modifier.size(16.dp),
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun ProfileTab(
    dashboard: DashboardSnapshot?,
    onOpenRoleSwitcher: () -> Unit,
    onOpenSettings: () -> Unit,
    onOpenActivityLog: () -> Unit,
    onOpenChangePassword: () -> Unit,
    onOpenServices: () -> Unit,
    onRequestLogout: () -> Unit,
) {
    val user = dashboard?.user
    val canSwitchRole = (dashboard?.availableRoles?.size ?: 0) > 1

    Column(modifier = Modifier.fillMaxSize()) {
        SmanTopBar(
            title = "Profil & Akun",
            subtitle = SchoolConfig.SCHOOL_NAME,
            actions = {
                IconButton(onClick = onOpenSettings) {
                    Icon(Icons.Rounded.Settings, contentDescription = "Pengaturan", tint = Color.White)
                }
            },
        )
        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            contentPadding = PaddingValues(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.md),
        ) {
            item {
                SmanCard(modifier = Modifier.fillMaxWidth()) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(SmanSpacing.md),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        UserAvatar(
                            name = user?.name ?: "Pengguna",
                            avatarUrl = user?.avatarUrl,
                            size = 60.dp,
                            borderColor = SmanBenColors.AccentBlue.copy(alpha = 0.35f),
                        )
                        Spacer(Modifier.width(SmanSpacing.md))
                        Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                            Text(
                                text = user?.name ?: "Memuat...",
                                style = MaterialTheme.typography.titleMedium,
                                fontWeight = FontWeight.Bold,
                            )
                            Text(
                                text = user?.subDetail?.ifBlank { dashboard?.roleLabel } ?: "-",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                            Text(
                                text = "${user?.identityLabel ?: "ID"}: ${user?.identityNumber ?: "-"}",
                                style = MaterialTheme.typography.labelMedium,
                                color = SmanBenColors.AccentBlue,
                                fontWeight = FontWeight.SemiBold,
                            )
                        }
                    }
                }
            }

            item {
                SmanCard(modifier = Modifier.fillMaxWidth()) {
                    Column {
                        if (canSwitchRole) {
                            ProfileRowItem(
                                icon = Icons.Rounded.SwitchAccount,
                                title = "Ganti Peran Aktif",
                                subtitle = "Saat ini: ${dashboard?.roleLabel ?: "-"}",
                                onClick = onOpenRoleSwitcher,
                            )
                            HorizontalDivider()
                        }
                        ProfileRowItem(
                            icon = Icons.Rounded.History,
                            title = "Riwayat Aktivitas Saya",
                            subtitle = "Pantau log aktivitas akun Anda di aplikasi & web",
                            onClick = onOpenActivityLog,
                        )
                        HorizontalDivider()
                        ProfileRowItem(
                            icon = Icons.Rounded.ManageAccounts,
                            title = "Keamanan & Ubah Kata Sandi",
                            subtitle = "Perbarui kata sandi akun Anda secara langsung",
                            onClick = onOpenChangePassword,
                        )
                        HorizontalDivider()
                        ProfileRowItem(
                            icon = Icons.Rounded.Settings,
                            title = "Pengaturan Aplikasi",
                            subtitle = "Tema Gelap/Terang, Notifikasi Bersuara, Pembaruan & Cache",
                            onClick = onOpenSettings,
                        )
                    }
                }
            }

            item {
                SmanDangerButton(
                    text = "Keluar dari Akun",
                    icon = Icons.AutoMirrored.Rounded.Logout,
                    onClick = onRequestLogout,
                    modifier = Modifier.fillMaxWidth(),
                )
            }

            item {
                Row(
                    modifier = Modifier.fillMaxWidth().padding(vertical = SmanSpacing.xs),
                    horizontalArrangement = Arrangement.Center,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Image(
                        painter = painterResource(DesignR.drawable.school_logo),
                        contentDescription = null,
                        modifier = Modifier.size(18.dp),
                    )
                    Spacer(Modifier.width(6.dp))
                    Text(
                        text = "${SchoolConfig.SCHOOL_NAME} • Mobile v${SchoolConfig.APP_VERSION_NAME} (b${SchoolConfig.APP_VERSION_CODE})",
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                }
            }
        }
    }
}

@Composable
private fun ProfileRowItem(
    icon: androidx.compose.ui.graphics.vector.ImageVector,
    title: String,
    subtitle: String,
    onClick: () -> Unit,
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .padding(SmanSpacing.md),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Box(
            modifier = Modifier
                .size(38.dp)
                .clip(RoundedCornerShape(SmanRadius.sm))
                .background(SmanBenColors.AccentBlueSoft),
            contentAlignment = Alignment.Center,
        ) {
            Icon(icon, contentDescription = null, tint = SmanBenColors.Navy800, modifier = Modifier.size(20.dp))
        }
        Spacer(Modifier.width(SmanSpacing.sm))
        Column(modifier = Modifier.weight(1f)) {
            Text(title, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
            Text(subtitle, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
        Icon(Icons.AutoMirrored.Rounded.KeyboardArrowRight, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
    }
}

@Composable
private fun NotificationsSheetContent(
    isLoading: Boolean,
    items: List<NotificationEntry>,
    unreadCount: Int,
    onMarkAllRead: () -> Unit,
    onItemClick: (NotificationEntry) -> Unit,
) {
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .heightIn(max = 520.dp)
            .padding(horizontal = SmanSpacing.md)
            .padding(bottom = SmanSpacing.xl),
        verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Column {
                Text("Notifikasi", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                Text(
                    text = if (unreadCount > 0) "$unreadCount belum dibaca" else "Semua notifikasi sudah dibaca",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
            }
            if (unreadCount > 0) {
                TextButton(onClick = onMarkAllRead) {
                    Text("Tandai Semua", color = SmanBenColors.AccentBlue, fontWeight = FontWeight.SemiBold)
                }
            }
        }

        if (isLoading && items.isEmpty()) {
            SmanLoadingState("Memuat notifikasi...")
        } else if (items.isEmpty()) {
            SmanEmptyState(
                icon = Icons.Rounded.NotificationsNone,
                title = "Tidak Ada Notifikasi",
                subtitle = "Pengingat presensi, jadwal mengajar, dan pengumuman akan tampil di sini.",
            )
        } else {
            LazyColumn(verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                items(items, key = { "${it.id}_${it.notifKey}" }) { item ->
                    SmanCard(
                        modifier = Modifier.fillMaxWidth(),
                        cornerRadius = SmanRadius.md,
                        borderColor = if (!item.isRead) SmanBenColors.AccentBlue.copy(alpha = 0.45f) else MaterialTheme.colorScheme.outline,
                        onClick = { onItemClick(item) },
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(SmanSpacing.sm),
                            verticalAlignment = Alignment.Top,
                        ) {
                            Box(
                                modifier = Modifier
                                    .padding(top = 5.dp)
                                    .size(8.dp)
                                    .clip(CircleShape)
                                    .background(if (!item.isRead) SmanBenColors.AccentBlue else Color.Transparent)
                            )
                            Spacer(Modifier.width(SmanSpacing.xs))
                            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                                Text(
                                    text = item.title,
                                    style = MaterialTheme.typography.titleSmall,
                                    fontWeight = if (!item.isRead) FontWeight.Bold else FontWeight.Medium,
                                )
                                Text(
                                    text = item.body,
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}
