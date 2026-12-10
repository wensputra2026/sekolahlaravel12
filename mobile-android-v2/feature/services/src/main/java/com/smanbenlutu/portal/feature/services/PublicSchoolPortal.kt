package com.smanbenlutu.portal.feature.services

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.KeyboardArrowRight
import androidx.compose.material.icons.automirrored.rounded.Login
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.ViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewModelScope
import coil.compose.AsyncImage
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.designsystem.R as DesignR
import com.smanbenlutu.portal.designsystem.components.*
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing
import com.smanbenlutu.portal.domain.model.InfoPostItem
import com.smanbenlutu.portal.domain.repository.DashboardRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

private data class PublicServiceLink(val title: String, val subtitle: String, val path: String, val icon: ImageVector)

private val publicServices = listOf(
    PublicServiceLink("PPDB Online", "Informasi & pendaftaran peserta didik baru", "ppdb", Icons.Rounded.HowToReg),
    PublicServiceLink("Berita Sekolah", "Kabar dan kegiatan resmi SMA Negeri Benlutu", "berita", Icons.Rounded.Newspaper),
    PublicServiceLink("Agenda Sekolah", "Kalender kegiatan & jadwal akademik", "agenda", Icons.Rounded.CalendarMonth),
    PublicServiceLink("Unduhan", "Dokumen publik & panduan sekolah", "unduhan", Icons.Rounded.Description),
    PublicServiceLink("Galeri", "Dokumentasi foto & video kegiatan", "galeri", Icons.Rounded.Collections),
    PublicServiceLink("Profil Sekolah", "Sejarah, visi misi, dan kontak sekolah", "profil-sekolah", Icons.Rounded.School),
)

data class PublicInformationState(
    val isLoading: Boolean = true,
    val selectedTab: Int = 0,
    val berita: List<InfoPostItem> = emptyList(),
    val pengumuman: List<InfoPostItem> = emptyList(),
    val agendas: List<InfoPostItem> = emptyList(),
)

@HiltViewModel
class PublicInformationViewModel @Inject constructor(
    private val dashboardRepository: DashboardRepository,
) : ViewModel() {
    private val _uiState = MutableStateFlow(PublicInformationState())
    val uiState: StateFlow<PublicInformationState> = _uiState.asStateFlow()

    init {
        refresh()
    }

    fun selectTab(tab: Int) {
        _uiState.update { it.copy(selectedTab = tab.coerceIn(0, 2)) }
    }

    fun refresh() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true) }
            when (val result = dashboardRepository.fetchInformasi()) {
                is AppResult.Success -> _uiState.update {
                    it.copy(
                        isLoading = false,
                        berita = result.data.berita,
                        pengumuman = result.data.pengumuman,
                        agendas = result.data.agendas,
                    )
                }
                is AppResult.Error -> _uiState.update { it.copy(isLoading = false) }
                AppResult.Loading -> Unit
            }
        }
    }
}

