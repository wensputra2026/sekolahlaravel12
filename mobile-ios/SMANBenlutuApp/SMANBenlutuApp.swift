import SwiftUI
import UserNotifications
import Network
import AVFoundation
import CoreLocation

@main
struct SMANBenlutuApp: App {
    @UIApplicationDelegateAdaptor(AppDelegate.self) var appDelegate
    @StateObject private var poller = NotificationPoller.shared
    @Environment(\.scenePhase) private var scenePhase

    var body: some Scene {
        WindowGroup {
            ContentView()
                .onAppear {
                    poller.requestPermissionAndStart()
                }
                .onChange(of: scenePhase) { newPhase in
                    switch newPhase {
                    case .active:
                        poller.resumeForegroundPolling()
                    case .background, .inactive:
                        // Patuh pada batasan OS iOS: hentikan Timer saat tidak di foreground.
                        // Pengiriman notifikasi saat aplikasi tertutup memerlukan APNs atau BGAppRefreshTask (best-effort OS).
                        poller.pauseForegroundPolling()
                    @unknown default:
                        break
                    }
                }
        }
    }
}

final class AppDelegate: NSObject, UIApplicationDelegate, UNUserNotificationCenterDelegate {
    func application(
        _ application: UIApplication,
        didFinishLaunchingWithOptions launchOptions: [UIApplication.LaunchOptionsKey: Any]? = nil
    ) -> Bool {
        UNUserNotificationCenter.current().delegate = self
        return true
    }

    // Tampilkan banner + bunyi jelas saat aplikasi sedang terbuka (foreground)
    func userNotificationCenter(
        _ center: UNUserNotificationCenter,
        willPresent notification: UNNotification,
        withCompletionHandler completionHandler: @escaping (UNNotificationPresentationOptions) -> Void
    ) {
        completionHandler([.banner, .sound, .badge, .list])
    }

    func userNotificationCenter(
        _ center: UNUserNotificationCenter,
        didReceive response: UNNotificationResponse,
        withCompletionHandler completionHandler: @escaping () -> Void
    ) {
        if let urlStr = response.notification.request.content.userInfo["open_url"] as? String {
            NotificationCenter.default.post(name: .openPortalUrl, object: urlStr)
        }
        completionHandler()
    }
}

extension Notification.Name {
    static let openPortalUrl = Notification.Name("SMANBenlutuOpenPortalUrl")
}

final class NetworkMonitor: ObservableObject {
    @Published var isConnected: Bool = true
    private let monitor = NWPathMonitor()
    private let queue = DispatchQueue(label: "id.sch.smanben.ios.netmonitor")

    init() {
        monitor.pathUpdateHandler = { [weak self] path in
            DispatchQueue.main.async {
                self?.isConnected = (path.status == .satisfied)
            }
        }
        monitor.start(queue: queue)
    }

    deinit {
        monitor.cancel()
    }
}

final class PermissionCoordinator: NSObject, ObservableObject, CLLocationManagerDelegate {
    @Published var permissionAlertTitle: String?
    @Published var permissionAlertMessage: String?
    private let locationManager = CLLocationManager()

    override init() {
        super.init()
        locationManager.delegate = self
    }

    func verifyCameraAndLocationIfNeeded() {
        let camStatus = AVCaptureDevice.authorizationStatus(for: .video)
        if camStatus == .denied || camStatus == .restricted {
            permissionAlertTitle = "Izin Kamera Diperlukan"
            permissionAlertMessage = "Aktifkan izin Kamera di Pengaturan iOS agar fitur absensi wajah dan dokumentasi berfungsi."
            return
        }

        let locStatus = locationManager.authorizationStatus
        if locStatus == .denied || locStatus == .restricted {
            permissionAlertTitle = "Izin Lokasi GPS Diperlukan"
            permissionAlertMessage = "Aktifkan izin Lokasi di Pengaturan iOS agar verifikasi radius absensi sekolah akurat."
        }
    }
}

struct ShareSheet: UIViewControllerRepresentable {
    let activityItems: [Any]

    func makeUIViewController(context: Context) -> UIActivityViewController {
        UIActivityViewController(activityItems: activityItems, applicationActivities: nil)
    }

    func updateUIViewController(_ uiViewController: UIActivityViewController, context: Context) {}
}

struct ContentView: View {
    @StateObject private var webStore = WebViewStore(initialURL: URL(string: "https://smanben.sch.id/app")!)
    @StateObject private var network = NetworkMonitor()
    @StateObject private var permissions = PermissionCoordinator()

    private let navyDeep = Color(red: 7 / 255, green: 27 / 255, blue: 77 / 255)
    private let navyPrimary = Color(red: 11 / 255, green: 61 / 255, blue: 145 / 255)
    private let goldAccent = Color(red: 245 / 255, green: 158 / 255, blue: 11 / 255)
    private let goldLight = Color(red: 253 / 255, green: 230 / 255, blue: 138 / 255)

