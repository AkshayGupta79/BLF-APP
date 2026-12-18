import 'package:blf/app/modules/bottombar/bottom_nav_page.dart';
import 'package:blf/app/services/app_session.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/app/services/session_guard.dart';
import 'package:blf/utils/app_snackbar.dart';
import 'package:get/get.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:flutter_native_contact_picker/flutter_native_contact_picker.dart';

import '../../services/notification_helper_service.dart';

class OutsideReferralController extends GetxController {
  RxString referralType = "Outside".obs;
  RxList<Map<String, dynamic>> users = <Map<String, dynamic>>[].obs;
  RxList<Map<String, dynamic>> filteredUsers = <Map<String, dynamic>>[].obs;
  final TextEditingController searchController = TextEditingController();

  final RxBool isLoading = false.obs;
  final RxString errorMessage = "".obs;

  @override
  void onInit() {
    super.onInit();
    searchController.addListener(_searchUser);
    address.addListener(_clearError);
    phone.addListener(_clearError);
    email.addListener(_clearError);
    ever(comment, (_) => _clearError());
    ever(selectedPerson, (_) => _clearError());
    ever(selectedStatus, (_) => _clearError());

    // Auto-fill self details if initial referral type is Inside
    if (referralType.value == "Inside") {
      autoFillSelfDetails();
    }

    // Listen to changes in referralType
    ever(referralType, (String type) {
      _clearError();
      if (type == "Inside") {
        autoFillSelfDetails();
      } else if (type == "Outside") {
        // Clear fields when switching to Outside
        address.clear();
        phone.clear();
        email.clear();
      }
    });
  }

  void _clearError() {
    if (errorMessage.value.isNotEmpty) {
      errorMessage.value = "";
    }
  }

  Future<void> autoFillSelfDetails() async {
    try {
      final user = await HomeApi.fetchUser();
      address.text = (user["name"] ?? "").toString();
      
      String mobileVal = (user["mobile"] ?? user["phone"] ?? "").toString();
      mobileVal = mobileVal.replaceAll(RegExp(r'[\s\-()]+'), '');
      if (mobileVal.length > 10 && mobileVal.startsWith("91")) {
        mobileVal = mobileVal.substring(2);
      }
      phone.text = mobileVal;

      email.text = (user["email"] ?? "").toString();
    } catch (e) {
      debugPrint("Error auto-filling self details: $e");
    }
  }

  void loadUsers() async {
    try {
      final allUsers = await HomeApi.fetchAllUsers();
      final loggedInSno = AppSession.userSno;

      final filtered = allUsers
          .where((u) => u['sno'].toString() != loggedInSno)
          .toList();

      filtered.sort((a, b) => a['name']
          .toString()
          .toLowerCase()
          .compareTo(b['name'].toString().toLowerCase()));

      users.value = filtered;
      filteredUsers.value = filtered;
    } catch (e) {
      AppSnackbar.error("Failed to load users");
    }
  }

  void _searchUser() {
    String query = searchController.text.toLowerCase();

    if (query.isEmpty) {
      filteredUsers.value = users;
    } else {
      filteredUsers.value = users
          .where((u) => u['name'].toString().toLowerCase().contains(query))
          .toList();
    }
  }

  RxString selectedPerson = ''.obs;
  RxBool isOpeningSheet = false.obs;

  final List<String> statusList = [
    "Request Accepted",
    "Details Provided",
    "Contact Established",
    "Work in Progress"
  ];

  var selectedStatus = "".obs;

  final phone = TextEditingController();
  final email = TextEditingController();
  final address = TextEditingController();
  final commentController = TextEditingController();
  var hotLevel = 5.0.obs;
  final comment = "".obs;
  String get hotRating {
    if (hotLevel.value >= 8) return "hot";
    if (hotLevel.value >= 5) return "warm";
    return "cold";
  }

