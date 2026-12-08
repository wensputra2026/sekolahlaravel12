package com.smanbenlutu.portal.feature.guruwali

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
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.ArrowBack
import androidx.compose.material.icons.automirrored.rounded.KeyboardArrowRight
import androidx.compose.material.icons.rounded.Add
import androidx.compose.material.icons.rounded.CheckCircle
import androidx.compose.material.icons.rounded.Description
import androidx.compose.material.icons.rounded.EditNote
import androidx.compose.material.icons.rounded.Groups
import androidx.compose.material.icons.rounded.Warning
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.FloatingActionButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import com.smanbenlutu.portal.designsystem.components.OfflineModeBanner
import com.smanbenlutu.portal.designsystem.components.StatMetricTile
import com.smanbenlutu.portal.designsystem.components.StatusPill
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors

@Composable
fun GuruWaliScreen(
    onOpenStudentDetail: (Long, String) -> Unit,
    onBack: () -> Unit,
    viewModel: GuruWaliViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val cachedMentees by viewModel.cachedMentees.collectAsStateWithLifecycle()
    val mentees = state.mentees.ifEmpty { cachedMentees }
    val summary = state.summary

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
                Text("Guru Wali", color = Color.White, fontWeight = FontWeight.Bold, fontSize = 18.sp)
            }
        }
    ) { padding ->
        LazyColumn(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding),
            contentPadding = PaddingValues(16.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp),
        ) {
            item {
                OfflineModeBanner(visible = state.isOffline)
            }

            // Header Banner matching Mockup ("Pendampingan Peserta Didik")
            item {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(
                            Brush.horizontalGradient(listOf(SmanBenColors.BrandEmeraldDark, SmanBenColors.BrandEmerald)),
                            shape = RoundedCornerShape(18.dp),
                        )
                        .padding(16.dp),
                ) {
                    Column {
                        Text(
                            text = "Pendampingan Peserta Didik",
                            color = Color.White,
                            fontWeight = FontWeight.ExtraBold,
                            fontSize = 17.sp,
                        )
                        Text(
                            text = "Akademik • Karakter • Minat & Bakat • Sosial • Kolaborasi • Komunikasi • Mode ${(summary?.modePenugasan ?: "tahunan").uppercase()}",
                            color = Color.White.copy(alpha = 0.9f),
                            fontSize = 11.sp,
                        )
                    }
                }
            }

            // 4 Metric Cards matching Mockup
            item {
                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    StatMetricTile(
                        value = "${summary?.totalStudents ?: mentees.size}",
                        label = "Siswa Dampingan",
                        icon = Icons.Rounded.Groups,
                        tint = SmanBenColors.BrandBlue,
                        modifier = Modifier.weight(1f),
                    )
                    StatMetricTile(
                        value = "${summary?.totalNotes ?: 0}",
                        label = "Catatan Pendampingan",
                        icon = Icons.Rounded.EditNote,
                        tint = SmanBenColors.ErrorRed,
                        modifier = Modifier.weight(1f),
                    )
                }
            }
            item {
                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    StatMetricTile(
                        value = "${summary?.earlyWarningStudents ?: mentees.count { it.needsAttention }}",
                        label = "Perlu Perhatian Dini",
                        icon = Icons.Rounded.Warning,
                        tint = SmanBenColors.BrandGold,
                        modifier = Modifier.weight(1f),
                    )
                    StatMetricTile(
                        value = "${summary?.defaultJtm ?: 2} JTM",
                        label = summary?.nomorSk ?: "Beban Kerja SK",
                        icon = Icons.Rounded.Description,
                        tint = SmanBenColors.BrandEmerald,
                        modifier = Modifier.weight(1f),
                    )
                }
            }

            // 8 Tugas Utama Guru Wali
            if (summary != null && summary.tugasUtama.isNotEmpty()) {
                item {
                    Card(shape = RoundedCornerShape(16.dp)) {
                        Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            Text("Tugas Guru Wali (8 Tugas Utama)", fontWeight = FontWeight.Bold, fontSize = 14.sp)
                            summary.tugasUtama.forEach { t ->
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Icon(
                                        Icons.Rounded.CheckCircle,
                                        contentDescription = null,
                                        tint = SmanBenColors.BrandEmerald,
                                        modifier = Modifier.size(16.dp),
                                    )
                                    Spacer(Modifier.width(8.dp))
                                    Text(
                                        text = "${t.tugasKe}. ${t.judul}",
                                        fontSize = 12.sp,
                                        modifier = Modifier.weight(1f),
                                    )
                                    StatusPill(
                                        text = "${t.jumlahCatatan}",
                                        containerColor = SmanBenColors.BrandBlue.copy(alpha = 0.12f),
                                        contentColor = SmanBenColors.BrandBlue,
                                    )
                                }
                            }
                        }
                    }
                }
            }

            item {
                Text("Daftar Siswa Dampingan (${mentees.size})", fontWeight = FontWeight.Bold, fontSize = 15.sp)
            }

            items(mentees) { student ->
                Card(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clickable { onOpenStudentDetail(student.id, student.nama) },
                    shape = RoundedCornerShape(16.dp),
                    elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            Text(student.nama, fontWeight = FontWeight.Bold, fontSize = 14.sp)
                            Text(
                                "${student.kelas} • NISN ${student.nisn ?: "-"} • ${student.catatanCount} catatan",
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                            if (student.earlyWarningFlags.isNotEmpty()) {
                                StatusPill(
                                    text = student.earlyWarningFlags.joinToString(" • "),
                                    containerColor = SmanBenColors.BrandGoldSoft,
                                    contentColor = SmanBenColors.WarningAmber,
                                )
                            }
                        }
                        Icon(Icons.AutoMirrored.Rounded.KeyboardArrowRight, contentDescription = null)
                    }
                }
            }
        }
    }
}

