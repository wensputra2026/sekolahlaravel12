package com.smanbenlutu.portal.designsystem.components

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ColumnScope
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.RowScope
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.ArrowBack
import androidx.compose.material.icons.automirrored.rounded.MenuBook
import androidx.compose.material.icons.rounded.Apartment
import androidx.compose.material.icons.rounded.Assessment
import androidx.compose.material.icons.rounded.Assignment
import androidx.compose.material.icons.rounded.BarChart
import androidx.compose.material.icons.rounded.CalendarMonth
import androidx.compose.material.icons.rounded.Campaign
import androidx.compose.material.icons.rounded.CameraAlt
import androidx.compose.material.icons.rounded.CheckCircle
import androidx.compose.material.icons.rounded.Description
import androidx.compose.material.icons.rounded.EmojiEvents
import androidx.compose.material.icons.rounded.EventAvailable
import androidx.compose.material.icons.rounded.GridView
import androidx.compose.material.icons.rounded.Groups
import androidx.compose.material.icons.rounded.Layers
import androidx.compose.material.icons.rounded.Mail
import androidx.compose.material.icons.rounded.Person
import androidx.compose.material.icons.rounded.PersonAdd
import androidx.compose.material.icons.rounded.PhoneAndroid
import androidx.compose.material.icons.rounded.QrCodeScanner
import androidx.compose.material.icons.rounded.Security
import androidx.compose.material.icons.rounded.Settings
import androidx.compose.material.icons.rounded.Wallet
import androidx.compose.material.icons.rounded.WifiOff
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.SubcomposeAsyncImage
import coil.request.ImageRequest
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors

@Composable
fun SmanTopBar(
    title: String,
    subtitle: String? = null,
    onBack: (() -> Unit)? = null,
    leadingContent: (@Composable () -> Unit)? = null,
    actions: @Composable RowScope.() -> Unit = {},
) {
    Surface(
        color = SmanBenColors.BrandNavy,
        contentColor = Color.White,
        shadowElevation = 2.dp,
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .statusBarsPadding()
                .height(60.dp)
                .padding(horizontal = 8.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            when {
                onBack != null -> {
                    IconButton(onClick = onBack) {
                        Icon(
                            imageVector = Icons.AutoMirrored.Rounded.ArrowBack,
                            contentDescription = "Kembali",
                            tint = Color.White,
                        )
                    }
                }
                leadingContent != null -> {
                    Spacer(Modifier.width(8.dp))
                    leadingContent()
                    Spacer(Modifier.width(10.dp))
                }
                else -> Spacer(Modifier.width(10.dp))
            }

            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = title,
                    style = MaterialTheme.typography.titleLarge,
                    color = Color.White,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                )
                if (!subtitle.isNullOrBlank()) {
                    Text(
                        text = subtitle,
                        style = MaterialTheme.typography.labelSmall,
                        color = Color(0xFFFDE68A),
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                    )
                }
            }

            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(2.dp),
                content = actions,
            )
        }
    }
}

@Composable
fun SmanCard(
    modifier: Modifier = Modifier,
    onClick: (() -> Unit)? = null,
    cornerRadius: Dp = 18.dp,
    content: @Composable ColumnScope.() -> Unit,
) {
    val clickableModifier = if (onClick != null) modifier.clickable(onClick = onClick) else modifier
    Card(
        modifier = clickableModifier,
        shape = RoundedCornerShape(cornerRadius),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
        content = content,
    )
}

