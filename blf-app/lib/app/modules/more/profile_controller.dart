import 'dart:io';
import 'package:get/get.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/app/services/member_directory_service.dart';
import 'package:blf/app/modules/home/home_controller.dart';
import 'package:blf/utils/image_utils.dart';
import 'profile_api.dart';
import 'package:blf/utils/api_config.dart';

class ProfileController extends GetxController {

  var profileImage = "".obs;
  var name = "".obs;
  var businessName = "".obs;
  var category = "".obs;

  var activeStatus = "ACTIVE".obs;
  var dueDate = "".obs;
  var classification = "".obs;

  /// Membership (1-year subscription)
  var joinDate = "".obs;
  var expiryDate = "".obs;
  var daysLeft = 0.obs;
  var isExpired = false.obs;
  var graceUntil = "".obs; // admin-given access after expiry

  int? userSno;
  Map<String, dynamic>? userData;

  final ImagePicker picker = ImagePicker();

  @override
  void onInit() {
    super.onInit();
    fetchUserProfile();
  }

  Future<void> fetchUserProfile() async {

    final user = await HomeApi.fetchUser();

    userData = user;
    userSno = user["sno"];

    name.value = user["name"] ?? "";
    businessName.value = user["business_name"] ?? "";
    category.value = user["business_category"] ?? "";
    classification.value = user["business_category"] ?? "";
    dueDate.value = user["date"] ?? "";

    _setMembershipDates(user["date"], user["subscription_expired"]);

    final grace = DateTime.tryParse((user["grace_until"] ?? "").toString().trim());
    final now = DateTime.now();
    graceUntil.value = grace != null &&
            !grace.isBefore(DateTime(now.year, now.month, now.day))
        ? DateFormat("dd MMM yyyy").format(grace)
        : "";

    final resolvedImage = ApiConfig.resolveImageUrl(user["profile_image"]);

    if (resolvedImage.isNotEmpty) {
      profileImage.value = resolvedImage;
    } else {
      profileImage.value = "";
    }
  }

  void _setMembershipDates(dynamic joinRaw, dynamic expiryRaw) {
    final join = DateTime.tryParse((joinRaw ?? "").toString().trim());
    // Expiry not set on server yet -> 1-year term: 365 days incl. joining day
    final expiry = DateTime.tryParse((expiryRaw ?? "").toString().trim()) ??
        (join != null
            ? DateTime(join.year, join.month, join.day + 364)
            : null);
    final fmt = DateFormat("dd MMM yyyy");

    joinDate.value = join != null ? fmt.format(join) : "";
    expiryDate.value = expiry != null ? fmt.format(expiry) : "";

    if (expiry != null) {
      final now = DateTime.now();
      final today = DateTime(now.year, now.month, now.day);
      final expDay = DateTime(expiry.year, expiry.month, expiry.day);
      daysLeft.value = expDay.difference(today).inDays;
      isExpired.value = daysLeft.value < 0;
    } else {
      daysLeft.value = 0;
      isExpired.value = false;
    }
  }

  Future<void> pickProfileImage() async {
    try {


      final File? file = await ImageUtils.pickAndCompressImage(
        source: ImageSource.gallery,
        quality: 70,
        maxWidth: 1024,
        maxHeight: 1024,
      );

      if (file == null) {
        return;
      }


      /// show image immediately
      profileImage.value = file.path;

      /// upload
      final success = await ProfileApi.uploadProfileImage(
        sno: userSno!,
        imageFile: file,
      );


      if (success) {
        await fetchUserProfile();
        if (Get.isRegistered<HomeController>()) {
          Get.find<HomeController>().profileImageUrl.value = profileImage.value;
        }
        MemberDirectoryService.refresh();
      }


    } catch (e) {
    }
  }
}