import 'package:blf/app/modules/auth/controller/login_controller.dart';
import 'package:blf/app/modules/auth/views/loginpage.dart';
import 'package:blf/app/services/app_session.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';

class SessionGuard {
  static bool _isLoggingOut = false;

  /// Returns true if the user is blocked by admin (status == 0)
  /// or their 1-year membership has expired with auto-block enabled.
  static bool isMembershipBlocked(Map<String, dynamic> user) {
    if (user["status"]?.toString() == "0") return true;
    final expiry = DateTime.tryParse(
      (user["subscription_expired"] ?? "").toString().trim(),
    );
    final autoBlock = user["auto_block_on_expiry"]?.toString() != "0";
    if (expiry == null || !autoBlock) return false;

    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final grace = DateTime.tryParse(
      (user["grace_until"] ?? "").toString().trim(),
    );
    if (grace != null && !grace.isBefore(today)) return false;

    return DateTime(expiry.year, expiry.month, expiry.day).isBefore(today);
  }

  /// Clears local session and navigates back to LoginView with a clear message.
  static void forceLogoutBlocked(
    Map<String, dynamic>? user, {
    String? customMessage,
  }) {
    if (_isLoggingOut) return;
    _isLoggingOut = true;

    String msg = customMessage ?? "Your account is blocked. Please contact admin.";
    if (customMessage == null && user != null) {
      final expiry = DateTime.tryParse(
        (user["subscription_expired"] ?? "").toString().trim(),
      );
      if (expiry != null && expiry.isBefore(DateTime.now())) {
        msg =
            "Your BLF membership expired on ${DateFormat("dd MMM yyyy").format(expiry)}. Please contact admin to renew your membership.";
      }
    }

    AppSession.clear();
    Get.offAll(() {
      Get.put(LoginController());
      return LoginView();
    });
    Get.snackbar(
      "Access Restricted",
      msg,
      snackPosition: SnackPosition.BOTTOM,
      backgroundColor: Colors.red.shade600,
      colorText: Colors.white,
      duration: const Duration(seconds: 6),
    );

    Future.delayed(const Duration(seconds: 2), () {
      _isLoggingOut = false;
    });
  }

  /// Checks live user status from server. If blocked/expired or token invalidated,
  /// logs out immediately and returns false.
  static Future<bool> verifyActiveAccount({
    bool silentOnNetworkError = true,
  }) async {
    final token = AppSession.token;
    if (token == null || token.isEmpty) {
      forceLogoutBlocked(
        null,
        customMessage: "Your session has expired. Please login again.",
      );
      return false;
    }

    try {
      final user = await HomeApi.fetchUser();
      if (isMembershipBlocked(user)) {
        forceLogoutBlocked(user);
        return false;
      }
      return true;
    } catch (e) {
      final err = e.toString();
      if (err.contains("User not found") || err.contains("Token not found")) {
        forceLogoutBlocked(
          null,
          customMessage:
              "Your account is blocked or your session has expired. Please contact admin.",
        );
        return false;
      }
      if (!silentOnNetworkError) {
        Get.snackbar(
          "Connection Error",
          "Unable to verify account status. Please check your internet connection.",
          snackPosition: SnackPosition.BOTTOM,
          backgroundColor: Colors.red.shade600,
          colorText: Colors.white,
        );
        return false;
      }
      return true;
    }
  }
}
