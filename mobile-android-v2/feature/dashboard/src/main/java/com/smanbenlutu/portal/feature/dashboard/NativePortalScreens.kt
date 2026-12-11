package com.smanbenlutu.portal.feature.dashboard

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.ArrowForward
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
import com.smanbenlutu.portal.core.common.PortalMemoryCache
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
import java.util.Locale
import javax.inject.Inject

data class NativeModulesUiState(
    val isLoading: Boolean = false,
    val isSubmitting: Boolean = false,
    val error: String? = null,
    val feedback: String? = null,
    val activityFeed: ActivityLogFeed? = null,
    val article: ArticleDetail? = null,
    val jurnalFeed: JurnalFeed? = null,
    val materiFeed: MateriFeed? = null,
    val remedialFeed: RemedialFeed? = null,
    val perangkatFeed: PerangkatFeed? = null,
    val asesmenFeed: AsesmenFeed? = null,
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

    fun loadActivity(category: String = "", scope: String = "", query: String = "") {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchActivityLogs(category, scope, query)) {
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
        mode: String,
        guruMapelId: Long?,
        tujuanPembelajaranId: Long?,
        tanggal: String,
        jamMulai: String?,
        jamSelesai: String?,
        tempat: String,
        materi: String,
        metode: String?,
        catatan: String?,
        kehadiran: Map<String, String>,
    ) {
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, error = null, feedback = null) }
            when (
                val res = repo.createJurnal(
                    mode = mode,
                    guruMapelId = guruMapelId,
                    tujuanPembelajaranId = tujuanPembelajaranId,
                    tanggal = tanggal,
                    jamMulai = jamMulai,
                    jamSelesai = jamSelesai,
                    tempatKegiatan = tempat,
                    materi = materi,
                    metode = metode,
                    catatan = catatan,
                    kehadiran = kehadiran,
                )
            ) {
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
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, materiFeed = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun createMateri(
        judul: String,
        mataPelajaranId: Long,
        kelasTarget: String,
        semester: String,
        linkUrl: String?,
        deskripsi: String,
    ) {
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, error = null, feedback = null) }
            when (
                val res = repo.createMateri(
                    judul = judul,
                    mataPelajaranId = mataPelajaranId,
                    kelasTarget = kelasTarget,
                    semester = semester,
                    linkUrl = linkUrl,
                    deskripsi = deskripsi,
                )
            ) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isSubmitting = false, feedback = res.data) }
                    loadMateri()
                }
                is AppResult.Error -> _uiState.update { it.copy(isSubmitting = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadRemedial() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchRemedial()) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, remedialFeed = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun submitRemedial(
        penilaianSiswaId: Long,
        jenis: String,
        bentukKegiatan: String,
        nilaiHasil: Double,
        tanggalPelaksanaan: String?,
    ) {
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, error = null, feedback = null) }
            when (
                val res = repo.createRemedial(
                    penilaianSiswaId = penilaianSiswaId,
                    jenis = jenis,
                    bentukKegiatan = bentukKegiatan,
                    nilaiHasil = nilaiHasil,
                    tanggalPelaksanaan = tanggalPelaksanaan,
                )
            ) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isSubmitting = false, feedback = res.data) }
                    loadRemedial()
                }
                is AppResult.Error -> _uiState.update { it.copy(isSubmitting = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadPerangkat() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchPerangkat()) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, perangkatFeed = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun submitPerangkat(jenisPerangkat: String, linkDrive: String) {
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, error = null, feedback = null) }
            when (val res = repo.createPerangkat(jenisPerangkat, linkDrive)) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isSubmitting = false, feedback = res.data) }
                    loadPerangkat()
                }
                is AppResult.Error -> _uiState.update { it.copy(isSubmitting = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadAsesmen(guruMapelId: Long? = null, force: Boolean = false) {
        if (force) PortalMemoryCache.invalidate("asesmen_feed")
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, error = null) }
            when (val res = repo.fetchAsesmen(guruMapelId)) {
                is AppResult.Success -> _uiState.update { it.copy(isLoading = false, asesmenFeed = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false, error = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun submitAsesmen(
        guruMapelId: Long,
        tujuanPembelajaranId: Long?,
        judulAsesmen: String,
        jenisNilai: String,
        tanggalAsesmen: String?,
        scores: Map<Long, Double>,
        activeFilterGmId: Long?,
    ) {
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, error = null, feedback = null) }
            when (
                val res = repo.storeAsesmen(
                    guruMapelId = guruMapelId,
                    tujuanPembelajaranId = tujuanPembelajaranId,
                    judulAsesmen = judulAsesmen,
                    jenisNilai = jenisNilai,
                    tanggalAsesmen = tanggalAsesmen,
                    scores = scores,
                )
            ) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isSubmitting = false, feedback = res.data) }
                    loadAsesmen(activeFilterGmId, force = true)
                }
                is AppResult.Error -> _uiState.update { it.copy(isSubmitting = false, error = res.message) }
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

