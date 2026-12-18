import 'package:blf/app/modules/bottombar/bottom_nav_page.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import '../../../../utils/app_snackbar.dart';
import '../../../services/home_api.dart';
import '../../../services/app_session.dart';
import '../../../services/session_guard.dart';
import '../../../services/notification_helper_service.dart';
import 'package:intl/intl.dart';
import 'dart:io';
import 'package:image_picker/image_picker.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/utils/image_utils.dart';

class OneToOneMeetingController extends GetxController {
  /// USERS FROM API
  RxList<Map<String, dynamic>> users = <Map<String, dynamic>>[].obs;
  RxList<Map<String, dynamic>> filteredUsers = <Map<String, dynamic>>[].obs;

  /// SELECTED PERSONS (NAMES)
  RxString selectedPerson = ''.obs;
  RxBool isOpeningSheet = false.obs;
  Rx<File?> meetingImage = Rx<File?>(null);
  final ImagePicker picker = ImagePicker();

  final TextEditingController searchController = TextEditingController();

  /// INITIATED BY
  var selectedInitiatedBy = "Myself".obs;
  final List<String> initiatedByList = ["Invited By", "Myself"];

  /// FORM DATA
  final locationController = TextEditingController();
  var meetingDate = DateTime.now().obs;
  var agenda = ''.obs;
  var summary = ''.obs;

  /// FOLLOW-UP
  var followUpReminder = false.obs;

  final RxBool isLoading = false.obs;
  final RxString errorMessage = "".obs;

  @override
  void onInit() {
    super.onInit();
    searchController.addListener(_searchUser);
    locationController.addListener(_clearError);
    ever(selectedPerson, (_) => _clearError());
    ever(agenda, (_) => _clearError());
    ever(summary, (_) => _clearError());
  }

  void _clearError() {
    if (errorMessage.value.isNotEmpty) {
      errorMessage.value = "";
    }
  }

  Future<void> pickImage() async {
    final File? file = await ImageUtils.pickAndCompressImage(
      source: ImageSource.gallery,
      quality: 70,
      maxWidth: 1280,
      maxHeight: 1280,
    );

    if (file != null) {
      meetingImage.value = file;
    }
  }

  Future<void> fetchUsers() async {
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

      users.assignAll(filtered);
      filteredUsers.assignAll(filtered);
    } catch (e) {
      AppSnackbar.error("Failed to load users");
    }
  }

  /// LOAD USERS EXCLUDING LOGGED IN USER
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

  /// SEARCH USER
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

  void submitMeeting(BuildContext context) async {
    errorMessage.value = "";

    if (selectedPerson.value.trim().isEmpty) {
      const msg = "Please select the member you met with";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    if (locationController.text.trim().isEmpty) {
      const msg = "Please enter the meeting location";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    if (agenda.value.trim().isEmpty) {
      const msg = "Please enter or select the meeting agenda / topic";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    if (summary.value.trim().isEmpty) {
      const msg = "Please enter meeting summary / discussion notes";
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

      List<int> withUserIds = users
          .where((u) => u['name'] == selectedPerson.value)
          .map<int>((u) => int.parse(u['sno'].toString()))
          .toList();

      await HomeApi.insertMeeting(
        userId: int.parse(userSno),
        withUserIds: withUserIds,
        location: locationController.text.trim(),
        meetingDate: meetingDate.value,
        initiatedBy: selectedInitiatedBy.value,
        agenda: agenda.value.trim(),
        meetingSummary: summary.value.trim(),
        image: meetingImage.value,
      );

      // Send Notification to recipient(s)
      try {
        final senderName = await NotificationHelperService.getSenderName();
        final dateStr = DateFormat('yyyy-MM-dd').format(meetingDate.value);
        for (int recipientId in withUserIds) {
          await NotificationHelperService.sendNotificationToUser(
            recipientUserId: recipientId,
            title: "New P2P 1-to-1 Meeting Logged! 🤝",
            detail: "$senderName logged a 1-to-1 meeting with you for $dateStr.",
          );
        }
      } catch (err) {
      }

      /// ✅ CLEAR FORM DATA
      selectedPerson.value = '';
      locationController.clear();
      agenda.value = '';
      summary.value = '';
      meetingImage.value = null;
      selectedInitiatedBy.value = "Myself";
      meetingDate.value = DateTime.now();

      // Show success popup
      _showSuccessPopup(context);

    } catch (e) {
      String errorMsg = e.toString().replaceFirst("Exception: ", "").trim();
      if (errorMsg.isEmpty) {
        errorMsg = "Failed to schedule meeting. Please try again.";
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
                    "Meeting Scheduled\nSuccessfully",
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

  @override
  void onClose() {
    locationController.removeListener(_clearError);
    locationController.dispose();
    searchController.dispose();
    super.onClose();
  }
}