  Future<void> fetchUsers() async {
    try {
      isOpeningSheet.value = true;
      final allUsers = await HomeApi.fetchAllUsers();
      final loggedInSno = AppSession.userSno;

      final filtered = allUsers
          .where((u) => u['sno'].toString() != loggedInSno)
          .toList();

      filtered.sort((a, b) => a['name']
          .toString()
          .toLowerCase()
          .compareTo(b['name'].toString().toLowerCase()));

      users.assignAll(filtered);
      filteredUsers.assignAll(filtered);
    } catch (e) {
      AppSnackbar.error("Failed to load users");
    } finally {
      isOpeningSheet.value = false;
    }
  }

  Future<void> submitOutsideReferral(BuildContext context) async {
    errorMessage.value = "";

    if (selectedPerson.value.isEmpty) {
      const msg = "Please select a member to refer";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    if (selectedStatus.value.isEmpty) {
      const msg = "Please select referral status";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    if (address.text.trim().isEmpty) {
      const msg = "Please enter client / contact name";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    final phoneVal = phone.text.trim();
    if (phoneVal.isEmpty) {
      const msg = "Please enter a 10-digit telephone number";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    final cleanedPhone = phoneVal.replaceAll(RegExp(r'[\s\-()]+'), '');
    final phoneRegex = RegExp(r'^(?:\+?91)?[0-9]{10}$');
    if (!phoneRegex.hasMatch(cleanedPhone)) {
      const msg = "Telephone number must be a valid 10-digit number";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    final emailVal = email.text.trim();
    if (emailVal.isNotEmpty) {
      final emailRegex = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');
      if (!emailRegex.hasMatch(emailVal)) {
        const msg = "Please enter a valid email address";
        errorMessage.value = msg;
        AppSnackbar.error(msg);
        return;
      }
    }

    if (comment.value.trim().isEmpty) {
      const msg = "Please enter referral comments / details";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    try {
      isLoading.value = true;

      final isActive = await SessionGuard.verifyActiveAccount(
        silentOnNetworkError: false,
      );
      if (!isActive) return;

      final userSno = AppSession.userSno;
      if (userSno == null) throw Exception("Session expired. Please login again.");

      List<int> referralUserIds = users
          .where((u) => u['name'] == selectedPerson.value)
          .map<int>((u) => int.parse(u['sno'].toString()))
          .toList();

      final response = await HomeApi.insertReferral(
        userId: int.parse(userSno),
        referralUserIds: referralUserIds,
        referralType: referralType.value,
        referralStatus: selectedStatus.value,
        email: emailVal,
        mobile: cleanedPhone,
        address: address.text.trim(),
        comment: comment.value.trim(),
        referralHotRating: hotRating.toUpperCase(),
      );

      if (response["status"] == true) {
        // Send Notification to each recipient
        try {
          final senderName = await NotificationHelperService.getSenderName();
          final typeText = referralType.value;
          for (int recipientId in referralUserIds) {
            await NotificationHelperService.sendNotificationToUser(
              recipientUserId: recipientId,
              title: "New Referral Received! 💼",
              detail: "$senderName shared a $typeText referral with you.",
            );
          }
        } catch (err) {
        }
      }

      if (response["status"] == true) {
        // Clear form fields
        selectedPerson.value = "";
        selectedStatus.value = "";
        phone.clear();
        email.clear();
        address.clear();
        comment.value = "";
        hotLevel.value = 5.0;
        referralType.value = "Outside";

        // Show success popup
        _showSuccessPopup(context);
      } else {
        const msg = "Referral submission failed. Please try again.";
        errorMessage.value = msg;
        AppSnackbar.error(msg);
      }
    } catch (e) {
      String errorMsg = e.toString().replaceFirst("Exception: ", "").trim();
      if (errorMsg.isEmpty) {
        errorMsg = "Failed to submit referral. Please try again.";
      }
      errorMessage.value = errorMsg;
      AppSnackbar.error(errorMsg);
    } finally {
      isLoading.value = false;
    }
  }

  /// Show Success Popup
  void _showSuccessPopup(BuildContext context) {
    showDialog(
      context: context,
      barrierDismissible: false, // User cannot tap outside to dismiss
      builder: (BuildContext context) {
        return PopScope(
          canPop: false,
          child: Dialog(
            insetPadding: const EdgeInsets.symmetric(horizontal: 20),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(20),
            ),
            child: Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(20),
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Animated Checkmark
                  TweenAnimationBuilder(
                    tween: Tween<double>(begin: 0, end: 1),
                    duration: const Duration(milliseconds: 500),
                    builder: (context, double value, child) {
                      return Transform.scale(
                        scale: value,
                        child: Container(
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            gradient: const LinearGradient(
                              colors: [Color(0xFF4CAF50), Color(0xFF2E7D32)],
                            ),
                          ),
                          padding: const EdgeInsets.all(16),
                          child: const Icon(
                            Icons.check_rounded,
                            color: Colors.white,
                            size: 50,
                          ),
                        ),
                      );
                    },
                  ),
                  const SizedBox(height: 20),
                  
                  // Success Text
                  Text(
                    "Success!",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 24,
                      fontWeight: FontWeight.bold,
                      color: const Color(0xFF2E7D32),
                    ),
                  ),
                  const SizedBox(height: 10),
                  
                  Text(
                    "Referral Confirmed\nSuccessfully",
                    textAlign: TextAlign.center,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 16,
                      fontWeight: FontWeight.w600,
                      color: Colors.grey.shade700,
                    ),
                  ),
                  const SizedBox(height: 20),
                  
                  // Divider
                  Container(
                    height: 1,
                    color: Colors.grey.shade200,
                  ),
                  const SizedBox(height: 20),
                  
                  // Loading indicator with timer text
                  Column(
                    children: [
                      const SizedBox(
                        width: 30,
                        height: 30,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          valueColor: AlwaysStoppedAnimation<Color>(Color(0xFF4CAF50)),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TweenAnimationBuilder(
                        tween: Tween<double>(begin: 0, end: 1),
                        duration: const Duration(seconds: 3),
                        builder: (context, double value, child) {
                          int secondsLeft = (3 - (value * 3)).ceil();
                          return Text(
                            "Redirecting in $secondsLeft second${secondsLeft != 1 ? 's' : ''}...",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 13,
                              color: Colors.grey.shade500,
                            ),
                          );
                        },
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );

    // Auto redirect after 3 seconds
    Future.delayed(const Duration(seconds: 3), () {
      if (Get.context != null) {
        Navigator.of(Get.context!).pop(); // Close dialog
        Get.offAll(() => BottomNavPage()); // Navigate to bottom nav
      }
    });
  }

  Future<void> pickContact() async {
    try {
      final FlutterNativeContactPicker contactPicker = FlutterNativeContactPicker();
      final contact = await contactPicker.selectContact();
      
      if (contact != null) {
        if (contact.fullName != null) {
          address.text = contact.fullName!;
        }
        
        if (contact.phoneNumbers != null && contact.phoneNumbers!.isNotEmpty) {
          String rawPhone = contact.phoneNumbers!.first;
          // Strip out spaces, dashes, parentheses and non-digits
          String digits = rawPhone.replaceAll(RegExp(r'\D'), '');
          // If it has 12 digits and starts with 91, strip the country code
          if (digits.length == 12 && digits.startsWith('91')) {
            digits = digits.substring(2);
          } else if (digits.length == 11 && digits.startsWith('0')) {
            // If it starts with 0 (e.g. 09876543210), strip the leading 0
            digits = digits.substring(1);
          }
          phone.text = digits;
        }
      }
    } catch (e) {
      debugPrint("Error picking contact: $e");
    }
  }

  @override
  void onClose() {
    phone.removeListener(_clearError);
    email.removeListener(_clearError);
    address.removeListener(_clearError);
    phone.dispose();
    email.dispose();
    address.dispose();
    commentController.dispose();
    searchController.dispose();
    super.onClose();
  }
}