// ============================================================================
// 1. NATIVE ACTIVITY LOG SCREEN (GTK / Siswa strictly self-scoped, Admin toggle)
// ============================================================================
@Composable
fun ActivityLogScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var category by remember { mutableStateOf("") }
    var scope by remember { mutableStateOf("") } // "" lets backend default (admin -> all, non-admin -> self)
    var search by remember { mutableStateOf("") }

    LaunchedEffect(category, scope) { viewModel.loadActivity(category, scope, search) }

    val feed = state.activityFeed
    val isAdmin = feed?.isAdminScope == true
    val activeScope = if (scope.isBlank()) (if (isAdmin) "all" else "self") else scope

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Riwayat Aktivitas",
                subtitle = if (isAdmin && activeScope == "all") {
                    "Audit Log Seluruh Pengguna Aplikasi"
                } else {
                    "Aktivitas Akun Anda (Terfilter Khusus Akun Ini)"
                },
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.loadActivity(category, scope, search) }) {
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
            if (feed != null) {
                item {
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                        StatMetricTile("${feed.total}", "Total Aktivitas", Icons.Rounded.History, SmanBenColors.Navy800, modifier = Modifier.weight(1f))
                        StatMetricTile("${feed.today}", "Aktivitas Hari Ini", Icons.Rounded.Today, SmanBenColors.AccentBlue, modifier = Modifier.weight(1f))
                    }
                }
            }

            if (isAdmin) {
                item {
                    SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
                        listOf("all" to "Semua Pengguna", "self" to "Akun Saya").forEachIndexed { idx, (key, label) ->
                            SegmentedButton(
                                selected = activeScope == key,
                                onClick = { scope = key },
                                shape = SegmentedButtonDefaults.itemShape(index = idx, count = 2),
                                label = { Text(label) },
                            )
                        }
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
                    onValueChange = { search = it; viewModel.loadActivity(category, scope, it) },
                    label = if (isAdmin && activeScope == "all") "Cari nama pengguna atau aktivitas..." else "Cari aktivitas...",
                    leadingIcon = Icons.Rounded.Search,
                )
            }

            if (state.isLoading && feed == null) {
                item { SmanLoadingState("Memuat riwayat aktivitas...") }
            } else if (state.error != null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadActivity(category, scope, search) }) }
            } else {
                val items = feed?.items.orEmpty()
                if (items.isEmpty()) {
                    item {
                        SmanEmptyState(
                            icon = Icons.Rounded.History,
                            title = "Belum Ada Aktivitas",
                            subtitle = "Aktivitas akun di aplikasi mobile maupun portal web akan tercatat di sini.",
                        )
                    }
                } else {
                    items(items, key = { it.id }) { log ->
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Column(modifier = Modifier.padding(SmanSpacing.md), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    StatusPill(
                                        text = log.action.replace('_', ' ').uppercase(Locale.ROOT),
                                        containerColor = SmanBenColors.AccentBlueSoft,
                                        contentColor = SmanBenColors.AccentBlue,
                                    )
                                    Text(log.createdAt.take(16), style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                if (log.actorName.isNotBlank()) {
                                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                                        Icon(
                                            Icons.Rounded.Person,
                                            contentDescription = null,
                                            tint = SmanBenColors.Navy700,
                                            modifier = Modifier.size(14.dp),
                                        )
                                        Text(
                                            text = log.actorName,
                                            style = MaterialTheme.typography.labelMedium,
                                            fontWeight = FontWeight.SemiBold,
                                            color = MaterialTheme.colorScheme.onSurface,
                                        )
                                    }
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

// ============================================================================
// 2. NATIVE ARTICLE / ANNOUNCEMENT READER
// ============================================================================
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
                    StatusPill(
                        text = "${art.type.uppercase(Locale.ROOT)} • ${art.dateLabel}",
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
                }
            }
        }
    }
}

// ============================================================================
// 3. NATIVE JURNAL MENGAJAR SCREEN (KBM + TP + Presensi Siswa H/S/I/A + Harian)
// ============================================================================
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun JurnalScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var showCreateSheet by remember { mutableStateOf(false) }

    LaunchedEffect(Unit) { viewModel.loadJurnal() }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Jurnal Mengajar",
                subtitle = "Catatan KBM, TP, Presensi Kelas & Kegiatan Harian",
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
                onClick = { showCreateSheet = true },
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
                        Text(msg, color = SmanBenColors.Success, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, modifier = Modifier.padding(SmanSpacing.sm))
                    }
                }
            }
            state.error?.let { err ->
                if (state.jurnalFeed != null) {
                    item {
                        Surface(color = SmanBenColors.ErrorSoft, shape = RoundedCornerShape(SmanRadius.md), modifier = Modifier.fillMaxWidth()) {
                            Text(err, color = SmanBenColors.Error, style = MaterialTheme.typography.bodySmall, modifier = Modifier.padding(SmanSpacing.sm))
                        }
                    }
                }
            }
            if (state.isLoading && state.jurnalFeed == null) {
                item { SmanLoadingState("Memuat jurnal mengajar...") }
            } else if (state.error != null && state.jurnalFeed == null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadJurnal() }) }
            } else {
                val list = state.jurnalFeed?.items.orEmpty()
                if (list.isEmpty()) {
                    item {
                        SmanEmptyState(
                            icon = Icons.Rounded.EditNote,
                            title = "Belum Ada Jurnal Mengajar",
                            subtitle = "Ketuk tombol Isi Jurnal untuk mencatat kegiatan mengajar atau tugas harian.",
                            actionLabel = "Isi Jurnal Sekarang",
                            onAction = { showCreateSheet = true },
                        )
                    }
                } else {
                    items(list, key = { it.id }) { j ->
                        val isUmum = j.kelas == "-" || j.mapel.equals("Kegiatan Harian", ignoreCase = true)
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Column(modifier = Modifier.padding(SmanSpacing.md), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    StatusPill(
                                        text = if (isUmum) "Kegiatan Harian" else "${j.kelas} • ${j.mapel}",
                                        containerColor = if (isUmum) SmanBenColors.InfoSoft else SmanBenColors.AccentBlueSoft,
                                        contentColor = if (isUmum) SmanBenColors.Info else SmanBenColors.AccentBlue,
                                    )
                                    Text(j.tanggal, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                Text(j.materi, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                                if (j.tpKode.isNotBlank() || j.kehadiranSummary.isNotBlank()) {
                                    Row(horizontalArrangement = Arrangement.spacedBy(6.dp), verticalAlignment = Alignment.CenterVertically) {
                                        if (j.tpKode.isNotBlank()) {
                                            StatusPill(
                                                text = j.tpKode,
                                                containerColor = SmanBenColors.Navy900.copy(alpha = 0.08f),
                                                contentColor = SmanBenColors.Navy800,
                                            )
                                        }
                                        if (j.kehadiranSummary.isNotBlank()) {
                                            StatusPill(
                                                text = j.kehadiranSummary,
                                                containerColor = SmanBenColors.SuccessSoft,
                                                contentColor = SmanBenColors.Success,
                                            )
                                        }
                                    }
                                }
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
            item { Spacer(Modifier.height(76.dp)) }
        }
    }

    if (showCreateSheet) {
        val options = state.jurnalFeed?.guruMapelOptions.orEmpty()
        var mode by remember { mutableStateOf(if (options.isNotEmpty()) "kbm" else "umum") }
        var selectedGmId by remember { mutableStateOf<Long?>(options.firstOrNull()?.id) }
        var selectedTpId by remember { mutableStateOf<Long?>(null) }
        var showRoster by remember { mutableStateOf(false) }
        val attendanceMap = remember { mutableStateMapOf<String, String>() }

        val selectedGm = remember(options, selectedGmId) { options.firstOrNull { it.id == selectedGmId } }
        LaunchedEffect(selectedGm?.id) {
            selectedTpId = null
            attendanceMap.clear()
            selectedGm?.students?.forEach { st -> attendanceMap[st.id.toString()] = "H" }
        }

        var tempat by remember { mutableStateOf(if (mode == "kbm") "Di Dalam Kelas" else "Ruang Guru") }
        var jamMulai by remember { mutableStateOf("07:15") }
        var jamSelesai by remember { mutableStateOf("08:45") }
        var materi by remember { mutableStateOf("") }
        var metode by remember { mutableStateOf("Diskusi & Penugasan") }
        var catatan by remember { mutableStateOf("") }
        var materiErr by remember { mutableStateOf(false) }
        var gmErr by remember { mutableStateOf(false) }

        val kbmPlaces = remember { listOf("Di Dalam Kelas", "Lab Komputer", "Lab IPA", "Perpustakaan") }
        val umumPlaces = remember { listOf("Ruang Guru", "Ruang Tata Usaha", "Perpustakaan", "Lingkungan Sekolah") }
        val metodePresets = remember { listOf("Diskusi & Penugasan", "Ceramah Interaktif", "Praktikum", "Project Based Learning", "Asesmen / Ulangan") }

        val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
        ModalBottomSheet(
            onDismissRequest = { showCreateSheet = false },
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
                        Text("Isi Jurnal Mengajar / Harian", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                        Text(
                            text = "Tanggal ${java.time.LocalDate.now()}",
                            style = MaterialTheme.typography.bodySmall,
                            color = SmanBenColors.AccentBlue,
                            fontWeight = FontWeight.SemiBold,
                        )
                    }
                    IconButton(onClick = { showCreateSheet = false }) {
                        Icon(Icons.Rounded.Close, contentDescription = "Tutup")
                    }
                }

                HorizontalDivider()

                // Mode KBM vs Kegiatan Harian
                SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
                    listOf("kbm" to "Jurnal KBM (Kelas)", "umum" to "Kegiatan Harian").forEachIndexed { idx, (key, label) ->
                        SegmentedButton(
                            selected = mode == key,
                            onClick = {
                                mode = key
                                tempat = if (key == "kbm") "Di Dalam Kelas" else "Ruang Guru"
                                gmErr = false
                            },
                            shape = SegmentedButtonDefaults.itemShape(index = idx, count = 2),
                            label = { Text(label) },
                        )
                    }
                }

                if (mode == "kbm") {
                    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Text("Kelas & Mata Pelajaran Ampu *", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                        if (options.isEmpty()) {
                            Surface(color = SmanBenColors.WarningSoft, shape = RoundedCornerShape(SmanRadius.md), modifier = Modifier.fillMaxWidth()) {
                                Text(
                                    text = "Anda belum memiliki plotting kelas/mapel aktif di tahun ajaran ini. Gunakan mode Kegiatan Harian.",
                                    color = SmanBenColors.Warning,
                                    style = MaterialTheme.typography.bodySmall,
                                    modifier = Modifier.padding(SmanSpacing.sm),
                                )
                            }
                        } else {
                            LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                                items(options, key = { it.id }) { opt ->
                                    FilterChip(
                                        selected = selectedGmId == opt.id,
                                        onClick = { selectedGmId = opt.id; gmErr = false },
                                        label = { Text(opt.label, maxLines = 1) },
                                        colors = FilterChipDefaults.filterChipColors(
                                            selectedContainerColor = SmanBenColors.Navy900,
                                            selectedLabelColor = Color.White,
                                        ),
                                    )
                                }
                            }
                            if (gmErr) {
                                Text("Pilih kelas & mata pelajaran terlebih dahulu.", color = SmanBenColors.Error, style = MaterialTheme.typography.labelSmall)
                            }
                        }
                    }

                    // Tujuan Pembelajaran (TP)
                    val tpList = selectedGm?.tps.orEmpty()
                    if (tpList.isNotEmpty()) {
                        Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                            Text("Tujuan Pembelajaran (TP)", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                            LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                                item {
                                    FilterChip(
                                        selected = selectedTpId == null,
                                        onClick = { selectedTpId = null },
                                        label = { Text("Umum / Tanpa TP") },
                                    )
                                }
                                items(tpList, key = { it.id }) { tp ->
                                    FilterChip(
                                        selected = selectedTpId == tp.id,
                                        onClick = { selectedTpId = tp.id },
                                        label = { Text(tp.label, maxLines = 1, overflow = TextOverflow.Ellipsis) },
                                    )
                                }
                            }
                        }
                    }

                    // Presensi Siswa Kelas (H/S/I/A)
                    val students = selectedGm?.students.orEmpty()
                    if (students.isNotEmpty()) {
                        val hCount = attendanceMap.values.count { it == "H" }
                        val sCount = attendanceMap.values.count { it == "S" }
                        val iCount = attendanceMap.values.count { it == "I" }
                        val aCount = attendanceMap.values.count { it == "A" }

                        SmanCard(modifier = Modifier.fillMaxWidth(), cornerRadius = SmanRadius.md) {
                            Column(modifier = Modifier.padding(SmanSpacing.md), verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                                Row(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .clickable { showRoster = !showRoster },
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                ) {
                                    Column(modifier = Modifier.weight(1f)) {
                                        Text("Presensi Siswa (${students.size} siswa)", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                                        Text(
                                            text = "H:$hCount • S:$sCount • I:$iCount • A:$aCount  (Ketuk ubah)",
                                            style = MaterialTheme.typography.bodySmall,
                                            color = SmanBenColors.AccentBlue,
                                        )
                                    }
                                    Icon(
                                        imageVector = if (showRoster) Icons.Rounded.ExpandLess else Icons.Rounded.ExpandMore,
                                        contentDescription = "Buka daftar siswa",
                                    )
                                }
                                if (showRoster) {
                                    HorizontalDivider(modifier = Modifier.padding(vertical = 4.dp))
                                    Text(
                                        text = "Ketuk status di kanan nama untuk ubah: H (Hadir) → S (Sakit) → I (Izin) → A (Alpa)",
                                        style = MaterialTheme.typography.labelSmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                                        students.forEachIndexed { index, st ->
                                            val cur = attendanceMap[st.id.toString()] ?: "H"
                                            val (bg, fg) = when (cur) {
                                                "S" -> SmanBenColors.WarningSoft to SmanBenColors.Warning
                                                "I" -> SmanBenColors.InfoSoft to SmanBenColors.Info
                                                "A" -> SmanBenColors.ErrorSoft to SmanBenColors.Error
                                                else -> SmanBenColors.SuccessSoft to SmanBenColors.Success
                                            }
                                            Row(
                                                modifier = Modifier
                                                    .fillMaxWidth()
                                                    .clip(RoundedCornerShape(SmanRadius.sm))
                                                    .clickable {
                                                        val next = when (cur) {
                                                            "H" -> "S"
                                                            "S" -> "I"
                                                            "I" -> "A"
                                                            else -> "H"
                                                        }
                                                        attendanceMap[st.id.toString()] = next
                                                    }
                                                    .padding(vertical = 6.dp, horizontal = 4.dp),
                                                verticalAlignment = Alignment.CenterVertically,
                                                horizontalArrangement = Arrangement.SpaceBetween,
                                            ) {
                                                Text(
                                                    text = "${index + 1}. ${st.nama}",
                                                    style = MaterialTheme.typography.bodySmall,
                                                    modifier = Modifier.weight(1f),
                                                    maxLines = 1,
                                                    overflow = TextOverflow.Ellipsis,
                                                )
                                                Spacer(Modifier.width(8.dp))
                                                StatusPill(
                                                    text = when (cur) {
                                                        "S" -> "Sakit"
                                                        "I" -> "Izin"
                                                        "A" -> "Alpa"
                                                        else -> "Hadir"
                                                    },
                                                    containerColor = bg,
                                                    contentColor = fg,
                                                )
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }

                // Jam Mulai & Selesai
                Row(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                    SmanTextField(value = jamMulai, onValueChange = { jamMulai = it }, label = "Jam Mulai", modifier = Modifier.weight(1f))
                    SmanTextField(value = jamSelesai, onValueChange = { jamSelesai = it }, label = "Jam Selesai", modifier = Modifier.weight(1f))
                }

                // Tempat Kegiatan
                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text("Tempat Kegiatan", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        items(if (mode == "kbm") kbmPlaces else umumPlaces) { loc ->
                            FilterChip(
                                selected = tempat.equals(loc, ignoreCase = true),
                                onClick = { tempat = loc },
                                label = { Text(loc) },
                            )
                        }
                    }
                    SmanTextField(value = tempat, onValueChange = { tempat = it }, label = "Atau ketik lokasi kegiatan")
                }

                SmanTextField(
                    value = materi,
                    onValueChange = { materi = it; materiErr = false },
                    label = if (mode == "kbm") "Materi / Pokok Bahasan *" else "Uraian Kegiatan Harian *",
                    placeholder = if (mode == "kbm") "Contoh: Bab 2 — Penerapan Hukum Newton" else "Contoh: Rapat evaluasi semester / piket gerbang",
                    singleLine = false,
                    minLines = 3,
                    isError = materiErr,
                    supportingText = if (materiErr) "Materi atau uraian kegiatan wajib diisi" else null,
                )

                if (mode == "kbm") {
                    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Text("Metode Pembelajaran", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                            items(metodePresets) { m ->
                                FilterChip(
                                    selected = metode.equals(m, ignoreCase = true),
                                    onClick = { metode = m },
                                    label = { Text(m) },
                                )
                            }
                        }
                        SmanTextField(value = metode, onValueChange = { metode = it }, label = "Metode Pembelajaran")
                    }
                }

                SmanTextField(
                    value = catatan,
                    onValueChange = { catatan = it },
                    label = "Catatan / Refleksi (Opsional)",
                    placeholder = "Kendala pembelajaran, siswa yang perlu tindak lanjut, dll.",
                    singleLine = false,
                    minLines = 2,
                )

                SmanPrimaryButton(
                    text = if (state.isSubmitting) "Menyimpan..." else "Simpan Jurnal",
                    icon = Icons.Rounded.CheckCircle,
                    isLoading = state.isSubmitting,
                    onClick = {
                        if (mode == "kbm" && selectedGmId == null) {
                            gmErr = true
                            return@SmanPrimaryButton
                        }
                        if (materi.isBlank()) {
                            materiErr = true
                            return@SmanPrimaryButton
                        }
                        viewModel.submitJurnal(
                            mode = mode,
                            guruMapelId = if (mode == "kbm") selectedGmId else null,
                            tujuanPembelajaranId = if (mode == "kbm") selectedTpId else null,
                            tanggal = java.time.LocalDate.now().toString(),
                            jamMulai = jamMulai.trim(),
                            jamSelesai = jamSelesai.trim(),
                            tempat = tempat.ifBlank { if (mode == "kbm") "Di Dalam Kelas" else "Ruang Guru" },
                            materi = materi.trim(),
                            metode = if (mode == "kbm") metode.ifBlank { "Diskusi & Penugasan" } else "Pelaksanaan Tugas",
                            catatan = catatan.trim().ifBlank { null },
                            kehadiran = if (mode == "kbm") attendanceMap.toMap() else emptyMap(),
                        )
                        showCreateSheet = false
                    },
                    modifier = Modifier.fillMaxWidth(),
                )
            }
        }
    }
}

// ============================================================================
// 4. NATIVE MATERI BELAJAR (LMS) SCREEN + TAMBAH MATERI (GTK / Admin)
// ============================================================================
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MateriScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var search by remember { mutableStateOf("") }
    var showCreateSheet by remember { mutableStateOf(false) }

    LaunchedEffect(Unit) { viewModel.loadMateri() }

    val feed = state.materiFeed
    val items = feed?.items.orEmpty()
    val canCreate = feed?.canCreate == true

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
        floatingActionButton = {
            if (canCreate) {
                ExtendedFloatingActionButton(
                    onClick = { showCreateSheet = true },
                    containerColor = SmanBenColors.AccentBlue,
                    contentColor = Color.White,
                    icon = { Icon(Icons.Rounded.Add, contentDescription = null) },
                    text = { Text("Tambah Materi") },
                )
            }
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
                        Text(msg, color = SmanBenColors.Success, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, modifier = Modifier.padding(SmanSpacing.sm))
                    }
                }
            }
            item {
                SmanTextField(
                    value = search,
                    onValueChange = { search = it; viewModel.loadMateri(it) },
                    label = "Cari judul materi, mapel, atau guru...",
                    leadingIcon = Icons.Rounded.Search,
                )
            }
            if (state.isLoading && feed == null) {
                item { SmanLoadingState("Memuat materi belajar...") }
            } else if (state.error != null && feed == null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadMateri(search) }) }
            } else if (items.isEmpty()) {
                item {
                    SmanEmptyState(
                        icon = Icons.Rounded.AutoStories,
                        title = "Belum Ada Materi",
                        subtitle = if (canCreate) {
                            "Ketuk tombol Tambah Materi untuk membagikan bahan ajar ke siswa."
                        } else {
                            "Materi belajar dari guru mata pelajaran akan tampil di sini."
                        },
                        actionLabel = if (canCreate) "Tambah Materi Sekarang" else null,
                        onAction = if (canCreate) ({ showCreateSheet = true }) else null,
                    )
                }
            } else {
                items(items, key = { it.id }) { m ->
                    var expanded by remember { mutableStateOf(false) }
                    val fileUrl = m.fileUrl
                    val linkUrl = m.linkUrl
                    val targetUrl = fileUrl ?: linkUrl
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
                            if (!targetUrl.isNullOrBlank()) {
                                SmanSecondaryButton(
                                    text = if (!fileUrl.isNullOrBlank()) "Buka / Unduh Dokumen" else "Buka Tautan Materi",
                                    icon = Icons.AutoMirrored.Rounded.OpenInNew,
                                    onClick = { runCatching { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(targetUrl))) } },
                                    modifier = Modifier.fillMaxWidth(),
                                )
                            }
                        }
                    }
                }
            }
            item { Spacer(Modifier.height(76.dp)) }
        }
    }

    if (showCreateSheet && feed != null) {
        val mapelOpts = feed.mapelOptions
        val kelasOpts = feed.kelasOptions
        var selectedMapelId by remember { mutableStateOf<Long?>(mapelOpts.firstOrNull()?.id) }
        var selectedKelasTarget by remember { mutableStateOf(kelasOpts.firstOrNull()?.value ?: "") }
        var semester by remember { mutableStateOf(feed.defaultSemester.ifBlank { "Ganjil" }) }
        var judul by remember { mutableStateOf("") }
        var linkUrl by remember { mutableStateOf("") }
        var deskripsi by remember { mutableStateOf("") }
        var judulErr by remember { mutableStateOf(false) }
        var descErr by remember { mutableStateOf(false) }
        var mapelErr by remember { mutableStateOf(false) }

        val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
        ModalBottomSheet(
            onDismissRequest = { showCreateSheet = false },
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
                        Text("Tambah Materi Belajar", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                        Text("Publikasikan modul atau tautan belajar ke kelas target", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                    IconButton(onClick = { showCreateSheet = false }) {
                        Icon(Icons.Rounded.Close, contentDescription = "Tutup")
                    }
                }

                HorizontalDivider()

                // Mata Pelajaran
                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text("Mata Pelajaran *", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                    if (mapelOpts.isEmpty()) {
                        Surface(color = SmanBenColors.WarningSoft, shape = RoundedCornerShape(SmanRadius.md), modifier = Modifier.fillMaxWidth()) {
                            Text("Belum ada mata pelajaran ampu pada tahun ajaran aktif.", color = SmanBenColors.Warning, style = MaterialTheme.typography.bodySmall, modifier = Modifier.padding(SmanSpacing.sm))
                        }
                    } else {
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                            items(mapelOpts, key = { it.id }) { opt ->
                                FilterChip(
                                    selected = selectedMapelId == opt.id,
                                    onClick = { selectedMapelId = opt.id; mapelErr = false },
                                    label = { Text(opt.label) },
                                    colors = FilterChipDefaults.filterChipColors(
                                        selectedContainerColor = SmanBenColors.Navy900,
                                        selectedLabelColor = Color.White,
                                    ),
                                )
                            }
                        }
                        if (mapelErr) {
                            Text("Pilih mata pelajaran terlebih dahulu.", color = SmanBenColors.Error, style = MaterialTheme.typography.labelSmall)
                        }
                    }
                }

                // Kelas Target (supports tingkat:X/XI/XII + individual classes)
                if (kelasOpts.isNotEmpty()) {
                    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Text("Kelas Target (Per Tingkat / Per Kelas)", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                            items(kelasOpts, key = { "${it.value}_${it.label}" }) { opt ->
                                FilterChip(
                                    selected = selectedKelasTarget == opt.value,
                                    onClick = { selectedKelasTarget = opt.value },
                                    label = { Text(opt.label) },
                                )
                            }
                        }
                    }
                }

                // Semester
                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text("Semester", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                    SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
                        listOf("Ganjil", "Genap").forEachIndexed { idx, sem ->
                            SegmentedButton(
                                selected = semester == sem,
                                onClick = { semester = sem },
                                shape = SegmentedButtonDefaults.itemShape(index = idx, count = 2),
                                label = { Text("Semester $sem") },
                            )
                        }
                    }
                }

                SmanTextField(
                    value = judul,
                    onValueChange = { judul = it; judulErr = false },
                    label = "Judul Materi *",
                    placeholder = "Contoh: Bab 1 — Memahami Makna Teks Deskripsi",
                    isError = judulErr,
                    supportingText = if (judulErr) "Judul materi wajib diisi" else null,
                )

                SmanTextField(
                    value = linkUrl,
                    onValueChange = { linkUrl = it },
                    label = "Tautan Video / Google Drive / Modul (Opsional)",
                    placeholder = "https://...",
                    leadingIcon = Icons.Rounded.Link,
                )

                SmanTextField(
                    value = deskripsi,
                    onValueChange = { deskripsi = it; descErr = false },
                    label = "Isi / Deskripsi Materi *",
                    placeholder = "Tuliskan ringkasan materi, langkah belajar, atau panduan tugas...",
                    singleLine = false,
                    minLines = 4,
                    isError = descErr,
                    supportingText = if (descErr) "Deskripsi materi wajib diisi" else null,
                )

                SmanPrimaryButton(
                    text = if (state.isSubmitting) "Memublikasikan..." else "Simpan & Publikasikan Materi",
                    icon = Icons.Rounded.Publish,
                    isLoading = state.isSubmitting,
                    onClick = {
                        val mpId = selectedMapelId
                        if (mpId == null) {
                            mapelErr = true
                            return@SmanPrimaryButton
                        }
                        if (judul.isBlank()) {
                            judulErr = true
                            return@SmanPrimaryButton
                        }
                        if (deskripsi.isBlank()) {
                            descErr = true
                            return@SmanPrimaryButton
                        }
                        viewModel.createMateri(
                            judul = judul.trim(),
                            mataPelajaranId = mpId,
                            kelasTarget = selectedKelasTarget,
                            semester = semester,
                            linkUrl = linkUrl.trim().ifBlank { null },
                            deskripsi = deskripsi.trim(),
                        )
                        showCreateSheet = false
                    },
                    modifier = Modifier.fillMaxWidth(),
                )
            }
        }
    }
}

