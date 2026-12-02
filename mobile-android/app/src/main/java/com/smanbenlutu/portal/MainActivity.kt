package com.smanbenlutu.portal

import android.Manifest
import android.annotation.SuppressLint
import android.app.DownloadManager
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.Environment
import android.view.View
import android.webkit.CookieManager
import android.webkit.GeolocationPermissions
import android.webkit.JavascriptInterface
import android.webkit.PermissionRequest
import android.webkit.URLUtil
import android.webkit.ValueCallback
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebResourceResponse
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.ProgressBar
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import com.google.android.material.button.MaterialButton
import java.util.concurrent.Executors
import java.util.concurrent.ScheduledExecutorService
import java.util.concurrent.TimeUnit

class MainActivity : AppCompatActivity() {

    companion object {
        const val EXTRA_OPEN_URL = "open_url"
    }

    private lateinit var webView: WebView
    private lateinit var swipeRefresh: SwipeRefreshLayout
    private lateinit var progressBar: ProgressBar
    private lateinit var splashOverlay: View
    private lateinit var offlineOverlay: View
    private lateinit var updateManager: AppUpdateManager

    private var notifScheduler: ScheduledExecutorService? = null
    private var filePathCallback: ValueCallback<Array<Uri>>? = null
    private var pendingWebPermissionRequest: PermissionRequest? = null
    private var pendingGeoOrigin: String? = null
    private var pendingGeoCallback: GeolocationPermissions.Callback? = null
    private var lastBackPressedMs: Long = 0L
    private var hasLoadedOnce = false
    private var fallbackTried = false

    private val fileChooserLauncher = registerForActivityResult(
        ActivityResultContracts.StartActivityForResult()
    ) { result ->
        val uris = WebChromeClient.FileChooserParams.parseResult(result.resultCode, result.data)
        filePathCallback?.onReceiveValue(uris)
        filePathCallback = null
    }

