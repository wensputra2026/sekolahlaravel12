package com.smanbenlutu.portal.feature.auth

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.KeyboardArrowRight
import androidx.compose.material.icons.automirrored.rounded.Login
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.focus.FocusDirection
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalFocusManager
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.designsystem.R as DesignR
import com.smanbenlutu.portal.designsystem.components.*
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing
import kotlinx.coroutines.delay

@Composable
fun SplashScreen(
    onAuthenticated: (needsRolePicker: Boolean) -> Unit,
    onUnauthenticated: () -> Unit,
    viewModel: AuthViewModel = hiltViewModel(),
) {
    LaunchedEffect(Unit) {
        delay(280)
        viewModel.checkExistingSession(
            onAuthenticated = onAuthenticated,
            onUnauthenticated = onUnauthenticated,
        )
    }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(SmanBenColors.Navy900)
            .systemBarsPadding(),
        contentAlignment = Alignment.Center,
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = SmanSpacing.xxl),
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            Surface(
                modifier = Modifier.size(96.dp),
                shape = RoundedCornerShape(SmanRadius.xl),
                color = Color.White,
            ) {
                Image(
                    painter = painterResource(id = DesignR.drawable.school_logo),
                    contentDescription = SchoolConfig.SCHOOL_NAME,
                    modifier = Modifier
                        .fillMaxSize()
                        .padding(14.dp),
                )
            }
            Spacer(Modifier.height(SmanSpacing.lg))
            Text(
                text = SchoolConfig.SCHOOL_NAME,
                color = Color.White,
                style = MaterialTheme.typography.headlineSmall,
                fontWeight = FontWeight.Bold,
                textAlign = TextAlign.Center,
            )
            Spacer(Modifier.height(SmanSpacing.xxs))
            Text(
                text = SchoolConfig.SCHOOL_MOTTO,
                color = Color.White.copy(alpha = 0.72f),
                style = MaterialTheme.typography.bodyMedium,
                textAlign = TextAlign.Center,
            )
            Spacer(Modifier.height(SmanSpacing.xxl))
            CircularProgressIndicator(
                modifier = Modifier.size(26.dp),
                strokeWidth = 2.5.dp,
                color = SmanBenColors.AccentBlueLight,
            )
        }

        Text(
            text = "Portal Resmi • v${SchoolConfig.APP_VERSION_NAME}",
            color = Color.White.copy(alpha = 0.55f),
            style = MaterialTheme.typography.labelSmall,
            modifier = Modifier
                .align(Alignment.BottomCenter)
                .padding(bottom = SmanSpacing.xl),
        )
    }
}