// ============================================================================
// 5. NATIVE REMEDIAL & PENGAYAAN SCREEN (GTK / Admin)
// ============================================================================
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun RemedialScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var showCreateSheet by remember { mutableStateOf(false) }

    LaunchedEffect(Unit) { viewModel.loadRemedial() }

    val feed = state.remedialFeed
    val items = feed?.items.orEmpty()
    val remedialCount = items.count { it.jenis.equals("Remedial", ignoreCase = true) }
    val pengayaanCount = items.count { it.jenis.equals("Pengayaan", ignoreCase = true) }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Remedial & Pengayaan",
                subtitle = "Perbaikan Nilai & Pengayaan Kurikulum Merdeka",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.loadRemedial() }) {
                        Icon(Icons.Rounded.Refresh, contentDescription = "Segarkan", tint = Color.White)
                    }
                },
            )
        },
        floatingActionButton = {
            ExtendedFloatingActionButton(
                onClick = { showCreateSheet = true },
                containerColor = SmanBenColors.AccentBlue,
                contentColor = Color.White,
                icon = { Icon(Icons.Rounded.Add, contentDescription = null) },
                text = { Text("Catat Remedial") },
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
                        Text(msg, color = SmanBenColors.Success, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, modifier = Modifier.padding(SmanSpacing.sm))
                    }
                }
            }
            if (feed != null) {
                item {
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                        StatMetricTile("$remedialCount", "Remedial", Icons.Rounded.Replay, SmanBenColors.Warning, modifier = Modifier.weight(1f))
                        StatMetricTile("$pengayaanCount", "Pengayaan", Icons.Rounded.AutoAwesome, SmanBenColors.AccentBlue, modifier = Modifier.weight(1f))
                    }
                }
            }
            if (state.isLoading && feed == null) {
                item { SmanLoadingState("Memuat data remedial & pengayaan...") }
            } else if (state.error != null && feed == null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadRemedial() }) }
            } else if (items.isEmpty()) {
                item {
                    SmanEmptyState(
                        icon = Icons.Rounded.FactCheck,
                        title = "Belum Ada Data Remedial",
                        subtitle = "Catat hasil remedial atau pengayaan siswa dan nilai e-Rapor akan otomatis disinkronkan.",
                        actionLabel = "Catat Sekarang",
                        onAction = { showCreateSheet = true },
                    )
                }
            } else {
                items(items, key = { it.id }) { item ->
                    val isRemedial = item.jenis.equals("Remedial", ignoreCase = true)
                    val awal = item.nilaiAwal
                    val hasil = item.nilaiHasil
                    SmanCard(modifier = Modifier.fillMaxWidth()) {
                        Column(modifier = Modifier.padding(SmanSpacing.md), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                StatusPill(
                                    text = item.jenis,
                                    containerColor = if (isRemedial) SmanBenColors.WarningSoft else SmanBenColors.AccentBlueSoft,
                                    contentColor = if (isRemedial) SmanBenColors.Warning else SmanBenColors.AccentBlue,
                                )
                                Text(item.tanggal, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            }
                            Text(item.siswa, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                            Text("${item.kelas} • ${item.mapel}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            if (item.bentukKegiatan.isNotBlank()) {
                                Text("Kegiatan: ${item.bentukKegiatan}", style = MaterialTheme.typography.bodySmall)
                            }
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                StatusPill(
                                    text = "Awal: ${awal?.let { String.format(Locale.US, "%.0f", it) } ?: "-"}",
                                    containerColor = MaterialTheme.colorScheme.surfaceVariant,
                                    contentColor = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                                Icon(Icons.AutoMirrored.Rounded.ArrowForward, contentDescription = null, modifier = Modifier.size(16.dp), tint = MaterialTheme.colorScheme.onSurfaceVariant)
                                StatusPill(
                                    text = "Hasil: ${hasil?.let { String.format(Locale.US, "%.0f", it) } ?: "-"}",
                                    containerColor = SmanBenColors.SuccessSoft,
                                    contentColor = SmanBenColors.Success,
                                )
                            }
                        }
                    }
                }
            }
            item { Spacer(Modifier.height(76.dp)) }
        }
    }

    if (showCreateSheet) {
        val options = feed?.penilaianOptions.orEmpty()
        var filterQuery by remember { mutableStateOf("") }
        val filteredOptions = remember(options, filterQuery) {
            val q = filterQuery.trim()
            if (q.isEmpty()) options.take(25)
            else options.filter { it.label.contains(q, ignoreCase = true) }.take(25)
        }
        var selectedPenilaianId by remember { mutableStateOf<Long?>(options.firstOrNull()?.id) }
        var jenis by remember { mutableStateOf("Remedial") }
        var bentuk by remember { mutableStateOf("Tes Tulis Ulang") }
        var nilaiText by remember { mutableStateOf("") }
        var penilaianErr by remember { mutableStateOf(false) }
        var bentukErr by remember { mutableStateOf(false) }
        var nilaiErr by remember { mutableStateOf(false) }

        val bentukPresets = remember { listOf("Tes Tulis Ulang", "Penugasan Terstruktur", "Bimbingan Khusus", "Proyek Pengayaan") }

        val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
        ModalBottomSheet(
            onDismissRequest = { showCreateSheet = false },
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
                        Text("Catat Remedial / Pengayaan", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                        Text("Otomatis memperbarui nilai akhir e-Rapor siswa", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                    IconButton(onClick = { showCreateSheet = false }) {
                        Icon(Icons.Rounded.Close, contentDescription = "Tutup")
                    }
                }

                HorizontalDivider()

                SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
                    listOf("Remedial", "Pengayaan").forEachIndexed { idx, opt ->
                        SegmentedButton(
                            selected = jenis == opt,
                            onClick = { jenis = opt },
                            shape = SegmentedButtonDefaults.itemShape(index = idx, count = 2),
                            label = { Text(opt) },
                        )
                    }
                }

                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text("Pilih Siswa & Nilai Asesmen *", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                    if (options.isEmpty()) {
                        Surface(color = SmanBenColors.WarningSoft, shape = RoundedCornerShape(SmanRadius.md), modifier = Modifier.fillMaxWidth()) {
                            Text("Belum ada nilai asesmen siswa yang tercatat untuk ditindaklanjuti.", color = SmanBenColors.Warning, style = MaterialTheme.typography.bodySmall, modifier = Modifier.padding(SmanSpacing.sm))
                        }
                    } else {
                        SmanTextField(
                            value = filterQuery,
                            onValueChange = { filterQuery = it },
                            label = "Filter nama siswa / kelas / mapel...",
                            leadingIcon = Icons.Rounded.Search,
                        )
                        Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                            filteredOptions.take(8).forEach { opt ->
                                val selected = selectedPenilaianId == opt.id
                                Surface(
                                    shape = RoundedCornerShape(SmanRadius.md),
                                    color = if (selected) SmanBenColors.Navy900 else MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.55f),
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .clickable { selectedPenilaianId = opt.id; penilaianErr = false },
                                ) {
                                    Row(
                                        modifier = Modifier.padding(horizontal = SmanSpacing.sm, vertical = 10.dp),
                                        verticalAlignment = Alignment.CenterVertically,
                                    ) {
                                        Text(
                                            text = opt.label,
                                            style = MaterialTheme.typography.bodySmall,
                                            color = if (selected) Color.White else MaterialTheme.colorScheme.onSurface,
                                            fontWeight = if (selected) FontWeight.SemiBold else FontWeight.Normal,
                                            modifier = Modifier.weight(1f),
                                        )
                                        if (selected) {
                                            Icon(Icons.Rounded.CheckCircle, contentDescription = null, tint = Color.White, modifier = Modifier.size(18.dp))
                                        }
                                    }
                                }
                            }
                        }
                        if (penilaianErr) {
                            Text("Pilih data asesmen siswa terlebih dahulu.", color = SmanBenColors.Error, style = MaterialTheme.typography.labelSmall)
                        }
                    }
                }

                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text("Bentuk Kegiatan *", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        items(bentukPresets) { preset ->
                            FilterChip(
                                selected = bentuk.equals(preset, ignoreCase = true),
                                onClick = { bentuk = preset; bentukErr = false },
                                label = { Text(preset) },
                            )
                        }
                    }
                    SmanTextField(
                        value = bentuk,
                        onValueChange = { bentuk = it; bentukErr = false },
                        label = "Uraian Bentuk Kegiatan *",
                        isError = bentukErr,
                        supportingText = if (bentukErr) "Bentuk kegiatan wajib diisi" else null,
                    )
                }

                SmanTextField(
                    value = nilaiText,
                    onValueChange = { nilaiText = it.filter { ch -> ch.isDigit() || ch == '.' }; nilaiErr = false },
                    label = "Nilai Hasil (0 – 100) *",
                    placeholder = "Contoh: 82",
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
                    isError = nilaiErr,
                    supportingText = if (nilaiErr) "Masukkan angka nilai valid antara 0 hingga 100" else null,
                )

                SmanPrimaryButton(
                    text = if (state.isSubmitting) "Menyimpan..." else "Simpan & Sinkronkan Nilai",
                    icon = Icons.Rounded.CheckCircle,
                    isLoading = state.isSubmitting,
                    onClick = {
                        val pid = selectedPenilaianId
                        val parsedNilai = nilaiText.toDoubleOrNull()
                        if (pid == null) {
                            penilaianErr = true
                            return@SmanPrimaryButton
                        }
                        if (bentuk.isBlank()) {
                            bentukErr = true
                            return@SmanPrimaryButton
                        }
                        if (parsedNilai == null || parsedNilai < 0.0 || parsedNilai > 100.0) {
                            nilaiErr = true
                            return@SmanPrimaryButton
                        }
                        viewModel.submitRemedial(
                            penilaianSiswaId = pid,
                            jenis = jenis,
                            bentukKegiatan = bentuk.trim(),
                            nilaiHasil = parsedNilai,
                            tanggalPelaksanaan = java.time.LocalDate.now().toString(),
                        )
                        showCreateSheet = false
                    },
                    modifier = Modifier.fillMaxWidth(),
                )
            }
        }
    }
}

