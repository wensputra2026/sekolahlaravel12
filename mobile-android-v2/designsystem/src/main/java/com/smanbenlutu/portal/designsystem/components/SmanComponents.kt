package com.smanbenlutu.portal.designsystem.components

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.ArrowBack
import androidx.compose.material.icons.automirrored.rounded.Assignment
import androidx.compose.material.icons.automirrored.rounded.Chat
import androidx.compose.material.icons.automirrored.rounded.FactCheck
import androidx.compose.material.icons.automirrored.rounded.KeyboardArrowRight
import androidx.compose.material.icons.automirrored.rounded.MenuBook
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors
import com.smanbenlutu.portal.designsystem.theme.SmanRadius
import com.smanbenlutu.portal.designsystem.theme.SmanSpacing

/**
 * Vibrant modern colorful tone mapper for intuitive visual grouping across modules.
 */
fun mapToneColor(tone: String?): Color = when (tone?.lowercase()) {
    "emerald", "green", "success" -> SmanBenColors.Emerald
    "blue", "brand" -> SmanBenColors.AccentBlue
    "sky", "info" -> SmanBenColors.Cyan
    "teal" -> SmanBenColors.Teal
    "indigo" -> SmanBenColors.Indigo
    "purple" -> SmanBenColors.Purple
    "gold", "amber", "warning" -> SmanBenColors.WarningLight
    "orange" -> SmanBenColors.Orange
    "rose", "red", "error" -> SmanBenColors.Rose
    else -> SmanBenColors.Navy700
}

fun mapToneGradient(tone: String?): List<Color> = when (tone?.lowercase()) {
    "emerald", "green", "success" -> listOf(Color(0xFF10B981), Color(0xFF047857))
    "blue", "brand" -> listOf(Color(0xFF3B82F6), Color(0xFF1D4ED8))
    "sky", "info" -> listOf(Color(0xFF38BDF8), Color(0xFF0284C7))
    "teal" -> listOf(Color(0xFF2DD4BF), Color(0xFF0F766E))
    "indigo" -> listOf(Color(0xFF818CF8), Color(0xFF4338CA))
    "purple" -> listOf(Color(0xFFA78BFA), Color(0xFF6D28D9))
    "gold", "amber", "warning" -> listOf(Color(0xFFFBBF24), Color(0xFFD97706))
    "orange" -> listOf(Color(0xFFFB923C), Color(0xFFEA580C))
    "rose", "red", "error" -> listOf(Color(0xFFFB7185), Color(0xFFE11D48))
    else -> listOf(Color(0xFF1E40AF), Color(0xFF0B1F3A))
}

fun mapMenuIcon(iconKey: String?): ImageVector = when (iconKey?.lowercase()) {
    "calendar-check" -> Icons.Rounded.HowToReg
    "check-circle" -> Icons.AutoMirrored.Rounded.FactCheck
    "calendar" -> Icons.Rounded.CalendarMonth
    "book" -> Icons.AutoMirrored.Rounded.MenuBook
    "grade" -> Icons.Rounded.WorkspacePremium
    "document" -> Icons.Rounded.FolderCopy
    "layers" -> Icons.Rounded.AutoStories
    "clipboard" -> Icons.AutoMirrored.Rounded.Assignment
    "users" -> Icons.Rounded.Groups
    "user" -> Icons.Rounded.Badge
    "user-plus" -> Icons.Rounded.PersonAdd
    "camera" -> Icons.Rounded.FaceRetouchingNatural
    "scan" -> Icons.Rounded.QrCodeScanner
    "megaphone" -> Icons.Rounded.Campaign
    "settings" -> Icons.Rounded.Tune
    "shield" -> Icons.Rounded.VerifiedUser
    "trophy" -> Icons.Rounded.EmojiEvents
    "chart" -> Icons.Rounded.Insights
    "mail" -> Icons.AutoMirrored.Rounded.Chat
    "building" -> Icons.Rounded.School
    "money", "wallet" -> Icons.Rounded.AccountBalanceWallet
    "phone" -> Icons.Rounded.Devices
    "history" -> Icons.Rounded.ManageHistory
    else -> Icons.Rounded.Widgets
}

