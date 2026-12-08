package com.smanbenlutu.portal.designsystem.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

object SmanBenColors {
    val NavyDeep = Color(0xFF071B4D)
    val BrandBlue = Color(0xFF0B3D91)
    val BrandBlueLight = Color(0xFF1D4ED8)
    val BrandEmerald = Color(0xFF16A34A)
    val BrandEmeraldDark = Color(0xFF15803D)
    val BrandGold = Color(0xFFF59E0B)
    val BrandGoldSoft = Color(0xFFFEF3C7)
    val SurfaceLight = Color(0xFFF4F7FB)
    val CardLight = Color(0xFFFFFFFF)
    val SurfaceDark = Color(0xFF0B1120)
    val CardDark = Color(0xFF111827)
    val TextPrimaryLight = Color(0xFF0F172A)
    val TextSecondaryLight = Color(0xFF64748B)
    val TextPrimaryDark = Color(0xFFF8FAFC)
    val TextSecondaryDark = Color(0xFF94A3B8)
    val ErrorRed = Color(0xFFDC2626)
    val WarningAmber = Color(0xFFD97706)
    val TealAccent = Color(0xFF0D9488)
    val IndigoAccent = Color(0xFF4F46E5)
    val PurpleAccent = Color(0xFF7C3AED)
}

private val LightColorScheme = lightColorScheme(
    primary = SmanBenColors.BrandBlue,
    onPrimary = Color.White,
    primaryContainer = Color(0xFFDBEAFE),
    onPrimaryContainer = SmanBenColors.NavyDeep,
    secondary = SmanBenColors.BrandEmerald,
    onSecondary = Color.White,
    tertiary = SmanBenColors.BrandGold,
    background = SmanBenColors.SurfaceLight,
    onBackground = SmanBenColors.TextPrimaryLight,
    surface = SmanBenColors.CardLight,
    onSurface = SmanBenColors.TextPrimaryLight,
    surfaceVariant = Color(0xFFE2E8F0),
    onSurfaceVariant = SmanBenColors.TextSecondaryLight,
    error = SmanBenColors.ErrorRed,
)

private val DarkColorScheme = darkColorScheme(
    primary = Color(0xFF60A5FA),
    onPrimary = SmanBenColors.NavyDeep,
    primaryContainer = SmanBenColors.BrandBlue,
    onPrimaryContainer = Color.White,
    secondary = Color(0xFF4ADE80),
    onSecondary = Color(0xFF052E16),
    tertiary = SmanBenColors.BrandGold,
    background = SmanBenColors.SurfaceDark,
    onBackground = SmanBenColors.TextPrimaryDark,
    surface = SmanBenColors.CardDark,
    onSurface = SmanBenColors.TextPrimaryDark,
    surfaceVariant = Color(0xFF1E293B),
    onSurfaceVariant = SmanBenColors.TextSecondaryDark,
    error = Color(0xFFF87171),
)

@Composable
fun SmanBenTheme(
    darkTheme: Boolean = isSystemInDarkTheme(),
    content: @Composable () -> Unit,
) {
    MaterialTheme(
        colorScheme = if (darkTheme) DarkColorScheme else LightColorScheme,
        content = content,
    )
}
