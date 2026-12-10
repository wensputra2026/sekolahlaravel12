package com.smanbenlutu.portal.feature.guruwali

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.KeyboardArrowRight
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import com.smanbenlutu.portal.designsystem.components.*
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing

@Composable
fun GuruWaliScreen(
    onOpenStudentDetail: (Long, String) -> Unit,
    onBack: () -> Unit,
    viewModel: GuruWaliViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val cachedMentees by viewModel.cachedMentees.collectAsStateWithLifecycle()
    val allMentees = state.mentees.ifEmpty { cachedMentees }
    val summary = state.summary

    var searchQuery by remember { mutableStateOf("") }
    var onlyEarlyWarning by remember { mutableStateOf(false) }
    var showTugasExpanded by remember { mutableStateOf(false) }

    val filteredMentees = remember(allMentees, searchQuery, onlyEarlyWarning) {
        allMentees.filter { student ->
            val matchesWarn = !onlyEarlyWarning || student.needsAttention
            val q = searchQuery.trim()
            val matchesQuery = q.isEmpty() ||
                student.nama.contains(q, ignoreCase = true) ||
                student.kelas.contains(q, ignoreCase = true) ||
                (student.nisn?.contains(q, ignoreCase = true) == true)
            matchesWarn && matchesQuery
        }
    }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Guru Wali",
                subtitle = "Pendampingan Peserta Didik • ${(summary?.modePenugasan ?: "tahunan").uppercase()}",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.refresh() }) {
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
            if (state.isOffline) {
                item { OfflineModeBanner(visible = true) }
            }

            // 4 Balanced KPI Tiles
            item {
                Column(verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                        StatMetricTile(
                            value = "${summary?.totalStudents ?: allMentees.size}",
                            label = "Siswa Dampingan",
                            icon = Icons.Rounded.Groups,
                            tint = SmanBenColors.AccentBlue,
                            modifier = Modifier.weight(1f),
                        )
                        StatMetricTile(
                            value = "${summary?.totalNotes ?: 0}",
                            label = "Total Catatan",
                            icon = Icons.Rounded.EditNote,
                            tint = SmanBenColors.Navy800,
                            modifier = Modifier.weight(1f),
                        )
                    }
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                        StatMetricTile(
                            value = "${summary?.earlyWarningStudents ?: allMentees.count { it.needsAttention }}",
                            label = "Perlu Perhatian",
                            icon = Icons.Rounded.Warning,
                            tint = SmanBenColors.Warning,
                            onClick = { onlyEarlyWarning = !onlyEarlyWarning },
                            modifier = Modifier.weight(1f),
                        )
                        StatMetricTile(
                            value = "${summary?.defaultJtm ?: 2} JTM",
                            label = summary?.nomorSk ?: "Beban Kerja SK",
                            icon = Icons.Rounded.Description,
                            tint = SmanBenColors.Success,
                            modifier = Modifier.weight(1f),
                        )
                    }
                }
            }

            // Collapsible 8 Tugas Utama Progress Card
            if (summary != null && summary.tugasUtama.isNotEmpty()) {
                item {
                    SmanCard(
                        modifier = Modifier.fillMaxWidth(),
                        onClick = { showTugasExpanded = !showTugasExpanded },
                    ) {
                        Column(
                            modifier = Modifier.padding(SmanSpacing.md),
                            verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                        ) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.SpaceBetween,
                            ) {
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(
                                        text = "Rekap 8 Tugas Utama Guru Wali",
                                        style = MaterialTheme.typography.titleSmall,
                                        fontWeight = FontWeight.Bold,
                                    )
                                    Text(
                                        text = if (showTugasExpanded) "Ketuk untuk ringkas" else "Ketuk untuk lihat rincian per tugas",
                                        style = MaterialTheme.typography.labelSmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                }
                                Icon(
                                    imageVector = if (showTugasExpanded) Icons.Rounded.ExpandLess else Icons.Rounded.ExpandMore,
                                    contentDescription = null,
                                    tint = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                            if (showTugasExpanded) {
                                HorizontalDivider(modifier = Modifier.padding(vertical = 4.dp))
                                summary.tugasUtama.forEach { t ->
                                    Row(
                                        modifier = Modifier.fillMaxWidth().padding(vertical = 3.dp),
                                        verticalAlignment = Alignment.CenterVertically,
                                    ) {
                                        Icon(
                                            Icons.Rounded.CheckCircle,
                                            contentDescription = null,
                                            tint = if (t.jumlahCatatan > 0) SmanBenColors.Success else MaterialTheme.colorScheme.outline,
                                            modifier = Modifier.size(16.dp),
                                        )
                                        Spacer(Modifier.width(SmanSpacing.xs))
                                        Text(
                                            text = "${t.tugasKe}. ${t.judul}",
                                            style = MaterialTheme.typography.bodySmall,
                                            modifier = Modifier.weight(1f),
                                        )
                                        StatusPill(
                                            text = "${t.jumlahCatatan}",
                                            containerColor = SmanBenColors.AccentBlueSoft,
                                            contentColor = SmanBenColors.AccentBlue,
                                        )
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // Search + Early Warning Filter
            item {
                Column(verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                    SmanSectionHeader(
                        title = "Siswa Dampingan (${filteredMentees.size})",
                        subtitle = "Ketuk siswa untuk melihat & menambah catatan pendampingan",
                    )
                    SmanTextField(
                        value = searchQuery,
                        onValueChange = { searchQuery = it },
                        label = "Cari nama, kelas, atau NISN",
                        leadingIcon = Icons.Rounded.Search,
                        trailingContent = if (searchQuery.isNotEmpty()) {
                            {
                                IconButton(onClick = { searchQuery = "" }) {
                                    Icon(Icons.Rounded.Close, contentDescription = "Hapus pencarian")
                                }
                            }
                        } else null,
                    )
                    Row(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        FilterChip(
                            selected = !onlyEarlyWarning,
                            onClick = { onlyEarlyWarning = false },
                            label = { Text("Semua (${allMentees.size})") },
                        )
                        FilterChip(
                            selected = onlyEarlyWarning,
                            onClick = { onlyEarlyWarning = true },
                            label = { Text("Perlu Perhatian (${allMentees.count { it.needsAttention }})") },
                        )
                    }
                }
            }

            if (state.isLoading && allMentees.isEmpty()) {
                item { SmanLoadingState("Memuat siswa dampingan...") }
            } else if (filteredMentees.isEmpty()) {
                item {
                    SmanEmptyState(
                        icon = Icons.Rounded.Groups,
                        title = "Tidak Ada Siswa Ditemukan",
                        subtitle = "Ubah kata kunci pencarian atau filter perhatian dini.",
                    )
                }
            } else {
                items(filteredMentees, key = { it.id }) { student ->
                    SmanCard(
                        modifier = Modifier.fillMaxWidth(),
                        borderColor = if (student.needsAttention) SmanBenColors.Warning.copy(alpha = 0.45f) else MaterialTheme.colorScheme.outline,
                        onClick = { onOpenStudentDetail(student.id, student.nama) },
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(SmanSpacing.md),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            UserAvatar(name = student.nama, avatarUrl = null, size = 42.dp)
                            Spacer(Modifier.width(SmanSpacing.sm))
                            Column(
                                modifier = Modifier.weight(1f),
                                verticalArrangement = Arrangement.spacedBy(4.dp),
                            ) {
                                Text(
                                    text = student.nama,
                                    style = MaterialTheme.typography.titleMedium,
                                    fontWeight = FontWeight.SemiBold,
                                )
                                Text(
                                    text = "${student.kelas} • NISN ${student.nisn ?: "-"} • ${student.catatanCount} catatan",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                                if (student.earlyWarningFlags.isNotEmpty()) {
                                    StatusPill(
                                        text = student.earlyWarningFlags.joinToString(" • "),
                                        containerColor = SmanBenColors.WarningSoft,
                                        contentColor = SmanBenColors.Warning,
                                    )
                                }
                            }
                            Icon(
                                Icons.AutoMirrored.Rounded.KeyboardArrowRight,
                                contentDescription = "Buka detail",
                                tint = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    }
                }
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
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
            SmanTopBar(
                title = siswaNama,
                subtitle = "Riwayat Pendampingan Berkelanjutan",
                onBack = onBack,
            )
        },
        floatingActionButton = {
            if (state.canWriteSelected) {
                ExtendedFloatingActionButton(
                    onClick = { showAddDialog = true },
                    containerColor = SmanBenColors.AccentBlue,
                    contentColor = Color.White,
                    icon = { Icon(Icons.Rounded.Add, contentDescription = null) },
                    text = { Text("Catat Bimbingan") },
                )
            }
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        LazyColumn(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding),
            contentPadding = PaddingValues(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            state.feedbackMessage?.let { msg ->
                item {
                    Surface(
                        color = if (state.isErrorFeedback) SmanBenColors.ErrorSoft else SmanBenColors.SuccessSoft,
                        shape = RoundedCornerShape(SmanRadius.md),
                        border = BorderStroke(
                            1.dp,
                            (if (state.isErrorFeedback) SmanBenColors.Error else SmanBenColors.Success).copy(alpha = 0.25f),
                        ),
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Text(
                            text = msg,
                            color = if (state.isErrorFeedback) SmanBenColors.Error else SmanBenColors.Success,
                            style = MaterialTheme.typography.bodySmall,
                            fontWeight = FontWeight.Medium,
                            modifier = Modifier.padding(SmanSpacing.sm),
                        )
                    }
                }
            }

            if (state.isLoading && state.selectedNotes.isEmpty()) {
                item { SmanLoadingState("Memuat riwayat pendampingan...") }
            } else if (state.selectedNotes.isEmpty()) {
                item {
                    SmanEmptyState(
                        icon = Icons.Rounded.EditNote,
                        title = "Belum Ada Catatan Pendampingan",
                        subtitle = if (state.canWriteSelected) {
                            "Ketuk tombol Catat Bimbingan untuk menambahkan catatan pertama."
                        } else {
                            "Riwayat catatan pendampingan siswa akan tampil di sini."
                        },
                        actionLabel = if (state.canWriteSelected) "Tambah Catatan" else null,
                        onAction = if (state.canWriteSelected) ({ showAddDialog = true }) else null,
                    )
                }
            } else {
                items(state.selectedNotes, key = { "${it.id}_${it.tanggal}" }) { note ->
                    SmanCard(modifier = Modifier.fillMaxWidth()) {
                        Column(
                            modifier = Modifier.padding(SmanSpacing.md),
                            verticalArrangement = Arrangement.spacedBy(6.dp),
                        ) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                StatusPill(
                                    text = "Tugas #${note.tugasKe}",
                                    containerColor = SmanBenColors.AccentBlueSoft,
                                    contentColor = SmanBenColors.AccentBlue,
                                )
                                Text(
                                    text = note.tanggal,
                                    style = MaterialTheme.typography.labelSmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                            Text(
                                text = note.topik,
                                style = MaterialTheme.typography.titleMedium,
                                fontWeight = FontWeight.SemiBold,
                            )
                            if (!note.permasalahan.isNullOrBlank()) {
                                Text(
                                    text = "Kondisi: ${note.permasalahan}",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                            if (!note.solusiTindakan.isNullOrBlank()) {
                                Surface(
                                    color = SmanBenColors.SuccessSoft,
                                    shape = RoundedCornerShape(SmanRadius.sm),
                                    modifier = Modifier.fillMaxWidth(),
                                ) {
                                    Text(
                                        text = "Tindak Lanjut: ${note.solusiTindakan}",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = SmanBenColors.Success,
                                        fontWeight = FontWeight.Medium,
                                        modifier = Modifier.padding(SmanSpacing.xs),
                                    )
                                }
                            }
                        }
                    }
                }
            }
            item { Spacer(Modifier.height(72.dp)) }
        }
    }

    if (showAddDialog) {
        val tugasLabels = remember {
            listOf(
                1 to "1. Akademik",
                2 to "2. Karakter",
                3 to "3. Minat & Bakat",
                4 to "4. Sosial Emosional",
                5 to "5. Kehadiran",
                6 to "6. Disiplin",
                7 to "7. Kolaborasi",
                8 to "8. Orang Tua",
            )
        }
        val metodeOptions = remember {
            listOf(
                "tatap_muka" to "Tatap Muka",
                "whatsapp" to "WhatsApp",
                "telepon" to "Telepon",
                "home_visit" to "Home Visit",
            )
        }
        val statusOptions = remember {
            listOf(
                "selesai" to "Selesai",
                "dipantau" to "Dipantau",
                "terbuka" to "Terbuka",
            )
        }

        var topik by remember { mutableStateOf("") }
        var tugasKe by remember { mutableIntStateOf(1) }
        var metode by remember { mutableStateOf("tatap_muka") }
        var statusTl by remember { mutableStateOf("selesai") }
        var visibleToSiswa by remember { mutableStateOf(true) }
        var masalah by remember { mutableStateOf("") }
        var solusi by remember { mutableStateOf("") }
        var topikError by remember { mutableStateOf(false) }

        val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
        ModalBottomSheet(
            onDismissRequest = { showAddDialog = false },
            sheetState = sheetState,
            containerColor = MaterialTheme.colorScheme.surface,
        ) {
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .navigationBarsPadding()
                    .imePadding()
                    .verticalScroll(rememberScrollState())
                    .padding(horizontal = SmanSpacing.lg)
                    .padding(bottom = SmanSpacing.xl),
                verticalArrangement = Arrangement.spacedBy(SmanSpacing.md),
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text(
                            text = "Catat Pendampingan Siswa",
                            style = MaterialTheme.typography.titleLarge,
                            fontWeight = FontWeight.Bold,
                        )
                        Text(
                            text = siswaNama,
                            style = MaterialTheme.typography.bodySmall,
                            color = SmanBenColors.AccentBlue,
                            fontWeight = FontWeight.SemiBold,
                        )
                    }
                    IconButton(onClick = { showAddDialog = false }) {
                        Icon(Icons.Rounded.Close, contentDescription = "Tutup")
                    }
                }

                HorizontalDivider()

                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text(
                        text = "Bidang Tugas Utama Guru Wali",
                        style = MaterialTheme.typography.labelLarge,
                        fontWeight = FontWeight.SemiBold,
                    )
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        items(tugasLabels, key = { it.first }) { (num, label) ->
                            FilterChip(
                                selected = tugasKe == num,
                                onClick = { tugasKe = num },
                                label = { Text(label) },
                                colors = FilterChipDefaults.filterChipColors(
                                    selectedContainerColor = SmanBenColors.Navy900,
                                    selectedLabelColor = Color.White,
                                ),
                            )
                        }
                    }
                }

                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text(
                        text = "Metode Pendampingan",
                        style = MaterialTheme.typography.labelLarge,
                        fontWeight = FontWeight.SemiBold,
                    )
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        items(metodeOptions, key = { it.first }) { (key, label) ->
                            FilterChip(
                                selected = metode == key,
                                onClick = { metode = key },
                                label = { Text(label) },
                            )
                        }
                    }
                }

                SmanTextField(
                    value = topik,
                    onValueChange = { topik = it; topikError = false },
                    label = "Topik Pembahasan *",
                    placeholder = "Contoh: Evaluasi kehadiran & kesiapan ujian",
                    isError = topikError,
                    supportingText = if (topikError) "Topik pembahasan wajib diisi" else null,
                )

                SmanTextField(
                    value = masalah,
                    onValueChange = { masalah = it },
                    label = "Identifikasi Kondisi / Permasalahan",
                    placeholder = "Ringkas kendala atau perkembangan siswa...",
                    singleLine = false,
                    minLines = 3,
                )

                SmanTextField(
                    value = solusi,
                    onValueChange = { solusi = it },
                    label = "Arahan, Solusi & Tindak Lanjut",
                    placeholder = "Tuliskan langkah pendampingan atau kesepakatan...",
                    singleLine = false,
                    minLines = 3,
                )

                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text(
                        text = "Status Tindak Lanjut",
                        style = MaterialTheme.typography.labelLarge,
                        fontWeight = FontWeight.SemiBold,
                    )
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        statusOptions.forEach { (key, label) ->
                            FilterChip(
                                selected = statusTl == key,
                                onClick = { statusTl = key },
                                modifier = Modifier.weight(1f),
                                label = { Text(label) },
                            )
                        }
                    }
                }

                SmanCard(modifier = Modifier.fillMaxWidth(), cornerRadius = SmanRadius.md) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = SmanSpacing.md, vertical = SmanSpacing.xs),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text("Tampilkan ke Portal Siswa", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
                            Text(
                                "Siswa & orang tua dapat membaca arahan ini di menu Bimbingan.",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                        Switch(checked = visibleToSiswa, onCheckedChange = { visibleToSiswa = it })
                    }
                }

                SmanPrimaryButton(
                    text = if (state.isSubmitting) "Menyimpan..." else "Simpan Catatan Pendampingan",
                    icon = Icons.Rounded.CheckCircle,
                    isLoading = state.isSubmitting,
                    onClick = {
                        if (topik.isBlank()) {
                            topikError = true
                            return@SmanPrimaryButton
                        }
                        viewModel.submitCatatan(
                            siswaId = siswaId,
                            tanggal = java.time.LocalDate.now().toString(),
                            topik = topik,
                            tugasKe = tugasKe,
                            metode = metode,
                            permasalahan = masalah,
                            solusi = solusi,
                            statusTindakLanjut = statusTl,
                            visibilitasSiswa = visibleToSiswa,
                        )
                        showAddDialog = false
                    },
                    modifier = Modifier.fillMaxWidth(),
                )
            }
        }
    }
}