/**
 * Clean institutional Top App Bar (Navy solid header or clean white surface header).
 */
@Composable
fun SmanTopBar(
    title: String,
    subtitle: String? = null,
    onBack: (() -> Unit)? = null,
    onHome: (() -> Unit)? = null,
    darkHeader: Boolean = true,
    actions: @Composable RowScope.() -> Unit = {},
) {
    val bgColor = if (darkHeader) SmanBenColors.Navy900 else MaterialTheme.colorScheme.surface
    val titleColor = if (darkHeader) Color.White else MaterialTheme.colorScheme.onSurface
    val subColor = if (darkHeader) Color.White.copy(alpha = 0.78f) else MaterialTheme.colorScheme.onSurfaceVariant

    Surface(
        color = bgColor,
        tonalElevation = 0.dp,
        shadowElevation = if (darkHeader) 0.dp else 1.dp,
    ) {
        Column {
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .statusBarsPadding()
                    .heightIn(min = 60.dp)
                    .padding(horizontal = SmanSpacing.sm, vertical = SmanSpacing.xs),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                if (onBack != null) {
                    IconButton(
                        onClick = onBack,
                        modifier = Modifier.size(SmanSpacing.touchMin),
                    ) {
                        Icon(
                            imageVector = Icons.AutoMirrored.Rounded.ArrowBack,
                            contentDescription = "Kembali",
                            tint = titleColor,
                        )
                    }
                    Spacer(Modifier.width(SmanSpacing.xxs))
                } else {
                    Spacer(Modifier.width(SmanSpacing.xxs))
                }

                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = title,
                        color = titleColor,
                        style = MaterialTheme.typography.titleLarge,
                        fontWeight = FontWeight.Bold,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                    )
                    if (!subtitle.isNullOrBlank()) {
                        Text(
                            text = subtitle,
                            color = subColor,
                            style = MaterialTheme.typography.bodySmall,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                        )
                    }
                }
                actions()
                if (onHome != null) {
                    IconButton(
                        onClick = onHome,
                        modifier = Modifier.size(SmanSpacing.touchMin),
                    ) {
                        Icon(
                            imageVector = Icons.Rounded.Home,
                            contentDescription = "Kembali ke Beranda",
                            tint = titleColor,
                        )
                    }
                }
            }
            if (!darkHeader) {
                HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.7f))
            }
        }
    }
}

/**
 * Centralized Navigation Item spec for SmanBottomBar.
 */
data class SmanNavDestination(
    val id: String,
    val label: String,
    val icon: ImageVector,
    val badgeCount: Int = 0,
)

@Composable
fun SmanBottomBar(
    items: List<SmanNavDestination>,
    selectedId: String,
    onSelect: (String) -> Unit,
) {
    Surface(
        color = MaterialTheme.colorScheme.surface,
        tonalElevation = 0.dp,
        shadowElevation = 6.dp,
    ) {
        Column {
            HorizontalDivider(color = MaterialTheme.colorScheme.outline.copy(alpha = 0.65f))
            NavigationBar(
                containerColor = MaterialTheme.colorScheme.surface,
                tonalElevation = 0.dp,
                windowInsets = NavigationBarDefaults.windowInsets,
            ) {
                items.forEach { dest ->
                    val selected = dest.id == selectedId
                    NavigationBarItem(
                        selected = selected,
                        onClick = { onSelect(dest.id) },
                        icon = {
                            if (dest.badgeCount > 0) {
                                BadgedBox(
                                    badge = {
                                        Badge(
                                            containerColor = SmanBenColors.Error,
                                            contentColor = Color.White,
                                        ) {
                                            Text(
                                                text = if (dest.badgeCount > 99) "99+" else "${dest.badgeCount}",
                                                fontSize = 10.sp,
                                            )
                                        }
                                    }
                                ) {
                                    Icon(dest.icon, contentDescription = dest.label)
                                }
                            } else {
                                Icon(dest.icon, contentDescription = dest.label)
                            }
                        },
                        label = {
                            Text(
                                text = dest.label,
                                style = MaterialTheme.typography.labelSmall,
                                fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                            )
                        },
                        colors = NavigationBarItemDefaults.colors(
                            selectedIconColor = MaterialTheme.colorScheme.primary,
                            selectedTextColor = MaterialTheme.colorScheme.primary,
                            indicatorColor = MaterialTheme.colorScheme.primaryContainer,
                            unselectedIconColor = MaterialTheme.colorScheme.onSurfaceVariant,
                            unselectedTextColor = MaterialTheme.colorScheme.onSurfaceVariant,
                        ),
                    )
                }
            }
        }
    }
}