// ============================================================================
// 6. NATIVE PERANGKAT PEMBELAJARAN & DOKUMEN PENDUKUNG SCREEN (GTK / Admin)
// ============================================================================
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PerangkatScreen(
    onBack: () -> Unit,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var tabIndex by remember { mutableIntStateOf(0) }
    var showCreateSheet by remember { mutableStateOf(false) }

    LaunchedEffect(Unit) { viewModel.loadPerangkat() }

    val feed = state.perangkatFeed
    val perangkatList = feed?.perangkat.orEmpty()
    val pendukungList = feed?.pendukung.orEmpty()

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Perangkat Pembelajaran",
                subtitle = "ATP, Modul Ajar, Prota, Promes & Pendukung",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.loadPerangkat() }) {
                        Icon(Icons.Rounded.Refresh, contentDescription = "Segarkan", tint = Color.White)
                    }
                },
            )
        },
        floatingActionButton = {
            ExtendedFloatingActionButton(
                onClick = { showCreateSheet = true },
                containerColor = SmanBenColors.AccentBlue,
                contentColor = Color.White,
                icon = { Icon(Icons.Rounded.Add, contentDescription = null) },
                text = { Text("Ajukan Perangkat") },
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
                        Text(msg, color = SmanBenColors.Success, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, modifier = Modifier.padding(SmanSpacing.sm))
                    }
                }
            }
            state.error?.let { err ->
                if (feed != null) {
                    item {
                        Surface(color = SmanBenColors.ErrorSoft, shape = RoundedCornerShape(SmanRadius.md), modifier = Modifier.fillMaxWidth()) {
                            Text(err, color = SmanBenColors.Error, style = MaterialTheme.typography.bodySmall, modifier = Modifier.padding(SmanSpacing.sm))
                        }
                    }
                }
            }

            item {
                SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
                    listOf("Perangkat Ajar (${perangkatList.size})", "Pendukung (${pendukungList.size})").forEachIndexed { idx, label ->
                        SegmentedButton(
                            selected = tabIndex == idx,
                            onClick = { tabIndex = idx },
                            shape = SegmentedButtonDefaults.itemShape(index = idx, count = 2),
                            label = { Text(label) },
                        )
                    }
                }
            }

            if (state.isLoading && feed == null) {
                item { SmanLoadingState("Memuat perangkat pembelajaran...") }
            } else if (state.error != null && feed == null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadPerangkat() }) }
            } else if (tabIndex == 0) {
                if (perangkatList.isEmpty()) {
                    item {
                        SmanEmptyState(
                            icon = Icons.Rounded.FolderCopy,
                            title = "Belum Ada Perangkat Ajar",
                            subtitle = "Ajukan tautan Google Drive ATP, Modul Ajar, Prota, atau Promes untuk diverifikasi Kurikulum.",
                            actionLabel = "Ajukan Perangkat",
                            onAction = { showCreateSheet = true },
                        )
                    }
                } else {
                    items(perangkatList, key = { it.id }) { p ->
                        val statusLower = p.status.lowercase(Locale.ROOT)
                        val (bg, fg) = when {
                            statusLower.contains("setuju") || statusLower.contains("approv") || statusLower.contains("valid") -> SmanBenColors.SuccessSoft to SmanBenColors.Success
                            statusLower.contains("tolak") || statusLower.contains("revisi") || statusLower.contains("reject") -> SmanBenColors.ErrorSoft to SmanBenColors.Error
                            else -> SmanBenColors.WarningSoft to SmanBenColors.Warning
                        }
                        val link = p.linkUrl
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Column(modifier = Modifier.padding(SmanSpacing.md), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    StatusPill(text = p.status, containerColor = bg, contentColor = fg)
                                    Text(p.tanggal, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                Text(p.jenisPerangkat, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                                if (p.catatanVerifikasi.isNotBlank()) {
                                    Surface(color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.6f), shape = RoundedCornerShape(SmanRadius.sm), modifier = Modifier.fillMaxWidth()) {
                                        Text(
                                            text = "Catatan Verifikasi: ${p.catatanVerifikasi}",
                                            style = MaterialTheme.typography.bodySmall,
                                            modifier = Modifier.padding(SmanSpacing.xs),
                                        )
                                    }
                                }
                                if (!link.isNullOrBlank()) {
                                    SmanSecondaryButton(
                                        text = "Buka Dokumen / Google Drive",
                                        icon = Icons.AutoMirrored.Rounded.OpenInNew,
                                        onClick = { runCatching { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(link))) } },
                                        modifier = Modifier.fillMaxWidth(),
                                    )
                                }
                            }
                        }
                    }
                }
            } else {
                if (pendukungList.isEmpty()) {
                    item {
                        SmanEmptyState(
                            icon = Icons.Rounded.Description,
                            title = "Belum Ada Dokumen Pendukung",
                            subtitle = "SK, sertifikat, atau dokumen administrasi pendukung Anda akan tampil di sini.",
                        )
                    }
                } else {
                    items(pendukungList, key = { it.id }) { d ->
                        val link = d.linkUrl
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Column(modifier = Modifier.padding(SmanSpacing.md), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    StatusPill(d.jenis, SmanBenColors.InfoSoft, SmanBenColors.Info)
                                    Text(d.tanggal, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                Text(d.nama.ifBlank { d.jenis }, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                                if (!link.isNullOrBlank()) {
                                    SmanSecondaryButton(
                                        text = "Buka Dokumen",
                                        icon = Icons.AutoMirrored.Rounded.OpenInNew,
                                        onClick = { runCatching { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(link))) } },
                                        modifier = Modifier.fillMaxWidth(),
                                    )
                                }
                            }
                        }
                    }
                }
            }
            item { Spacer(Modifier.height(76.dp)) }
        }
    }

    if (showCreateSheet) {
        val standardTypes = feed?.standardTypes.orEmpty().ifEmpty {
            listOf(
                "ATP / Alur Tujuan Pembelajaran",
                "Modul Ajar / RPP",
                "Program Tahunan (Prota)",
                "Program Semester (Promes)",
                "KKTP / Kriteria Ketercapaian",
                "Bahan Ajar",
                "Instrumen Asesmen",
            )
        }
        var jenisPerangkat by remember { mutableStateOf(standardTypes.first()) }
        var linkDrive by remember { mutableStateOf("") }
        var jenisErr by remember { mutableStateOf(false) }
        var linkErr by remember { mutableStateOf(false) }

        val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
        ModalBottomSheet(
            onDismissRequest = { showCreateSheet = false },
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
                        Text("Ajukan Perangkat Pembelajaran", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                        Text("Tautan akan masuk ke antrean verifikasi Wakil Kurikulum", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                    IconButton(onClick = { showCreateSheet = false }) {
                        Icon(Icons.Rounded.Close, contentDescription = "Tutup")
                    }
                }

                HorizontalDivider()

                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text("Pilih Jenis Perangkat *", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        items(standardTypes) { type ->
                            FilterChip(
                                selected = jenisPerangkat.equals(type, ignoreCase = true),
                                onClick = { jenisPerangkat = type; jenisErr = false },
                                label = { Text(type) },
                                colors = FilterChipDefaults.filterChipColors(
                                    selectedContainerColor = SmanBenColors.Navy900,
                                    selectedLabelColor = Color.White,
                                ),
                            )
                        }
                    }
                    SmanTextField(
                        value = jenisPerangkat,
                        onValueChange = { jenisPerangkat = it; jenisErr = false },
                        label = "Nama / Jenis Perangkat *",
                        isError = jenisErr,
                        supportingText = if (jenisErr) "Jenis perangkat wajib diisi" else null,
                    )
                }

                SmanTextField(
                    value = linkDrive,
                    onValueChange = { linkDrive = it; linkErr = false },
                    label = "Tautan Google Drive / Dokumen *",
                    placeholder = "https://drive.google.com/...",
                    leadingIcon = Icons.Rounded.Link,
                    isError = linkErr,
                    supportingText = if (linkErr) "Masukkan tautan URL valid diawali https://" else null,
                )

                SmanPrimaryButton(
                    text = if (state.isSubmitting) "Mengajukan..." else "Ajukan untuk Verifikasi",
                    icon = Icons.Rounded.UploadFile,
                    isLoading = state.isSubmitting,
                    onClick = {
                        val trimmedLink = linkDrive.trim()
                        if (jenisPerangkat.isBlank()) {
                            jenisErr = true
                            return@SmanPrimaryButton
                        }
                        if (!trimmedLink.startsWith("http://", ignoreCase = true) && !trimmedLink.startsWith("https://", ignoreCase = true)) {
                            linkErr = true
                            return@SmanPrimaryButton
                        }
                        viewModel.submitPerangkat(jenisPerangkat.trim(), trimmedLink)
                        showCreateSheet = false
                    },
                    modifier = Modifier.fillMaxWidth(),
                )
            }
        }
    }
}

