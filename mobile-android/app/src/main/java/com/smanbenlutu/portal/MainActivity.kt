package com.smanbenlutu.portal

import android.Manifest
import android.annotation.SuppressLint
import android.app.Activity
import android.app.DownloadManager
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.location.LocationManager
import android.net.ConnectivityManager
import android.net.NetworkCapabilities
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.Environment
import android.os.PowerManager
import android.provider.MediaStore
import android.provider.Settings
import android.view.HapticFeedbackConstants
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
import android.widget.TextView
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import com.google.android.material.appbar.AppBarLayout
import com.google.android.material.appbar.MaterialToolbar
import com.google.android.material.bottomnavigation.BottomNavigationView
import com.google.android.material.bottomsheet.BottomSheetDialog
import com.google.android.material.button.MaterialButton
import com.google.android.material.floatingactionbutton.ExtendedFloatingActionButton
import com.google.android.material.progressindicator.LinearProgressIndicator
import org.json.JSONObject
import java.io.File
import java.net.HttpURLConnection
import java.net.URL
import java.util.concurrent.Executors
import java.util.concurrent.ScheduledExecutorService
import java.util.concurrent.TimeUnit

class MainActivity : AppCompatActivity() {

    companion object {
        const val EXTRA_OPEN_URL = "open_url"
    }

    private lateinit var topAppBarLayout: AppBarLayout
    private lateinit var topAppBar: MaterialToolbar
    private lateinit var bottomNavigation: BottomNavigationView
    private lateinit var bottomNavDivider: View
    private lateinit var fabQuickAction: ExtendedFloatingActionButton
    private lateinit var webView: WebView
    private lateinit var swipeRefresh: SwipeRefreshLayout
    private lateinit var progressBar: LinearProgressIndicator
    private lateinit var splashOverlay: View
    private lateinit var offlineOverlay: View
    private lateinit var offlineTitle: TextView
    private lateinit var offlineDesc: TextView
    private lateinit var updateBanner: View
    private lateinit var updateBannerText: TextView
    private lateinit var btnUpdateBanner: MaterialButton
    private lateinit var updateManager: AppUpdateManager

    private val baseHost: String by lazy { Uri.parse(BuildConfig.BASE_URL).host.orEmpty().lowercase() }
    private val bgExecutor = Executors.newSingleThreadExecutor()

    @Volatile
    private var currentWebHost: String = ""
    @Volatile
    private var currentUserName: String = ""
    @Volatile
    private var currentUserRole: String = ""
    @Volatile
    private var currentUserRoleLabel: String = ""
    @Volatile
    private var currentSchoolYear: String = ""
    @Volatile
    private var lastBootstrapFetchMs: Long = 0L

    private var notifScheduler: ScheduledExecutorService? = null
    private var filePathCallback: ValueCallback<Array<Uri>>? = null
    private var pendingCameraPhotoUri: Uri? = null
    private var pendingWebPermissionRequest: PermissionRequest? = null
    private var pendingGeoOrigin: String? = null
    private var pendingGeoCallback: GeolocationPermissions.Callback? = null
    private var lastBackPressedMs: Long = 0L
    private var lastUpdateCheckMs: Long = 0L
    private var lastGpsPromptMs: Long = 0L
    private var activeGpsAlert: AlertDialog? = null
    private var hasLoadedOnce = false
    private var fallbackTried = false
    private var isSyncingBottomNav = false
    private var lastCurrentPath: String = "/app"

    private val fileChooserLauncher = registerForActivityResult(
        ActivityResultContracts.StartActivityForResult()
    ) { result ->
        val callback = filePathCallback
        filePathCallback = null
        if (callback == null) return@registerForActivityResult

        var uris = WebChromeClient.FileChooserParams.parseResult(result.resultCode, result.data)
        if ((uris == null || uris.isEmpty()) && result.resultCode == Activity.RESULT_OK) {
            val captured = pendingCameraPhotoUri
            if (captured != null) {
                uris = arrayOf(captured)
            }
        }
        pendingCameraPhotoUri = null
        callback.onReceiveValue(uris)
    }