    private val runtimePermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestMultiplePermissions()
    ) { grants ->
        val cameraGranted = grants[Manifest.permission.CAMERA] == true ||
            ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED
        pendingWebPermissionRequest?.let { req ->
            if (cameraGranted) {
                req.grant(req.resources)
            } else {
                req.deny()
                Toast.makeText(this, "Izin kamera diperlukan untuk absensi wajah.", Toast.LENGTH_SHORT).show()
            }
            pendingWebPermissionRequest = null
        }

        val locGranted = grants[Manifest.permission.ACCESS_FINE_LOCATION] == true ||
            grants[Manifest.permission.ACCESS_COARSE_LOCATION] == true ||
            ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
        pendingGeoCallback?.let { cb ->
            cb.invoke(pendingGeoOrigin, locGranted, false)
            if (!locGranted) {
                Toast.makeText(this, "Izin lokasi GPS diperlukan untuk absensi.", Toast.LENGTH_SHORT).show()
            }
            pendingGeoCallback = null
            pendingGeoOrigin = null
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)

        NotificationHelper.ensureChannel(this)
        requestNotificationPermissionIfNeeded()
        NotificationWorker.schedule(this)

        webView = findViewById(R.id.webView)
        swipeRefresh = findViewById(R.id.swipeRefresh)
        progressBar = findViewById(R.id.progressBar)
        splashOverlay = findViewById(R.id.splashOverlay)
        offlineOverlay = findViewById(R.id.offlineOverlay)
        val btnRetry = findViewById<MaterialButton>(R.id.btnRetry)

        setupWebView()
        setupBackNavigation()

        swipeRefresh.setColorSchemeResources(R.color.brand_primary)
        swipeRefresh.setOnRefreshListener {
            webView.reload()
        }

        btnRetry.setOnClickListener {
            offlineOverlay.visibility = View.GONE
            webView.reload()
        }

        updateManager = AppUpdateManager(this)
        updateManager.checkForUpdate()

        val openFromNotif = intent?.getStringExtra(EXTRA_OPEN_URL)
        val prefs = getSharedPreferences("smanben_prefs", Context.MODE_PRIVATE)
        val savedUrl = prefs.getString("last_portal_url", null)
        val hasCookies = !CookieManager.getInstance().getCookie(BuildConfig.BASE_URL).isNullOrBlank()

        val initialUrl = when {
            !openFromNotif.isNullOrBlank() && openFromNotif.startsWith(BuildConfig.BASE_URL) -> openFromNotif
            hasCookies && !savedUrl.isNullOrBlank() && savedUrl.startsWith(BuildConfig.BASE_URL) -> savedUrl
            else -> "${BuildConfig.BASE_URL}${BuildConfig.START_PATH}"
        }
        webView.loadUrl(initialUrl)
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        val target = intent.getStringExtra(EXTRA_OPEN_URL)
        if (!target.isNullOrBlank() && target.startsWith(BuildConfig.BASE_URL)) {
            webView.loadUrl(target)
        }
    }

    private fun requestNotificationPermissionIfNeeded() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            if (ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED) {
                runtimePermissionLauncher.launch(arrayOf(Manifest.permission.POST_NOTIFICATIONS))
            }
        }
    }

    private fun startForegroundNotificationPolling() {
        stopForegroundNotificationPolling()
        val scheduler = Executors.newSingleThreadScheduledExecutor()
        scheduler.scheduleWithFixedDelay({
            NotificationHelper.pollAndNotify(applicationContext)
        }, 5, 30, TimeUnit.SECONDS)
        notifScheduler = scheduler
    }

    private fun stopForegroundNotificationPolling() {
        notifScheduler?.shutdownNow()
        notifScheduler = null
    }

    inner class NativeAppBridge {
        @JavascriptInterface
        fun notify(title: String, body: String, url: String?) {
            val cleanTitle = title.ifBlank { "Portal SMAN Benlutu" }
            if (body.isBlank()) return
            val key = "js_${System.currentTimeMillis()}_${cleanTitle.hashCode()}"
            NotificationHelper.showNotification(applicationContext, key, cleanTitle, body, url)
        }
    }

    @SuppressLint("SetJavaScriptEnabled")
    private fun setupWebView() {
        val cookieManager = CookieManager.getInstance()
        cookieManager.setAcceptCookie(true)
        cookieManager.setAcceptThirdPartyCookies(webView, true)

        webView.addJavascriptInterface(NativeAppBridge(), "SMANBenApp")

        webView.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            databaseEnabled = true
            allowFileAccess = true
            allowContentAccess = true
            mediaPlaybackRequiresUserGesture = false
            setGeolocationEnabled(true)
            loadWithOverviewMode = true
            useWideViewPort = true
            builtInZoomControls = false
            displayZoomControls = false
            cacheMode = WebSettings.LOAD_DEFAULT
            userAgentString = "$userAgentString SMANBenlutuApp/${BuildConfig.VERSION_NAME}"
        }

        webView.setOnScrollChangeListener { _, _, scrollY, _, _ ->
            swipeRefresh.isEnabled = (scrollY == 0)
        }

        webView.setDownloadListener { url, userAgent, contentDisposition, mimeType, _ ->
            try {
                val fileName = URLUtil.guessFileName(url, contentDisposition, mimeType)
                val req = DownloadManager.Request(Uri.parse(url)).apply {
                    setMimeType(mimeType)
                    addRequestHeader("User-Agent", userAgent)
                    val cookies = CookieManager.getInstance().getCookie(url)
                    if (!cookies.isNullOrBlank()) {
                        addRequestHeader("Cookie", cookies)
                    }
                    setTitle(fileName)
                    setDescription("Mengunduh dokumen sekolah...")
                    setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                    setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, fileName)
                }
                val dm = getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager
                dm.enqueue(req)
                Toast.makeText(this, "Mengunduh $fileName...", Toast.LENGTH_SHORT).show()
            } catch (_: Exception) {
                startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))
            }
        }

        webView.webViewClient = object : WebViewClient() {
            override fun shouldOverrideUrlLoading(view: WebView, request: WebResourceRequest): Boolean {
                val uri = request.url ?: return false
                val scheme = uri.scheme?.lowercase() ?: ""

                if (scheme == "tel" || scheme == "mailto" || scheme == "whatsapp" || scheme == "intent") {
                    openExternal(uri)
                    return true
                }

                val baseHost = Uri.parse(BuildConfig.BASE_URL).host ?: ""
                val targetHost = uri.host ?: ""
                if (targetHost.isNotBlank() && baseHost.isNotBlank() && !targetHost.equals(baseHost, ignoreCase = true)) {
                    openExternal(uri)
                    return true
                }
                return false
            }

            override fun onReceivedHttpError(
                view: WebView,
                request: WebResourceRequest,
                errorResponse: WebResourceResponse
            ) {
                super.onReceivedHttpError(view, request, errorResponse)
                // If initial /login or /signin returns 404 (e.g. server transition), fallback cleanly to homepage
                if (request.isForMainFrame && errorResponse.statusCode == 404 && !fallbackTried) {
                    val path = request.url?.path ?: ""
                    if (path == "/app" || path == "/login" || path == "/signin") {
                        fallbackTried = true
                        view.post { view.loadUrl("${BuildConfig.BASE_URL}/") }
                    }
                }
            }

            override fun onPageFinished(view: WebView, url: String?) {
                super.onPageFinished(view, url)
                swipeRefresh.isRefreshing = false

                // Persist cookies to disk + cache for background NotificationWorker
                val cm = CookieManager.getInstance()
                cm.flush()
                val liveCookies = cm.getCookie(BuildConfig.BASE_URL).orEmpty()

                if (!url.isNullOrBlank() && url.startsWith(BuildConfig.BASE_URL)) {
                    val prefs = getSharedPreferences("smanben_prefs", Context.MODE_PRIVATE)
                    val editor = prefs.edit()
                    if (liveCookies.isNotBlank()) {
                        editor.putString("auth_cookie_cache", liveCookies)
                    }
                    val path = Uri.parse(url).path ?: ""
                    if (path.startsWith("/signin") || path.startsWith("/login") || path.startsWith("/logout")) {
                        editor.remove("last_portal_url")
                    } else if (path.startsWith("/app") || path.startsWith("/gtk") || path.startsWith("/siswa")) {
                        editor.putString("last_portal_url", url)
                    }
                    editor.apply()
                }

                if (!hasLoadedOnce) {
                    hasLoadedOnce = true
                    splashOverlay.animate().alpha(0f).setDuration(220).withEndAction {
                        splashOverlay.visibility = View.GONE
                    }.start()
                }
            }

            override fun onReceivedError(view: WebView, request: WebResourceRequest, error: WebResourceError) {
                super.onReceivedError(view, request, error)
                if (request.isForMainFrame) {
                    swipeRefresh.isRefreshing = false
                    splashOverlay.visibility = View.GONE
                    offlineOverlay.visibility = View.VISIBLE
                }
            }
        }

        webView.webChromeClient = object : WebChromeClient() {
            override fun onProgressChanged(view: WebView, newProgress: Int) {
                if (newProgress in 1..99) {
                    progressBar.visibility = View.VISIBLE
                    progressBar.progress = newProgress
                } else {
                    progressBar.visibility = View.GONE
                }
            }

            override fun onPermissionRequest(request: PermissionRequest) {
                val needsCamera = request.resources.contains(PermissionRequest.RESOURCE_VIDEO_CAPTURE)
                if (!needsCamera) {
                    request.grant(request.resources)
                    return
                }

                if (ContextCompat.checkSelfPermission(this@MainActivity, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED) {
                    request.grant(request.resources)
                } else {
                    pendingWebPermissionRequest = request
                    runtimePermissionLauncher.launch(arrayOf(Manifest.permission.CAMERA))
                }
            }

            override fun onGeolocationPermissionsShowPrompt(
                origin: String,
                callback: GeolocationPermissions.Callback
            ) {
                val hasFine = ContextCompat.checkSelfPermission(this@MainActivity, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
                val hasCoarse = ContextCompat.checkSelfPermission(this@MainActivity, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED
                if (hasFine || hasCoarse) {
                    callback.invoke(origin, true, false)
                } else {
                    pendingGeoOrigin = origin
                    pendingGeoCallback = callback
                    runtimePermissionLauncher.launch(
                        arrayOf(
                            Manifest.permission.ACCESS_FINE_LOCATION,
                            Manifest.permission.ACCESS_COARSE_LOCATION
                        )
                    )
                }
            }

            override fun onShowFileChooser(
                webView: WebView,
                filePathCallback: ValueCallback<Array<Uri>>,
                fileChooserParams: FileChooserParams
            ): Boolean {
                this@MainActivity.filePathCallback?.onReceiveValue(null)
                this@MainActivity.filePathCallback = filePathCallback
                return try {
                    fileChooserLauncher.launch(fileChooserParams.createIntent())
                    true
                } catch (_: Exception) {
                    this@MainActivity.filePathCallback = null
                    false
                }
            }
        }
    }

    private fun setupBackNavigation() {
        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                if (webView.canGoBack()) {
                    webView.goBack()
                } else {
                    val now = System.currentTimeMillis()
                    if (now - lastBackPressedMs < 2000) {
                        finish()
                    } else {
                        lastBackPressedMs = now
                        Toast.makeText(this@MainActivity, "Tekan kembali sekali lagi untuk keluar", Toast.LENGTH_SHORT).show()
                    }
                }
            }
        })
    }

    private fun openExternal(uri: Uri) {
        try {
            startActivity(Intent(Intent.ACTION_VIEW, uri))
        } catch (_: Exception) {
            Toast.makeText(this, "Tidak ada aplikasi untuk membuka tautan ini.", Toast.LENGTH_SHORT).show()
        }
    }

    override fun onResume() {
        super.onResume()
        startForegroundNotificationPolling()
    }

    override fun onPause() {
        super.onPause()
        stopForegroundNotificationPolling()
        CookieManager.getInstance().flush()
    }

    override fun onStop() {
        super.onStop()
        CookieManager.getInstance().flush()
    }

    override fun onDestroy() {
        stopForegroundNotificationPolling()
        CookieManager.getInstance().flush()
        updateManager.cleanup()
        webView.destroy()
        super.onDestroy()
    }
}
