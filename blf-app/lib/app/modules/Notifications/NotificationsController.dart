import 'package:blf/app/modules/Notification_Quick_Action/notification_controller.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:get/get.dart';
import 'notifications_api.dart';

class NotificationItem {
  int sno;
  String title;
  String description;
  String type;
  bool isRead;

  NotificationItem({
    required this.sno,
    required this.title,
    required this.description,
    required this.type,
    this.isRead = false,
  });
}

class NotificationsController extends GetxController {

  var notifications = <NotificationItem>[].obs;

  @override
  void onInit() {
    super.onInit();
    fetchNotifications();
  }

  Future<void> loadNotifications() async => await fetchNotifications();

  Future<void> fetchNotifications() async {

    try {

      final user = await HomeApi.fetchUser();
      final userId = user["sno"].toString();

      final response =
          await NotificationsApi.fetchNotifications(userId: userId);

      // Fetch active admin events to cross-reference
      final activeAdminEvents = await HomeApi.fetchActiveAdminEvents();

      final loadedNotifications = response
          .where((item) {
            final uploadBy = (item["upload_by"] ?? "").toString().toLowerCase().trim();
            if (uploadBy == "admin" || uploadBy == "system") {
              // Keep only if matching entry exists in admin_event_create
              final title = (item["notification_title"] ?? "").toString().toLowerCase().trim();
              final rawDate = (item["notification_push_date"] ?? item["date"] ?? "").toString();
              final cleanDate = rawDate.split(' ').first.split('T').first.trim();
              return activeAdminEvents.any((ae) {
                final aeName = (ae["name"] ?? "").toString().toLowerCase().trim();
                final aeDate = (ae["start_date_time"] ?? "").toString().trim();
                return aeName == title && aeDate == cleanDate;
              });
            }
            return true; // Always show user-created notifications
          })
          .map((item) {
            return NotificationItem(
              sno: item["sno"],
              title: item["notification_title"] ?? "",
              description: item["notification_detail"] ?? "",
              type: item["notification_type"] ?? "",
              isRead: item["user_seen"] == 1,
            );
          }).toList();

      notifications.assignAll(loadedNotifications);

    } catch (e) {
    }
  }

  Future<bool> markAsReadById(int sno) async {
    try {
      final user = await HomeApi.fetchUser();
      final userId = int.tryParse(user["sno"].toString()) ?? 0;

      final success = await NotificationsApi.processNotification(
        userId: userId,
        notificationId: sno,
      );

      if (success) {
        notifications.removeWhere((item) => item.sno == sno);
        // Sync the bell badge count in the appbar immediately
        if (Get.isRegistered<NotificationController>()) {
          await Get.find<NotificationController>().loadNotifications(silent: true);
        }
      }

      return success;
    } catch (e) {
      return false;
    }
  }

  Future<bool> markAsRead(int index) async {
    if (index < 0 || index >= notifications.length) return false;
    return await markAsReadById(notifications[index].sno);
  }

  void addNotification(NotificationItem notification) {
    notifications.add(notification);
  }
}