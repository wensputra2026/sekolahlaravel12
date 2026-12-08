package com.smanbenlutu.portal.designsystem.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Typography
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.sp

object SmanBenColors {
    // Signature SMAN Benlutu Navy + Teal/Emerald + Prestigious Gold (inspired by EASN & VOXIA)
    val NavyDeep = Color(0xFF07172B)
    val BrandNavy = Color(0xFF0C2340)
    val BrandBlue = Color(0xFF155EEF)
    val BrandBlueLight = Color(0xFF2563EB)
    val BrandEmerald = Color(0xFF0F6E56)
    val BrandEmeraldBright = Color(0xFF0FA89A)
    val BrandEmeraldSoft = Color(0xFFE6F4F0)
    val BrandEmeraldDark = Color(0xFF0A4F3E)
    val BrandGold = Color(0xFFD97706)
    val BrandGoldBright = Color(0xFFF59E0B)
    val BrandGoldSoft = Color(0xFFFFF4E5)

    val SurfaceLight = Color(0xFFF3F6FA)
    val CardLight = Color(0xFFFFFFFF)
    val OutlineLight = Color(0xFFE2E8F0)

    val SurfaceDark = Color(0xFF07172B)
    val CardDark = Color(0xFF102844)
    val ElevatedDark = Color(0xFF163557)
    val OutlineDark = Color(0xFF213E60)

    val TextPrimaryLight = Color(0xFF0F172A)
    val TextSecondaryLight = Color(0xFF64748B)
    val TextPrimaryDark = Color(0xFFF1F5F9)
    val TextSecondaryDark = Color(0xFF94A3B8)

    val ErrorRed = Color(0xFFDC2626)
    val ErrorSoft = Color(0xFFFEE2E2)
    val WarningAmber = Color(0xFFD97706)
    val WarningSoft = Color(0xFFFEF3C7)
    val SuccessGreen = Color(0xFF16A34A)
    val SuccessSoft = Color(0xFFDCFCE7)
    val TealAccent = Color(0xFF0D9488)
    val IndigoAccent = Color(0xFF4F46E5)
    val PurpleAccent = Color(0xFF7C3AED)
    val SkyAccent = Color(0xFF0284C7)
    val OrangeAccent = Color(0xFFEA580C)
}

private val LightColorScheme = lightColorScheme(
    primary = SmanBenColors.BrandNavy,
    onPrimary = Color.White,
    primaryContainer = Color(0xFFE2EBF4),
    onPrimaryContainer = SmanBenColors.NavyDeep,
    secondary = SmanBenColors.BrandEmerald,
    onSecondary = Color.White,
    secondaryContainer = SmanBenColors.BrandEmeraldSoft,
    onSecondaryContainer = SmanBenColors.BrandEmeraldDark,
    tertiary = SmanBenColors.BrandGold,
    onTertiary = Color.White,
    background = SmanBenColors.SurfaceLight,
    onBackground = SmanBenColors.TextPrimaryLight,
    surface = SmanBenColors.CardLight,
    onSurface = SmanBenColors.TextPrimaryLight,
    surfaceVariant = Color(0xFFEEF3F8),
    onSurfaceVariant = SmanBenColors.TextSecondaryLight,
    outline = SmanBenColors.OutlineLight,
    error = SmanBenColors.ErrorRed,
    onError = Color.White,
)

private val DarkColorScheme = darkColorScheme(
    primary = SmanBenColors.BrandEmeraldBright,
    onPrimary = SmanBenColors.NavyDeep,
    primaryContainer = SmanBenColors.ElevatedDark,
    onPrimaryContainer = SmanBenColors.TextPrimaryDark,
    secondary = Color(0xFF34B391),
    onSecondary = Color(0xFF00382B),
    secondaryContainer = Color(0xFF0B4F3E),
    onSecondaryContainer = Color(0xFFC5F0E3),
    tertiary = SmanBenColors.BrandGoldBright,
    onTertiary = SmanBenColors.NavyDeep,
    background = SmanBenColors.SurfaceDark,
    onBackground = SmanBenColors.TextPrimaryDark,
    surface = SmanBenColors.CardDark,
    onSurface = SmanBenColors.TextPrimaryDark,
    surfaceVariant = SmanBenColors.ElevatedDark,
    onSurfaceVariant = SmanBenColors.TextSecondaryDark,
    outline = SmanBenColors.OutlineDark,
    error = Color(0xFFF87171),
    onError = SmanBenColors.NavyDeep,
)

private val SmanTypography = Typography(
    displaySmall = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Bold,
        fontSize = 32.sp,
        lineHeight = 38.sp,
        letterSpacing = (-0.5).sp,
    ),
    headlineMedium = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Bold,
        fontSize = 23.sp,
        lineHeight = 29.sp,
    ),
    headlineSmall = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Bold,
        fontSize = 19.sp,
        lineHeight = 25.sp,
    ),
    titleLarge = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Bold,
        fontSize = 17.sp,
        lineHeight = 23.sp,
    ),
    titleMedium = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.SemiBold,
        fontSize = 15.sp,
        lineHeight = 21.sp,
    ),
    titleSmall = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.SemiBold,
        fontSize = 13.5.sp,
        lineHeight = 19.sp,
    ),
    bodyLarge = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Normal,
        fontSize = 15.sp,
        lineHeight = 22.sp,
    ),
    bodyMedium = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Normal,
        fontSize = 13.5.sp,
        lineHeight = 19.sp,
    ),
    bodySmall = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Normal,
        fontSize = 12.sp,
        lineHeight = 16.sp,
    ),
    labelLarge = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.SemiBold,
        fontSize = 13.sp,
        lineHeight = 18.sp,
    ),
    labelMedium = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Medium,
        fontSize = 11.5.sp,
        lineHeight = 15.sp,
    ),
    labelSmall = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Medium,
        fontSize = 10.5.sp,
        lineHeight = 14.sp,
    ),
)

@Composable
fun SmanBenTheme(
    darkTheme: Boolean = isSystemInDarkTheme(),
    content: @Composable () -> Unit,
) {
    MaterialTheme(
        colorScheme = if (darkTheme) DarkColorScheme else LightColorScheme,
        typography = SmanTypography,
        content = content,
    )
}