/**
 * Clean minimal Card with consistent radius, hairline border, and restrained elevation.
 */
@Composable
fun SmanCard(
    modifier: Modifier = Modifier,
    cornerRadius: Dp = SmanRadius.lg,
    containerColor: Color = MaterialTheme.colorScheme.surface,
    borderColor: Color = MaterialTheme.colorScheme.outline,
    onClick: (() -> Unit)? = null,
    content: @Composable ColumnScope.() -> Unit,
) {
    val shape = RoundedCornerShape(cornerRadius)
    val border = BorderStroke(1.dp, borderColor.copy(alpha = 0.85f))
    if (onClick != null) {
        Card(
            onClick = onClick,
            modifier = modifier,
            shape = shape,
            colors = CardDefaults.cardColors(containerColor = containerColor),
            border = border,
            elevation = CardDefaults.cardElevation(defaultElevation = 0.dp),
            content = content,
        )
    } else {
        Card(
            modifier = modifier,
            shape = shape,
            colors = CardDefaults.cardColors(containerColor = containerColor),
            border = border,
            elevation = CardDefaults.cardElevation(defaultElevation = 0.dp),
            content = content,
        )
    }
}

@Composable
fun SmanPrimaryButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    isLoading: Boolean = false,
    icon: ImageVector? = null,
    containerColor: Color = SmanBenColors.AccentBlue,
    contentColor: Color = Color.White,
) {
    Button(
        onClick = onClick,
        enabled = enabled && !isLoading,
        modifier = modifier.heightIn(min = SmanSpacing.touchMin),
        shape = RoundedCornerShape(SmanRadius.md),
        colors = ButtonDefaults.buttonColors(
            containerColor = containerColor,
            contentColor = contentColor,
        ),
        elevation = ButtonDefaults.buttonElevation(defaultElevation = 0.dp, pressedElevation = 0.dp),
    ) {
        if (isLoading) {
            CircularProgressIndicator(
                modifier = Modifier.size(18.dp),
                strokeWidth = 2.dp,
                color = contentColor,
            )
            Spacer(Modifier.width(SmanSpacing.xs))
        } else if (icon != null) {
            Icon(icon, contentDescription = null, modifier = Modifier.size(18.dp))
            Spacer(Modifier.width(SmanSpacing.xs))
        }
        Text(text, style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
    }
}

@Composable
fun SmanSecondaryButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    icon: ImageVector? = null,
    contentColor: Color = MaterialTheme.colorScheme.primary,
) {
    OutlinedButton(
        onClick = onClick,
        enabled = enabled,
        modifier = modifier.heightIn(min = SmanSpacing.touchMin),
        shape = RoundedCornerShape(SmanRadius.md),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
        colors = ButtonDefaults.outlinedButtonColors(contentColor = contentColor),
    ) {
        if (icon != null) {
            Icon(icon, contentDescription = null, modifier = Modifier.size(18.dp))
            Spacer(Modifier.width(SmanSpacing.xs))
        }
        Text(text, style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
    }
}

@Composable
fun SmanDangerButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    icon: ImageVector? = null,
) {
    OutlinedButton(
        onClick = onClick,
        enabled = enabled,
        modifier = modifier.heightIn(min = SmanSpacing.touchMin),
        shape = RoundedCornerShape(SmanRadius.md),
        border = BorderStroke(1.dp, SmanBenColors.Error.copy(alpha = 0.4f)),
        colors = ButtonDefaults.outlinedButtonColors(
            containerColor = SmanBenColors.Error.copy(alpha = 0.06f),
            contentColor = SmanBenColors.Error,
        ),
    ) {
        if (icon != null) {
            Icon(icon, contentDescription = null, modifier = Modifier.size(18.dp))
            Spacer(Modifier.width(SmanSpacing.xs))
        }
        Text(text, style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold)
    }
}

