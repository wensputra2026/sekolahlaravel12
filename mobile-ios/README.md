# Portal SMA Negeri Benlutu — Aplikasi iOS Native (SwiftUI)

Kode sumber native iOS Swift murni (`WKWebView` + `UNUserNotificationCenter` + Kamera & GPS + Cookie Login Permanen) untuk **GTK & Siswa SMA Negeri Benlutu** (`https://smanben.sch.id/app`).

## Cara Build di Mac / Xcode
1. Buka **Xcode** di macOS → pilih **Create New Project → iOS → App (SwiftUI)** dengan Bundle Identifier `com.smanbenlutu.portal`.
2. Ganti file Swift bawaan dengan 3 file di folder `SMANBenlutuApp/`:
   - `SMANBenlutuApp.swift`
   - `WebViewContainer.swift`
   - `NotificationPoller.swift`
3. Salin key izin (`NSCameraUsageDescription`, `NSLocationWhenInUseUsageDescription`, `NSPhotoLibraryUsageDescription`) dari `Info.plist` dan tambahkan logo sekolah ke `Assets.xcassets/AppIcon`.
4. Hubungkan akun **Apple Developer** lalu jalankan **Product → Archive** untuk distribusi via **TestFlight / App Store**.
