import Foundation
import UserNotifications

/// Polls `/api/mobile/notifications/poll` while the app is active in the foreground.
///
/// iOS OS Limit Note:
/// iOS suspends timers when an app moves to the background or is terminated.
/// This poller intentionally pauses on background and resumes on foreground.
/// For closed-app delivery on iOS, use Apple Push Notification service (APNs)
/// or best-effort `BGAppRefreshTask` scheduled by iOS.
final class NotificationPoller: ObservableObject {
    static let shared = NotificationPoller()
    private var timer: Timer?
    private var isAuthorized = false
    private let baseHost = "smanben.sch.id"
    private let baseUrl = "https://smanben.sch.id"
    private let seenKey = "smanben_ios_seen_notifs"

    func requestPermissionAndStart() {
        UNUserNotificationCenter.current().requestAuthorization(options: [.alert, .sound, .badge]) { granted, _ in
            DispatchQueue.main.async {
                self.isAuthorized = granted
                if granted {
                    self.resumeForegroundPolling()
                }
            }
        }
    }

    func resumeForegroundPolling() {
        guard isAuthorized else { return }
        timer?.invalidate()
        pollNow()
        timer = Timer.scheduledTimer(withTimeInterval: 30, repeats: true) { [weak self] _ in
            self?.pollNow()
        }
    }

    func pauseForegroundPolling() {
        timer?.invalidate()
        timer = nil
    }

    func pollNow() {
        guard let url = URL(string: "\(baseUrl)/api/mobile/notifications/poll") else { return }
        var req = URLRequest(url: url)
        req.cachePolicy = .reloadIgnoringLocalCacheData
        req.setValue("application/json", forHTTPHeaderField: "Accept")
        req.setValue("SMANBenlutuIOS/1.2.0", forHTTPHeaderField: "User-Agent")

        URLSession.shared.dataTask(with: req) { data, response, _ in
            guard
                let http = response as? HTTPURLResponse,
                http.statusCode == 200,
                let data = data,
                let obj = try? JSONSerialization.jsonObject(with: data) as? [String: Any],
                (obj["authenticated"] as? Bool) == true,
                let list = obj["notifications"] as? [[String: Any]]
            else { return }

            var seen = Set(UserDefaults.standard.stringArray(forKey: self.seenKey) ?? [])
            var changed = false

            for item in list {
                let id = (item["id"] as? String) ?? ""
                let title = (item["title"] as? String) ?? "SMA Negeri Benlutu"
                let body = (item["body"] as? String) ?? ""
                let targetPath = (item["url"] as? String) ?? "/app"

                if id.isEmpty || body.isEmpty || seen.contains(id) { continue }

                let content = UNMutableNotificationContent()
                content.title = title
                content.body = body
                content.sound = .default
                let safeUrl = self.resolveTrustedUrl(targetPath)
                content.userInfo = ["open_url": safeUrl]

                let trigger = UNTimeIntervalNotificationTrigger(timeInterval: 0.5, repeats: false)
                let request = UNNotificationRequest(identifier: id, content: content, trigger: trigger)
                UNUserNotificationCenter.current().add(request)

                seen.insert(id)
                changed = true
            }

            if changed {
                UserDefaults.standard.set(Array(seen.suffix(200)), forKey: self.seenKey)
            }
        }.resume()
    }

    private func resolveTrustedUrl(_ targetPath: String) -> String {
        if targetPath.hasPrefix("https://"), let parsed = URL(string: targetPath), parsed.host?.lowercased() == baseHost {
            return targetPath
        }
        if targetPath.hasPrefix("http://") {
            return "\(baseUrl)/app"
        }
        let trimmed = targetPath.trimmingCharacters(in: CharacterSet(charactersIn: "/"))
        return "\(baseUrl)/\(trimmed.isEmpty ? "app" : trimmed)"
    }
}
