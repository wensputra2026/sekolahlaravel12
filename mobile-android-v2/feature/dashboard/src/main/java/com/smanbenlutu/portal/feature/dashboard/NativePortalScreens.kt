package com.smanbenlutu.portal.feature.dashboard

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.OpenInNew
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.ViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewModelScope
import coil.compose.AsyncImage
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.designsystem.components.*
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing
import com.smanbenlutu.portal.domain.model.*
import com.smanbenlutu.portal.domain.repository.PortalModulesRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class NativeModulesUiState(
    val isLoading: Boolean = false,
    val isSubmitting: Boolean = false,
    val error: String? = null,
    val feedback: String? = null,
    val activityFeed: ActivityLogFeed? = null,
    val article: ArticleDetail? = null,
    val jurnalFeed: JurnalFeed? = null,
    val materiList: List<MateriItem> = emptyList(),
    val nilaiFeed: NilaiFeed? = null,
    val bimbinganFeed: SiswaBimbinganFeed? = null,
    val monitoringFeed: MonitoringAbsensiFeed? = null,
    val directoryFeed: DirectoryFeed? = null,
)

@HiltViewModel
class NativeModulesViewModel @Inject constructor(
    private val repo: PortalModulesRepository,
) : ViewModel() {

    private val _uiState = MutableStateFlow(NativeModulesUiState())
    val uiState: StateFlow<NativeModulesUiState> = _uiState.asStateFlow()

    fun loadActivity(category: String = "", query: String = "") {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchActivityLogs(category, query)) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, activityFeed = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadArticle(id: Long) {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchArticleDetail(id)) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, article = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadJurnal() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchJurnal()) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, jurnalFeed = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun submitJurnal(
        guruMapelId: Long?,
        tanggal: String,
        jamMulai: String?,
        jamSelesai: String?,
        tempat: String,
        materi: String,
        metode: String?,
        catatan: String?,
    ) {
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, error = null, feedback = null) }
            when (val res = repo.createJurnal(guruMapelId, tanggal, jamMulai, jamSelesai, tempat, materi, metode, catatan)) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isSubmitting = false, feedback = res.data) }
                    loadJurnal()
                }
                is AppResult.Error -> _uiState.update { it.copy(isSubmitting = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadMateri(query: String = "") {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchMateri(query)) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, materiList = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadNilai() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchNilai()) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, nilaiFeed = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadSiswaBimbingan() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchSiswaBimbingan()) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, bimbinganFeed = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun changePassword(current: String, next: String, confirm: String) {
        if (current.isBlank() || next.length < 6 || next != confirm) {
            _uiState.update {
                it.copy(
                    error = when {
                        current.isBlank() -> "Masukkan kata sandi saat ini."
                        next.length < 6 -> "Kata sandi baru minimal 6 karakter."
                        else -> "Konfirmasi kata sandi baru tidak cocok."
                    },
                    feedback = null,
                )
            }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, error = null, feedback = null) }
            when (val res = repo.changePassword(current, next, confirm)) {
                is AppResult.Success -> _uiState.update { it.copy(isSubmitting = false, feedback = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isSubmitting = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadMonitoringAbsensi(tanggal: String = "", target: String = "all") {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchMonitoringAbsensi(tanggal, target)) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, monitoringFeed = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadDirectory(type: String, query: String = "") {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchDirectory(type, query)) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, directoryFeed = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }
}

// 1. NATIVE ACTIVITY LOG SCREEN
@Composable
fun ActivityLogScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var category by remember { mutableStateOf("") }
    var search by remember { mutableStateOf("") }

    LaunchedEffect(category) { viewModel.loadActivity(category, search) }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Riwayat Aktivitas",
                subtitle = "Log Aktivitas Akun Anda (Terfilter Khusus Akun Ini)",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.loadActivity(category, search) }) {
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
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            state.activityFeed?.let { feed ->
                item {
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                        StatMetricTile("${feed.total}", "Total Aktivitas", Icons.Rounded.History, SmanBenColors.Navy800, modifier = Modifier.weight(1f))
                        StatMetricTile("${feed.today}", "Aktivitas Hari Ini", Icons.Rounded.Today, SmanBenColors.AccentBlue, modifier = Modifier.weight(1f))
                    }
                }
            }

            item {
                LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                    listOf("" to "Semua", "absensi" to "Absensi", "pembelajaran" to "Pembelajaran", "auth" to "Login").forEach { (key, label) ->
                        item {
                            FilterChip(
                                selected = category == key,
                                onClick = { category = key },
                                label = { Text(label) },
                            )
                        }
                    }
                }
            }

            item {
                SmanTextField(
                    value = search,
                    onValueChange = { search = it; viewModel.loadActivity(category, it) },
                    label = "Cari aktivitas...",
                    leadingIcon = Icons.Rounded.Search,
                )
            }

            if (state.isLoading && state.activityFeed == null) {
                item { SmanLoadingState("Memuat riwayat aktivitas...") }
            } else if (state.error != null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadActivity(category, search) }) }
            } else {
                val items = state.activityFeed?.items.orEmpty()
                if (items.isEmpty()) {
                    item {
                        SmanEmptyState(
                            icon = Icons.Rounded.History,
                            title = "Belum Ada Aktivitas",
                            subtitle = "Aktivitas akun Anda di aplikasi mobile maupun web akan tampil di sini.",
                        )
                    }
                } else {
                    items(items, key = { it.id }) { log ->
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Column(modifier = Modifier.padding(SmanSpacing.md), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                    StatusPill(
                                        text = log.action.replace('_', ' ').uppercase(),
                                        containerColor = SmanBenColors.AccentBlueSoft,
                                        contentColor = SmanBenColors.AccentBlue,
                                    )
                                    Text(log.createdAt.take(16), style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                Text(log.description.ifBlank { log.action }, style = MaterialTheme.typography.bodyMedium)
                            }
                        }
                    }
                }
            }
        }
    }
}

