package com.smanbenlutu.portal.designsystem.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Typography
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.Font
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.sp
import com.smanbenlutu.portal.core.common.AppThemeMode
import com.smanbenlutu.portal.designsystem.R

/**
 * SMAN BENLUTU MOBILE 2.0 — Centralized Visual Identity Tokens
 *
 * Identity:
 * - Navy Blue: Institutional primary identity
 * - Clean White / Soft Slate: Airy, minimal background & surface hierarchy
 * - Interactive Blue: Clear primary interactions, links, focus indicators
 * - Disciplined Semantic Colors: Success, Warning, Error, Info (never loud or gaudy)
 */
object SmanBenColors {
    // Institutional Navy
    val Navy950 = Color(0xFF071426)
    val Navy900 = Color(0xFF0B1F3A)
    val Navy800 = Color(0xFF0F2D59)
    val Navy700 = Color(0xFF163E7A)
    val NavySoft = Color(0xFFEBF1FA)

    // Interactive Blue Accent
    val AccentBlue = Color(0xFF2563EB)
    val AccentBlueDark = Color(0xFF1D4ED8)
    val AccentBlueLight = Color(0xFF60A5FA)
    val AccentBlueSoft = Color(0xFFEFF6FF)

    // Clean Neutrals (Light)
    val White = Color(0xFFFFFFFF)
    val CanvasLight = Color(0xFFF7F9FC)
    val SurfaceMutedLight = Color(0xFFF1F5F9)
    val BorderLight = Color(0xFFE2E8F0)
    val TextPrimaryLight = Color(0xFF0F172A)
    val TextSecondaryLight = Color(0xFF475569)
    val TextMutedLight = Color(0xFF64748B)

    // Clean Neutrals (Dark)
    val CanvasDark = Color(0xFF09111E)
    val SurfaceDark = Color(0xFF101C2E)
    val SurfaceElevatedDark = Color(0xFF16253C)
    val BorderDark = Color(0xFF233654)
    val TextPrimaryDark = Color(0xFFF1F5F9)
    val TextSecondaryDark = Color(0xFFCBD5E1)
    val TextMutedDark = Color(0xFF94A3B8)

    // Restrained Semantic Status
    val Success = Color(0xFF15803D)
    val SuccessLight = Color(0xFF22C55E)
    val SuccessSoft = Color(0xFFDCFCE7)
    val SuccessSoftDark = Color(0xFF143624)

    val Warning = Color(0xFFB45309)
    val WarningLight = Color(0xFFF59E0B)
    val WarningSoft = Color(0xFFFEF3C7)
    val WarningSoftDark = Color(0xFF3A2A10)

    val Error = Color(0xFFB91C1C)
    val ErrorLight = Color(0xFFEF4444)
    val ErrorSoft = Color(0xFFFEE2E2)
    val ErrorSoftDark = Color(0xFF3B1519)

    val Info = Color(0xFF0369A1)
    val InfoSoft = Color(0xFFE0F2FE)
    val InfoSoftDark = Color(0xFF102A3E)

    // Vibrant Modern Palette for Colorful Categorized Icons & Accents
    val Indigo = Color(0xFF4F46E5)
    val Purple = Color(0xFF7C3AED)
    val Teal = Color(0xFF0D9488)
    val Cyan = Color(0xFF0284C7)
    val Orange = Color(0xFFEA580C)
    val Rose = Color(0xFFE11D48)
    val Emerald = Color(0xFF059669)
    val Slate = Color(0xFF334155)
}

val PoppinsFontFamily = FontFamily(
    Font(R.font.poppins_regular, FontWeight.Normal),
    Font(R.font.poppins_medium, FontWeight.Medium),
    Font(R.font.poppins_semibold, FontWeight.SemiBold),
    Font(R.font.poppins_bold, FontWeight.Bold),
)

