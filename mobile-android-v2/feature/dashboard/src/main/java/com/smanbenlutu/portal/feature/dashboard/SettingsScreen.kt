package com.smanbenlutu.portal.feature.dashboard

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.BorderStroke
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
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import com.smanbenlutu.portal.core.common.AppThemeMode
import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.core.common.UrlSecurityValidator
import com.smanbenlutu.portal.designsystem.components.*
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing

@Composable
fun SettingsScreen(
    onBack: () -> Unit,
    viewModel: DashboardViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val themeMode by viewModel.themeMode.collectAsStateWithLifecycle()
    val notifEnabled by viewModel.notificationsEnabled.collectAsStateWithLifecycle()

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Pengaturan",
                subtitle = "Tampilan, Notifikasi, Keamanan & Pembaruan",
                onBack = onBack,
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
            state.settingsMessage?.let { msg ->
                Surface(
                    color = SmanBenColors.InfoSoft,
                    shape = RoundedCornerShape(SmanRadius.md),
                    border = BorderStroke(1.dp, SmanBenColors.Info.copy(alpha = 0.25f)),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Text(
                        text = msg,
                        style = MaterialTheme.typography.bodySmall,
                        color = SmanBenColors.Navy950,
                        modifier = Modifier.padding(SmanSpacing.sm),
                    )
                }
            }

            // Appearance Section
            SmanSectionHeader(title = "Tampilan Aplikasi")
            SmanCard(modifier = Modifier.fillMaxWidth()) {
                Column(
                    modifier = Modifier.padding(SmanSpacing.md),
                    verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                ) {
                    Text("Tema Warna", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                    ) {
                        AppThemeMode.entries.forEach { mode ->
                            FilterChip(
                                selected = themeMode == mode,
                                onClick = { viewModel.setThemeMode(mode) },
                                modifier = Modifier.weight(1f),
                                label = { Text(mode.label, maxLines = 1, style = MaterialTheme.typography.labelSmall) },
                            )
                        }
                    }
                }
            }

            // Notifications Section
            SmanSectionHeader(title = "Notifikasi & Pengingat")
            SmanCard(modifier = Modifier.fillMaxWidth()) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(SmanSpacing.md),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Icon(Icons.Rounded.NotificationsActive, contentDescription = null, tint = SmanBenColors.AccentBlue)
                    Spacer(Modifier.width(SmanSpacing.sm))
                    Column(modifier = Modifier.weight(1f)) {
                        Text("Pengingat Presensi & Jadwal", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
                        Text(
                            "Notifikasi bersuara & bergetar setiap 15 menit saat perangkat terhubung internet.",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                    Switch(
                        checked = notifEnabled,
                        onCheckedChange = viewModel::setNotificationsEnabled,
                    )
                }
            }

            // App Update & Integrity Verification
            SmanSectionHeader(title = "Pembaruan Aplikasi")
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
                        Column {
                            Text("${SchoolConfig.SCHOOL_SHORT_NAME} Mobile", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                            Text(
                                "Versi terpasang: v${SchoolConfig.APP_VERSION_NAME} (Build ${SchoolConfig.APP_VERSION_CODE})",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                        StatusPill(
                            text = "v${SchoolConfig.APP_VERSION_NAME}",
                            containerColor = SmanBenColors.AccentBlueSoft,
                            contentColor = SmanBenColors.AccentBlue,
                        )
                    }

                    state.releaseStatus?.takeIf { it.hasUpdate }?.let { rel ->
                        HorizontalDivider()
                        Text(
                            text = "Versi Baru Tersedia: v${rel.latestVersionName} (Build ${rel.latestVersionCode})",
                            style = MaterialTheme.typography.titleSmall,
                            fontWeight = FontWeight.Bold,
                            color = SmanBenColors.Success,
                        )
                        rel.changelog?.takeIf { it.isNotBlank() }?.let { notes ->
                            Text(notes, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        rel.sha256?.takeIf { it.isNotBlank() }?.let { digest ->
                            Text(
                                text = "SHA-256: ${digest.take(24)}…",
                                style = MaterialTheme.typography.labelSmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                        if (rel.isTrustedDownload && UrlSecurityValidator.isTrustedApkDownloadUrl(rel.apkUrl)) {
                            if (state.isDownloadingApk) {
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
                            SmanPrimaryButton(
                                text = if (state.isDownloadingApk) "Mengunduh Pembaruan..." else "Perbarui Langsung di Aplikasi${rel.fileSizeHuman?.let { " ($it)" } ?: ""}",
                                icon = Icons.Rounded.SystemUpdate,
                                isLoading = state.isDownloadingApk,
                                onClick = {
                                    viewModel.startInAppApkUpdate(context, rel.apkUrl!!, rel.sha256)
                                },
                                modifier = Modifier.fillMaxWidth(),
                            )
                        }
                    }

                    SmanSecondaryButton(
                        text = if (state.isCheckingUpdate) "Memeriksa..." else "Periksa Pembaruan Sekarang",
                        icon = Icons.Rounded.Refresh,
                        enabled = !state.isCheckingUpdate,
                        onClick = { viewModel.checkForUpdates(force = true) },
                        modifier = Modifier.fillMaxWidth(),
                    )
                }
            }

            // Storage & Security Info
            SmanSectionHeader(title = "Penyimpanan & Keamanan")
            SmanCard(modifier = Modifier.fillMaxWidth()) {
                Column(
                    modifier = Modifier.padding(SmanSpacing.md),
                    verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                        Icon(Icons.Rounded.VerifiedUser, contentDescription = null, tint = SmanBenColors.Success)
                        Column(modifier = Modifier.weight(1f)) {
                            Text("Keamanan Sesi Aktif", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
                            Text(
                                "Token tersimpan terenkripsi hardware (AndroidKeyStore AES-256-GCM) • Transport HTTPS Wajib • Validasi server-side.",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    }
                    HorizontalDivider()
                    SmanSecondaryButton(
                        text = "Bersihkan Cache Lokal",
                        icon = Icons.Rounded.CleaningServices,
                        onClick = viewModel::clearLocalCaches,
                        modifier = Modifier.fillMaxWidth(),
                    )
                }
            }
        }
    }
}