// 2. NATIVE ARTICLE / ANNOUNCEMENT READER
@Composable
fun ArticleReaderScreen(
    postId: Long,
    fallbackTitle: String,
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()

    LaunchedEffect(postId) { viewModel.loadArticle(postId) }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = state.article?.type?.replaceFirstChar { it.uppercase() } ?: "Informasi Sekolah",
                subtitle = state.article?.dateLabel ?: "SMA Negeri Benlutu",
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
            when {
                state.isLoading -> SmanLoadingState("Memuat artikel...")
                state.error != null -> SmanErrorState(state.error!!, onRetry = { viewModel.loadArticle(postId) })
                state.article != null -> {
                    val art = state.article!!
                    if (!art.imageUrl.isNullOrBlank()) {
                        AsyncImage(
                            model = art.imageUrl,
                            contentDescription = art.title,
                            contentScale = ContentScale.Crop,
                            modifier = Modifier
                                .fillMaxWidth()
                                .height(210.dp)
                                .clip(RoundedCornerShape(SmanRadius.lg)),
                        )
                    }
                    StatusPill(
                        text = "${art.type.uppercase()} • ${art.dateLabel}",
                        containerColor = SmanBenColors.AccentBlueSoft,
                        contentColor = SmanBenColors.AccentBlue,
                    )
                    Text(art.title.ifBlank { fallbackTitle }, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
                    SmanCard(modifier = Modifier.fillMaxWidth()) {
                        Text(
                            text = art.contentText.ifBlank { "Tidak ada konten teks." },
                            style = MaterialTheme.typography.bodyLarge,
                            modifier = Modifier.padding(SmanSpacing.md),
                        )
                    }
                    if (art.url.isNotBlank()) {
                        SmanSecondaryButton(
                            text = "Buka di Browser Web Sekolah",
                            icon = Icons.AutoMirrored.Rounded.OpenInNew,
                            onClick = { runCatching { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(art.url))) } },
                            modifier = Modifier.fillMaxWidth(),
                        )
                    }
                }
            }
        }
    }
}

