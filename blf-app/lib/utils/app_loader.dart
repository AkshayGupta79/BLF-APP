import 'package:flutter/cupertino.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'app_colors.dart';

class AppLoader {
  static void show() {
    if (Get.isDialogOpen == true) return;

    Get.dialog(
      Center(
        child: Container(
          padding: const EdgeInsets.all(15),
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.15),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: Colors.white.withValues(alpha: .25)),
            boxShadow: [
              BoxShadow(blurRadius: 10, color: Colors.black.withValues(alpha: .15)),
            ],
          ),
          child: Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              gradient: LinearGradient(
                colors: [
                  AppColors.primaryDark.withValues(alpha: .9),
                  AppColors.green.withValues(alpha: .9),
                ],
              ),
            ),
            child: const CircularProgressIndicator(
              strokeWidth: 3,
              color: Colors.white,
            ),
          ),
        ),
      ),
      barrierDismissible: false,
      barrierColor: Colors.black.withValues(alpha: 0.4),
    );
  }

  static void showWithMessage(String message) {
    if (Get.isDialogOpen == true) return;

    Get.dialog(
      Center(
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 20),
          margin: const EdgeInsets.symmetric(horizontal: 32),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            boxShadow: [
              BoxShadow(
                blurRadius: 16,
                color: Colors.black.withValues(alpha: 0.18),
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: LinearGradient(
                    colors: [
                      AppColors.primaryDark,
                      AppColors.primary,
                    ],
                  ),
                ),
                child: const CircularProgressIndicator(
                  strokeWidth: 3,
                  color: Colors.white,
                ),
              ),
              const SizedBox(height: 16),
              Material(
                color: Colors.transparent,
                child: Text(
                  message,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: Colors.black87,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
      barrierDismissible: false,
      barrierColor: Colors.black.withValues(alpha: 0.4),
    );
  }

  static Future<void> navigateWithLoader({
    required BuildContext context,
    required String message,
    required Widget page,
    dynamic arguments,
    Duration delayDuration = const Duration(milliseconds: 600),
  }) async {
    if (arguments != null) {
      try {
        Get.routing.args = arguments;
      } catch (_) {}
    }

    showWithMessage(message);
    await Future.delayed(delayDuration);
    hide();

    final BuildContext? activeContext =
        context.mounted ? context : (Get.overlayContext ?? Get.context);
    if (activeContext == null) return;

    await Navigator.push(
      activeContext,
      CupertinoPageRoute(
        settings: RouteSettings(arguments: arguments),
        builder: (context) => page,
      ),
    );
  }

  static void hide() {
    try {
      if (Get.isDialogOpen == true && Get.overlayContext != null) {
        Navigator.of(Get.overlayContext!).pop();
      }
    } catch (_) {}
  }
}