// ============================================================================
// 7. NATIVE NILAI & ASESMEN SCREEN (SISWA)
// ============================================================================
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
                                    text = scoreVal?.let { String.format(Locale.US, "%.0f", it) } ?: n.status,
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

// ============================================================================
// 8. NATIVE BIMBINGAN & BK SCREEN (SISWA)
// ============================================================================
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
                    val waliNama = feed.guruWaliNama
                    val waliNip = feed.guruWaliNip
                    item {
                        SmanCard(modifier = Modifier.fillMaxWidth()) {
                            Row(modifier = Modifier.fillMaxWidth().padding(SmanSpacing.md), verticalAlignment = Alignment.CenterVertically) {
                                UserAvatar(name = waliNama ?: "Guru Wali", avatarUrl = null, size = 48.dp)
                                Spacer(Modifier.width(SmanSpacing.sm))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text("Guru Wali Anda", style = MaterialTheme.typography.labelSmall, color = SmanBenColors.AccentBlue, fontWeight = FontWeight.SemiBold)
                                    Text(waliNama ?: "Belum ditetapkan", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                                    if (!waliNip.isNullOrBlank()) {
                                        Text("NIP/NUPTK: $waliNip", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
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
                            val solusi = note.solusiTindakan
                            SmanCard(modifier = Modifier.fillMaxWidth()) {
                                Column(modifier = Modifier.padding(SmanSpacing.md), verticalArrangement = Arrangement.spacedBy(5.dp)) {
                                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                        StatusPill("Tugas #${note.tugasKe}", SmanBenColors.AccentBlueSoft, SmanBenColors.AccentBlue)
                                        Text(note.tanggal, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                    Text(note.topik, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                                    if (!solusi.isNullOrBlank()) {
                                        Text("Arahan: $solusi", style = MaterialTheme.typography.bodySmall, color = SmanBenColors.Success)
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

// ============================================================================
// 9. NATIVE CHANGE PASSWORD SCREEN
// ============================================================================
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

// ============================================================================
// 10. NATIVE MONITORING ABSENSI SCREEN (Admin / Kepsek / TU / Wali Kelas)
// ============================================================================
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

// ============================================================================
// 11. NATIVE DIRECTORY SCREEN (Data GTK / Data Siswa)
// ============================================================================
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

// ============================================================================
// 12. NATIVE GTK ASESMEN & NILAI SCREEN (Input Nilai Kurikulum Merdeka -> e-Rapor)
// ============================================================================
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun GtkAsesmenScreen(
    onBack: () -> Unit,
    onHome: (() -> Unit)? = null,
    viewModel: NativeModulesViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var filterGmId by remember { mutableStateOf<Long?>(null) }
    var showInputSheet by remember { mutableStateOf(false) }

    LaunchedEffect(filterGmId) { viewModel.loadAsesmen(filterGmId) }

    val feed = state.asesmenFeed
    val gmOptions = feed?.guruMapelOptions.orEmpty()
    val items = feed?.items.orEmpty()

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Asesmen & Nilai",
                subtitle = "Penilaian Kurikulum Merdeka & Sinkron e-Rapor",
                onBack = onBack,
                onHome = onHome,
                actions = {
                    IconButton(onClick = { viewModel.loadAsesmen(filterGmId, force = true) }) {
                        Icon(Icons.Rounded.Refresh, contentDescription = "Segarkan", tint = Color.White)
                    }
                },
            )
        },
        floatingActionButton = {
            ExtendedFloatingActionButton(
                onClick = { showInputSheet = true },
                containerColor = SmanBenColors.AccentBlue,
                contentColor = Color.White,
                icon = { Icon(Icons.Rounded.Add, contentDescription = null) },
                text = { Text("Input Nilai") },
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
                        Text(msg, color = SmanBenColors.Success, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, modifier = Modifier.padding(SmanSpacing.sm))
                    }
                }
            }
            if (feed != null) {
                item {
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        StatMetricTile("${feed.totalNilai}", "Nilai", Icons.Rounded.WorkspacePremium, SmanBenColors.Indigo, modifier = Modifier.weight(1f))
                        StatMetricTile("${feed.rataRata}", "Rata-Rata", Icons.Rounded.TrendingUp, SmanBenColors.Emerald, modifier = Modifier.weight(1f))
                        StatMetricTile("${feed.diBawahKktp}", "< KKTP", Icons.Rounded.Warning, SmanBenColors.Orange, modifier = Modifier.weight(1f))
                    }
                }
            }
            if (gmOptions.isNotEmpty()) {
                item {
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        item {
                            FilterChip(
                                selected = filterGmId == null,
                                onClick = { filterGmId = null },
                                label = { Text("Semua Kelas") },
                            )
                        }
                        items(gmOptions, key = { it.id }) { gm ->
                            FilterChip(
                                selected = filterGmId == gm.id,
                                onClick = { filterGmId = gm.id },
                                label = { Text(gm.label) },
                                colors = FilterChipDefaults.filterChipColors(
                                    selectedContainerColor = SmanBenColors.Navy900,
                                    selectedLabelColor = Color.White,
                                ),
                            )
                        }
                    }
                }
            }

            if (state.isLoading && feed == null) {
                item { SmanLoadingState("Memuat data asesmen & nilai...") }
            } else if (state.error != null && feed == null) {
                item { SmanErrorState(state.error!!, onRetry = { viewModel.loadAsesmen(filterGmId, force = true) }) }
            } else if (items.isEmpty()) {
                item {
                    SmanEmptyState(
                        icon = Icons.Rounded.WorkspacePremium,
                        title = "Belum Ada Nilai Asesmen",
                        subtitle = "Ketuk tombol Input Nilai untuk mencatat hasil formatif, sumatif, atau tugas siswa.",
                        actionLabel = "Input Nilai Sekarang",
                        onAction = { showInputSheet = true },
                    )
                }
            } else {
                items(items, key = { it.id }) { row ->
                    val scoreVal = row.nilai
                    val below = scoreVal != null && scoreVal < row.kkm
                    SmanCard(modifier = Modifier.fillMaxWidth()) {
                        Row(
                            modifier = Modifier.fillMaxWidth().padding(SmanSpacing.md),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                                Text(row.siswa, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                                Text("${row.kelas} • ${row.mapel}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                Text(
                                    text = "${row.judul} (${row.jenis}) • ${row.tanggal}",
                                    style = MaterialTheme.typography.labelSmall,
                                    color = SmanBenColors.AccentBlue,
                                )
                            }
                            Spacer(Modifier.width(SmanSpacing.sm))
                            StatusPill(
                                text = scoreVal?.let { String.format(Locale.US, "%.0f", it) } ?: "-",
                                containerColor = if (below) SmanBenColors.WarningSoft else SmanBenColors.SuccessSoft,
                                contentColor = if (below) SmanBenColors.Warning else SmanBenColors.Success,
                            )
                        }
                    }
                }
            }
            item { Spacer(Modifier.height(76.dp)) }
        }
    }

    if (showInputSheet && feed != null) {
        val options = feed.guruMapelOptions
        val jenisOpts = feed.jenisOptions.ifEmpty { listOf("Formatif", "Sumatif Lingkup Materi", "STS / PTS", "SAS / PAS", "Tugas / Praktik") }
        var selectedGmId by remember { mutableStateOf<Long?>(filterGmId ?: options.firstOrNull()?.id) }
        val selectedGm = remember(options, selectedGmId) { options.firstOrNull { it.id == selectedGmId } }
        var selectedTpId by remember { mutableStateOf<Long?>(null) }
        var selectedJenis by remember { mutableStateOf(jenisOpts.first()) }
        var judul by remember { mutableStateOf("") }
        val scoreInputs = remember { mutableStateMapOf<Long, String>() }
        var errMsg by remember { mutableStateOf<String?>(null) }

        LaunchedEffect(selectedGm?.id) {
            selectedTpId = null
            scoreInputs.clear()
        }

        val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
        ModalBottomSheet(
            onDismissRequest = { showInputSheet = false },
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
                        Text("Input Nilai Asesmen Kelas", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                        Text("Otomatis terhubung ke olah nilai e-Rapor", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                    IconButton(onClick = { showInputSheet = false }) {
                        Icon(Icons.Rounded.Close, contentDescription = "Tutup")
                    }
                }

                HorizontalDivider()

                if (!errMsg.isNullOrBlank()) {
                    Surface(color = SmanBenColors.ErrorSoft, shape = RoundedCornerShape(SmanRadius.md), modifier = Modifier.fillMaxWidth()) {
                        Text(errMsg!!, color = SmanBenColors.Error, style = MaterialTheme.typography.bodySmall, modifier = Modifier.padding(SmanSpacing.sm))
                    }
                }

                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text("Kelas & Mata Pelajaran *", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        items(options, key = { it.id }) { opt ->
                            FilterChip(
                                selected = selectedGmId == opt.id,
                                onClick = { selectedGmId = opt.id; errMsg = null },
                                label = { Text(opt.label) },
                                colors = FilterChipDefaults.filterChipColors(
                                    selectedContainerColor = SmanBenColors.Navy900,
                                    selectedLabelColor = Color.White,
                                ),
                            )
                        }
                    }
                }

                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text("Jenis Asesmen", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        items(jenisOpts) { j ->
                            FilterChip(
                                selected = selectedJenis == j,
                                onClick = { selectedJenis = j },
                                label = { Text(j) },
                            )
                        }
                    }
                }

                val tps = selectedGm?.tps.orEmpty()
                if (tps.isNotEmpty()) {
                    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Text("Tujuan Pembelajaran (TP)", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                            item {
                                FilterChip(selected = selectedTpId == null, onClick = { selectedTpId = null }, label = { Text("Umum") })
                            }
                            items(tps, key = { it.id }) { tp ->
                                FilterChip(
                                    selected = selectedTpId == tp.id,
                                    onClick = { selectedTpId = tp.id },
                                    label = { Text(tp.label, maxLines = 1, overflow = TextOverflow.Ellipsis) },
                                )
                            }
                        }
                    }
                }

                SmanTextField(
                    value = judul,
                    onValueChange = { judul = it; errMsg = null },
                    label = "Judul Asesmen / Tugas *",
                    placeholder = "Contoh: Sumatif Bab 1 / Tugas Praktik",
                )

                val students = selectedGm?.students.orEmpty()
                if (students.isNotEmpty()) {
                    Text(
                        text = "Nilai Siswa (${students.size} siswa • kosongkan yang belum dinilai)",
                        style = MaterialTheme.typography.labelLarge,
                        fontWeight = FontWeight.SemiBold,
                    )
                    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        students.forEachIndexed { idx, st ->
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(8.dp),
                            ) {
                                Text(
                                    text = "${idx + 1}. ${st.nama}",
                                    style = MaterialTheme.typography.bodySmall,
                                    modifier = Modifier.weight(1f),
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis,
                                )
                                OutlinedTextField(
                                    value = scoreInputs[st.id].orEmpty(),
                                    onValueChange = { raw ->
                                        scoreInputs[st.id] = raw.filter { it.isDigit() || it == '.' }.take(5)
                                    },
                                    placeholder = { Text("0-100") },
                                    singleLine = true,
                                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
                                    modifier = Modifier.width(96.dp),
                                    shape = RoundedCornerShape(SmanRadius.sm),
                                )
                            }
                        }
                    }
                }

                SmanPrimaryButton(
                    text = if (state.isSubmitting) "Menyimpan..." else "Simpan & Sinkronkan e-Rapor",
                    icon = Icons.Rounded.CheckCircle,
                    isLoading = state.isSubmitting,
                    onClick = {
                        val gmId = selectedGmId
                        if (gmId == null) {
                            errMsg = "Pilih kelas & mata pelajaran terlebih dahulu."
                            return@SmanPrimaryButton
                        }
                        if (judul.isBlank()) {
                            errMsg = "Judul asesmen wajib diisi."
                            return@SmanPrimaryButton
                        }
                        val validScores = scoreInputs.mapNotNull { (sid, txt) ->
                            val v = txt.toDoubleOrNull()
                            if (v != null && v in 0.0..100.0) sid to v else null
                        }.toMap()
                        if (validScores.isEmpty()) {
                            errMsg = "Isi minimal 1 nilai siswa (0–100)."
                            return@SmanPrimaryButton
                        }
                        viewModel.submitAsesmen(
                            guruMapelId = gmId,
                            tujuanPembelajaranId = selectedTpId,
                            judulAsesmen = judul.trim(),
                            jenisNilai = selectedJenis,
                            tanggalAsesmen = java.time.LocalDate.now().toString(),
                            scores = validScores,
                            activeFilterGmId = filterGmId,
                        )
                        showInputSheet = false
                    },
                    modifier = Modifier.fillMaxWidth(),
                )
            }
        }
    }
}
