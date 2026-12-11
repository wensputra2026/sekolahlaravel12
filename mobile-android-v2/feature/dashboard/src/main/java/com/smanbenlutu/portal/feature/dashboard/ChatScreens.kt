package com.smanbenlutu.portal.feature.dashboard

import android.content.Intent
import android.net.Uri
import android.provider.OpenableColumns
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.Chat
import androidx.compose.material.icons.automirrored.rounded.OpenInNew
import androidx.compose.material.icons.automirrored.rounded.Send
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
import com.smanbenlutu.portal.domain.model.ChatContact
import com.smanbenlutu.portal.domain.model.ChatConversation
import com.smanbenlutu.portal.domain.model.ChatMessage
import com.smanbenlutu.portal.domain.repository.ChatRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class ChatUiState(
    val isLoading: Boolean = false,
    val isSending: Boolean = false,
    val conversations: List<ChatConversation> = emptyList(),
    val contacts: List<ChatContact> = emptyList(),
    val messages: List<ChatMessage> = emptyList(),
    val errorMessage: String? = null,
)

@HiltViewModel
class ChatViewModel @Inject constructor(
    private val chatRepository: ChatRepository,
) : ViewModel() {

    private val _uiState = MutableStateFlow(ChatUiState())
    val uiState: StateFlow<ChatUiState> = _uiState.asStateFlow()

    fun loadConversations() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val res = chatRepository.fetchConversations()) {
                is AppResult.Success -> _uiState.update {
                    it.copy(isLoading = false, conversations = res.data)
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoading = false, errorMessage = res.message)
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadContacts(query: String = "") {
        viewModelScope.launch {
            when (val res = chatRepository.fetchContacts(query)) {
                is AppResult.Success -> _uiState.update { it.copy(contacts = res.data) }
                is AppResult.Error -> _uiState.update { it.copy(errorMessage = res.message) }
                AppResult.Loading -> Unit
            }
        }
    }

    fun startDirect(userId: Long, name: String, onOpened: (Long, String) -> Unit) {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val res = chatRepository.startDirect(userId)) {
                is AppResult.Success -> {
                    _uiState.update { it.copy(isLoading = false, messages = res.data.second) }
                    onOpened(res.data.first, name)
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isLoading = false, errorMessage = res.message)
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun loadMessages(conversationId: Long, incremental: Boolean = false) {
        viewModelScope.launch {
            if (!incremental) {
                _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            }
            val afterId = if (incremental) _uiState.value.messages.lastOrNull()?.id ?: 0L else 0L
            when (val res = chatRepository.fetchMessages(conversationId, afterId)) {
                is AppResult.Success -> _uiState.update { cur ->
                    val merged = if (incremental && afterId > 0L) {
                        val existingIds = cur.messages.map { it.id }.toSet()
                        cur.messages + res.data.filter { it.id !in existingIds }
                    } else {
                        res.data
                    }
                    cur.copy(isLoading = false, messages = merged)
                }
                is AppResult.Error -> {
                    if (!incremental) {
                        _uiState.update { it.copy(isLoading = false, errorMessage = res.message) }
                    }
                }
                AppResult.Loading -> Unit
            }
        }
    }

    fun sendMessage(
        conversationId: Long,
        body: String,
        attachmentBytes: ByteArray? = null,
        attachmentName: String? = null,
        attachmentMime: String? = null,
    ) {
        val clean = body.trim()
        val hasFile = attachmentBytes != null && attachmentBytes.isNotEmpty()
        if ((clean.isEmpty() && !hasFile) || _uiState.value.isSending) return
        viewModelScope.launch {
            _uiState.update { it.copy(isSending = true, errorMessage = null) }
            when (val res = chatRepository.sendMessage(conversationId, clean, attachmentBytes, attachmentName, attachmentMime)) {
                is AppResult.Success -> _uiState.update { cur ->
                    val exists = cur.messages.any { it.id == res.data.id }
                    cur.copy(
                        isSending = false,
                        messages = if (exists) cur.messages else cur.messages + res.data,
                    )
                }
                is AppResult.Error -> _uiState.update {
                    it.copy(isSending = false, errorMessage = res.message)
                }
                AppResult.Loading -> Unit
            }
        }
    }
}

@Composable
fun ChatInboxTab(
    chatEnabled: Boolean,
    onOpenConversation: (conversationId: Long, title: String) -> Unit,
    viewModel: ChatViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var search by remember { mutableStateOf("") }
    var showNewChatSheet by remember { mutableStateOf(false) }

    LaunchedEffect(chatEnabled) {
        if (chatEnabled) viewModel.loadConversations()
    }

    if (!chatEnabled) {
        Box(modifier = Modifier.fillMaxSize().padding(SmanSpacing.md), contentAlignment = Alignment.Center) {
            SmanEmptyState(
                icon = Icons.AutoMirrored.Rounded.Chat,
                title = "Fitur Pesan Dinonaktifkan",
                subtitle = "Administrator sekolah sedang menonaktifkan layanan pesan internal.",
            )
        }
        return
    }

    val filtered = remember(state.conversations, search) {
        val q = search.trim()
        if (q.isEmpty()) state.conversations
        else state.conversations.filter {
            it.name.contains(q, ignoreCase = true) || it.lastMessage.contains(q, ignoreCase = true)
        }
    }

    Box(modifier = Modifier.fillMaxSize()) {
        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            contentPadding = PaddingValues(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            item {
                SmanSectionHeader(
                    title = "Pesan & Grup Sekolah",
                    subtitle = "Terhubung langsung dengan GTK, Wali Kelas & Siswa",
                    actionText = "Pesan Baru",
                    onAction = {
                        showNewChatSheet = true
                        viewModel.loadContacts()
                    },
                )
            }

            item {
                SmanTextField(
                    value = search,
                    onValueChange = { search = it },
                    label = "Cari percakapan atau grup...",
                    leadingIcon = Icons.Rounded.Search,
                )
            }

            state.errorMessage?.let { err ->
                item { SmanErrorState(message = err, onRetry = { viewModel.loadConversations() }) }
            }

            if (state.isLoading && state.conversations.isEmpty()) {
                item { SmanLoadingState("Memuat percakapan...") }
            } else if (filtered.isEmpty()) {
                item {
                    SmanEmptyState(
                        icon = Icons.AutoMirrored.Rounded.Chat,
                        title = "Belum Ada Percakapan",
                        subtitle = "Mulai pesan baru dengan guru, wali kelas, atau teman sekelas.",
                        actionLabel = "Mulai Pesan Baru",
                        onAction = {
                            showNewChatSheet = true
                            viewModel.loadContacts()
                        },
                    )
                }
            } else {
                items(filtered, key = { it.id }) { conv ->
                    SmanCard(
                        modifier = Modifier.fillMaxWidth(),
                        onClick = { onOpenConversation(conv.id, conv.name) },
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(SmanSpacing.md),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Box {
                                UserAvatar(name = conv.name, avatarUrl = conv.avatar, size = 46.dp)
                                if (conv.isOnline && !conv.isGroup) {
                                    Box(
                                        modifier = Modifier
                                            .size(12.dp)
                                            .align(Alignment.BottomEnd)
                                            .clip(CircleShape)
                                            .background(SmanBenColors.SuccessLight)
                                    )
                                }
                            }
                            Spacer(Modifier.width(SmanSpacing.sm))
                            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Text(
                                        text = conv.name,
                                        style = MaterialTheme.typography.titleSmall,
                                        fontWeight = FontWeight.Bold,
                                        maxLines = 1,
                                        overflow = TextOverflow.Ellipsis,
                                        modifier = Modifier.weight(1f),
                                    )
                                    if (conv.lastTime.isNotBlank()) {
                                        Text(
                                            text = conv.lastTime,
                                            style = MaterialTheme.typography.labelSmall,
                                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        )
                                    }
                                }
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Text(
                                        text = conv.lastMessage,
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        maxLines = 1,
                                        overflow = TextOverflow.Ellipsis,
                                        modifier = Modifier.weight(1f),
                                    )
                                    if (conv.unreadCount > 0) {
                                        Spacer(Modifier.width(SmanSpacing.xs))
                                        StatusPill(
                                            text = "${conv.unreadCount}",
                                            containerColor = SmanBenColors.AccentBlue,
                                            contentColor = Color.White,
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

    if (showNewChatSheet) {
        var contactQuery by remember { mutableStateOf("") }
        AlertDialog(
            onDismissRequest = { showNewChatSheet = false },
            shape = RoundedCornerShape(SmanRadius.lg),
            title = { Text("Mulai Percakapan Baru", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold) },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm), modifier = Modifier.heightIn(max = 380.dp)) {
                    SmanTextField(
                        value = contactQuery,
                        onValueChange = {
                            contactQuery = it
                            viewModel.loadContacts(it)
                        },
                        label = "Cari nama GTK atau siswa",
                        leadingIcon = Icons.Rounded.Search,
                    )
                    LazyColumn(verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs)) {
                        items(state.contacts, key = { it.id }) { contact ->
                            SmanCard(
                                modifier = Modifier.fillMaxWidth(),
                                cornerRadius = SmanRadius.md,
                                onClick = {
                                    showNewChatSheet = false
                                    viewModel.startDirect(contact.id, contact.name, onOpenConversation)
                                },
                            ) {
                                Row(
                                    modifier = Modifier.padding(SmanSpacing.sm),
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    UserAvatar(name = contact.name, avatarUrl = contact.avatar, size = 38.dp)
                                    Spacer(Modifier.width(SmanSpacing.sm))
                                    Column(modifier = Modifier.weight(1f)) {
                                        Text(contact.name, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
                                        Text(contact.subtitle, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                }
                            }
                        }
                    }
                }
            },
            confirmButton = {
                TextButton(onClick = { showNewChatSheet = false }) { Text("Tutup") }
            },
        )
    }
}

@Composable
fun ChatThreadScreen(
    conversationId: Long,
    title: String,
    onBack: () -> Unit,
    onHome: (() -> Unit)? = null,
    viewModel: ChatViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val listState = rememberLazyListState()
    var draft by remember { mutableStateOf("") }
    var pendingFileBytes by remember { mutableStateOf<ByteArray?>(null) }
    var pendingFileName by remember { mutableStateOf<String?>(null) }
    var pendingFileMime by remember { mutableStateOf<String?>(null) }
    var attachError by remember { mutableStateOf<String?>(null) }

    val filePicker = rememberLauncherForActivityResult(
        contract = ActivityResultContracts.OpenDocument(),
    ) { uri: Uri? ->
        if (uri == null) return@rememberLauncherForActivityResult
        runCatching {
            val cr = context.contentResolver
            val mime = cr.getType(uri) ?: "application/octet-stream"
            var displayName = "lampiran"
            cr.query(uri, arrayOf(OpenableColumns.DISPLAY_NAME), null, null, null)?.use { c ->
                if (c.moveToFirst()) {
                    val idx = c.getColumnIndex(OpenableColumns.DISPLAY_NAME)
                    if (idx >= 0) displayName = c.getString(idx) ?: displayName
                }
            }
            val bytes = cr.openInputStream(uri)?.use { it.readBytes() }
            when {
                bytes == null || bytes.isEmpty() -> attachError = "File tidak dapat dibaca."
                bytes.size > 10 * 1024 * 1024 -> attachError = "Ukuran file maksimal 10 MB."
                else -> {
                    pendingFileBytes = bytes
                    pendingFileName = displayName
                    pendingFileMime = mime
                    attachError = null
                }
            }
        }.onFailure {
            attachError = "Gagal memuat file lampiran."
        }
    }

    LaunchedEffect(conversationId) {
        viewModel.loadMessages(conversationId, incremental = false)
        // Measured incremental foreground polling every 8 seconds (only while thread is open)
        while (true) {
            delay(8_000L)
            viewModel.loadMessages(conversationId, incremental = true)
        }
    }

    LaunchedEffect(state.messages.size) {
        if (state.messages.isNotEmpty()) {
            listState.animateScrollToItem(state.messages.lastIndex)
        }
    }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = title,
                subtitle = "Pesan Sekolah SMAN Benlutu",
                onBack = onBack,
                onHome = onHome,
            )
        },
        bottomBar = {
            Surface(
                color = MaterialTheme.colorScheme.surface,
                shadowElevation = 4.dp,
            ) {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .navigationBarsPadding()
                        .imePadding(),
                ) {
                    val errText = attachError ?: state.errorMessage
                    if (!errText.isNullOrBlank()) {
                        Text(
                            text = errText,
                            style = MaterialTheme.typography.labelSmall,
                            color = SmanBenColors.Error,
                            modifier = Modifier.padding(horizontal = SmanSpacing.md, vertical = 4.dp),
                        )
                    }
                    val selName = pendingFileName
                    if (!selName.isNullOrBlank() && pendingFileBytes != null) {
                        Surface(
                            color = SmanBenColors.AccentBlueSoft,
                            shape = RoundedCornerShape(SmanRadius.md),
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = SmanSpacing.sm, vertical = 6.dp),
                        ) {
                            Row(
                                modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(8.dp),
                            ) {
                                Icon(Icons.Rounded.AttachFile, contentDescription = null, tint = SmanBenColors.AccentBlue, modifier = Modifier.size(18.dp))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(selName, style = MaterialTheme.typography.labelMedium, fontWeight = FontWeight.SemiBold, maxLines = 1, overflow = TextOverflow.Ellipsis)
                                    val kb = (pendingFileBytes?.size ?: 0) / 1024
                                    Text("${kb.coerceAtLeast(1)} KB siap dikirim", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                IconButton(
                                    onClick = {
                                        pendingFileBytes = null
                                        pendingFileName = null
                                        pendingFileMime = null
                                    },
                                    modifier = Modifier.size(32.dp),
                                ) {
                                    Icon(Icons.Rounded.Close, contentDescription = "Hapus lampiran", modifier = Modifier.size(18.dp))
                                }
                            }
                        }
                    }
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = SmanSpacing.sm, vertical = SmanSpacing.xs),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                    ) {
                        IconButton(
                            onClick = {
                                filePicker.launch(
                                    arrayOf(
                                        "image/*",
                                        "application/pdf",
                                        "application/msword",
                                        "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
                                        "application/vnd.ms-excel",
                                        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
                                        "application/vnd.ms-powerpoint",
                                        "application/vnd.openxmlformats-officedocument.presentationml.presentation",
                                        "text/plain",
                                        "application/zip",
                                    )
                                )
                            },
                            modifier = Modifier.size(46.dp),
                        ) {
                            Icon(
                                imageVector = Icons.Rounded.AttachFile,
                                contentDescription = "Lampirkan File atau Foto",
                                tint = SmanBenColors.AccentBlue,
                            )
                        }
                        OutlinedTextField(
                            value = draft,
                            onValueChange = { draft = it },
                            modifier = Modifier.weight(1f),
                            placeholder = { Text(if (pendingFileBytes != null) "Keterangan lampiran..." else "Tulis pesan...") },
                            maxLines = 4,
                            shape = RoundedCornerShape(SmanRadius.lg),
                        )
                        val canSend = (draft.isNotBlank() || pendingFileBytes != null) && !state.isSending
                        FilledIconButton(
                            onClick = {
                                if (canSend) {
                                    val bytes = pendingFileBytes
                                    val fname = pendingFileName
                                    val fmime = pendingFileMime
                                    viewModel.sendMessage(conversationId, draft, bytes, fname, fmime)
                                    draft = ""
                                    pendingFileBytes = null
                                    pendingFileName = null
                                    pendingFileMime = null
                                }
                            },
                            enabled = canSend,
                            modifier = Modifier.size(48.dp),
                            colors = IconButtonDefaults.filledIconButtonColors(
                                containerColor = SmanBenColors.AccentBlue,
                                contentColor = Color.White,
                            ),
                        ) {
                            if (state.isSending) {
                                CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp, color = Color.White)
                            } else {
                                Icon(Icons.AutoMirrored.Rounded.Send, contentDescription = "Kirim")
                            }
                        }
                    }
                }
            }
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        if (state.isLoading && state.messages.isEmpty()) {
            Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                SmanLoadingState("Memuat pesan...")
            }
        } else {
            LazyColumn(
                state = listState,
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentPadding = PaddingValues(SmanSpacing.md),
                verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
            ) {
                items(state.messages, key = { it.id }) { msg ->
                    val align = if (msg.isMine) Alignment.End else Alignment.Start
                    val attachUrl = msg.attachmentUrl
                    val attachName = msg.attachmentName
                    Column(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalAlignment = align,
                    ) {
                        if (!msg.isMine) {
                            Text(
                                text = msg.senderName,
                                style = MaterialTheme.typography.labelSmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                modifier = Modifier.padding(start = 4.dp, bottom = 2.dp),
                            )
                        }
                        Surface(
                            shape = RoundedCornerShape(
                                topStart = SmanRadius.md,
                                topEnd = SmanRadius.md,
                                bottomStart = if (msg.isMine) SmanRadius.md else 4.dp,
                                bottomEnd = if (msg.isMine) 4.dp else SmanRadius.md,
                            ),
                            color = if (msg.isMine) SmanBenColors.Navy900 else MaterialTheme.colorScheme.surface,
                            border = if (msg.isMine) null else BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                            modifier = Modifier.widthIn(max = 295.dp),
                        ) {
                            Column(
                                modifier = Modifier.padding(horizontal = 12.dp, vertical = 9.dp),
                                verticalArrangement = Arrangement.spacedBy(6.dp),
                            ) {
                                if (msg.isImage && !attachUrl.isNullOrBlank()) {
                                    AsyncImage(
                                        model = attachUrl,
                                        contentDescription = attachName ?: "Lampiran foto",
                                        contentScale = ContentScale.Crop,
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .height(175.dp)
                                            .clip(RoundedCornerShape(SmanRadius.sm))
                                            .clickable {
                                                runCatching { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(attachUrl))) }
                                            },
                                    )
                                } else if (!attachUrl.isNullOrBlank() || !attachName.isNullOrBlank()) {
                                    Surface(
                                        shape = RoundedCornerShape(SmanRadius.sm),
                                        color = if (msg.isMine) Color.White.copy(alpha = 0.14f) else SmanBenColors.AccentBlueSoft,
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .clickable {
                                                if (!attachUrl.isNullOrBlank()) {
                                                    runCatching { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(attachUrl))) }
                                                }
                                            },
                                    ) {
                                        Row(
                                            modifier = Modifier.padding(horizontal = 10.dp, vertical = 8.dp),
                                            verticalAlignment = Alignment.CenterVertically,
                                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                                        ) {
                                            Icon(
                                                Icons.Rounded.Description,
                                                contentDescription = null,
                                                tint = if (msg.isMine) Color.White else SmanBenColors.AccentBlue,
                                                modifier = Modifier.size(18.dp),
                                            )
                                            Text(
                                                text = attachName?.ifBlank { "Lampiran Dokumen" } ?: "Lampiran Dokumen",
                                                style = MaterialTheme.typography.labelMedium,
                                                color = if (msg.isMine) Color.White else SmanBenColors.AccentBlue,
                                                maxLines = 1,
                                                overflow = TextOverflow.Ellipsis,
                                                modifier = Modifier.weight(1f),
                                            )
                                            Icon(
                                                Icons.AutoMirrored.Rounded.OpenInNew,
                                                contentDescription = "Buka lampiran",
                                                tint = if (msg.isMine) Color.White.copy(alpha = 0.8f) else SmanBenColors.AccentBlue,
                                                modifier = Modifier.size(16.dp),
                                            )
                                        }
                                    }
                                }
                                if (msg.body.isNotBlank()) {
                                    Text(
                                        text = msg.body,
                                        style = MaterialTheme.typography.bodyMedium,
                                        color = if (msg.isMine) Color.White else MaterialTheme.colorScheme.onSurface,
                                    )
                                }
                                Text(
                                    text = msg.time,
                                    style = MaterialTheme.typography.labelSmall,
                                    color = if (msg.isMine) Color.White.copy(alpha = 0.65f) else MaterialTheme.colorScheme.onSurfaceVariant,
                                    modifier = Modifier.align(Alignment.End),
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}
