import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:timezone/data/latest_all.dart' as tz;
import 'package:timezone/timezone.dart' as tz;
import 'app_cache_manager.dart';

class LocalNotificationService {
  static final FlutterLocalNotificationsPlugin _plugin = FlutterLocalNotificationsPlugin();
  static bool _isInitialized = false;

  static const String _channelId = 'blf_channel_v1';
  static const String _channelName = 'BLF Notifications';
  static const String _channelDesc = 'System Notification Channel for BLF App';

  /// Initializes the FlutterLocalNotificationsPlugin and creates the Android Channel.
  static Future<void> init() async {
    if (_isInitialized) return;

    try {
      tz.initializeTimeZones();

      const AndroidInitializationSettings androidSettings =
          AndroidInitializationSettings('@mipmap/ic_launcher');

      const DarwinInitializationSettings iosSettings = DarwinInitializationSettings(
        requestAlertPermission: true,
        requestBadgePermission: true,
        requestSoundPermission: true,
      );

      const InitializationSettings initSettings = InitializationSettings(
        android: androidSettings,
        iOS: iosSettings,
      );

      await _plugin.initialize(
        initSettings,
        onDidReceiveNotificationResponse: (NotificationResponse response) {
          debugPrint("Local Notification Tapped: ${response.payload}");
        },
      );

      // Create Android Notification Channel
      final AndroidFlutterLocalNotificationsPlugin? androidImplementation =
          _plugin.resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin>();

      if (androidImplementation != null) {
        const AndroidNotificationChannel channel = AndroidNotificationChannel(
          _channelId,
          _channelName,
          description: _channelDesc,
          importance: Importance.max,
          playSound: true,
          enableVibration: true,
        );

        await androidImplementation.createNotificationChannel(channel);
        await androidImplementation.requestNotificationsPermission();
      }

      // Request iOS Notification Permissions
      final IOSFlutterLocalNotificationsPlugin? iosImplementation =
          _plugin.resolvePlatformSpecificImplementation<
              IOSFlutterLocalNotificationsPlugin>();
      if (iosImplementation != null) {
        await iosImplementation.requestPermissions(
          alert: true,
          badge: true,
          sound: true,
        );
      }

      _isInitialized = true;
      debugPrint("LocalNotificationService successfully initialized.");
    } catch (e) {
      debugPrint("Error initializing LocalNotificationService: $e");
    }
  }

  /// Explicitly requests notification permissions (Android 13+ & iOS).
  static Future<void> requestPermissions() async {
    try {
      final AndroidFlutterLocalNotificationsPlugin? androidImplementation =
          _plugin.resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin>();

      if (androidImplementation != null) {
        await androidImplementation.requestNotificationsPermission();
      }

      final IOSFlutterLocalNotificationsPlugin? iosImplementation =
          _plugin.resolvePlatformSpecificImplementation<
              IOSFlutterLocalNotificationsPlugin>();

      if (iosImplementation != null) {
        await iosImplementation.requestPermissions(
          alert: true,
          badge: true,
          sound: true,
        );
      }
    } catch (e) {
      debugPrint("Error requesting notification permissions: $e");
    }
  }

  /// Pushes a single notification directly to the device's System Notification Panel.
  static Future<void> showNotification({
    required int id,
    required String title,
    required String body,
    String? payload,
  }) async {
    try {
      if (!_isInitialized) {
        await init();
      }

      const AndroidNotificationDetails androidDetails = AndroidNotificationDetails(
        _channelId,
        _channelName,
        channelDescription: _channelDesc,
        importance: Importance.max,
        priority: Priority.high,
        ticker: 'ticker',
        playSound: true,
        enableVibration: true,
        icon: '@mipmap/ic_launcher',
      );

      const NotificationDetails details = NotificationDetails(
        android: androidDetails,
        iOS: DarwinNotificationDetails(
          presentAlert: true,
          presentBadge: true,
          presentSound: true,
        ),
      );

      await _plugin.show(
        id,
        title,
        body,
        details,
        payload: payload,
      );
    } catch (e) {
      debugPrint("Error showing system panel notification: $e");
    }
  }

  /// Schedules a precise local notification at [scheduledDate] (exact date and time).
  static Future<void> scheduleNotification({
    required int id,
    required String title,
    required String body,
    required DateTime scheduledDate,
    String? payload,
  }) async {
    try {
      if (!_isInitialized) {
        await init();
      }

      tz.initializeTimeZones();

      final now = DateTime.now();
      if (scheduledDate.isBefore(now)) {
        debugPrint("Scheduled date $scheduledDate is in the past, showing immediately.");
        await showNotification(id: id, title: title, body: body, payload: payload);
        return;
      }

      final tzScheduledDate = tz.TZDateTime.from(scheduledDate, tz.local);

      const AndroidNotificationDetails androidDetails = AndroidNotificationDetails(
        _channelId,
        _channelName,
        channelDescription: _channelDesc,
        importance: Importance.max,
        priority: Priority.high,
        playSound: true,
        enableVibration: true,
        icon: '@mipmap/ic_launcher',
      );

      const NotificationDetails details = NotificationDetails(
        android: androidDetails,
        iOS: DarwinNotificationDetails(
          presentAlert: true,
          presentBadge: true,
          presentSound: true,
        ),
      );

      try {
        await _plugin.zonedSchedule(
          id,
          title,
          body,
          tzScheduledDate,
          details,
          androidScheduleMode: AndroidScheduleMode.exactAllowWhileIdle,
          uiLocalNotificationDateInterpretation: UILocalNotificationDateInterpretation.absoluteTime,
          payload: payload,
        );
      } catch (_) {
        await _plugin.zonedSchedule(
          id,
          title,
          body,
          tzScheduledDate,
          details,
          androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
          uiLocalNotificationDateInterpretation: UILocalNotificationDateInterpretation.absoluteTime,
          payload: payload,
        );
      }

      debugPrint("Successfully scheduled event notification '$title' for $tzScheduledDate (id: $id)");
    } catch (e) {
      debugPrint("Error scheduling notification: $e. Falling back to showNotification.");
      await showNotification(id: id, title: title, body: body, payload: payload);
    }
  }

  /// Converts new unread backend notifications into System Notification Panel alerts.
  static Future<void> showUnseenNotificationsList(List<Map<String, dynamic>> notifications) async {
    try {
      for (var item in notifications) {
        final seen = item["user_seen"]?.toString() ?? "0";
        if (seen == "1") continue;

        final int id = int.tryParse(item["sno"]?.toString() ?? "0") ?? DateTime.now().millisecondsSinceEpoch % 100000;
        final String title = item["notification_title"]?.toString() ?? item["title"]?.toString() ?? "BLF Update";
        final String body = item["notification_detail"]?.toString() ?? item["detail"]?.toString() ?? item["message"]?.toString() ?? "You have a new update in BLF.";

        final String cacheKey = "sys_notif_pushed_$id";

        if (AppCacheManager.read(cacheKey) == null) {
          await showNotification(
            id: id,
            title: title,
            body: body,
            payload: item["sno"]?.toString(),
          );
          await AppCacheManager.write(cacheKey, true);
        }
      }
    } catch (e) {
      debugPrint("Error in showUnseenNotificationsList: $e");
    }
  }
}