@Composable
fun SmanTextField(
    value: String,
    onValueChange: (String) -> Unit,
    label: String,
    modifier: Modifier = Modifier,
    placeholder: String? = null,
    leadingIcon: ImageVector? = null,
    trailingContent: (@Composable () -> Unit)? = null,
    isError: Boolean = false,
    supportingText: String? = null,
    singleLine: Boolean = true,
    minLines: Int = 1,
    visualTransformation: VisualTransformation = VisualTransformation.None,
    keyboardOptions: KeyboardOptions = KeyboardOptions.Default,
    keyboardActions: KeyboardActions = KeyboardActions.Default,
) {
    OutlinedTextField(
        value = value,
        onValueChange = onValueChange,
        modifier = modifier.fillMaxWidth(),
        label = { Text(label) },
        placeholder = placeholder?.let { { Text(it) } },
        leadingIcon = leadingIcon?.let {
            { Icon(it, contentDescription = null, modifier = Modifier.size(20.dp)) }
        },
        trailingIcon = trailingContent,
        isError = isError,
        supportingText = supportingText?.let { { Text(it) } },
        singleLine = singleLine,
        minLines = minLines,
        visualTransformation = visualTransformation,
        keyboardOptions = keyboardOptions,
        keyboardActions = keyboardActions,
        shape = RoundedCornerShape(SmanRadius.md),
        colors = OutlinedTextFieldDefaults.colors(
            focusedBorderColor = SmanBenColors.AccentBlue,
            focusedLabelColor = SmanBenColors.AccentBlue,
            unfocusedBorderColor = MaterialTheme.colorScheme.outline,
        ),
    )
}

@Composable
fun SmanSectionHeader(
    title: String,
    subtitle: String? = null,
    actionText: String? = null,
    onAction: (() -> Unit)? = null,
    modifier: Modifier = Modifier,
) {
    Row(
        modifier = modifier.fillMaxWidth(),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.SpaceBetween,
    ) {
        Column(modifier = Modifier.weight(1f)) {
            Text(
                text = title,
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.onBackground,
            )
            if (!subtitle.isNullOrBlank()) {
                Text(
                    text = subtitle,
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
            }
        }
        if (!actionText.isNullOrBlank() && onAction != null) {
            TextButton(onClick = onAction) {
                Text(
                    text = actionText,
                    style = MaterialTheme.typography.labelLarge,
                    color = SmanBenColors.AccentBlue,
                    fontWeight = FontWeight.SemiBold,
                )
            }
        }
    }
}

@Composable
fun UserAvatar(
    name: String,
    avatarUrl: String?,
    size: Dp = 44.dp,
    borderColor: Color = Color.White.copy(alpha = 0.25f),
) {
    val initials = name.trim()
        .split(Regex("\\s+"))
        .filter { it.isNotBlank() }
        .take(2)
        .map { it.first().uppercaseChar() }
        .joinToString("")
        .ifBlank { "SB" }

    Box(
        modifier = Modifier
            .size(size)
            .clip(CircleShape)
            .background(SmanBenColors.Navy700)
            .border(1.5.dp, borderColor, CircleShape),
        contentAlignment = Alignment.Center,
    ) {
        if (!avatarUrl.isNullOrBlank()) {
            AsyncImage(
                model = avatarUrl,
                contentDescription = name,
                contentScale = ContentScale.Crop,
                modifier = Modifier.fillMaxSize(),
            )
        } else {
            Text(
                text = initials,
                color = Color.White,
                fontWeight = FontWeight.Bold,
                fontSize = (size.value * 0.34f).sp,
            )
        }
    }
}

@Composable
fun StatMetricTile(
    value: String,
    label: String,
    icon: ImageVector,
    tint: Color,
    subLabel: String? = null,
    onClick: (() -> Unit)? = null,
    modifier: Modifier = Modifier,
) {
    SmanCard(
        modifier = modifier,
        cornerRadius = SmanRadius.lg,
        onClick = onClick,
    ) {
        Column(
            modifier = Modifier.padding(SmanSpacing.md),
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
        ) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Box(
                    modifier = Modifier
                        .size(36.dp)
                        .clip(RoundedCornerShape(SmanRadius.sm))
                        .background(tint.copy(alpha = 0.12f)),
                    contentAlignment = Alignment.Center,
                ) {
                    Icon(icon, contentDescription = null, tint = tint, modifier = Modifier.size(19.dp))
                }
                if (onClick != null) {
                    Icon(
                        Icons.AutoMirrored.Rounded.KeyboardArrowRight,
                        contentDescription = null,
                        tint = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.size(18.dp),
                    )
                }
            }
            Text(
                text = value,
                style = MaterialTheme.typography.headlineSmall,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.onSurface,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
            )
            Text(
                text = label,
                style = MaterialTheme.typography.labelMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
            )
            if (!subLabel.isNullOrBlank()) {
                Text(
                    text = subLabel,
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant.copy(alpha = 0.8f),
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                )
            }
        }
    }
}