// 3. NATIVE JURNAL MENGAJAR SCREEN (GTK)
@Composable
fun JurnalScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var showCreateDialog by remember { mutableStateOf(false) }

    LaunchedEffect(Unit) { viewModel.loadJurnal() }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Jurnal Mengajar",
                subtitle = "Catatan KBM & Kegiatan Harian GTK",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.loadJurnal() }) {
                        Icon(Icons.Rounded.Refresh, contentDescription = "Segarkan", tint = Color.White)
                    }
                },
            )
        },
        floatingActionButton = {
            ExtendedFloatingActionButton(
                onClick = { showCreateDialog = true },
                containerColor = SmanBenColors.AccentBlue,
                contentColor = Color.White,
                icon = { Icon(Icons.Rounded.Add, contentDescription = null) },
                text = { Text("Isi Jurnal") },
            )
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        LazyColumn(
            modifier = Modifier.fillMaxSize().padding(padding),
            contentPadding = PaddingValues(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            state.feedback?.let { msg ->
                item {
                    Surface(color = SmanBenColors.SuccessSoft, shape = RoundedCornerShape(SmanRadius.md), modifier = Modifier.fillMaxWidth()) {
                        Text(msg, color = SmanBenColors.Success, style = MaterialTheme.typography.bodySmall, modifier = Modifier.padding(SmanSpacing.sm))
                    }
                }
            }
            if (state.isLoading && state.jurnalFeed == null) {
                item { SmanLoadingState("Memuat jurnal mengajar...") }
            } else if (state.error != null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadJurnal() }) }
            } else {
                val list = state.jurnalFeed?.items.orEmpty()
                if (list.isEmpty()) {
                    item {
                        SmanEmptyState(
                            icon = Icons.Rounded.EditNote,
                            title = "Belum Ada Jurnal Mengajar",
                            subtitle = "Ketuk tombol Isi Jurnal untuk mencatat kegiatan mengajar hari ini.",
                            actionLabel = "Isi Jurnal Sekarang",
                            onAction = { showCreateDialog = true },
                        )
                    }
                } else {
                    items(list, key = { it.id }) { j ->
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Column(modifier = Modifier.padding(SmanSpacing.md), verticalArrangement = Arrangement.spacedBy(5.dp)) {
                                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                    StatusPill(
                                        text = "${j.kelas} • ${j.mapel}",
                                        containerColor = SmanBenColors.AccentBlueSoft,
                                        contentColor = SmanBenColors.AccentBlue,
                                    )
                                    Text(j.tanggal, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                Text(j.materi, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
                                Text(
                                    text = listOfNotNull(
                                        j.jamMulai.takeIf { it.isNotBlank() }?.let { "$it–${j.jamSelesai}" },
                                        j.tempatKegiatan.takeIf { it.isNotBlank() },
                                        j.metode.takeIf { it.isNotBlank() },
                                    ).joinToString(" • "),
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                                if (j.catatan.isNotBlank()) {
                                    Text("Catatan: ${j.catatan}", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                            }
                        }
                    }
                }
            }
            item { Spacer(Modifier.height(72.dp)) }
        }
    }

    if (showCreateDialog) {
        val options = state.jurnalFeed?.guruMapelOptions.orEmpty()
        var selectedGmId by remember { mutableStateOf<Long?>(options.firstOrNull()?.id) }
        var tempat by remember { mutableStateOf("Di Dalam Kelas") }
        var jamMulai by remember { mutableStateOf("07:15") }
        var jamSelesai by remember { mutableStateOf("08:45") }
        var materi by remember { mutableStateOf("") }
        var metode by remember { mutableStateOf("Diskusi & Penugasan") }
        var catatan by remember { mutableStateOf("") }
        var materiErr by remember { mutableStateOf(false) }

        AlertDialog(
            onDismissRequest = { showCreateDialog = false },
            shape = RoundedCornerShape(SmanRadius.lg),
            title = { Text("Isi Jurnal Mengajar", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold) },
            text = {
                Column(
                    modifier = Modifier.verticalScroll(rememberScrollState()),
                    verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                ) {
                    if (options.isNotEmpty()) {
                        Text("Kelas & Mapel", style = MaterialTheme.typography.labelMedium)
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                            items(options, key = { it.id }) { opt ->
                                FilterChip(
                                    selected = selectedGmId == opt.id,
                                    onClick = { selectedGmId = opt.id },
                                    label = { Text(opt.label, maxLines = 1) },
                                )
                            }
                        }
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        SmanTextField(value = jamMulai, onValueChange = { jamMulai = it }, label = "Mulai", modifier = Modifier.weight(1f))
                        SmanTextField(value = jamSelesai, onValueChange = { jamSelesai = it }, label = "Selesai", modifier = Modifier.weight(1f))
                    }
                    SmanTextField(value = tempat, onValueChange = { tempat = it }, label = "Tempat Kegiatan")
                    SmanTextField(
                        value = materi,
                        onValueChange = { materi = it; materiErr = false },
                        label = "Materi / Pokok Bahasan *",
                        singleLine = false,
                        minLines = 2,
                        isError = materiErr,
                        supportingText = if (materiErr) "Materi wajib diisi" else null,
                    )
                    SmanTextField(value = metode, onValueChange = { metode = it }, label = "Metode Pembelajaran")
                    SmanTextField(value = catatan, onValueChange = { catatan = it }, label = "Catatan (Opsional)", singleLine = false, minLines = 2)
                }
            },
            confirmButton = {
                SmanPrimaryButton(
                    text = "Simpan",
                    isLoading = state.isSubmitting,
                    onClick = {
                        if (materi.isBlank()) {
                            materiErr = true
                            return@SmanPrimaryButton
                        }
                        viewModel.submitJurnal(
                            guruMapelId = selectedGmId,
                            tanggal = java.time.LocalDate.now().toString(),
                            jamMulai = jamMulai,
                            jamSelesai = jamSelesai,
                            tempat = tempat.ifBlank { "Di Dalam Kelas" },
                            materi = materi,
                            metode = metode,
                            catatan = catatan,
                        )
                        showCreateDialog = false
                    },
                )
            },
            dismissButton = { TextButton(onClick = { showCreateDialog = false }) { Text("Batal") } },
        )
    }
}

