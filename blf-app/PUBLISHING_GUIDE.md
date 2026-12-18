# BLF Mobile Application - Store Publishing Guide

## 📱 App Overview
- **App Name**: BLF (Business Leaders Forum)
- **Application ID (Android)**: `com.blf.app`
- **Bundle Identifier (iOS)**: `com.blf.app`
- **App Version**: `1.0.4`
- **Build / Version Code**: `11` (`1.0.4+11`)
- **Framework**: Flutter 3.x (Dart 3.x)
- **State Management**: GetX
- **Backend API**: Live Production Server (`https://blf.co.in/app-admin-2026-oct/api/index.php`)

---

## 🤖 1. Google Play Store Submission (Android)

### Keystore Configuration
- **Keystore File**: `android/app/upload-keystore.jks`
- **Config File**: `android/key.properties`
- **Key Details**:
  - `storePassword`: `123456`
  - `keyPassword`: `123456`
  - `keyAlias`: `upload`
  - `storeFile`: `upload-keystore.jks`

### Commands to Build
```bash
# 1. Fetch dependencies
flutter pub get

# 2. Build production Android App Bundle (.aab)
flutter build appbundle --release
```
- **Output File**: `build/app/outputs/bundle/release/app-release.aab`
- Upload `app-release.aab` directly to **Google Play Console** under the **Production** or **Internal Testing** track.

---

## 🍎 2. Apple App Store Submission (iOS)

### iOS Configuration
- **Bundle ID**: `com.blf.app`
- **Development Team**: `8FFQM65394`
- **iOS Deployment Target**: iOS 15.0+
- **Privacy Permissions**: Already configured in `ios/Runner/Info.plist`:
  - `NSCameraUsageDescription`
  - `NSPhotoLibraryUsageDescription`
  - `NSPhotoLibraryAddUsageDescription`
  - `NSLocationWhenInUseUsageDescription`
  - `NSContactsUsageDescription`

### Steps to Archive & Distribute via Xcode
1. Open the iOS workspace in Xcode:
   ```bash
   cd ios && pod install
   open Runner.xcworkspace
   ```
2. In the top toolbar, select target device: **Any iOS Device (arm64)**.
3. In the menu bar, go to: **Product > Archive**.
4. Once the build finishes, the **Organizer** window opens.
5. Click **Distribute App** > select **App Store Connect** > click **Upload**.
6. The build will process and appear in **App Store Connect** / **TestFlight** within ~10 minutes.

---

## 🔒 Security & Environment
- **API Config File**: `lib/utils/api_config.dart`
  - `useLocal = false` (configured for live production HTTPS).
- **Firebase Configuration**:
  - Android: `android/app/google-services.json`
  - iOS: `ios/Runner/GoogleService-Info.plist`