@Composable
fun LoginScreen(
    initialNotice: String? = null,
    onLoginSuccess: (needsRolePicker: Boolean) -> Unit,
    onOpenPublicPortal: () -> Unit = {},
    viewModel: AuthViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()
    val focusManager = LocalFocusManager.current
    var loginInput by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var passwordVisible by remember { mutableStateOf(false) }
    var rememberSession by remember { mutableStateOf(true) }

    val submitLogin = {
        focusManager.clearFocus()
        viewModel.login(loginInput, password, rememberSession, onLoginSuccess)
    }

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState()),
        ) {
            // Minimalist Institutional Navy Identity Header
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .background(SmanBenColors.Navy900)
                    .statusBarsPadding()
                    .padding(horizontal = SmanSpacing.xl, vertical = SmanSpacing.xxl),
                horizontalAlignment = Alignment.CenterHorizontally,
            ) {
                Surface(
                    modifier = Modifier.size(72.dp),
                    shape = RoundedCornerShape(SmanRadius.lg),
                    color = Color.White,
                ) {
                    Image(
                        painter = painterResource(id = DesignR.drawable.school_logo),
                        contentDescription = SchoolConfig.SCHOOL_NAME,
                        modifier = Modifier
                            .fillMaxSize()
                            .padding(10.dp),
                    )
                }
                Spacer(Modifier.height(SmanSpacing.md))
                Text(
                    text = SchoolConfig.SCHOOL_NAME,
                    color = Color.White,
                    style = MaterialTheme.typography.headlineSmall,
                    fontWeight = FontWeight.Bold,
                    textAlign = TextAlign.Center,
                )
                Spacer(Modifier.height(SmanSpacing.xxs))
                Text(
                    text = "Portal Akademik & Layanan GTK • Siswa",
                    color = Color.White.copy(alpha = 0.78f),
                    style = MaterialTheme.typography.bodySmall,
                    textAlign = TextAlign.Center,
                )
            }

            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = SmanSpacing.lg, vertical = SmanSpacing.lg),
                verticalArrangement = Arrangement.spacedBy(SmanSpacing.md),
            ) {
                if (!initialNotice.isNullOrBlank()) {
                    Surface(
                        color = SmanBenColors.InfoSoft,
                        shape = RoundedCornerShape(SmanRadius.md),
                        border = BorderStroke(1.dp, SmanBenColors.Info.copy(alpha = 0.25f)),
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Row(
                            modifier = Modifier.padding(SmanSpacing.sm),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Icon(Icons.Rounded.Info, contentDescription = null, tint = SmanBenColors.Info, modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(SmanSpacing.xs))
                            Text(initialNotice, style = MaterialTheme.typography.bodySmall, color = SmanBenColors.Navy950)
                        }
                    }
                }

                SmanCard(modifier = Modifier.fillMaxWidth()) {
                    Column(
                        modifier = Modifier.padding(SmanSpacing.lg),
                        verticalArrangement = Arrangement.spacedBy(SmanSpacing.md),
                    ) {
                        Column(verticalArrangement = Arrangement.spacedBy(SmanSpacing.xxs)) {
                            Text(
                                text = "Masuk ke Akun Anda",
                                style = MaterialTheme.typography.titleLarge,
                                fontWeight = FontWeight.Bold,
                            )
                            Text(
                                text = "Gunakan akun resmi sekolah (Email, Username, NIP, atau NISN).",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }

                        state.errorMessage?.let { err ->
                            Surface(
                                color = SmanBenColors.ErrorSoft,
                                shape = RoundedCornerShape(SmanRadius.sm),
                                border = BorderStroke(1.dp, SmanBenColors.Error.copy(alpha = 0.25f)),
                                modifier = Modifier.fillMaxWidth(),
                            ) {
                                Row(
                                    modifier = Modifier.padding(SmanSpacing.sm),
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Icon(Icons.Rounded.ErrorOutline, contentDescription = null, tint = SmanBenColors.Error, modifier = Modifier.size(18.dp))
                                    Spacer(Modifier.width(SmanSpacing.xs))
                                    Text(
                                        text = err,
                                        color = SmanBenColors.Error,
                                        style = MaterialTheme.typography.bodySmall,
                                        fontWeight = FontWeight.Medium,
                                    )
                                }
                            }
                        }

                        SmanTextField(
                            value = loginInput,
                            onValueChange = {
                                loginInput = it
                                if (state.errorMessage != null) viewModel.clearError()
                            },
                            label = "Email / Username / NISN / NIP",
                            placeholder = "Contoh: 0081234567 atau nama@smanben.sch.id",
                            leadingIcon = Icons.Rounded.Person,
                            keyboardOptions = KeyboardOptions(
                                keyboardType = KeyboardType.Email,
                                imeAction = ImeAction.Next,
                            ),
                            keyboardActions = KeyboardActions(
                                onNext = { focusManager.moveFocus(FocusDirection.Down) }
                            ),
                        )

                        SmanTextField(
                            value = password,
                            onValueChange = {
                                password = it
                                if (state.errorMessage != null) viewModel.clearError()
                            },
                            label = "Kata Sandi",
                            leadingIcon = Icons.Rounded.Lock,
                            visualTransformation = if (passwordVisible) VisualTransformation.None else PasswordVisualTransformation(),
                            trailingContent = {
                                IconButton(onClick = { passwordVisible = !passwordVisible }) {
                                    Icon(
                                        imageVector = if (passwordVisible) Icons.Rounded.VisibilityOff else Icons.Rounded.Visibility,
                                        contentDescription = if (passwordVisible) "Sembunyikan sandi" else "Tampilkan sandi",
                                    )
                                }
                            },
                            keyboardOptions = KeyboardOptions(
                                keyboardType = KeyboardType.Password,
                                imeAction = ImeAction.Done,
                            ),
                            keyboardActions = KeyboardActions(
                                onDone = { submitLogin() }
                            ),
                        )

                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.SpaceBetween,
                        ) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Checkbox(
                                    checked = rememberSession,
                                    onCheckedChange = { rememberSession = it },
                                    colors = CheckboxDefaults.colors(checkedColor = SmanBenColors.AccentBlue),
                                )
                                Text(
                                    text = "Simpan sesi di perangkat ini",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                        }

                        SmanPrimaryButton(
                            text = if (state.isLoading) "Memverifikasi..." else "Masuk Portal",
                            icon = Icons.AutoMirrored.Rounded.Login,
                            isLoading = state.isLoading,
                            onClick = submitLogin,
                            modifier = Modifier.fillMaxWidth(),
                        )
                    }
                }

                // Public Information access (guest/parent friendly)
                SmanSecondaryButton(
                    text = "Lihat Informasi & Layanan Publik Sekolah",
                    icon = Icons.Rounded.Public,
                    onClick = onOpenPublicPortal,
                    modifier = Modifier.fillMaxWidth(),
                )

                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(top = SmanSpacing.xs, bottom = SmanSpacing.lg),
                    horizontalArrangement = Arrangement.Center,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Icon(
                        Icons.Rounded.VerifiedUser,
                        contentDescription = null,
                        tint = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.size(14.dp),
                    )
                    Spacer(Modifier.width(6.dp))
                    Text(
                        text = "Koneksi Terenkripsi HTTPS • ${SchoolConfig.SCHOOL_SHORT_NAME} v${SchoolConfig.APP_VERSION_NAME}",
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                }
            }
        }
    }
}