@Composable
fun MenuGridTile(
    title: String,
    iconKey: String,
    toneKey: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
) {
    val gradientColors = mapToneGradient(toneKey)
    val icon = mapMenuIcon(iconKey)
    Column(
        modifier = modifier
            .clip(RoundedCornerShape(SmanRadius.md))
            .clickable(onClick = onClick)
            .padding(vertical = SmanSpacing.xs, horizontal = SmanSpacing.xxs),
        horizontalAlignment = Alignment.CenterHorizontally,
    ) {
        Surface(
            modifier = Modifier.size(50.dp),
            shape = RoundedCornerShape(16.dp),
            shadowElevation = 3.dp,
            color = Color.Transparent,
        ) {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .background(Brush.linearGradient(gradientColors)),
                contentAlignment = Alignment.Center,
            ) {
                Icon(icon, contentDescription = title, tint = Color.White, modifier = Modifier.size(25.dp))
            }
        }
        Spacer(Modifier.height(7.dp))
        Text(
            text = title,
            style = MaterialTheme.typography.labelSmall,
            fontWeight = FontWeight.SemiBold,
            textAlign = TextAlign.Center,
            maxLines = 2,
            overflow = TextOverflow.Ellipsis,
            color = MaterialTheme.colorScheme.onSurface,
        )
    }
}

@Composable
fun StatusPill(
    text: String,
    containerColor: Color,
    contentColor: Color,
    modifier: Modifier = Modifier,
) {
    Surface(
        modifier = modifier,
        shape = RoundedCornerShape(SmanRadius.pill),
        color = containerColor,
    ) {
        Text(
            text = text,
            color = contentColor,
            style = MaterialTheme.typography.labelSmall,
            fontWeight = FontWeight.SemiBold,
            modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp),
            maxLines = 1,
            overflow = TextOverflow.Ellipsis,
        )
    }
}