@Composable
fun UserAvatar(
    avatarUrl: String?,
    name: String,
    size: Dp = 52.dp,
    modifier: Modifier = Modifier,
) {
    val context = LocalContext.current
    val initials = remember(name) {
        name.trim()
            .split(Regex("\\s+"))
            .filter { it.isNotBlank() }
            .take(2)
            .joinToString("") { it.take(1).uppercase() }
            .ifBlank { "SB" }
    }

    val normalizedUrl = remember(avatarUrl) {
        val raw = avatarUrl?.trim().orEmpty()
        if (raw.isBlank()) null
        else if (raw.startsWith("http://") || raw.startsWith("https://")) raw
        else "https://smanben.sch.id/" + raw.trimStart('/')
    }

    var failed by remember(normalizedUrl) { mutableStateOf(false) }

    Box(
        modifier = modifier
            .size(size)
            .clip(CircleShape)
            .background(SmanBenColors.BrandEmeraldSoft)
            .border(2.dp, SmanBenColors.BrandGoldBright, CircleShape),
        contentAlignment = Alignment.Center,
    ) {
        if (!normalizedUrl.isNullOrBlank() && !failed) {
            SubcomposeAsyncImage(
                model = ImageRequest.Builder(context)
                    .data(normalizedUrl)
                    .crossfade(true)
                    .build(),
                contentDescription = name,
                contentScale = ContentScale.Crop,
                modifier = Modifier.fillMaxSize(),
                error = {
                    failed = true
                    InitialsAvatarContent(initials = initials, size = size)
                },
                loading = {
                    InitialsAvatarContent(initials = initials, size = size)
                },
            )
        } else {
            InitialsAvatarContent(initials = initials, size = size)
        }
    }
}

@Composable
private fun InitialsAvatarContent(initials: String, size: Dp) {
    Text(
        text = initials,
        color = SmanBenColors.BrandNavy,
        fontWeight = FontWeight.ExtraBold,
        fontSize = (size.value * 0.34f).sp,
    )
}

fun mapToneColor(tone: String): Color = when (tone.lowercase()) {
    "emerald", "success" -> SmanBenColors.BrandEmerald
    "blue" -> SmanBenColors.BrandBlue
    "gold", "amber", "warning" -> SmanBenColors.BrandGold
    "rose", "error", "red" -> SmanBenColors.ErrorRed
    "teal" -> SmanBenColors.TealAccent
    "indigo" -> SmanBenColors.IndigoAccent
    "purple" -> SmanBenColors.PurpleAccent
    "sky" -> SmanBenColors.SkyAccent
    "orange" -> SmanBenColors.OrangeAccent
    "brand", "navy" -> SmanBenColors.BrandNavy
    else -> SmanBenColors.BrandBlue
}

fun mapMenuIcon(iconKey: String): ImageVector = when (iconKey.lowercase()) {
    "calendar-check" -> Icons.Rounded.EventAvailable
    "camera" -> Icons.Rounded.CameraAlt
    "users" -> Icons.Rounded.Groups
    "user" -> Icons.Rounded.Person
    "clipboard" -> Icons.Rounded.Assignment
    "megaphone" -> Icons.Rounded.Campaign
    "user-plus" -> Icons.Rounded.PersonAdd
    "settings" -> Icons.Rounded.Settings
    "grid" -> Icons.Rounded.GridView
    "check-circle" -> Icons.Rounded.CheckCircle
    "calendar" -> Icons.Rounded.CalendarMonth
    "grade" -> Icons.Rounded.Assessment
    "layers" -> Icons.Rounded.Layers
    "shield" -> Icons.Rounded.Security
    "trophy" -> Icons.Rounded.EmojiEvents
    "document" -> Icons.Rounded.Description
    "book" -> Icons.AutoMirrored.Rounded.MenuBook
    "mail" -> Icons.Rounded.Mail
    "building" -> Icons.Rounded.Apartment
    "scan" -> Icons.Rounded.QrCodeScanner
    "chart" -> Icons.Rounded.BarChart
    "wallet" -> Icons.Rounded.Wallet
    "phone" -> Icons.Rounded.PhoneAndroid
    else -> Icons.Rounded.GridView
}

