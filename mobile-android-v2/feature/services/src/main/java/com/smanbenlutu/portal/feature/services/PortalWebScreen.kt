package com.smanbenlutu.portal.feature.services

import android.Manifest
import android.annotation.SuppressLint
import android.app.DownloadManager
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Build
import android.os.Environment
import android.view.ViewGroup
import android.webkit.*
import android.widget.Toast
import androidx.activity.compose.BackHandler
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.layout.*
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.Refresh
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.viewinterop.AndroidView
import androidx.core.content.ContextCompat
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.ViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewModelScope
import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.core.common.UrlSecurityValidator
import com.smanbenlutu.portal.designsystem.components.SmanErrorState
import com.smanbenlutu.portal.designsystem.components.SmanLoadingState
import com.smanbenlutu.portal.designsystem.components.SmanTopBar
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing
import com.smanbenlutu.portal.domain.repository.AuthRepository
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class PortalWebUiState(
    val isLoadingToken: Boolean = true,
    val startUrl: String? = null,
    val error: String? = null,
)

@HiltViewModel
class PortalWebViewModel @Inject constructor(
    private val authRepository: AuthRepository,
) : ViewModel() {
    private val _uiState = MutableStateFlow(PortalWebUiState())
    val uiState: StateFlow<PortalWebUiState> = _uiState.asStateFlow()

    fun resolvePortalUrl(rawTarget: String) {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoadingToken = true, error = null) }
            val trimmed = rawTarget.trim()
            if (!UrlSecurityValidator.isTrustedPortalUrl(trimmed)) {
                _uiState.update {
                    it.copy(isLoadingToken = false, error = "Tautan tujuan berada di luar domain resmi SMAN Benlutu.")
                }
                return@launch
            }

            val isOwnMainHost = !trimmed.startsWith("https://") ||
                runCatching { Uri.parse(trimmed).host?.lowercase() }.getOrNull() in setOf("smanben.sch.id", "www.smanben.sch.id")

            if (!isOwnMainHost) {
                _uiState.update { it.copy(isLoadingToken = false, startUrl = trimmed) }
                return@launch
            }

            when (val res = authRepository.createWebHandoffUrl(trimmed)) {
                is AppResult.Success -> _uiState.update { it.copy(isLoadingToken = false, startUrl = res.data) }
                is AppResult.Error -> _uiState.update {
                    val safeFallback = UrlSecurityValidator.resolveSafePortalPath(trimmed)
                    it.copy(isLoadingToken = false, startUrl = safeFallback, error = null)
                }
                AppResult.Loading -> Unit
            }
        }
    }
}

