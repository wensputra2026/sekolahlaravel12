import SwiftUI
import UserNotifications

@main
struct SMANBenlutuApp: App {
    @UIApplicationDelegateAdaptor(AppDelegate.self) var appDelegate
    @StateObject private var poller = NotificationPoller.shared

    var body: some Scene {
        WindowGroup {
            ContentView()
                .onAppear {
                    poller.requestPermissionAndStart()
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

    // Tampilkan banner + bunyi jelas meski aplikasi sedang terbuka (foreground)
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

struct ContentView: View {
    @State private var targetURL: URL = URL(string: "https://smanben.sch.id/app")!

    var body: some View {
        ZStack {
            Color(red: 11 / 255, green: 61 / 255, blue: 145 / 255)
                .ignoresSafeArea(edges: .top)
            WebViewContainer(url: $targetURL)
                .ignoresSafeArea(edges: .bottom)
        }
        .onReceive(NotificationCenter.default.publisher(for: .openPortalUrl)) { note in
            if let str = note.object as? String, let parsed = URL(string: str) {
                targetURL = parsed
            }
        }
    }
}
