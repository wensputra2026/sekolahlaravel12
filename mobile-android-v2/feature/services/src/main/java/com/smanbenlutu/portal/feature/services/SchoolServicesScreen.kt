package com.smanbenlutu.portal.feature.services

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.ArrowBack
import androidx.compose.material.icons.rounded.Book
import androidx.compose.material.icons.rounded.Collections
import androidx.compose.material.icons.rounded.Computer
import androidx.compose.material.icons.rounded.ContactPhone
import androidx.compose.material.icons.rounded.Description
import androidx.compose.material.icons.rounded.HowToReg
import androidx.compose.material.icons.rounded.Language
import androidx.compose.material.icons.rounded.School
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.smanbenlutu.portal.core.common.SchoolConfig
import com.smanbenlutu.portal.designsystem.theme.SmanBenColors

private data class ServiceCardItem(
    val title: String,
    val subtitle: String,
    val url: String,
    val icon: ImageVector,
    val tint: Color,
)

@Composable
fun SchoolServicesScreen(onBack: () -> Unit) {
    val context = LocalContext.current
    val items = listOf(
        ServiceCardItem("Website Sekolah", "Profil & Berita", SchoolConfig.BASE_URL, Icons.Rounded.Language, SmanBenColors.BrandBlue),
        ServiceCardItem("PPDB Online", "Pendaftaran Siswa Baru", "${SchoolConfig.BASE_URL}ppdb", Icons.Rounded.HowToReg, SmanBenColors.BrandEmerald),
        ServiceCardItem("Perpustakaan", "Katalog & Peminjaman", "${SchoolConfig.BASE_URL}gtk/perpustakaan", Icons.Rounded.Book, SmanBenColors.BrandGold),
        ServiceCardItem("e-Learning", "Pembelajaran Daring", "${SchoolConfig.BASE_URL}siswa/materi", Icons.Rounded.School, SmanBenColors.IndigoAccent),
        ServiceCardItem("CBT", "Ujian Berbasis Komputer", SchoolConfig.CBT_URL, Icons.Rounded.Computer, SmanBenColors.ErrorRed),
        ServiceCardItem("Dokumen", "Surat & Arsip Sekolah", "${SchoolConfig.BASE_URL}unduhan", Icons.Rounded.Description, SmanBenColors.TealAccent),
        ServiceCardItem("Galeri", "Foto & Video Kegiatan", "${SchoolConfig.BASE_URL}galeri", Icons.Rounded.Collections, SmanBenColors.PurpleAccent),
        ServiceCardItem("Kontak", "Hubungi Sekolah", "${SchoolConfig.BASE_URL}kontak", Icons.Rounded.ContactPhone, SmanBenColors.BrandBlueLight),
    )

    Scaffold(
        topBar = {
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .background(Brush.horizontalGradient(listOf(SmanBenColors.NavyDeep, SmanBenColors.BrandBlue)))
                    .padding(horizontal = 8.dp, vertical = 12.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                IconButton(onClick = onBack) {
                    Icon(Icons.AutoMirrored.Rounded.ArrowBack, contentDescription = "Kembali", tint = Color.White)
                }
                Text("Layanan Sekolah", color = Color.White, fontWeight = FontWeight.Bold, fontSize = 18.sp)
            }
        }
    ) { padding ->
        LazyVerticalGrid(
            columns = GridCells.Fixed(2),
            modifier = Modifier
                .fillMaxSize()
                .padding(padding),
            contentPadding = PaddingValues(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
            horizontalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            items(items) { svc ->
                Card(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clickable {
                            context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(svc.url)))
                        },
                    shape = RoundedCornerShape(16.dp),
                    elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(16.dp),
                        horizontalAlignment = Alignment.CenterHorizontally,
                    ) {
                        Box(
                            modifier = Modifier
                                .size(50.dp)
                                .clip(RoundedCornerShape(14.dp))
                                .background(svc.tint.copy(alpha = 0.14f)),
                            contentAlignment = Alignment.Center,
                        ) {
                            Icon(svc.icon, contentDescription = svc.title, tint = svc.tint, modifier = Modifier.size(28.dp))
                        }
                        Spacer(Modifier.height(10.dp))
                        Text(svc.title, fontWeight = FontWeight.Bold, fontSize = 14.sp, textAlign = TextAlign.Center)
                        Text(svc.subtitle, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, textAlign = TextAlign.Center)
                    }
                }
            }
        }
    }
}