private val LightColorScheme = lightColorScheme(
    primary = SmanBenColors.Navy900,
    onPrimary = Color.White,
    primaryContainer = SmanBenColors.NavySoft,
    onPrimaryContainer = SmanBenColors.Navy900,
    secondary = SmanBenColors.AccentBlue,
    onSecondary = Color.White,
    secondaryContainer = SmanBenColors.AccentBlueSoft,
    onSecondaryContainer = SmanBenColors.Navy800,
    tertiary = SmanBenColors.Info,
    onTertiary = Color.White,
    tertiaryContainer = SmanBenColors.InfoSoft,
    onTertiaryContainer = SmanBenColors.Info,
    background = SmanBenColors.CanvasLight,
    onBackground = SmanBenColors.TextPrimaryLight,
    surface = SmanBenColors.White,
    onSurface = SmanBenColors.TextPrimaryLight,
    surfaceVariant = SmanBenColors.SurfaceMutedLight,
    onSurfaceVariant = SmanBenColors.TextSecondaryLight,
    outline = SmanBenColors.BorderLight,
    outlineVariant = Color(0xFFEDF2F7),
    error = SmanBenColors.Error,
    onError = Color.White,
    errorContainer = SmanBenColors.ErrorSoft,
    onErrorContainer = SmanBenColors.Error,
)

private val DarkColorScheme = darkColorScheme(
    primary = SmanBenColors.AccentBlueLight,
    onPrimary = SmanBenColors.Navy950,
    primaryContainer = SmanBenColors.Navy800,
    onPrimaryContainer = Color.White,
    secondary = SmanBenColors.AccentBlueLight,
    onSecondary = SmanBenColors.Navy950,
    secondaryContainer = SmanBenColors.SurfaceElevatedDark,
    onSecondaryContainer = Color(0xFFDBEAFE),
    tertiary = Color(0xFF38BDF8),
    onTertiary = SmanBenColors.Navy950,
    tertiaryContainer = SmanBenColors.InfoSoftDark,
    onTertiaryContainer = Color(0xFFBAE6FD),
    background = SmanBenColors.CanvasDark,
    onBackground = SmanBenColors.TextPrimaryDark,
    surface = SmanBenColors.SurfaceDark,
    onSurface = SmanBenColors.TextPrimaryDark,
    surfaceVariant = SmanBenColors.SurfaceElevatedDark,
    onSurfaceVariant = SmanBenColors.TextSecondaryDark,
    outline = SmanBenColors.BorderDark,
    outlineVariant = Color(0xFF1A2942),
    error = Color(0xFFF87171),
    onError = SmanBenColors.Navy950,
    errorContainer = SmanBenColors.ErrorSoftDark,
    onErrorContainer = Color(0xFFFECACA),
)

val SmanTypography = Typography(
    displaySmall = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.Bold,
        fontSize = 26.sp,
        lineHeight = 33.sp,
        letterSpacing = (-0.3).sp,
    ),
    headlineMedium = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.Bold,
        fontSize = 21.sp,
        lineHeight = 28.sp,
        letterSpacing = (-0.25).sp,
    ),
    headlineSmall = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.Bold,
        fontSize = 18.sp,
        lineHeight = 25.sp,
        letterSpacing = (-0.2).sp,
    ),
    titleLarge = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.SemiBold,
        fontSize = 16.sp,
        lineHeight = 23.sp,
    ),
    titleMedium = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.SemiBold,
        fontSize = 14.5.sp,
        lineHeight = 21.sp,
    ),
    titleSmall = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.SemiBold,
        fontSize = 13.sp,
        lineHeight = 18.sp,
    ),
    bodyLarge = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.Normal,
        fontSize = 14.5.sp,
        lineHeight = 22.sp,
    ),
    bodyMedium = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.Normal,
        fontSize = 13.5.sp,
        lineHeight = 20.sp,
    ),
    bodySmall = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.Normal,
        fontSize = 12.sp,
        lineHeight = 17.sp,
    ),
    labelLarge = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.SemiBold,
        fontSize = 13.sp,
        lineHeight = 18.sp,
    ),
    labelMedium = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.Medium,
        fontSize = 11.5.sp,
        lineHeight = 16.sp,
    ),
    labelSmall = TextStyle(
        fontFamily = PoppinsFontFamily,
        fontWeight = FontWeight.Medium,
        fontSize = 10.5.sp,
        lineHeight = 14.sp,
    ),
)

@Composable
fun SmanBenTheme(
    themeMode: AppThemeMode = AppThemeMode.SYSTEM,
    content: @Composable () -> Unit,
) {
    val isDark = when (themeMode) {
        AppThemeMode.DARK -> true
        AppThemeMode.LIGHT -> false
        AppThemeMode.SYSTEM -> isSystemInDarkTheme()
    }
    MaterialTheme(
        colorScheme = if (isDark) DarkColorScheme else LightColorScheme,
        typography = SmanTypography,
        shapes = SmanShapes,
        content = content,
    )
}
