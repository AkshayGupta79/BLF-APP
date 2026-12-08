import 'dart:convert';
import 'dart:io';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:blf/utils/api_config.dart';
import 'app_cache_manager.dart';
import 'app_session.dart';
import 'local_notification_service.dart';

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  try {
    await Firebase.initializeApp();
    debugPrint("FCM Background Message received: ${message.messageId}");
  } catch (e) {
    debugPrint("Error in background handler: $e");
  }
}

class FcmService {
  static final FirebaseMessaging _messaging = FirebaseMessaging.instance;
  static bool _initialized = false;

  /// Initializes Firebase and configures FCM messaging listeners.
  static Future<void> init() async {
    if (_initialized) return;

    try {
      await Firebase.initializeApp();
      FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);

      // Request User Notification Permissions
      final NotificationSettings settings = await _messaging.requestPermission(
        alert: true,
        announcement: false,
        badge: true,
        carPlay: false,
        criticalAlert: false,
        provisional: false,
        sound: true,
      );

      debugPrint("FCM Authorization Status: ${settings.authorizationStatus}");

      // Enable Foreground Notification Presentation on iOS
      await _messaging.setForegroundNotificationPresentationOptions(
        alert: true,
        badge: true,
        sound: true,
      );

      // Handle Foreground Messages
      FirebaseMessaging.onMessage.listen((RemoteMessage message) {
        debugPrint("FCM Foreground Message: ${message.notification?.title} - ${message.notification?.body}");
        final notification = message.notification;
        if (notification != null) {
          final int notifId = DateTime.now().millisecondsSinceEpoch % 100000;
          LocalNotificationService.showNotification(
            id: notifId,
            title: notification.title ?? "BLF Update",
            body: notification.body ?? "",
            payload: jsonEncode(message.data),
          );
        }
      });

      // Handle Notification Click (when app opens from terminated/background state)
      FirebaseMessaging.onMessageOpenedApp.listen((RemoteMessage message) {
        debugPrint("FCM onMessageOpenedApp: ${message.data}");
      });

      // Listen for Token Refresh
      _messaging.onTokenRefresh.listen((String newToken) {
        debugPrint("FCM Token Refreshed: $newToken");
        syncDeviceToken(forcedToken: newToken);
      });

      _initialized = true;
      debugPrint("FcmService initialized successfully.");

      // Sync token for currently logged-in user
      await syncDeviceToken();
    } catch (e) {
      debugPrint("Error initializing FcmService: $e");
    }
  }

  /// Fetches the latest device FCM token and updates it in `user.fcm_token` in the database.
  static Future<void> syncDeviceToken({String? forcedToken}) async {
    try {
      final userId = AppSession.userSno;
      if (userId == null) {
        debugPrint("FCM Sync skipped: user not logged in.");
        return;
      }

      String? token = forcedToken;
      if (token == null || token.isEmpty) {
        // On iOS, waiting briefly or checking APNs token helps ensure FCM registration completes
        if (Platform.isIOS) {
          String? apnsToken = await _messaging.getAPNSToken();
          if (apnsToken == null) {
            await Future.delayed(const Duration(seconds: 2));
            apnsToken = await _messaging.getAPNSToken();
          }
          debugPrint("iOS APNs Token: $apnsToken");
        }

        token = await _messaging.getToken();
      }

      if (token == null || token.isEmpty) {
        debugPrint("FCM Token could not be retrieved.");
        return;
      }

      debugPrint("Current Device FCM Token: $token");

      // Avoid redundant network calls if the same token was synced recently
      final lastSyncedKey = "last_synced_fcm_token_$userId";
      final cachedToken = AppCacheManager.read(lastSyncedKey);
      if (cachedToken == token) {
        debugPrint("FCM Token already synced for user $userId.");
        return;
      }

      final url = "${ApiConfig.baseUrl}api/index.php";
      final response = await http.post(
        Uri.parse(url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "update",
          "table": "user",
          "data": {
            "fcm_token": token,
          },
          "where": {
            "sno": userId,
          }
        }),
      );

      if (response.statusCode == 200) {
        await AppCacheManager.write(lastSyncedKey, token);
        debugPrint("FCM Token successfully synced to database for user $userId.");
      } else {
        debugPrint("Failed to sync FCM Token: ${response.statusCode} - ${response.body}");
      }
    } catch (e) {
      debugPrint("Error syncing FCM token: $e");
    }
  }
}