@Composable
fun KpiMetricCard(
    value: String,
    label: String,
    subtitle: String,
    icon: ImageVector,
    tint: Color,
    modifier: Modifier = Modifier,
    onClick: (() -> Unit)? = null,
) {
    SmanCard(
        modifier = modifier,
        onClick = onClick,
        cornerRadius = 16.dp,
    ) {
        Column(
            modifier = Modifier.padding(14.dp),
            verticalArrangement = Arrangement.spacedBy(8.dp),
        ) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Box(
                    modifier = Modifier
                        .size(36.dp)
                        .clip(RoundedCornerShape(10.dp))
                        .background(tint.copy(alpha = 0.13f)),
                    contentAlignment = Alignment.Center,
                ) {
                    Icon(icon, contentDescription = label, tint = tint, modifier = Modifier.size(20.dp))
                }
                Spacer(Modifier.width(10.dp))
                Text(
                    text = value,
                    style = MaterialTheme.typography.titleLarge,
                    fontWeight = FontWeight.ExtraBold,
                    color = MaterialTheme.colorScheme.onSurface,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                )
            }
            Column {
                Text(
                    text = label,
                    style = MaterialTheme.typography.labelLarge,
                    color = MaterialTheme.colorScheme.onSurface,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                )
                if (subtitle.isNotBlank()) {
                    Text(
                        text = subtitle,
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                    )
                }
            }
        }
    }
}

@Composable
fun StatMetricTile(
    value: String,
    label: String,
    icon: ImageVector,
    tint: Color,
    modifier: Modifier = Modifier,
    onClick: (() -> Unit)? = null,
) {
    KpiMetricCard(
        value = value,
        label = label,
        subtitle = "",
        icon = icon,
        tint = tint,
        modifier = modifier,
        onClick = onClick,
    )
}

@Composable
fun MenuGridTile(
    title: String,
    iconKey: String,
    toneKey: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
) {
    val accentColor = mapToneColor(toneKey)
    val icon = mapMenuIcon(iconKey)
    Column(
        modifier = modifier
            .clip(RoundedCornerShape(14.dp))
            .clickable(onClick = onClick)
            .padding(vertical = 8.dp, horizontal = 4.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
    ) {
        Box(
            modifier = Modifier
                .size(46.dp)
                .clip(RoundedCornerShape(14.dp))
                .background(accentColor.copy(alpha = 0.12f)),
            contentAlignment = Alignment.Center,
        ) {
            Icon(icon, contentDescription = title, tint = accentColor, modifier = Modifier.size(23.dp))
        }
        Spacer(Modifier.height(6.dp))
        Text(
            text = title,
            style = MaterialTheme.typography.labelMedium,
            fontWeight = FontWeight.SemiBold,
            textAlign = TextAlign.Center,
            maxLines = 2,
            lineHeight = 14.sp,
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
        shape = RoundedCornerShape(999.dp),
        color = containerColor,
    ) {
        Text(
            text = text,
            color = contentColor,
            style = MaterialTheme.typography.labelSmall,
            fontWeight = FontWeight.Bold,
            modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp),
            maxLines = 1,
            overflow = TextOverflow.Ellipsis,
        )
    }
}

@Composable
fun OfflineModeBanner(
    visible: Boolean,
    message: String = "Gagal menyinkronkan data live. Menampilkan data tersimpan lokal.",
    modifier: Modifier = Modifier,
) {
    if (!visible) return
    Surface(
        modifier = modifier.fillMaxWidth(),
        color = SmanBenColors.BrandGoldSoft,
        shape = RoundedCornerShape(12.dp),
        border = BorderStroke(1.dp, SmanBenColors.BrandGold.copy(alpha = 0.35f)),
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 12.dp, vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Icon(
                Icons.Rounded.WifiOff,
                contentDescription = null,
                tint = SmanBenColors.BrandGold,
                modifier = Modifier.size(18.dp),
            )
            Spacer(Modifier.width(8.dp))
            Text(
                text = message,
                style = MaterialTheme.typography.bodySmall,
                fontWeight = FontWeight.Medium,
                color = SmanBenColors.NavyDeep,
            )
        }
    }
}