@Composable
fun PublicSchoolPortal(
    onLogin: () -> Unit,
    onOpenInPortal: ((title: String, url: String) -> Unit)? = null,
    viewModel: PublicInformationViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val info by viewModel.uiState.collectAsStateWithLifecycle()
    var activeTab by rememberSaveable { mutableStateOf("home") }

    val openLink: (String, String) -> Unit = { title, path ->
        val fullUrl = if (path.startsWith("https://")) path else "${SchoolConfig.BASE_URL}${path.trimStart('/')}"
        if (onOpenInPortal != null) {
            onOpenInPortal(title, fullUrl)
        } else {
            runCatching { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(fullUrl))) }
        }
    }

    val navItems = remember {
        listOf(
            SmanNavDestination("home", "Beranda", Icons.Rounded.Home),
            SmanNavDestination("info", "Informasi", Icons.Rounded.Campaign),
            SmanNavDestination("services", "Layanan", Icons.Rounded.GridView),
        )
    }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = SchoolConfig.SCHOOL_SHORT_NAME,
                subtitle = SchoolConfig.SCHOOL_MOTTO,
                actions = {
                    TextButton(
                        onClick = onLogin,
                        colors = ButtonDefaults.textButtonColors(contentColor = Color.White),
                    ) {
                        Icon(Icons.AutoMirrored.Rounded.Login, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(4.dp))
                        Text("Masuk", fontWeight = FontWeight.SemiBold)
                    }
                },
            )
        },
        bottomBar = {
            SmanBottomBar(items = navItems, selectedId = activeTab, onSelect = { activeTab = it })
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
            when (activeTab) {
                "home" -> {
                    item {
                        // Clean Institutional Banner (Minimalist Navy, no garish multi-gradient)
                        Surface(
                            modifier = Modifier.fillMaxWidth(),
                            shape = RoundedCornerShape(SmanRadius.xl),
                            color = SmanBenColors.Navy900,
                        ) {
                            Column(
                                modifier = Modifier.padding(SmanSpacing.lg),
                                verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
                            ) {
                                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm)) {
                                    Surface(
                                        modifier = Modifier.size(48.dp),
                                        shape = RoundedCornerShape(SmanRadius.md),
                                        color = Color.White,
                                    ) {
                                        Image(
                                            painter = painterResource(DesignR.drawable.school_logo),
                                            contentDescription = SchoolConfig.SCHOOL_NAME,
                                            modifier = Modifier.padding(6.dp),
                                        )
                                    }
                                    Column {
                                        Text(SchoolConfig.SCHOOL_NAME, color = Color.White, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                                        Text(SchoolConfig.SCHOOL_REGION, color = Color.White.copy(alpha = 0.75f), style = MaterialTheme.typography.bodySmall)
                                    }
                                }
                                Text(
                                    text = "Portal informasi, akademik, presensi, dan layanan resmi bagi GTK, siswa, serta masyarakat.",
                                    color = Color.White.copy(alpha = 0.86f),
                                    style = MaterialTheme.typography.bodySmall,
                                )
                                SmanPrimaryButton(
                                    text = "Masuk Portal GTK & Siswa",
                                    icon = Icons.AutoMirrored.Rounded.Login,
                                    onClick = onLogin,
                                    modifier = Modifier.fillMaxWidth(),
                                )
                            }
                        }
                    }

                    item {
                        SmanSectionHeader(
                            title = "Kabar Terbaru",
                            subtitle = "Berita & pengumuman sekolah",
                            actionText = "Lihat Semua",
                            onAction = { activeTab = "info" },
                        )
                    }

                    val previewPosts = (info.berita + info.pengumuman).take(4)
                    if (info.isLoading && previewPosts.isEmpty()) {
                        item { SmanLoadingState("Memuat kabar sekolah...") }
                    } else if (previewPosts.isEmpty()) {
                        item {
                            SmanEmptyState(
                                icon = Icons.Rounded.Newspaper,
                                title = "Belum Ada Berita Terbaru",
                                subtitle = "Kabar terbaru dari sekolah akan tampil otomatis di sini.",
                            )
                        }
                    } else {
                        items(previewPosts, key = { "${it.type}_${it.id}" }) { post ->
                            PublicInfoCard(post = post, onClick = { openLink(post.title, post.url) })
                        }
                    }
                }

                "info" -> {
                    item {
                        SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
                            listOf("Berita", "Pengumuman", "Agenda").forEachIndexed { idx, label ->
                                SegmentedButton(
                                    selected = info.selectedTab == idx,
                                    onClick = { viewModel.selectTab(idx) },
                                    shape = SegmentedButtonDefaults.itemShape(index = idx, count = 3),
                                    label = { Text(label) },
                                )
                            }
                        }
                    }
                    val posts = when (info.selectedTab) {
                        1 -> info.pengumuman
                        2 -> info.agendas
                        else -> info.berita
                    }
                    if (info.isLoading && posts.isEmpty()) {
                        item { SmanLoadingState("Memuat informasi...") }
                    } else if (posts.isEmpty()) {
                        item {
                            SmanEmptyState(
                                icon = Icons.Rounded.Campaign,
                                title = "Belum Ada Konten",
                                subtitle = "Belum ada informasi pada kategori ini.",
                            )
                        }
                    } else {
                        items(posts, key = { "${it.type}_${it.id}" }) { post ->
                            PublicInfoCard(post = post, onClick = { openLink(post.title, post.url) })
                        }
                    }
                }

                else -> {
                    items(publicServices, key = { it.path }) { link ->
                        SmanCard(
                            modifier = Modifier.fillMaxWidth(),
                            onClick = { openLink(link.title, link.path) },
                        ) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(SmanSpacing.md),
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                Box(
                                    modifier = Modifier
                                        .size(44.dp)
                                        .clip(RoundedCornerShape(SmanRadius.md))
                                        .background(SmanBenColors.AccentBlueSoft),
                                    contentAlignment = Alignment.Center,
                                ) {
                                    Icon(link.icon, contentDescription = null, tint = SmanBenColors.Navy800)
                                }
                                Spacer(Modifier.width(SmanSpacing.sm))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(link.title, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
                                    Text(link.subtitle, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                Icon(Icons.AutoMirrored.Rounded.KeyboardArrowRight, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun PublicInfoCard(post: InfoPostItem, onClick: () -> Unit) {
    SmanCard(modifier = Modifier.fillMaxWidth(), onClick = onClick) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(SmanSpacing.sm),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            if (!post.imageUrl.isNullOrBlank()) {
                AsyncImage(
                    model = post.imageUrl,
                    contentDescription = post.title,
                    contentScale = ContentScale.Crop,
                    modifier = Modifier
                        .size(72.dp)
                        .clip(RoundedCornerShape(SmanRadius.md)),
                )
            } else {
                Box(
                    modifier = Modifier
                        .size(56.dp)
                        .clip(RoundedCornerShape(SmanRadius.md))
                        .background(SmanBenColors.AccentBlueSoft),
                    contentAlignment = Alignment.Center,
                ) {
                    Icon(
                        imageVector = when (post.type.lowercase()) {
                            "agenda" -> Icons.Rounded.Event
                            "pengumuman" -> Icons.Rounded.Campaign
                            else -> Icons.Rounded.Newspaper
                        },
                        contentDescription = null,
                        tint = SmanBenColors.AccentBlue,
                    )
                }
            }
            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                Text(
                    text = post.dateLabel.ifBlank { "Informasi Sekolah" },
                    style = MaterialTheme.typography.labelSmall,
                    color = SmanBenColors.AccentBlue,
                    fontWeight = FontWeight.SemiBold,
                )
                Text(
                    text = post.title,
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.SemiBold,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis,
                )
                if (post.excerpt.isNotBlank()) {
                    Text(
                        text = post.excerpt,
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis,
                    )
                }
            }
        }
    }
}
