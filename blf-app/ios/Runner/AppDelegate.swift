import Flutter
import UIKit
import UserNotifications

@main
@objc class AppDelegate: FlutterAppDelegate, FlutterImplicitEngineDelegate {
  override func application(
    _ application: UIApplication,
    didFinishLaunchingWithOptions launchOptions: [UIApplication.LaunchOptionsKey: Any]?
  ) -> Bool {
    if #available(iOS 10.0, *) {
      UNUserNotificationCenter.current().delegate = self
    }

    application.registerForRemoteNotifications()

    return super.application(application, didFinishLaunchingWithOptions: launchOptions)
  }

  func didInitializeImplicitFlutterEngine(_ engineBridge: FlutterImplicitEngineBridge) {
    GeneratedPluginRegistrant.register(with: engineBridge.pluginRegistry)

    if let registrar = engineBridge.pluginRegistry.registrar(forPlugin: "BLFMediaStorePlugin") {
      setupMediaStoreChannel(messenger: registrar.messenger())
    }
  }

  private func setupMediaStoreChannel(messenger: FlutterBinaryMessenger) {
    let channel = FlutterMethodChannel(name: "com.blf.app/media_store", binaryMessenger: messenger)

    channel.setMethodCallHandler { [weak self] (call: FlutterMethodCall, result: @escaping FlutterResult) in
      if call.method == "saveImageToGallery" {
        guard let args = call.arguments as? [String: Any],
              let typedBytes = args["bytes"] as? FlutterStandardTypedData else {
          result(FlutterError(code: "INVALID_BYTES", message: "Image bytes were null", details: nil))
          return
        }

        let fileName = (args["fileName"] as? String) ?? "BLF_Slip_\(Int(Date().timeIntervalSince1970 * 1000)).png"
        let data = typedBytes.data

        // 1. Save to iOS Photo Library if valid image
        if let image = UIImage(data: data) {
          UIImageWriteToSavedPhotosAlbum(image, nil, nil, nil)
        }

        // 2. Write file to Documents directory so it can be shared via UIActivityViewController & accessed in Files
        let docsDir = FileManager.default.urls(for: .documentDirectory, in: .userDomainMask).first
          ?? FileManager.default.temporaryDirectory
        let fileURL = docsDir.appendingPathComponent(fileName)

        do {
          try data.write(to: fileURL, options: .atomic)
          result(fileURL.path)
        } catch {
          result(FlutterError(code: "SAVE_FAILED", message: error.localizedDescription, details: nil))
        }
      } else if call.method == "shareImage" {
        guard let args = call.arguments as? [String: Any],
              let filePath = args["filePath"] as? String else {
          result(FlutterError(code: "INVALID_ARGS", message: "filePath is required", details: nil))
          return
        }

        let fileURL = URL(fileURLWithPath: filePath)
        var items: [Any] = [fileURL]

        // Include text caption for apps supporting text + image (Messages, Mail, Telegram, etc.)
        // and copy to clipboard as buffer for WhatsApp iOS
        if let text = args["text"] as? String, !text.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty {
          items.append(text)
          UIPasteboard.general.string = text
        }

        DispatchQueue.main.async {
          let activityVC = UIActivityViewController(activityItems: items, applicationActivities: nil)

          // Find active Root View Controller safely across iOS versions
          var rootVC = self?.window?.rootViewController
          if rootVC == nil {
            if let scene = UIApplication.shared.connectedScenes.first(where: { $0.activationState == .foregroundActive }) as? UIWindowScene {
              rootVC = scene.windows.first(where: { $0.isKeyWindow })?.rootViewController ?? scene.windows.first?.rootViewController
            }
          }

          guard let root = rootVC else {
            result(FlutterError(code: "NO_ROOT_VC", message: "Could not find root view controller", details: nil))
            return
          }

          var topVC = root
          while let presented = topVC.presentedViewController {
            topVC = presented
          }

          // iPad popover anchor support to prevent crash
          if let popover = activityVC.popoverPresentationController {
            popover.sourceView = topVC.view
            popover.sourceRect = CGRect(x: topVC.view.bounds.midX, y: topVC.view.bounds.midY, width: 0, height: 0)
            popover.permittedArrowDirections = []
          }

          topVC.present(activityVC, animated: true, completion: nil)
          result(true)
        }
      } else {
        result(FlutterMethodNotImplemented)
      }
    }
  }
}