@Composable
fun GuruWaliDetailScreen(
    siswaId: Long,
    siswaNama: String,
    onBack: () -> Unit,
    viewModel: GuruWaliViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var showAddDialog by remember { mutableStateOf(false) }

    LaunchedEffect(siswaId) {
        viewModel.loadStudentCatatan(siswaId)
    }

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
                Column {
                    Text(siswaNama, color = Color.White, fontWeight = FontWeight.Bold, fontSize = 16.sp)
                    Text("Riwayat Pendampingan Berkelanjutan", color = Color.White.copy(alpha = 0.8f), fontSize = 11.sp)
                }
            }
        },
        floatingActionButton = {
            if (state.canWriteSelected) {
                FloatingActionButton(
                    onClick = { showAddDialog = true },
                    containerColor = SmanBenColors.BrandEmerald,
                    contentColor = Color.White,
                ) {
                    Icon(Icons.Rounded.Add, contentDescription = "Tambah Catatan")
                }
            }
        }
    ) { padding ->
        LazyColumn(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding),
            contentPadding = PaddingValues(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            state.feedbackMessage?.let { msg ->
                item {
                    Text(msg, color = SmanBenColors.BrandEmerald, fontWeight = FontWeight.SemiBold, fontSize = 12.sp)
                }
            }
            items(state.selectedNotes) { note ->
                Card(shape = RoundedCornerShape(14.dp)) {
                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            StatusPill(
                                text = "Tugas #${note.tugasKe}",
                                containerColor = SmanBenColors.BrandBlue.copy(alpha = 0.14f),
                                contentColor = SmanBenColors.BrandBlue,
                            )
                            Text(note.tanggal, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        Text(note.topik, fontWeight = FontWeight.Bold, fontSize = 14.sp)
                        if (!note.permasalahan.isNullOrBlank()) {
                            Text("Kondisi: ${note.permasalahan}", fontSize = 12.sp)
                        }
                        if (!note.solusiTindakan.isNullOrBlank()) {
                            Text("Tindak Lanjut: ${note.solusiTindakan}", fontSize = 12.sp, color = SmanBenColors.BrandEmeraldDark)
                        }
                    }
                }
            }
        }
    }

    if (showAddDialog) {
        var topik by remember { mutableStateOf("") }
        var tugasKe by remember { mutableIntStateOf(1) }
        var masalah by remember { mutableStateOf("") }
        var solusi by remember { mutableStateOf("") }

        AlertDialog(
            onDismissRequest = { showAddDialog = false },
            title = { Text("Tambah Catatan Pendampingan", fontWeight = FontWeight.Bold, fontSize = 16.sp) },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    OutlinedTextField(value = topik, onValueChange = { topik = it }, label = { Text("Topik Pembahasan") })
                    OutlinedTextField(
                        value = "$tugasKe",
                        onValueChange = { tugasKe = it.toIntOrNull()?.coerceIn(1, 8) ?: 1 },
                        label = { Text("Tugas Utama Ke (1-8)") }
                    )
                    OutlinedTextField(value = masalah, onValueChange = { masalah = it }, label = { Text("Identifikasi Masalah") })
                    OutlinedTextField(value = solusi, onValueChange = { solusi = it }, label = { Text("Solusi / Tindak Lanjut") })
                }
            },
            confirmButton = {
                Button(
                    onClick = {
                        if (topik.isNotBlank()) {
                            viewModel.submitCatatan(
                                siswaId = siswaId,
                                tanggal = java.time.LocalDate.now().toString(),
                                topik = topik,
                                tugasKe = tugasKe,
                                permasalahan = masalah,
                                solusi = solusi,
                            )
                            showAddDialog = false
                        }
                    },
                    colors = ButtonDefaults.buttonColors(containerColor = SmanBenColors.BrandEmerald),
                ) { Text("Simpan") }
            },
            dismissButton = {
                TextButton(onClick = { showAddDialog = false }) { Text("Batal") }
            }
        )
    }
}
