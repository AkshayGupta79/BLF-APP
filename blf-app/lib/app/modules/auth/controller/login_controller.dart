import 'package:blf/app/services/app_cache_manager.dart';
import 'package:blf/app/services/app_session.dart';
import 'package:blf/app/services/auth_api.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/app/services/fcm_service.dart';
import 'package:blf/utils/api_config.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import '../../../../utils/app_snackbar.dart';

class LoginController extends GetxController {
  final emailController = TextEditingController();
  final passwordController = TextEditingController();

  final RxBool isLoading = false.obs;
  final RxString errorMessage = "".obs;

  @override
  void onInit() {
    super.onInit();
    emailController.addListener(_clearError);
    passwordController.addListener(_clearError);
  }

  void _clearError() {
    if (errorMessage.value.isNotEmpty) {
      errorMessage.value = "";
    }
  }

  @override
  void onClose() {
    emailController.removeListener(_clearError);
    passwordController.removeListener(_clearError);
    emailController.dispose();
    passwordController.dispose();
    super.onClose();
  }

  Future<bool> loginUser() async {
    errorMessage.value = "";

    final email = emailController.text.trim();
    final password = passwordController.text.trim();

    if (email.isEmpty) {
      const msg = "Please enter your email ID";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return false;
    }

    final emailRegex = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');
    if (!emailRegex.hasMatch(email)) {
      const msg = "Invalid email ID. Please check your email address";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return false;
    }

    if (password.isEmpty) {
      const msg = "Please enter your password";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return false;
    }

    try {
      isLoading.value = true;

      final token = await AuthApi.login(email, password);

      AppSession.saveToken(token);

      final user = await HomeApi.fetchUser();
      final sno = user['sno'].toString();
      AppSession.saveUserSno(sno);

      AppSession.setLoggedIn(true);
      FcmService.syncDeviceToken();

      // Pre-cache group details so home card renders logo & name immediately
      try {
        final groupInfo = await HomeApi.fetchUserGroupDetails(sno);
        if (groupInfo != null) {
          final gName = (groupInfo["name"] ?? "").toString().trim();
          if (gName.isNotEmpty) {
            await AppCacheManager.write("cached_group_name_$sno", gName);
          }
          String img = (groupInfo["profile_image"] ?? "").toString().trim();
          if (img.isNotEmpty) {
            String cleanImg = img.replaceAll("../img/", "").replaceAll("../", "");
            String fullUrl = "${ApiConfig.baseUrl}img/$cleanImg";
            await AppCacheManager.write("cached_group_img_$sno", Uri.encodeFull(fullUrl));
          }
        }
      } catch (_) {}

      /// SAVE EMAIL HERE
      final List<String> emails =
          (AppSession.get("saved_emails") ?? []).cast<String>();

      if (!emails.contains(email)) {
        emails.add(email);
        AppSession.set("saved_emails", emails);
      }

      return true;
    } catch (e) {
      String errorMsg = e.toString().replaceFirst("Exception: ", "").trim();
      if (errorMsg.isEmpty) {
        errorMsg =
            "Your email ID or password is wrong. Please check properly and login again.";
      }
      errorMessage.value = errorMsg;
      AppSnackbar.error(errorMsg);
      return false;
    } finally {
      isLoading.value = false;
    }
  }
}