@Composable
fun RoleSelectionScreen(
    onRoleConfirmed: () -> Unit,
    onBack: (() -> Unit)? = null,
    viewModel: AuthViewModel = hiltViewModel(),
) {
    val state by viewModel.uiState.collectAsStateWithLifecycle()

    LaunchedEffect(Unit) {
        viewModel.loadRoles()
    }

    val activeSlug = state.session?.user?.activeRole.orEmpty()

    Scaffold(
        topBar = {
            SmanTopBar(
                title = "Pilih Peran Aktif",
                subtitle = state.session?.user?.name ?: "Akun Multi-Peran",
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
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            Text(
                text = "Pilih peran kerja yang ingin Anda gunakan saat ini. Dasbor dan menu akan menyesuaikan secara otomatis.",
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )

            state.errorMessage?.let { err ->
                SmanErrorState(message = err, onRetry = { viewModel.loadRoles() })
            }

            if (state.isLoading && state.availableRoles.isEmpty()) {
                SmanLoadingState("Memuat daftar peran...")
            } else {
                state.availableRoles.forEach { role ->
                    val isCurrent = role.slug.equals(activeSlug, ignoreCase = true)
                    SmanCard(
                        modifier = Modifier.fillMaxWidth(),
                        borderColor = if (isCurrent) SmanBenColors.AccentBlue else MaterialTheme.colorScheme.outline,
                        onClick = { viewModel.selectRole(role.slug, onRoleConfirmed) },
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
                                    .background(
                                        if (isCurrent) SmanBenColors.AccentBlueSoft else MaterialTheme.colorScheme.surfaceVariant
                                    ),
                                contentAlignment = Alignment.Center,
                            ) {
                                Icon(
                                    imageVector = if (isCurrent) Icons.Rounded.VerifiedUser else Icons.Rounded.Badge,
                                    contentDescription = null,
                                    tint = if (isCurrent) SmanBenColors.AccentBlue else SmanBenColors.Navy800,
                                )
                            }
                            Spacer(Modifier.width(SmanSpacing.sm))
                            Column(modifier = Modifier.weight(1f)) {
                                Text(
                                    text = role.label,
                                    style = MaterialTheme.typography.titleMedium,
                                    fontWeight = FontWeight.SemiBold,
                                )
                                Text(
                                    text = if (isCurrent) "Peran sedang aktif" else "Ketuk untuk beralih ke peran ini",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = if (isCurrent) SmanBenColors.AccentBlue else MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                            if (isCurrent) {
                                StatusPill(
                                    text = "Aktif",
                                    containerColor = SmanBenColors.AccentBlueSoft,
                                    contentColor = SmanBenColors.AccentBlue,
                                )
                            } else {
                                Icon(
                                    Icons.AutoMirrored.Rounded.KeyboardArrowRight,
                                    contentDescription = null,
                                    tint = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}