@Composable
fun OfflineModeBanner(
    visible: Boolean,
    message: String = "Koneksi terbatas. Menampilkan data tersimpan lokal.",
    modifier: Modifier = Modifier,
) {
    if (!visible) return
    Surface(
        modifier = modifier.fillMaxWidth(),
        color = SmanBenColors.WarningSoft,
        shape = RoundedCornerShape(SmanRadius.md),
        border = BorderStroke(1.dp, SmanBenColors.Warning.copy(alpha = 0.25f)),
    ) {
        Row(
            modifier = Modifier.padding(horizontal = SmanSpacing.sm, vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Icon(
                Icons.Rounded.WifiOff,
                contentDescription = null,
                tint = SmanBenColors.Warning,
                modifier = Modifier.size(18.dp),
            )
            Spacer(Modifier.width(SmanSpacing.xs))
            Text(
                text = message,
                style = MaterialTheme.typography.bodySmall,
                fontWeight = FontWeight.Medium,
                color = SmanBenColors.Navy950,
            )
        }
    }
}

@Composable
fun SmanLoadingState(
    message: String = "Memuat data...",
    modifier: Modifier = Modifier,
) {
    Box(
        modifier = modifier
            .fillMaxWidth()
            .padding(SmanSpacing.xxl),
        contentAlignment = Alignment.Center,
    ) {
        Column(
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            CircularProgressIndicator(
                modifier = Modifier.size(32.dp),
                strokeWidth = 3.dp,
                color = SmanBenColors.AccentBlue,
            )
            Text(
                text = message,
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
        }
    }
}

@Composable
fun SmanEmptyState(
    icon: ImageVector,
    title: String,
    subtitle: String,
    actionLabel: String? = null,
    onAction: (() -> Unit)? = null,
    modifier: Modifier = Modifier,
) {
    SmanCard(modifier = modifier.fillMaxWidth()) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(SmanSpacing.xl),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.xs),
        ) {
            Box(
                modifier = Modifier
                    .size(52.dp)
                    .clip(RoundedCornerShape(SmanRadius.md))
                    .background(MaterialTheme.colorScheme.surfaceVariant),
                contentAlignment = Alignment.Center,
            ) {
                Icon(
                    icon,
                    contentDescription = null,
                    tint = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.size(26.dp),
                )
            }
            Spacer(Modifier.height(SmanSpacing.xxs))
            Text(
                text = title,
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.SemiBold,
                textAlign = TextAlign.Center,
            )
            Text(
                text = subtitle,
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                textAlign = TextAlign.Center,
            )
            if (!actionLabel.isNullOrBlank() && onAction != null) {
                Spacer(Modifier.height(SmanSpacing.xs))
                SmanSecondaryButton(text = actionLabel, onClick = onAction)
            }
        }
    }
}

@Composable
fun SmanErrorState(
    message: String,
    onRetry: () -> Unit,
    modifier: Modifier = Modifier,
) {
    SmanCard(
        modifier = modifier.fillMaxWidth(),
        borderColor = SmanBenColors.Error.copy(alpha = 0.35f),
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(SmanSpacing.lg),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(SmanSpacing.sm),
        ) {
            Icon(
                Icons.Rounded.ErrorOutline,
                contentDescription = null,
                tint = SmanBenColors.Error,
                modifier = Modifier.size(34.dp),
            )
            Text(
                text = "Gagal Memuat Data",
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.Bold,
            )
            Text(
                text = message,
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                textAlign = TextAlign.Center,
            )
            SmanPrimaryButton(
                text = "Coba Lagi",
                icon = Icons.Rounded.Refresh,
                onClick = onRetry,
            )
        }
    }
}

@Composable
fun SmanConfirmDialog(
    title: String,
    message: String,
    confirmLabel: String,
    dismissLabel: String = "Batal",
    isDestructive: Boolean = false,
    onConfirm: () -> Unit,
    onDismiss: () -> Unit,
) {
    AlertDialog(
        onDismissRequest = onDismiss,
        shape = RoundedCornerShape(SmanRadius.lg),
        title = {
            Text(title, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
        },
        text = {
            Text(message, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        },
        confirmButton = {
            Button(
                onClick = onConfirm,
                shape = RoundedCornerShape(SmanRadius.sm),
                colors = ButtonDefaults.buttonColors(
                    containerColor = if (isDestructive) SmanBenColors.Error else SmanBenColors.AccentBlue,
                ),
            ) {
                Text(confirmLabel)
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) {
                Text(dismissLabel)
            }
        },
    )
}