// 4. NATIVE MATERI BELAJAR (LMS) SCREEN
@Composable
fun MateriScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var search by remember { mutableStateOf("") }

    LaunchedEffect(Unit) { viewModel.loadMateri() }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Materi Belajar (LMS)",
                subtitle = "Bahan Ajar & Modul Pembelajaran",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.loadMateri(search) }) {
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
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            item {
                SmanTextField(
                    value = search,
                    onValueChange = { search = it; viewModel.loadMateri(it) },
                    label = "Cari judul materi, mapel, atau guru...",
                    leadingIcon = Icons.Rounded.Search,
                )
            }
            if (state.isLoading && state.materiList.isEmpty()) {
                item { SmanLoadingState("Memuat materi belajar...") }
            } else if (state.error != null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadMateri(search) }) }
            } else if (state.materiList.isEmpty()) {
                item {
                    SmanEmptyState(
                        icon = Icons.Rounded.AutoStories,
                        title = "Belum Ada Materi",
                        subtitle = "Materi belajar dari guru mata pelajaran akan tampil di sini.",
                    )
                }
            } else {
                items(state.materiList, key = { it.id }) { m ->
                    var expanded by remember { mutableStateOf(false) }
                    SmanCard(modifier = Modifier.fillMaxWidth(), onClick = { expanded = !expanded }) {
                        Column(modifier = Modifier.padding(SmanSpacing.md), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                StatusPill(m.mapel, SmanBenColors.AccentBlueSoft, SmanBenColors.AccentBlue)
                                Text(m.dateLabel, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            }
                            Text(m.judul, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                            Text("${m.guru.ifBlank { "Guru Mapel" }} • ${m.kelas}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            if (m.deskripsiText.isNotBlank()) {
                                Text(
                                    text = m.deskripsiText,
                                    style = MaterialTheme.typography.bodySmall,
                                    maxLines = if (expanded) 50 else 3,
                                    overflow = TextOverflow.Ellipsis,
                                )
                            }
                            val targetUrl = m.fileUrl ?: m.linkUrl
                            if (!targetUrl.isNullOrBlank()) {
                                SmanSecondaryButton(
                                    text = if (!m.fileUrl.isNullOrBlank()) "Buka / Unduh Dokumen" else "Buka Tautan Materi",
                                    icon = Icons.AutoMirrored.Rounded.OpenInNew,
                                    onClick = { runCatching { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(targetUrl))) } },
                                    modifier = Modifier.fillMaxWidth(),
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}

// 5. NATIVE NILAI & ASESMEN SCREEN (SISWA)
@Composable
fun NilaiScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    LaunchedEffect(Unit) { viewModel.loadNilai() }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Nilai & Asesmen",
                subtitle = "Rekap Nilai Tahun Ajaran Aktif",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.loadNilai() }) {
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
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            state.nilaiFeed?.let { feed ->
                item {
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        StatMetricTile("${feed.totalAsesmen}", "Asesmen", Icons.Rounded.Grade, SmanBenColors.Navy800, modifier = Modifier.weight(1f))
                        StatMetricTile("${feed.rataRata}", "Rata-Rata", Icons.Rounded.TrendingUp, SmanBenColors.Success, modifier = Modifier.weight(1f))
                        StatMetricTile("${feed.remedialCount}", "Remedial", Icons.Rounded.Warning, SmanBenColors.Warning, modifier = Modifier.weight(1f))
                    }
                }
            }
            if (state.isLoading && state.nilaiFeed == null) {
                item { SmanLoadingState("Memuat nilai asesmen...") }
            } else if (state.error != null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadNilai() }) }
            } else {
                val items = state.nilaiFeed?.items.orEmpty()
                if (items.isEmpty()) {
                    item {
                        SmanEmptyState(
                            icon = Icons.Rounded.Grade,
                            title = "Belum Ada Nilai Tercatat",
                            subtitle = "Nilai asesmen harian, sumatif, dan tugas dari guru akan tampil otomatis di sini.",
                        )
                    }
                } else {
                    items(items, key = { it.id }) { n ->
                        val scoreVal = n.nilai
                        val isLow = scoreVal != null && scoreVal < 70.0
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Row(modifier = Modifier.fillMaxWidth().padding(SmanSpacing.md), verticalAlignment = Alignment.CenterVertically) {
                                Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                                    Text(n.mapel, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                                    Text("${n.judul} (${n.jenis})", style = MaterialTheme.typography.bodySmall)
                                    Text(
                                        text = listOfNotNull(n.tanggal.takeIf { it.isNotBlank() }, n.kodeTp.takeIf { it.isNotBlank() }, n.guru.takeIf { it.isNotBlank() }).joinToString(" • "),
                                        style = MaterialTheme.typography.labelSmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                }
                                Spacer(Modifier.width(SmanSpacing.sm))
                                StatusPill(
                                    text = scoreVal?.let { String.format("%.0f", it) } ?: n.status,
                                    containerColor = if (isLow) SmanBenColors.WarningSoft else SmanBenColors.SuccessSoft,
                                    contentColor = if (isLow) SmanBenColors.Warning else SmanBenColors.Success,
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}

// 6. NATIVE BIMBINGAN & BK SCREEN (SISWA)
@Composable
fun SiswaBimbinganScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    LaunchedEffect(Unit) { viewModel.loadSiswaBimbingan() }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Bimbingan & BK",
                subtitle = "Guru Wali & Catatan Pendampingan",
                onBack = onBack,
            )
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        LazyColumn(
            modifier = Modifier.fillMaxSize().padding(padding),
            contentPadding = PaddingValues(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            if (state.isLoading && state.bimbinganFeed == null) {
                item { SmanLoadingState("Memuat data bimbingan...") }
            } else if (state.error != null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadSiswaBimbingan() }) }
            } else {
                val feed = state.bimbinganFeed
                if (feed != null) {
                    item {
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Row(modifier = Modifier.fillMaxWidth().padding(SmanSpacing.md), verticalAlignment = Alignment.CenterVertically) {
                                UserAvatar(name = feed.guruWaliNama ?: "Guru Wali", avatarUrl = null, size = 48.dp)
                                Spacer(Modifier.width(SmanSpacing.sm))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text("Guru Wali Anda", style = MaterialTheme.typography.labelSmall, color = SmanBenColors.AccentBlue, fontWeight = FontWeight.SemiBold)
                                    Text(feed.guruWaliNama ?: "Belum ditetapkan", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                                    if (!feed.guruWaliNip.isNullOrBlank()) {
                                        Text("NIP/NUPTK: ${feed.guruWaliNip}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                }
                                StatusPill(
                                    text = "${feed.totalPoinTataTertib} Poin BK",
                                    containerColor = if (feed.totalPoinTataTertib > 0) SmanBenColors.WarningSoft else SmanBenColors.SuccessSoft,
                                    contentColor = if (feed.totalPoinTataTertib > 0) SmanBenColors.Warning else SmanBenColors.Success,
                                )
                            }
                        }
                    }
                    item { SmanSectionHeader("Riwayat Arahan & Pendampingan (${feed.notes.size})") }
                    if (feed.notes.isEmpty()) {
                        item {
                            SmanEmptyState(
                                icon = Icons.Rounded.Shield,
                                title = "Belum Ada Catatan Pendampingan",
                                subtitle = "Arahan bimbingan dari Guru Wali akan tampil di sini.",
                            )
                        }
                    } else {
                        items(feed.notes, key = { it.id }) { note ->
                            SmanCard(modifier = Modifier.fillMaxWidth()) {
                                Column(modifier = Modifier.padding(SmanSpacing.md), verticalArrangement = Arrangement.spacedBy(5.dp)) {
                                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                        StatusPill("Tugas #${note.tugasKe}", SmanBenColors.AccentBlueSoft, SmanBenColors.AccentBlue)
                                        Text(note.tanggal, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                    Text(note.topik, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                                    if (!note.solusiTindakan.isNullOrBlank()) {
                                        Text("Arahan: ${note.solusiTindakan}", style = MaterialTheme.typography.bodySmall, color = SmanBenColors.Success)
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

// 7. NATIVE CHANGE PASSWORD SCREEN
@Composable
fun ChangePasswordScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var currentPw by remember { mutableStateOf("") }
    var newPw by remember { mutableStateOf("") }
    var confirmPw by remember { mutableStateOf("") }
    var showPw by remember { mutableStateOf(false) }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Keamanan & Kata Sandi",
                subtitle = "Perbarui kata sandi akun secara langsung",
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
            state.feedback?.let { msg ->
                Surface(color = SmanBenColors.SuccessSoft, shape = RoundedCornerShape(SmanRadius.md), modifier = Modifier.fillMaxWidth()) {
                    Text(msg, color = SmanBenColors.Success, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, modifier = Modifier.padding(SmanSpacing.sm))
                }
            }
            state.error?.let { err ->
                Surface(color = SmanBenColors.ErrorSoft, shape = RoundedCornerShape(SmanRadius.md), border = BorderStroke(1.dp, SmanBenColors.Error.copy(alpha = 0.25f)), modifier = Modifier.fillMaxWidth()) {
                    Text(err, color = SmanBenColors.Error, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, modifier = Modifier.padding(SmanSpacing.sm))
                }
            }
            SmanCard(modifier = Modifier.fillMaxWidth()) {
                Column(modifier = Modifier.padding(SmanSpacing.lg), verticalArrangement = Arrangement.spacedBy(SmanSpacing.md)) {
                    val vis = if (showPw) VisualTransformation.None else PasswordVisualTransformation()
                    SmanTextField(
                        value = currentPw,
                        onValueChange = { currentPw = it },
                        label = "Kata Sandi Saat Ini",
                        leadingIcon = Icons.Rounded.Lock,
                        visualTransformation = vis,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                    )
                    SmanTextField(
                        value = newPw,
                        onValueChange = { newPw = it },
                        label = "Kata Sandi Baru (min. 6 karakter)",
                        leadingIcon = Icons.Rounded.VpnKey,
                        visualTransformation = vis,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                    )
                    SmanTextField(
                        value = confirmPw,
                        onValueChange = { confirmPw = it },
                        label = "Ulangi Kata Sandi Baru",
                        leadingIcon = Icons.Rounded.VpnKey,
                        visualTransformation = vis,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                    )
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Checkbox(checked = showPw, onCheckedChange = { showPw = it })
                        Text("Tampilkan kata sandi", style = MaterialTheme.typography.bodySmall)
                    }
                    SmanPrimaryButton(
                        text = if (state.isSubmitting) "Menyimpan..." else "Simpan Kata Sandi Baru",
                        icon = Icons.Rounded.VerifiedUser,
                        isLoading = state.isSubmitting,
                        onClick = { viewModel.changePassword(currentPw, newPw, confirmPw) },
                        modifier = Modifier.fillMaxWidth(),
                    )
                }
            }
        }
    }
}

// 8. NATIVE MONITORING ABSENSI SCREEN (Admin / Kepsek / TU / Wali Kelas)
@Composable
fun MonitoringAbsensiScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var target by remember { mutableStateOf("all") }

    LaunchedEffect(target) { viewModel.loadMonitoringAbsensi(target = target) }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Log Absensi Harian",
                subtitle = state.monitoringFeed?.tanggal ?: "Monitoring Kehadiran Live",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.loadMonitoringAbsensi(target = target) }) {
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
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            state.monitoringFeed?.let { feed ->
                item {
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                        StatMetricTile("${feed.gtkCount}", "GTK Hadir", Icons.Rounded.Groups, SmanBenColors.Success, modifier = Modifier.weight(1f))
                        StatMetricTile("${feed.siswaCount}", "Siswa Hadir", Icons.Rounded.School, SmanBenColors.AccentBlue, modifier = Modifier.weight(1f))
                    }
                }
            }
            item {
                SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
                    listOf("all" to "Semua", "gtk" to "GTK", "siswa" to "Siswa").forEachIndexed { idx, (key, label) ->
                        SegmentedButton(
                            selected = target == key,
                            onClick = { target = key },
                            shape = SegmentedButtonDefaults.itemShape(index = idx, count = 3),
                            label = { Text(label) },
                        )
                    }
                }
            }
            if (state.isLoading && state.monitoringFeed == null) {
                item { SmanLoadingState("Memuat log kehadiran...") }
            } else if (state.error != null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadMonitoringAbsensi(target = target) }) }
            } else {
                val list = state.monitoringFeed?.items.orEmpty()
                if (list.isEmpty()) {
                    item {
                        SmanEmptyState(
                            icon = Icons.Rounded.EventNote,
                            title = "Belum Ada Presensi Hari Ini",
                            subtitle = "Data presensi masuk dan pulang akan tampil secara langsung di sini.",
                        )
                    }
                } else {
                    items(list, key = { it.id }) { row ->
                        val warn = row.status.contains("Terlambat", true) || row.statusKonfirmasi.equals("Pending", true)
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Row(modifier = Modifier.fillMaxWidth().padding(SmanSpacing.md), verticalAlignment = Alignment.CenterVertically) {
                                Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                                    Text(row.nama, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                                    Text("${row.tipe} • ${row.jenis} pukul ${row.jam}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                StatusPill(
                                    text = row.status,
                                    containerColor = if (warn) SmanBenColors.WarningSoft else SmanBenColors.SuccessSoft,
                                    contentColor = if (warn) SmanBenColors.Warning else SmanBenColors.Success,
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}

// 9. NATIVE DIRECTORY SCREEN (Data GTK / Data Siswa)
@Composable
fun DirectoryScreen(
    type: String,
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var query by remember { mutableStateOf("") }
    val isGtk = type.equals("gtk", ignoreCase = true)

    LaunchedEffect(type) { viewModel.loadDirectory(type) }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = if (isGtk) "Data GTK" else "Data Siswa Aktif",
                subtitle = state.directoryFeed?.let { "Total ${it.total} data terdaftar" } ?: "Direktori Master Sekolah",
                onBack = onBack,
            )
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        LazyColumn(
            modifier = Modifier.fillMaxSize().padding(padding),
            contentPadding = PaddingValues(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            item {
                SmanTextField(
                    value = query,
                    onValueChange = { query = it; viewModel.loadDirectory(type, it) },
                    label = if (isGtk) "Cari nama atau NIP/NUPTK..." else "Cari nama, NISN, atau kelas...",
                    leadingIcon = Icons.Rounded.Search,
                )
            }
            if (state.isLoading && state.directoryFeed == null) {
                item { SmanLoadingState("Memuat direktori...") }
            } else if (state.error != null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadDirectory(type, query) }) }
            } else {
                val list = state.directoryFeed?.items.orEmpty()
                if (list.isEmpty()) {
                    item {
                        SmanEmptyState(
                            icon = Icons.Rounded.Groups,
                            title = "Data Tidak Ditemukan",
                            subtitle = "Ubah kata kunci pencarian Anda.",
                        )
                    }
                } else {
                    items(list, key = { it.id }) { item ->
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Row(modifier = Modifier.fillMaxWidth().padding(SmanSpacing.md), verticalAlignment = Alignment.CenterVertically) {
                                UserAvatar(name = item.nama, avatarUrl = null, size = 42.dp)
                                Spacer(Modifier.width(SmanSpacing.sm))
                                Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                                    Text(item.nama, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                                    Text(item.sub, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    Text(
                                        text = "${if (isGtk) "NIP/NUPTK" else "NISN"}: ${item.kode}",
                                        style = MaterialTheme.typography.labelSmall,
                                        color = SmanBenColors.AccentBlue,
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