    var body: some View {
        ZStack {
            navyDeep.ignoresSafeArea(edges: .top)

            VStack(spacing: 0) {
                if webStore.isLoading && webStore.progress > 0 && webStore.progress < 1 {
                    GeometryReader { geo in
                        Rectangle()
                            .fill(goldAccent)
                            .frame(width: geo.size.width * webStore.progress, height: 3)
                            .animation(.easeOut(duration: 0.15), value: webStore.progress)
                    }
                    .frame(height: 3)
                }

                WebViewContainer(store: webStore)
                    .ignoresSafeArea(edges: .bottom)
            }

            // Offline / Error State Overlay
            if !network.isConnected || webStore.errorMessage != nil {
                VStack(spacing: 14) {
                    Image(systemName: !network.isConnected ? "wifi.slash" : "exclamationmark.triangle.fill")
                        .font(.system(size: 42))
                        .foregroundColor(goldAccent)

                    Text(!network.isConnected ? "Koneksi Internet Terputus" : "Gagal Memuat Halaman")
                        .font(.headline)
                        .foregroundColor(navyDeep)

                    Text(webStore.errorMessage ?? "Periksa sambungan Wi-Fi atau data seluler Anda lalu tekan Coba Lagi.")
                        .font(.subheadline)
                        .multilineTextAlignment(.center)
                        .foregroundColor(.secondary)
                        .padding(.horizontal, 28)

                    HStack(spacing: 12) {
                        Button("Coba Lagi") {
                            webStore.reload()
                        }
                        .padding(.horizontal, 20)
                        .padding(.vertical, 10)
                        .background(navyPrimary)
                        .foregroundColor(.white)
                        .cornerRadius(12)

                        Button("Beranda") {
                            webStore.loadHome()
                        }
                        .padding(.horizontal, 20)
                        .padding(.vertical, 10)
                        .overlay(
                            RoundedRectangle(cornerRadius: 12)
                                .stroke(navyPrimary, lineWidth: 1.5)
                        )
                        .foregroundColor(navyPrimary)
                    }
                    .padding(.top, 6)
                }
                .frame(maxWidth: .infinity, maxHeight: .infinity)
                .background(Color(UIColor.systemGroupedBackground).ignoresSafeArea())
            }

            // Prestigious Navy & Gold Splash Screen Overlay
            if !webStore.hasFinishedInitialLoad {
                LinearGradient(
                    colors: [navyDeep, navyPrimary],
                    startPoint: .topLeading,
                    endPoint: .bottomTrailing
                )
                .ignoresSafeArea()
                .overlay(
                    VStack(spacing: 12) {
                        Image(systemName: "graduationcap.fill")
                            .font(.system(size: 56))
                            .foregroundColor(goldAccent)
                            .padding(22)
                            .background(Color.white.opacity(0.12))
                            .clipShape(RoundedRectangle(cornerRadius: 24))
                            .overlay(
                                RoundedRectangle(cornerRadius: 24)
                                    .stroke(goldLight.opacity(0.5), lineWidth: 1.5)
                            )

                        Text("SMAN BENLUTU MOBILE")
                            .font(.title3.bold())
                            .foregroundColor(.white)
                            .tracking(1.0)

                        Text("Ilmu Untuk Masa Depanku")
                            .font(.subheadline)
                            .foregroundColor(goldLight)

                        ProgressView()
                            .progressViewStyle(CircularProgressViewStyle(tint: goldAccent))
                            .padding(.top, 16)
                    }
                )
                .transition(.opacity)
            }
        }
        .onReceive(NotificationCenter.default.publisher(for: .openPortalUrl)) { note in
            if let str = note.object as? String, let parsed = URL(string: str) {
                webStore.load(url: parsed)
            }
        }
        .onOpenURL { incomingURL in
            webStore.handleDeepLink(incomingURL)
        }
        .sheet(item: $webStore.downloadedFile) { item in
            ShareSheet(activityItems: [item.url])
        }
        .alert(
            permissions.permissionAlertTitle ?? "Perhatian",
            isPresented: Binding(
                get: { permissions.permissionAlertTitle != nil },
                set: { if !$0 { permissions.permissionAlertTitle = nil } }
            )
        ) {
            Button("Buka Pengaturan") {
                if let settingsUrl = URL(string: UIApplication.openSettingsURLString) {
                    UIApplication.shared.open(settingsUrl)
                }
            }
            Button("Tutup", role: .cancel) {}
        } message: {
            Text(permissions.permissionAlertMessage ?? "")
        }
        .onAppear {
            permissions.verifyCameraAndLocationIfNeeded()
        }
    }
}
