import SwiftUI
import WebKit

struct DownloadedFileItem: Identifiable {
    let id = UUID()
    let url: URL
}

final class WebViewStore: ObservableObject {
    @Published var isLoading: Bool = true
    @Published var progress: Double = 0.0
    @Published var hasFinishedInitialLoad: Bool = false
    @Published var errorMessage: String?
    @Published var downloadedFile: DownloadedFileItem?

    let homeURL: URL
    let baseHost = "smanben.sch.id"
    weak var webView: WKWebView?

    init(initialURL: URL) {
        self.homeURL = initialURL
    }

    func load(url: URL) {
        guard let host = url.host?.lowercased(), host == baseHost else { return }
        errorMessage = nil
        webView?.load(URLRequest(url: url))
    }

    func loadHome() {
        errorMessage = nil
        webView?.load(URLRequest(url: homeURL))
    }

    func reload() {
        errorMessage = nil
        if webView?.url != nil {
            webView?.reload()
        } else {
            loadHome()
        }
    }

    func handleDeepLink(_ url: URL) {
        let scheme = url.scheme?.lowercased() ?? ""
        if scheme == "https", url.host?.lowercased() == baseHost {
            load(url: url)
        } else if scheme == "smanben", url.host?.lowercased() == "open" {
            let cleanPath = url.path.trimmingCharacters(in: CharacterSet(charactersIn: "/"))
            let targetStr = "https://\(baseHost)/\(cleanPath.isEmpty ? "app" : cleanPath)"
            if let target = URL(string: targetStr) {
                load(url: target)
            }
        }
    }
}

struct WebViewContainer: UIViewRepresentable {
    @ObservedObject var store: WebViewStore

    func makeCoordinator() -> Coordinator {
        Coordinator(store: store)
    }

    func makeUIView(context: Context) -> WKWebView {
        let config = WKWebViewConfiguration()
        config.websiteDataStore = WKWebsiteDataStore.default()
        config.allowsInlineMediaPlayback = true
        config.mediaTypesRequiringUserActionForPlayback = []

        let webView = WKWebView(frame: .zero, configuration: config)
        webView.navigationDelegate = context.coordinator
        webView.uiDelegate = context.coordinator
        webView.allowsBackForwardNavigationGestures = true
        webView.customUserAgent = "Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 SMANBenlutuIOS/1.2.0"

        let refreshControl = UIRefreshControl()
        refreshControl.addTarget(context.coordinator, action: #selector(Coordinator.handleRefresh(_:)), for: .valueChanged)
        webView.scrollView.refreshControl = refreshControl

        store.webView = webView
        context.coordinator.observeProgress(of: webView)

        webView.load(URLRequest(url: store.homeURL))
        return webView
    }

    func updateUIView(_ uiView: WKWebView, context: Context) {
        // Navigation is driven imperatively via WebViewStore to prevent redirect reload loops.
    }

    final class Coordinator: NSObject, WKNavigationDelegate, WKUIDelegate, WKDownloadDelegate {
        let store: WebViewStore
        private var progressObservation: NSKeyValueObservation?
        private var pendingDownloadURL: URL?

        init(store: WebViewStore) {
            self.store = store
        }

        deinit {
            progressObservation?.invalidate()
        }

        func observeProgress(of webView: WKWebView) {
            progressObservation = webView.observe(\.estimatedProgress, options: [.new]) { [weak self] wv, _ in
                DispatchQueue.main.async {
                    self?.store.progress = wv.estimatedProgress
                }
            }
        }

        @objc func handleRefresh(_ sender: UIRefreshControl) {
            store.reload()
            sender.endRefreshing()
        }

        func webView(
            _ webView: WKWebView,
            decidePolicyFor navigationAction: WKNavigationAction,
            decisionHandler: @escaping (WKNavigationActionPolicy) -> Void
        ) {
            guard let target = navigationAction.request.url else {
                decisionHandler(.allow)
                return
            }
            let scheme = target.scheme?.lowercased() ?? ""
            if scheme == "tel" || scheme == "mailto" || scheme == "whatsapp" {
                UIApplication.shared.open(target)
                decisionHandler(.cancel)
                return
            }
            if let host = target.host, !host.isEmpty, host.lowercased() != store.baseHost {
                UIApplication.shared.open(target)
                decisionHandler(.cancel)
                return
            }
            if #available(iOS 14.5, *), navigationAction.shouldPerformDownload {
                decisionHandler(.download)
                return
            }
            decisionHandler(.allow)
        }

        func webView(
            _ webView: WKWebView,
            decidePolicyFor navigationResponse: WKNavigationResponse,
            decisionHandler: @escaping (WKNavigationResponsePolicy) -> Void
        ) {
            if #available(iOS 14.5, *), !navigationResponse.canShowMIMEType {
                decisionHandler(.download)
                return
            }
            decisionHandler(.allow)
        }