    private val runtimePermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestMultiplePermissions()
    ) { grants ->
        val cameraGranted = grants[Manifest.permission.CAMERA] == true ||
            ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED
        pendingWebPermissionRequest?.let { req ->
            if (cameraGranted && isTrustedOrigin(req.origin)) {
                req.grant(req.resources)
            } else {
                req.deny()
                if (!cameraGranted) {
                    showPermissionSettingsHint(
                        "Izin Kamera Diperlukan",
                        "Aktifkan izin Kamera agar Anda dapat melakukan absensi pengenalan wajah dan scan barcode."
                    )
                }
            }
            pendingWebPermissionRequest = null
        }

        val locGranted = grants[Manifest.permission.ACCESS_FINE_LOCATION] == true ||
            grants[Manifest.permission.ACCESS_COARSE_LOCATION] == true ||
            ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
        if (pendingGeoCallback != null) {
            pendingGeoCallback?.let { cb ->
                val origin = pendingGeoOrigin
                val trusted = origin != null && isTrustedOrigin(Uri.parse(origin))
                cb.invoke(origin, locGranted && trusted, false)
                if (!locGranted) {
                    showPermissionSettingsHint(
                        "Wajib Izinkan Akses Lokasi (GPS)",
                        "Aktifkan izin Lokasi agar aplikasi dapat memverifikasi radius sekolah saat absensi."
                    )
                } else {
                    promptEnableGpsIfDisabled(true)
                }
                pendingGeoCallback = null
                pendingGeoOrigin = null
            }
        } else if (grants.containsKey(Manifest.permission.ACCESS_FINE_LOCATION) || grants.containsKey(Manifest.permission.ACCESS_COARSE_LOCATION)) {
            if (!locGranted) {
                showPermissionSettingsHint(
                    "Wajib Izinkan Akses Lokasi (GPS)",
                    "Aplikasi SMAN Benlutu mewajibkan izin Lokasi agar presensi berada di area sekolah."
                )
            } else {
                promptEnableGpsIfDisabled(true)
            }
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)

        NotificationHelper.ensureChannel(this)
        requestNotificationPermissionIfNeeded()
        NotificationWorker.schedule(this)

        topAppBarLayout = findViewById(R.id.topAppBarLayout)
        topAppBar = findViewById(R.id.topAppBar)
        bottomNavigation = findViewById(R.id.bottomNavigation)
        bottomNavDivider = findViewById(R.id.bottomNavDivider)
        fabQuickAction = findViewById(R.id.fabQuickAction)
        webView = findViewById(R.id.webView)
        swipeRefresh = findViewById(R.id.swipeRefresh)
        progressBar = findViewById(R.id.progressBar)
        splashOverlay = findViewById(R.id.splashOverlay)
        offlineOverlay = findViewById(R.id.offlineOverlay)
        offlineTitle = findViewById(R.id.offlineTitle)
        offlineDesc = findViewById(R.id.offlineDesc)
        updateBanner = findViewById(R.id.updateBanner)
        updateBannerText = findViewById(R.id.updateBannerText)
        btnUpdateBanner = findViewById(R.id.btnUpdateBanner)

        val splashVersionText = findViewById<TextView>(R.id.splashVersionText)
        val offlineVersionText = findViewById<TextView>(R.id.offlineVersionText)
        val versionLabel = "Versi ${BuildConfig.VERSION_NAME} (Build ${BuildConfig.VERSION_CODE})"
        splashVersionText.text = versionLabel
        offlineVersionText.text = "SMAN BENLUTU ANDROID • $versionLabel"
        val btnRetry = findViewById<MaterialButton>(R.id.btnRetry)
        val btnGoHome = findViewById<MaterialButton>(R.id.btnGoHome)

        setupNativeMaterialShell()
        setupWebView()
        setupBackNavigation()

        swipeRefresh.setColorSchemeResources(R.color.brand_primary, R.color.brand_gold)
        swipeRefresh.setOnRefreshListener {
            if (!isNetworkConnected()) {
                swipeRefresh.isRefreshing = false
                showOfflineState(true)
            } else {
                webView.reload()
                fetchNativeBootstrapAsync(force = true)
                val now = System.currentTimeMillis()
                if (now - lastUpdateCheckMs > 60 * 1000L) {
                    lastUpdateCheckMs = now
                    updateManager.checkForUpdate(manual = false)
                }
            }
        }

        btnRetry.setOnClickListener {
            if (!isNetworkConnected()) {
                Toast.makeText(this, "Perangkat masih offline. Periksa jaringan Anda.", Toast.LENGTH_SHORT).show()
            } else {
                offlineOverlay.visibility = View.GONE
                webView.reload()
            }
        }

        btnGoHome.setOnClickListener {
            offlineOverlay.visibility = View.GONE
            navigateToPortalPath(BuildConfig.START_PATH)
        }

        updateManager = AppUpdateManager(this) { info ->
            updateBannerText.text = "Pembaruan v${info.versionName} tersedia (Saat ini v${BuildConfig.VERSION_NAME})"
            updateBanner.visibility = View.VISIBLE
        }
        btnUpdateBanner.setOnClickListener {
            updateManager.promptLatestUpdateIfAvailable()
        }
        updateBanner.setOnClickListener {
            updateManager.promptLatestUpdateIfAvailable()
        }
        updateManager.checkForUpdate(manual = false)
        lastUpdateCheckMs = System.currentTimeMillis()

        if (NotificationHelper.hasSavedSession(this)) {
            ChatSyncService.start(this)
            NotificationAlarmReceiver.schedule(this)
        }

        val initialUrl = resolveStartUrl(intent)
        syncNativeShellForUrl(initialUrl)
        webView.loadUrl(initialUrl)
    }

    private fun setupNativeMaterialShell() {
        topAppBar.setNavigationOnClickListener {
            it.performHapticFeedback(HapticFeedbackConstants.KEYBOARD_TAP)
            if (webView.canGoBack()) {
                webView.goBack()
            } else {
                navigateToPortalPath(BuildConfig.START_PATH)
            }
        }

        topAppBar.setOnMenuItemClickListener { item ->
            when (item.itemId) {
                R.id.action_quick_menu -> {
                    topAppBar.performHapticFeedback(HapticFeedbackConstants.KEYBOARD_TAP)
                    showNativeQuickMenuSheet()
                    true
                }
                R.id.action_refresh -> {
                    if (!isNetworkConnected()) {
                        showOfflineState(true)
                    } else {
                        swipeRefresh.isRefreshing = true
                        webView.reload()
                        fetchNativeBootstrapAsync(force = true)
                    }
                    true
                }
                R.id.action_gps_status -> {
                    if (hasLocationPermission() && isGpsEnabled()) {
                        Toast.makeText(this, "GPS aktif dan siap untuk absensi radius sekolah.", Toast.LENGTH_SHORT).show()
                    } else {
                        ensureLocationAndGpsReady(true)
                    }
                    true
                }
                R.id.action_check_update -> {
                    Toast.makeText(this, "Mengecek pembaruan aplikasi...", Toast.LENGTH_SHORT).show()
                    updateManager.checkForUpdate(manual = true)
                    true
                }
                else -> false
            }
        }

        bottomNavigation.setOnItemSelectedListener { item ->
            if (isSyncingBottomNav) return@setOnItemSelectedListener true
            bottomNavigation.performHapticFeedback(HapticFeedbackConstants.KEYBOARD_TAP)
            val targetPath = when (item.itemId) {
                R.id.nav_home -> "/app"
                R.id.nav_info -> "/app/informasi"
                R.id.nav_chat -> "/app/pesan"
                R.id.nav_profile -> "/app/profil"
                else -> return@setOnItemSelectedListener false
            }
            navigateToPortalPath(targetPath)
            true
        }

        bottomNavigation.setOnItemReselectedListener {
            bottomNavigation.performHapticFeedback(HapticFeedbackConstants.KEYBOARD_TAP)
            if (webView.scrollY > 12) {
                webView.evaluateJavascript("window.scrollTo({top: 0, behavior: 'smooth'});", null)
            } else {
                webView.reload()
            }
        }

        fabQuickAction.setOnClickListener {
            it.performHapticFeedback(HapticFeedbackConstants.KEYBOARD_TAP)
            val attendancePath = resolveRoleAttendancePath()
            navigateToPortalPath(attendancePath)
        }
    }

    private fun navigateToPortalPath(path: String) {
        val clean = "/" + path.trimStart('/')
        offlineOverlay.visibility = View.GONE
        val targetUrl = "${BuildConfig.BASE_URL}$clean"
        syncNativeShellForUrl(targetUrl)
        webView.loadUrl(targetUrl)
    }

    private fun resolveRoleAttendancePath(): String {
        return when (currentUserRole.lowercase()) {
            "siswa" -> "/siswa/absensi"
            "admin", "operator", "superadmin" -> "/admin/absensi/logs"
            else -> "/gtk/absensi"
        }
    }

    private fun resolveRoleSchedulePath(): String {
        return when (currentUserRole.lowercase()) {
            "siswa" -> "/siswa/jadwal"
            "admin", "operator", "superadmin" -> "/admin/master/jadwal"
            else -> "/gtk/jadwal"
        }
    }

    private fun syncNativeShellForUrl(url: String?, docTitle: String? = null) {
        if (url.isNullOrBlank()) return
        val parsed = try { Uri.parse(url) } catch (_: Exception) { null } ?: return
        val path = parsed.path.orEmpty().trimEnd('/').ifEmpty { "/" }
        lastCurrentPath = path

        val isAuthOrPublic = path.startsWith("/signin") ||
            path.startsWith("/login") ||
            path.startsWith("/logout") ||
            path.startsWith("/buka-aplikasi") ||
            path.startsWith("/download-apk") ||
            path == "/"

        if (isAuthOrPublic) {
            topAppBarLayout.visibility = View.GONE
            bottomNavigation.visibility = View.GONE
            bottomNavDivider.visibility = View.GONE
            fabQuickAction.visibility = View.GONE
            return
        }

        topAppBarLayout.visibility = View.VISIBLE
        val isChatConversation = path.startsWith("/chat")
        val showBottomBar = !isChatConversation
        bottomNavigation.visibility = if (showBottomBar) View.VISIBLE else View.GONE
        bottomNavDivider.visibility = if (showBottomBar) View.VISIBLE else View.GONE

        val rootTabId = when (path) {
            "/app" -> R.id.nav_home
            "/app/informasi" -> R.id.nav_info
            "/app/pesan" -> R.id.nav_chat
            "/app/profil" -> R.id.nav_profile
            else -> 0
        }

        if (rootTabId != 0) {
            topAppBar.navigationIcon = null
            isSyncingBottomNav = true
            if (bottomNavigation.selectedItemId != rootTabId) {
                bottomNavigation.selectedItemId = rootTabId
            }
            isSyncingBottomNav = false
        } else {
            topAppBar.setNavigationIcon(R.drawable.ic_android_back)
        }

        val resolvedTitle = resolveNativeTitle(path, docTitle)
        topAppBar.title = resolvedTitle

        val defaultSubtitle = buildString {
            if (currentUserRoleLabel.isNotBlank()) {
                append(currentUserRoleLabel)
            } else {
                append("SMA Negeri Benlutu")
            }
            if (currentSchoolYear.isNotBlank()) {
                append(" • ")
                append(currentSchoolYear.replace("Tahun Ajaran ", "TA "))
            }
        }
        topAppBar.subtitle = defaultSubtitle

        val shouldShowFab = path == "/app" && !currentUserRole.equals("admin", ignoreCase = true)
        fabQuickAction.visibility = if (shouldShowFab) View.VISIBLE else View.GONE
        if (shouldShowFab) {
            fabQuickAction.extend()
        }
    }

    private fun resolveNativeTitle(path: String, docTitle: String?): String {
        val mapped = when {
            path == "/app" -> "SMAN Benlutu"
            path == "/app/informasi" -> "Informasi Sekolah"
            path == "/app/pesan" -> "Pesan & Chat"
            path == "/app/profil" -> "Profil Saya"
            path == "/app/menu" -> "Semua Layanan"
            path.startsWith("/chat") -> "Chat Sekolah"
            path.contains("/absensi") -> "Absensi Sekolah"
            path.contains("/wajah") -> "Pendaftaran Wajah"
            path.contains("/jadwal") -> "Jadwal Pelajaran"
            path.contains("/jurnal") -> "Jurnal Mengajar"
            path.contains("/guru-wali") || path.contains("/guru_wali") -> "Guru Wali"
            path.contains("/wali-kelas") || path.contains("/wali_kelas") -> "Wali Kelas"
            path.contains("/perpustakaan") -> "Perpustakaan"
            path.contains("/erapor") || path.contains("/asesmen") -> "Penilaian & Rapor"
            path.contains("/materi") -> "Materi Belajar"
            path.contains("/perangkat") -> "Perangkat Ajar"
            path.contains("/notifications") -> "Notifikasi"
            path.contains("/activity_log") || path.contains("/aktivitas") || path.contains("/activity") -> "Riwayat Aktivitas"
            path.contains("/profil") || path.contains("/profile") -> "Profil Pengguna"
            else -> ""
        }
        if (mapped.isNotBlank()) return mapped
        val cleanDoc = docTitle.orEmpty()
            .substringBefore(" - ")
            .substringBefore(" | ")
            .trim()
        return if (cleanDoc.isNotBlank() && !cleanDoc.startsWith("http", ignoreCase = true)) {
            cleanDoc
        } else {
            "SMAN Benlutu"
        }
    }

    private fun showNativeQuickMenuSheet() {
        if (isFinishing || isDestroyed) return
        val dialog = BottomSheetDialog(this)
        val view = layoutInflater.inflate(R.layout.bottom_sheet_quick_menu, null)
        dialog.setContentView(view)

        val userName = view.findViewById<TextView>(R.id.sheetUserName)
        val userMeta = view.findViewById<TextView>(R.id.sheetUserMeta)
        val versionBadge = view.findViewById<TextView>(R.id.sheetVersionBadge)
        val gpsChip = view.findViewById<TextView>(R.id.sheetGpsChip)

        userName.text = currentUserName.ifBlank { "Portal SMAN Benlutu" }
        userMeta.text = listOf(currentUserRoleLabel, currentSchoolYear)
            .filter { it.isNotBlank() }
            .joinToString(" • ")
            .ifBlank { "Android Native Shell" }
        versionBadge.text = "v${BuildConfig.VERSION_NAME}"

        val gpsReady = hasLocationPermission() && isGpsEnabled()
        if (gpsReady) {
            gpsChip.text = "GPS Aktif • Radius Absensi Siap"
            gpsChip.setBackgroundColor(ContextCompat.getColor(this, R.color.status_success_bg))
            gpsChip.setTextColor(ContextCompat.getColor(this, R.color.status_success))
        } else {
            gpsChip.text = "GPS Belum Aktif • Ketuk Pengaturan GPS"
            gpsChip.setBackgroundColor(ContextCompat.getColor(this, R.color.status_error_bg))
            gpsChip.setTextColor(ContextCompat.getColor(this, R.color.status_error))
        }

        view.findViewById<View>(R.id.btnSheetAbsensi).setOnClickListener {
            dialog.dismiss()
            navigateToPortalPath(resolveRoleAttendancePath())
        }
        view.findViewById<View>(R.id.btnSheetJadwal).setOnClickListener {
            dialog.dismiss()
            navigateToPortalPath(resolveRoleSchedulePath())
        }
        view.findViewById<View>(R.id.btnSheetAllMenu).setOnClickListener {
            dialog.dismiss()
            navigateToPortalPath("/app/menu")
        }
        view.findViewById<View>(R.id.btnSheetChat).setOnClickListener {
            dialog.dismiss()
            navigateToPortalPath("/app/pesan")
        }
        view.findViewById<View>(R.id.btnSheetGps).setOnClickListener {
            dialog.dismiss()
            if (hasLocationPermission()) {
                try {
                    startActivity(Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS))
                } catch (_: Exception) {
                }
            } else {
                ensureLocationAndGpsReady(true)
            }
        }
        view.findViewById<View>(R.id.btnSheetUpdate).setOnClickListener {
            dialog.dismiss()
            Toast.makeText(this, "Mengecek pembaruan aplikasi...", Toast.LENGTH_SHORT).show()
            updateManager.checkForUpdate(manual = true)
        }

        dialog.show()
    }

    private fun updateChatBadge(count: Int) {
        if (isFinishing || isDestroyed) return
        if (count > 0) {
            val badge = bottomNavigation.getOrCreateBadge(R.id.nav_chat)
            badge.isVisible = true
            badge.number = count.coerceAtMost(99)
            badge.backgroundColor = ContextCompat.getColor(this, R.color.status_error)
            badge.badgeTextColor = android.graphics.Color.WHITE
        } else {
            bottomNavigation.removeBadge(R.id.nav_chat)
        }
    }

    private fun fetchNativeBootstrapAsync(force: Boolean = false) {
        val now = System.currentTimeMillis()
        if (!force && (now - lastBootstrapFetchMs) < 15_000L) return
        val cookies = CookieManager.getInstance().getCookie(BuildConfig.BASE_URL).orEmpty()
        if (cookies.isBlank()) return
        lastBootstrapFetchMs = now

        bgExecutor.execute {
            var conn: HttpURLConnection? = null
            try {
                val endpoint = URL("${BuildConfig.BASE_URL}/api/v1/bootstrap")
                conn = (endpoint.openConnection() as HttpURLConnection).apply {
                    requestMethod = "GET"
                    connectTimeout = 6000
                    readTimeout = 6000
                    useCaches = false
                    setRequestProperty("Accept", "application/json")
                    setRequestProperty("Cookie", cookies)
                    setRequestProperty("User-Agent", "SMANBenlutuApp/${BuildConfig.VERSION_NAME}")
                }
                if (conn.responseCode != HttpURLConnection.HTTP_OK) return@execute
                val body = conn.inputStream.bufferedReader().use { it.readText() }
                val json = JSONObject(body)
                if (!json.optBoolean("ok", false)) return@execute

                val userObj = json.optJSONObject("user")
                val schoolObj = json.optJSONObject("school")
                val unread = json.optInt("unread_count", 0)

                currentUserName = userObj?.optString("full_name", "").orEmpty()
                currentUserRole = userObj?.optString("active_role", "").orEmpty()
                currentUserRoleLabel = userObj?.optString("role_label", "").orEmpty()
                currentSchoolYear = schoolObj?.optString("school_year", "").orEmpty()

                runOnUiThread {
                    if (!isFinishing && !isDestroyed) {
                        updateChatBadge(unread)
                        syncNativeShellForUrl(webView.url, webView.title)
                    }
                }
            } catch (_: Exception) {
                // Silent when offline or unauthenticated
            } finally {
                conn?.disconnect()
            }
        }
    }

    /**
     * Injects a lightweight Pure Android Material 3 surface stylesheet inside the APK WebView ONLY.
     * - Strips duplicate web header & web bottom nav (now owned natively by Android MaterialToolbar & BottomNavigationView)
     * - Applies clean Android Material 3 card elevation, Roboto typography, and native touch behavior
     * - Preserves 100% of existing interactive features (GPS, Face Recognition, Forms, Charts, Chat, Modals)
     */
    private fun injectNativeAndroidSurfaceCss(view: WebView, url: String?) {
        if (!isTrustedUrl(url)) return
        val path = Uri.parse(url).path.orEmpty()
        if (path.startsWith("/signin") || path.startsWith("/login")) return

        val js = """
            (function() {
                var id = 'smanben-android-m3-shell';
                var existing = document.getElementById(id);
                if (!existing) {
                    var st = document.createElement('style');
                    st.id = id;
                    st.textContent = [
                        'html, body { font-family: Roboto, "Noto Sans", system-ui, -apple-system, sans-serif !important; -webkit-tap-highlight-color: rgba(11,61,145,0.12); -webkit-touch-callout: none; overscroll-behavior-y: contain; }',
                        'html:not(.dark) body, html:not(.dark) .bg-slate-50, html:not(.dark) .bg-gray-50 { background-color: #F3F6FB !important; }',
                        'html.dark body, html.dark .dark\\:bg-gray-950, html.dark .dark\\:bg-gray-900 { background-color: #0E131D !important; }',
                        /* Hide duplicate web header & bottom navigation (now rendered natively by Android Material 3) */
                        'header.mobile-school-header, div.mobile-school-header, #app-header, nav[aria-label="Navigasi Aplikasi Mobile"], #mobile-bottom-nav { display: none !important; }',
                        /* Reclaim redundant bottom web-bar spacing while keeping clean clearance for M3 FAB */
                        '.pb-24 { padding-bottom: 5.25rem !important; }',
                        /* Pure Android Material 3 tonal card geometry & surface feel */
                        '.mobile-surface-card, .rounded-2xl.border { border-radius: 20px !important; }',
                        'html:not(.dark) .mobile-surface-card { background: #FFFFFF !important; border: 1px solid rgba(15,23,42,0.06) !important; box-shadow: 0 1px 3px rgba(15,23,42,0.05), 0 4px 12px rgba(7,27,77,0.04) !important; }',
                        'html.dark .mobile-surface-card { background: #161D2B !important; border: 1px solid rgba(148,163,184,0.12) !important; }',
                        /* Subtle Android scrollbars & native button touch feel */
                        '::-webkit-scrollbar { width: 0px; height: 0px; }',
                        'button, a { touch-action: manipulation; }'
                    ].join('\n');
                    (document.head || document.documentElement).appendChild(st);
                }
            })();
        """.trimIndent()
        view.evaluateJavascript(js, null)
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        val deepTarget = extractTrustedDeepLink(intent)
        if (!deepTarget.isNullOrBlank()) {
            offlineOverlay.visibility = View.GONE
            syncNativeShellForUrl(deepTarget)
            webView.loadUrl(deepTarget)
        }
    }

    private fun resolveStartUrl(intent: Intent?): String {
        val deepTarget = extractTrustedDeepLink(intent)
        if (!deepTarget.isNullOrBlank()) return deepTarget

        val savedUrl = SecurePrefs.getLastPortalUrl(this)
        val hasCookies = !CookieManager.getInstance().getCookie(BuildConfig.BASE_URL).isNullOrBlank()
        if (hasCookies && !savedUrl.isNullOrBlank() && isTrustedUrl(savedUrl)) {
            return savedUrl
        }
        return "${BuildConfig.BASE_URL}${BuildConfig.START_PATH}"
    }

    private fun extractTrustedDeepLink(intent: Intent?): String? {
        val fromNotif = intent?.getStringExtra(EXTRA_OPEN_URL)
        if (!fromNotif.isNullOrBlank() && isTrustedUrl(fromNotif)) {
            return fromNotif
        }
        val dataUri = intent?.data ?: return null
        val scheme = dataUri.scheme?.lowercase().orEmpty()
        if (scheme == "https" && isTrustedOrigin(dataUri)) {
            return dataUri.toString()
        }
        if (scheme == "smanben" && dataUri.host.equals("open", ignoreCase = true)) {
            val cleanPath = dataUri.path?.trimStart('/').orEmpty().ifBlank { "app" }
            val query = dataUri.encodedQuery?.let { "?$it" }.orEmpty()
            return "${BuildConfig.BASE_URL}/$cleanPath$query"
        }
        return null
    }

    private fun isTrustedOrigin(uri: Uri?): Boolean {
        val host = uri?.host?.lowercase().orEmpty()
        return host.isNotBlank() && baseHost.isNotBlank() && host == baseHost
    }

    private fun isTrustedUrl(url: String?): Boolean {
        if (url.isNullOrBlank()) return false
        val parsed = Uri.parse(url)
        return parsed.scheme.equals("https", ignoreCase = true) && isTrustedOrigin(parsed)
    }

    private fun isNetworkConnected(): Boolean {
        val cm = getSystemService(Context.CONNECTIVITY_SERVICE) as? ConnectivityManager ?: return true
        val net = cm.activeNetwork ?: return false
        val caps = cm.getNetworkCapabilities(net) ?: return false
        return caps.hasCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET)
    }

    private fun showOfflineState(offline: Boolean) {
        if (offline) {
            offlineTitle.text = getString(R.string.offline_title)
            offlineDesc.text = getString(R.string.offline_desc)
        } else {
            offlineTitle.text = "Gagal Memuat Halaman"
            offlineDesc.text = "Server sedang sibuk atau koneksi tidak stabil. Ketuk Coba Lagi atau kembali ke Beranda."
        }
        offlineOverlay.visibility = View.VISIBLE
    }

    private fun hasLocationPermission(): Boolean {
        return ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED ||
            ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED
    }

    private fun isGpsEnabled(): Boolean {
        val lm = getSystemService(Context.LOCATION_SERVICE) as? LocationManager ?: return true
        return try {
            lm.isProviderEnabled(LocationManager.GPS_PROVIDER) || lm.isProviderEnabled(LocationManager.NETWORK_PROVIDER)
        } catch (_: Exception) {
            true
        }
    }

    private fun ensureLocationAndGpsReady(forcePrompt: Boolean = false) {
        if (isFinishing || isDestroyed) return
        if (hasLocationPermission() && isGpsEnabled()) {
            activeGpsAlert?.dismiss()
            activeGpsAlert = null
            return
        }

        val now = System.currentTimeMillis()
        if (!forcePrompt && (now - lastGpsPromptMs) < 30_000L) return
        if (activeGpsAlert?.isShowing == true) return

        if (!hasLocationPermission()) {
            val prefs = getSharedPreferences("smanben_notifs", Context.MODE_PRIVATE)
            val askedBefore = prefs.getBoolean("gps_perm_asked", false)
            val shouldShowRationale = shouldShowRequestPermissionRationale(Manifest.permission.ACCESS_FINE_LOCATION)
            if (!askedBefore || shouldShowRationale) {
                lastGpsPromptMs = now
                prefs.edit().putBoolean("gps_perm_asked", true).apply()
                runtimePermissionLauncher.launch(
                    arrayOf(
                        Manifest.permission.ACCESS_FINE_LOCATION,
                        Manifest.permission.ACCESS_COARSE_LOCATION
                    )
                )
            } else {
                lastGpsPromptMs = now
                showPermissionSettingsHint(
                    "Wajib Izinkan Akses Lokasi (GPS)",
                    "Izin Lokasi belum diaktifkan. Aplikasi mewajibkan akses GPS untuk absensi di lokasi sekolah. Ketuk Pengaturan Aplikasi lalu aktifkan Izin → Lokasi."
                )
            }
            return
        }

        promptEnableGpsIfDisabled(forcePrompt)
    }

    private fun promptEnableGpsIfDisabled(force: Boolean = false) {
        if (isGpsEnabled() || isFinishing || isDestroyed) return
        val now = System.currentTimeMillis()
        if (!force && (now - lastGpsPromptMs) < 30_000L) return
        if (activeGpsAlert?.isShowing == true) return
        lastGpsPromptMs = now
        activeGpsAlert = AlertDialog.Builder(this)
            .setTitle("Wajib Aktifkan GPS")
            .setMessage("GPS pada HP Anda belum aktif. Wajib aktifkan Layanan Lokasi (GPS) agar aplikasi SMAN Benlutu dan absensi radius sekolah dapat digunakan.")
            .setPositiveButton("Aktifkan GPS Sekarang") { _, _ ->
                try {
                    startActivity(Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS))
                } catch (_: Exception) {
                }
            }
            .setNegativeButton("Nanti", null)
            .show()
    }

    private fun showPermissionSettingsHint(title: String, message: String) {
        if (isFinishing || isDestroyed) return
        if (activeGpsAlert?.isShowing == true) return
        activeGpsAlert = AlertDialog.Builder(this)
            .setTitle(title)
            .setMessage(message)
            .setPositiveButton("Pengaturan Aplikasi") { _, _ ->
                try {
                    val intent = Intent(
                        Settings.ACTION_APPLICATION_DETAILS_SETTINGS,
                        Uri.fromParts("package", packageName, null)
                    )
                    startActivity(intent)
                } catch (_: Exception) {
                }
            }
            .setNegativeButton("Tutup", null)
            .show()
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
        }, 3, 10, TimeUnit.SECONDS)
        notifScheduler = scheduler
    }

    private fun promptBatteryOptimizationExemptionOnce() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.M) return
        val pm = getSystemService(Context.POWER_SERVICE) as? PowerManager ?: return
        if (pm.isIgnoringBatteryOptimizations(packageName)) return

        val prefs = getSharedPreferences("smanben_notifs", Context.MODE_PRIVATE)
        if (prefs.getBoolean("battery_prompt_shown", false)) return
        prefs.edit().putBoolean("battery_prompt_shown", true).apply()

        if (isFinishing || isDestroyed) return
        AlertDialog.Builder(this)
            .setTitle("Aktifkan Notifikasi Chat Latar Belakang")
            .setMessage("Agar pesan chat dari Guru, Wali Kelas, atau Siswa tetap berbunyi meski aplikasi sedang tidak dibuka, izinkan aplikasi berjalan di latar belakang tanpa pembatasan baterai.")
            .setPositiveButton("Izinkan Sekarang") { _, _ ->
                try {
                    val intent = Intent(
                        Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS,
                        Uri.parse("package:$packageName")
                    )
                    startActivity(intent)
                } catch (_: Exception) {
                }
            }
            .setNegativeButton("Nanti", null)
            .show()
    }

    private fun stopForegroundNotificationPolling() {
        notifScheduler?.shutdownNow()
        notifScheduler = null
    }

    inner class NativeAppBridge {
        @JavascriptInterface
        fun notify(title: String, body: String, url: String?) {
            if (!currentWebHost.equals(baseHost, ignoreCase = true)) return
            val cleanTitle = title.ifBlank { "SMAN Benlutu Mobile" }
            if (body.isBlank()) return
            val safeUrl = if (url.isNullOrBlank() || url.startsWith("/") || isTrustedUrl(url)) url else "/app"
            val key = "js_${System.currentTimeMillis()}_${cleanTitle.hashCode()}"
            NotificationHelper.showNotification(applicationContext, key, cleanTitle, body, safeUrl)
        }

        @JavascriptInterface
        fun isLocationPermissionGranted(): Boolean {
            return if (!currentWebHost.equals(baseHost, ignoreCase = true)) false else hasLocationPermission()
        }

        @JavascriptInterface
        fun isGpsProviderEnabled(): Boolean {
            return if (!currentWebHost.equals(baseHost, ignoreCase = true)) false else isGpsEnabled()
        }

        @JavascriptInterface
        fun isGpsReady(): Boolean {
            return if (!currentWebHost.equals(baseHost, ignoreCase = true)) false else (hasLocationPermission() && isGpsEnabled())
        }

        @JavascriptInterface
        fun requestLocationPermission() {
            if (!currentWebHost.equals(baseHost, ignoreCase = true)) return
            runOnUiThread { ensureLocationAndGpsReady(true) }
        }

        @JavascriptInterface
        fun openLocationSettings() {
            if (!currentWebHost.equals(baseHost, ignoreCase = true)) return
            runOnUiThread {
                try {
                    startActivity(Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS))
                } catch (_: Exception) {
                }
            }
        }

        @JavascriptInterface
        fun getVersionName(): String {
            return if (!currentWebHost.equals(baseHost, ignoreCase = true)) "" else BuildConfig.VERSION_NAME
        }

        @JavascriptInterface
        fun getVersionCode(): Int {
            return if (!currentWebHost.equals(baseHost, ignoreCase = true)) 0 else BuildConfig.VERSION_CODE
        }

        @JavascriptInterface
        fun checkForUpdate() {
            if (!currentWebHost.equals(baseHost, ignoreCase = true)) return
            runOnUiThread {
                Toast.makeText(this@MainActivity, "Mengecek pembaruan aplikasi...", Toast.LENGTH_SHORT).show()
                updateManager.checkForUpdate(manual = true)
            }
        }

        @JavascriptInterface
        fun openQuickMenu() {
            if (!currentWebHost.equals(baseHost, ignoreCase = true)) return
            runOnUiThread { showNativeQuickMenuSheet() }
        }

        @JavascriptInterface
        fun syncBadgeCount(count: Int) {
            if (!currentWebHost.equals(baseHost, ignoreCase = true)) return
            runOnUiThread { updateChatBadge(count) }
        }
    }

    @SuppressLint("SetJavaScriptEnabled")
    private fun setupWebView() {
        val cookieManager = CookieManager.getInstance()
        cookieManager.setAcceptCookie(true)
        cookieManager.setAcceptThirdPartyCookies(webView, false)

        webView.addJavascriptInterface(NativeAppBridge(), "SMANBenApp")

        webView.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            databaseEnabled = true
            allowFileAccess = false
            allowContentAccess = true
            mediaPlaybackRequiresUserGesture = false
            setGeolocationEnabled(true)
            loadWithOverviewMode = true
            useWideViewPort = true
            builtInZoomControls = false
            displayZoomControls = false
            cacheMode = if (isNetworkConnected()) WebSettings.LOAD_DEFAULT else WebSettings.LOAD_CACHE_ELSE_NETWORK
            userAgentString = "$userAgentString SMANBenlutuApp/${BuildConfig.VERSION_NAME}"
        }

        webView.setOnScrollChangeListener { _, _, scrollY, _, oldScrollY ->
            swipeRefresh.isEnabled = (scrollY == 0)
            if (fabQuickAction.visibility == View.VISIBLE) {
                if (scrollY > oldScrollY + 14 && fabQuickAction.isExtended) {
                    fabQuickAction.shrink()
                } else if (scrollY < oldScrollY - 14 && !fabQuickAction.isExtended) {
                    fabQuickAction.extend()
                }
            }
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
                    setDescription("Mengunduh dokumen SMA Negeri Benlutu...")
                    setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                    setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, fileName)
                }
                val dm = getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager
                dm.enqueue(req)
                Toast.makeText(this, "Mengunduh $fileName...", Toast.LENGTH_SHORT).show()
            } catch (_: Exception) {
                openExternal(Uri.parse(url))
            }
        }

        webView.webViewClient = object : WebViewClient() {
            override fun shouldOverrideUrlLoading(view: WebView, request: WebResourceRequest): Boolean {
                val uri = request.url ?: return false
                val scheme = uri.scheme?.lowercase().orEmpty()

                if (scheme == "tel" || scheme == "mailto" || scheme == "whatsapp" || scheme == "intent") {
                    openExternal(uri)
                    return true
                }

                val targetHost = uri.host.orEmpty()
                if (targetHost.isNotBlank() && baseHost.isNotBlank() && !targetHost.equals(baseHost, ignoreCase = true)) {
                    openExternal(uri)
                    return true
                }
                syncNativeShellForUrl(uri.toString())
                return false
            }

            override fun onPageCommitVisible(view: WebView, url: String?) {
                super.onPageCommitVisible(view, url)
                syncNativeShellForUrl(url, view.title)
                injectNativeAndroidSurfaceCss(view, url)
            }

            override fun onReceivedHttpError(
                view: WebView,
                request: WebResourceRequest,
                errorResponse: WebResourceResponse
            ) {
                super.onReceivedHttpError(view, request, errorResponse)
                if (request.isForMainFrame && errorResponse.statusCode == 404 && !fallbackTried) {
                    val path = request.url?.path.orEmpty()
                    if (path == "/app" || path == "/login" || path == "/signin") {
                        fallbackTried = true
                        view.post { view.loadUrl("${BuildConfig.BASE_URL}/") }
                    }
                }
            }

            override fun onPageFinished(view: WebView, url: String?) {
                super.onPageFinished(view, url)
                swipeRefresh.isRefreshing = false
                currentWebHost = url?.let { Uri.parse(it).host.orEmpty().lowercase() }.orEmpty()

                syncNativeShellForUrl(url, view.title)
                injectNativeAndroidSurfaceCss(view, url)

                val cm = CookieManager.getInstance()
                cm.flush()
                val liveCookies = cm.getCookie(BuildConfig.BASE_URL).orEmpty()

                if (isTrustedUrl(url)) {
                    val path = Uri.parse(url).path.orEmpty()
                    if (path.startsWith("/logout")) {
                        SecurePrefs.clearSession(this@MainActivity)
                        ChatSyncService.stop(this@MainActivity)
                        NotificationAlarmReceiver.cancel(this@MainActivity)
                        updateChatBadge(0)
                    } else if (path.startsWith("/signin") || path.startsWith("/login")) {
                        SecurePrefs.clearSession(this@MainActivity)
                        ChatSyncService.stop(this@MainActivity)
                        NotificationAlarmReceiver.cancel(this@MainActivity)
                        updateChatBadge(0)
                    } else {
                        if (liveCookies.isNotBlank()) {
                            SecurePrefs.saveAuthCookies(this@MainActivity, liveCookies)
                        }
                        if (path.startsWith("/app") || path.startsWith("/gtk") || path.startsWith("/siswa") || path.startsWith("/admin") || path.startsWith("/chat")) {
                            SecurePrefs.saveLastPortalUrl(this@MainActivity, url!!)
                            NotificationWorker.schedule(this@MainActivity)
                            NotificationAlarmReceiver.schedule(this@MainActivity)
                            ChatSyncService.start(this@MainActivity)
                            promptBatteryOptimizationExemptionOnce()
                            ensureLocationAndGpsReady(false)
                            fetchNativeBootstrapAsync(force = path == "/app" || path == "/app/pesan")
                        }
                    }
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
                    showOfflineState(!isNetworkConnected())
                }
            }
        }

        webView.webChromeClient = object : WebChromeClient() {
            override fun onReceivedTitle(view: WebView?, title: String?) {
                super.onReceivedTitle(view, title)
                syncNativeShellForUrl(view?.url, title)
            }

            override fun onProgressChanged(view: WebView, newProgress: Int) {
                if (newProgress in 1..99) {
                    progressBar.visibility = View.VISIBLE
                    progressBar.setProgressCompat(newProgress, true)
                } else {
                    progressBar.visibility = View.GONE
                }
            }

            override fun onPermissionRequest(request: PermissionRequest) {
                if (!isTrustedOrigin(request.origin)) {
                    request.deny()
                    return
                }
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
                if (!isTrustedOrigin(Uri.parse(origin))) {
                    callback.invoke(origin, false, false)
                    return
                }
                val hasFine = ContextCompat.checkSelfPermission(this@MainActivity, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
                val hasCoarse = ContextCompat.checkSelfPermission(this@MainActivity, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED
                if (hasFine || hasCoarse) {
                    callback.invoke(origin, true, false)
                    promptEnableGpsIfDisabled()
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
                pendingCameraPhotoUri = null

                return try {
                    val acceptTypes = fileChooserParams.acceptTypes
                        .map { it.trim().lowercase() }
                        .filter { it.isNotBlank() }
                    val acceptJoined = acceptTypes.joinToString(",")
                    val wantsImage = acceptTypes.isEmpty() || acceptJoined.contains("image") || acceptJoined.contains("*/*")

                    val contentIntent = Intent(Intent.ACTION_GET_CONTENT).apply {
                        addCategory(Intent.CATEGORY_OPENABLE)
                        type = "*/*"
                        val resolvedMimes = linkedSetOf<String>()
                        for (t in acceptTypes) {
                            when {
                                t == ".xlsx" -> resolvedMimes.add("application/vnd.openxmlformats-officedocument.spreadsheetml.sheet")
                                t == ".xls" -> resolvedMimes.add("application/vnd.ms-excel")
                                t == ".pdf" -> resolvedMimes.add("application/pdf")
                                t == ".csv" -> resolvedMimes.add("text/csv")
                                t == ".doc" -> resolvedMimes.add("application/msword")
                                t == ".docx" -> resolvedMimes.add("application/vnd.openxmlformats-officedocument.wordprocessingml.document")
                                t == ".jpg" || t == ".jpeg" -> resolvedMimes.add("image/jpeg")
                                t == ".png" -> resolvedMimes.add("image/png")
                                t.contains("/") -> resolvedMimes.add(t)
                            }
                        }
                        if (resolvedMimes.isNotEmpty() && !resolvedMimes.contains("*/*")) {
                            if (acceptJoined.contains("xls") || acceptJoined.contains("spreadsheet")) {
                                resolvedMimes.add("application/octet-stream")
                            }
                            putExtra(Intent.EXTRA_MIME_TYPES, resolvedMimes.toTypedArray())
                        }
                    }

                    val chooser = Intent(Intent.ACTION_CHOOSER).apply {
                        putExtra(Intent.EXTRA_INTENT, contentIntent)
                        putExtra(Intent.EXTRA_TITLE, "Pilih File atau Ambil Foto")
                    }

                    if (wantsImage && ContextCompat.checkSelfPermission(this@MainActivity, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED) {
                        val photoFile = File.createTempFile("smanben_cam_", ".jpg", cacheDir)
                        val photoUri = FileProvider.getUriForFile(
                            this@MainActivity,
                            "${packageName}.fileprovider",
                            photoFile
                        )
                        pendingCameraPhotoUri = photoUri
                        val cameraIntent = Intent(MediaStore.ACTION_IMAGE_CAPTURE).apply {
                            putExtra(MediaStore.EXTRA_OUTPUT, photoUri)
                            addFlags(Intent.FLAG_GRANT_WRITE_URI_PERMISSION)
                            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                        }
                        chooser.putExtra(Intent.EXTRA_INITIAL_INTENTS, arrayOf(cameraIntent))
                    }

                    fileChooserLauncher.launch(chooser)
                    true
                } catch (_: Exception) {
                    this@MainActivity.filePathCallback = null
                    pendingCameraPhotoUri = null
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
                    return
                }
                val currentPath = webView.url?.let { Uri.parse(it).path.orEmpty() }.orEmpty()
                if (currentPath.isNotBlank() && currentPath != "/app" && !currentPath.startsWith("/signin")) {
                    navigateToPortalPath(BuildConfig.START_PATH)
                    return
                }
                val now = System.currentTimeMillis()
                if (now - lastBackPressedMs < 2000) {
                    finish()
                } else {
                    lastBackPressedMs = now
                    Toast.makeText(this@MainActivity, "Tekan kembali sekali lagi untuk keluar", Toast.LENGTH_SHORT).show()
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
        fetchNativeBootstrapAsync(force = false)
        if (hasLocationPermission() && isGpsEnabled()) {
            activeGpsAlert?.dismiss()
            activeGpsAlert = null
        } else {
            val path = webView.url?.let { Uri.parse(it).path.orEmpty() }.orEmpty()
            if (path.startsWith("/app") || path.startsWith("/gtk") || path.startsWith("/siswa")) {
                ensureLocationAndGpsReady(false)
            }
        }
        val now = System.currentTimeMillis()
        if (now - lastUpdateCheckMs > 5 * 60 * 1000L) {
            lastUpdateCheckMs = now
            updateManager.checkForUpdate(manual = false)
        }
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
        bgExecutor.shutdownNow()
        CookieManager.getInstance().flush()
        updateManager.cleanup()
        webView.destroy()
        super.onDestroy()
    }
}