@SuppressLint("SetJavaScriptEnabled")
@Composable
fun PortalWebScreen(
    title: String,
    targetUrlOrPath: String,
    onBack: () -> Unit,
    viewModel: PortalWebViewModel = hiltViewModel(),
) {
    val context = LocalContext.current
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    var pageProgress by remember { mutableIntStateOf(0) }
    var webError by remember { mutableStateOf<String?>(null) }
    var webViewRef by remember { mutableStateOf<WebView?>(null) }
    var filePathCallback by remember { mutableStateOf<ValueCallback<Array<Uri>>?>(null) }
    var pendingPermissionReq by remember { mutableStateOf<PermissionRequest?>(null) }
    var pendingGeoCallback by remember { mutableStateOf<Pair<String, GeolocationPermissions.Callback>?>(null) }

    val fileChooserLauncher = rememberLauncherForActivityResult(
        ActivityResultContracts.StartActivityForResult()
    ) { res ->
        val cb = filePathCallback
        filePathCallback = null
        if (cb != null) {
            val uris = WebChromeClient.FileChooserParams.parseResult(res.resultCode, res.data)
            cb.onReceiveValue(uris)
        }
    }

    val permLauncher = rememberLauncherForActivityResult(
        ActivityResultContracts.RequestMultiplePermissions()
    ) { grants ->
        pendingPermissionReq?.let { req ->
            val camOk = grants[Manifest.permission.CAMERA] == true ||
                ContextCompat.checkSelfPermission(context, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED
            if (camOk) req.grant(req.resources) else req.deny()
            pendingPermissionReq = null
        }
        pendingGeoCallback?.let { (origin, cb) ->
            val locOk = grants[Manifest.permission.ACCESS_FINE_LOCATION] == true ||
                grants[Manifest.permission.ACCESS_COARSE_LOCATION] == true
            cb.invoke(origin, locOk, false)
            pendingGeoCallback = null
        }
    }

    LaunchedEffect(targetUrlOrPath) {
        viewModel.resolvePortalUrl(targetUrlOrPath)
    }

    BackHandler(enabled = true) {
        val wv = webViewRef
        if (wv != null && wv.canGoBack()) wv.goBack() else onBack()
    }

    DisposableEffect(Unit) {
        onDispose {
            webViewRef?.apply {
                stopLoading()
                webChromeClient = null
                destroy()
            }
            webViewRef = null
        }
    }

    Scaffold(
        topBar = {
            SmanTopBar(
                title = title,
                subtitle = "Portal Terverifikasi HTTPS • smanben.sch.id",
                onBack = {
                    val wv = webViewRef
                    if (wv != null && wv.canGoBack()) wv.goBack() else onBack()
                },
                actions = {
                    IconButton(onClick = { webError = null; webViewRef?.reload() }) {
                        Icon(Icons.Rounded.Refresh, contentDescription = "Muat Ulang", tint = Color.White)
                    }
                },
            )
        },
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding),
        ) {
            if (pageProgress in 1..99) {
                LinearProgressIndicator(
                    progress = { pageProgress / 100f },
                    modifier = Modifier.fillMaxWidth(),
                    color = SmanBenColors.AccentBlue,
                )
            }

            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                when {
                    state.isLoadingToken -> SmanLoadingState("Menyiapkan sesi aman portal...")
                    state.error != null -> Box(Modifier.padding(SmanSpacing.md)) {
                        SmanErrorState(
                            message = state.error ?: "Tautan tidak dapat dibuka.",
                            onRetry = { viewModel.resolvePortalUrl(targetUrlOrPath) },
                        )
                    }
                    webError != null -> Box(Modifier.padding(SmanSpacing.md)) {
                        SmanErrorState(
                            message = webError ?: "Halaman gagal dimuat.",
                            onRetry = {
                                webError = null
                                webViewRef?.reload()
                            },
                        )
                    }
                    state.startUrl != null -> {
                        AndroidView(
                            modifier = Modifier.fillMaxSize(),
                            factory = { ctx ->
                                val cm = CookieManager.getInstance()
                                cm.setAcceptCookie(true)
                                WebView(ctx).apply {
                                    layoutParams = ViewGroup.LayoutParams(
                                        ViewGroup.LayoutParams.MATCH_PARENT,
                                        ViewGroup.LayoutParams.MATCH_PARENT,
                                    )
                                    cm.setAcceptThirdPartyCookies(this, false)
                                    settings.apply {
                                        javaScriptEnabled = true
                                        domStorageEnabled = true
                                        allowFileAccess = false
                                        allowContentAccess = false
                                        @Suppress("DEPRECATION")
                                        allowFileAccessFromFileURLs = false
                                        @Suppress("DEPRECATION")
                                        allowUniversalAccessFromFileURLs = false
                                        setGeolocationEnabled(true)
                                        loadWithOverviewMode = true
                                        useWideViewPort = true
                                        builtInZoomControls = true
                                        displayZoomControls = false
                                        mixedContentMode = WebSettings.MIXED_CONTENT_NEVER_ALLOW
                                        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                                            safeBrowsingEnabled = true
                                        }
                                        userAgentString = "$userAgentString ${SchoolConfig.USER_AGENT_TAG}"
                                    }

                                    webViewClient = object : WebViewClient() {
                                        override fun shouldOverrideUrlLoading(view: WebView?, request: WebResourceRequest?): Boolean {
                                            val uri = request?.url ?: return false
                                            val scheme = uri.scheme?.lowercase().orEmpty()
                                            if (scheme in listOf("tel", "mailto", "whatsapp", "sms")) {
                                                runCatching { ctx.startActivity(Intent(Intent.ACTION_VIEW, uri)) }
                                                return true
                                            }
                                            val urlStr = uri.toString()
                                            if (!UrlSecurityValidator.isTrustedPortalUrl(urlStr)) {
                                                // Open external domains safely in system browser instead of authenticated WebView
                                                if (scheme == "https" || scheme == "http") {
                                                    runCatching { ctx.startActivity(Intent(Intent.ACTION_VIEW, uri)) }
                                                }
                                                return true
                                            }
                                            return false
                                        }

                                        override fun onReceivedError(
                                            view: WebView?,
                                            request: WebResourceRequest?,
                                            error: WebResourceError?,
                                        ) {
                                            if (request?.isForMainFrame == true) {
                                                webError = "Gagal terhubung ke portal sekolah. Periksa koneksi internet Anda."
                                            }
                                        }
                                    }

                                    webChromeClient = object : WebChromeClient() {
                                        override fun onProgressChanged(view: WebView?, newProgress: Int) {
                                            pageProgress = newProgress
                                        }

                                        override fun onPermissionRequest(request: PermissionRequest?) {
                                            if (request == null) return
                                            val origin = request.origin?.toString().orEmpty()
                                            if (!UrlSecurityValidator.isTrustedPortalUrl(origin)) {
                                                request.deny()
                                                return
                                            }
                                            val needsCamera = request.resources.contains(PermissionRequest.RESOURCE_VIDEO_CAPTURE)
                                            if (needsCamera && ContextCompat.checkSelfPermission(ctx, Manifest.permission.CAMERA) != PackageManager.PERMISSION_GRANTED) {
                                                pendingPermissionReq = request
                                                permLauncher.launch(arrayOf(Manifest.permission.CAMERA))
                                            } else {
                                                request.grant(request.resources)
                                            }
                                        }

                                        override fun onGeolocationPermissionsShowPrompt(
                                            origin: String?,
                                            callback: GeolocationPermissions.Callback?,
                                        ) {
                                            if (origin == null || callback == null) return
                                            if (!UrlSecurityValidator.isTrustedPortalUrl(origin)) {
                                                callback.invoke(origin, false, false)
                                                return
                                            }
                                            val fine = ContextCompat.checkSelfPermission(ctx, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
                                            if (fine) {
                                                callback.invoke(origin, true, false)
                                            } else {
                                                pendingGeoCallback = origin to callback
                                                permLauncher.launch(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION))
                                            }
                                        }

                                        override fun onShowFileChooser(
                                            webView: WebView?,
                                            callback: ValueCallback<Array<Uri>>?,
                                            params: FileChooserParams?,
                                        ): Boolean {
                                            filePathCallback?.onReceiveValue(null)
                                            filePathCallback = callback
                                            val intent = params?.createIntent() ?: Intent(Intent.ACTION_GET_CONTENT).apply {
                                                addCategory(Intent.CATEGORY_OPENABLE)
                                                type = "*/*"
                                            }
                                            fileChooserLauncher.launch(intent)
                                            return true
                                        }
                                    }

                                    setDownloadListener { url, _, contentDisposition, mimeType, _ ->
                                        if (!UrlSecurityValidator.isTrustedPortalUrl(url)) {
                                            Toast.makeText(ctx, "Unduhan dibatasi hanya untuk domain resmi sekolah.", Toast.LENGTH_SHORT).show()
                                            return@setDownloadListener
                                        }
                                        runCatching {
                                            val fileName = URLUtil.guessFileName(url, contentDisposition, mimeType)
                                            val req = DownloadManager.Request(Uri.parse(url)).apply {
                                                setTitle(fileName)
                                                setDescription("Dokumen resmi SMAN Benlutu")
                                                addRequestHeader("Cookie", CookieManager.getInstance().getCookie(url))
                                                addRequestHeader("User-Agent", settings.userAgentString)
                                                setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                                                setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, fileName)
                                            }
                                            val dm = ctx.getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager
                                            dm.enqueue(req)
                                            Toast.makeText(ctx, "Mengunduh $fileName...", Toast.LENGTH_SHORT).show()
                                        }.onFailure {
                                            runCatching { ctx.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url))) }
                                        }
                                    }

                                    webViewRef = this
                                    loadUrl(state.startUrl!!)
                                }
                            },
                        )
                    }
                }
            }
        }
    }
}