        @available(iOS 14.5, *)
        func webView(_ webView: WKWebView, navigationAction: WKNavigationAction, didBecome download: WKDownload) {
            download.delegate = self
        }

        @available(iOS 14.5, *)
        func webView(_ webView: WKWebView, navigationResponse: WKNavigationResponse, didBecome download: WKDownload) {
            download.delegate = self
        }

        @available(iOS 14.5, *)
        func download(
            _ download: WKDownload,
            decideDestinationUsing response: URLResponse,
            suggestedFilename: String,
            completionHandler: @escaping (URL?) -> Void
        ) {
            let safeName = suggestedFilename.isEmpty ? "dokumen-smanben.pdf" : suggestedFilename
            let dest = FileManager.default.temporaryDirectory.appendingPathComponent(safeName)
            try? FileManager.default.removeItem(at: dest)
            pendingDownloadURL = dest
            completionHandler(dest)
        }

        @available(iOS 14.5, *)
        func downloadDidFinish(_ download: WKDownload) {
            if let fileURL = pendingDownloadURL {
                DispatchQueue.main.async {
                    self.store.downloadedFile = DownloadedFileItem(url: fileURL)
                }
            }
        }

        func webView(_ webView: WKWebView, didStartProvisionalNavigation navigation: WKNavigation!) {
            DispatchQueue.main.async {
                self.store.isLoading = true
                self.store.errorMessage = nil
            }
        }

        func webView(_ webView: WKWebView, didFinish navigation: WKNavigation!) {
            DispatchQueue.main.async {
                self.store.isLoading = false
                if !self.store.hasFinishedInitialLoad {
                    withAnimation(.easeOut(duration: 0.25)) {
                        self.store.hasFinishedInitialLoad = true
                    }
                }
            }

            let path = webView.url?.path.lowercased() ?? ""
            if path.hasPrefix("/logout") || path.hasPrefix("/signin") {
                // Clear shared cookies on logout so NotificationPoller stops polling stale session
                if let cookies = HTTPCookieStorage.shared.cookies {
                    for cookie in cookies where cookie.domain.contains(self.store.baseHost) {
                        HTTPCookieStorage.shared.deleteCookie(cookie)
                    }
                }
                return
            }

            // Sync WKWebView cookies to HTTPCookieStorage for foreground NotificationPoller
            webView.configuration.websiteDataStore.httpCookieStore.getAllCookies { cookies in
                for cookie in cookies where cookie.domain.contains(self.store.baseHost) {
                    HTTPCookieStorage.shared.setCookie(cookie)
                }
            }
        }

        func webView(_ webView: WKWebView, didFail navigation: WKNavigation!, withError error: Error) {
            handleLoadError(error)
        }

        func webView(_ webView: WKWebView, didFailProvisionalNavigation navigation: WKNavigation!, withError error: Error) {
            handleLoadError(error)
        }

        private func handleLoadError(_ error: Error) {
            let nsErr = error as NSError
            if nsErr.code == NSURLErrorCancelled { return }
            DispatchQueue.main.async {
                self.store.isLoading = false
                self.store.hasFinishedInitialLoad = true
                self.store.errorMessage = nsErr.localizedDescription
            }
        }

        func webView(
            _ webView: WKWebView,
            createWebViewWith configuration: WKWebViewConfiguration,
            for navigationAction: WKNavigationAction,
            windowFeatures: WKWindowFeatures
        ) -> WKWebView? {
            if navigationAction.targetFrame == nil, let url = navigationAction.request.url {
                if url.host?.lowercased() == store.baseHost {
                    webView.load(URLRequest(url: url))
                } else {
                    UIApplication.shared.open(url)
                }
            }
            return nil
        }

        @available(iOS 15.0, *)
        func webView(
            _ webView: WKWebView,
            requestMediaCapturePermissionFor origin: WKSecurityOrigin,
            initiatedByFrame frame: WKFrameInfo,
            type: WKMediaCaptureType,
            decisionHandler: @escaping (WKPermissionDecision) -> Void
        ) {
            decisionHandler(origin.host.lowercased() == store.baseHost ? .grant : .deny)
        }
    }
}
