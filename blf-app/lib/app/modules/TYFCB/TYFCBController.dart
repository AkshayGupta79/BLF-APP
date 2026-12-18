
import 'package:blf/app/modules/Referral/referral_api.dart';
import 'package:blf/app/services/app_session.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/app/services/session_guard.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../../utils/app_snackbar.dart';
import '../../services/notification_helper_service.dart';
import '../bottombar/bottom_nav_page.dart';

class TyfcbController extends GetxController {
  /// TEXT CONTROLLERS
  TextEditingController amount = TextEditingController();
  TextEditingController searchController = TextEditingController();
  TextEditingController descriptionController = TextEditingController();

  /// LINKED REFERRAL (When converting from Received Referral)
  Rx<Map<String, dynamic>?> linkedReferral = Rx<Map<String, dynamic>?>(null);
  RxString selectedPersonId = ''.obs;

  /// FORM VALUES
  var businessCategory = ''.obs;
  var referralType = 'Inside'.obs;
  var comment = ''.obs;

  /// APPROVAL STATUS
  var senderApproved = true.obs;
  var receiverApproved = false.obs;

  /// MULTIPLE PEOPLE SELECTION (Names)
  RxString selectedPerson = ''.obs;
  RxBool isOpeningSheet = false.obs;

  /// USERS FROM API
  RxList<Map<String, dynamic>> users = <Map<String, dynamic>>[].obs;

  /// FILTERED USERS (For Search UI)
  RxList<Map<String, dynamic>> filteredUsers = <Map<String, dynamic>>[].obs;

  /// BUSINESS CATEGORIES
  List<String> businessCategories = [
    'New Business',
    'Repeat Business',
    'Referral',
    'Project',
    'Service',
  ];

  /// REFERRAL TYPES
  List<String> referralTypes = ['Inside', 'Outside'];

  final RxBool isLoading = false.obs;
  final RxString errorMessage = "".obs;

  @override
  void onInit() {
    super.onInit();
    loadUsers();
    searchController.addListener(_searchUser);
    amount.addListener(_clearError);
    descriptionController.addListener(_clearError);
    ever(comment, (_) => _clearError());
    ever(selectedPerson, (_) => _clearError());
    ever(businessCategory, (_) => _clearError());
  }

  void _clearError() {
    if (errorMessage.value.isNotEmpty) {
      errorMessage.value = "";
    }
  }

  /// INITIALIZE FROM RECEIVED REFERRAL
  void initFromReferral(Map<String, dynamic> data) {
    linkedReferral.value = data;

    // Recipient Name & ID (The member who gave this referral)
    final giverName = (data["referral_user_name"] ?? "").toString().trim();
    if (giverName.isNotEmpty && giverName.toLowerCase() != "member") {
      selectedPerson.value = giverName;
    }

    final giverUserId = (data["user_id"] ?? "").toString();
    if (giverUserId.isNotEmpty) {
      selectedPersonId.value = giverUserId;
    }

    // Referral Type (Inside / Outside)
    final rawType = (data["referral_type"] ?? "").toString().toLowerCase();
    if (rawType.contains("outside")) {
      referralType.value = "Outside";
    } else {
      referralType.value = "Inside";
    }

    // Category
    businessCategory.value = "Referral";

    // Description
    final clientName = (data["address"] ?? "").toString().trim();
    final clientComment = (data["comment"] ?? "").toString().trim();
    final refId = (data["sno"] ?? "").toString();

    String desc = "Deal closed";
    if (clientName.isNotEmpty) {
      desc += " for $clientName";
    }
    if (clientComment.isNotEmpty) {
      desc += " ($clientComment)";
    }
    if (refId.isNotEmpty) {
      desc += ". [Linked Referral #$refId]";
    }

    comment.value = desc;
    descriptionController.text = desc;
  }

  /// LOAD USERS EXCLUDING LOGGED-IN USER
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

      // If pre-linked by user ID, match name
      if (selectedPersonId.value.isNotEmpty) {
        final matched = users.firstWhereOrNull(
          (u) => u['sno'].toString() == selectedPersonId.value,
        );
        if (matched != null) {
          selectedPerson.value = matched['name'].toString();
        }
      }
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

  /// SUBMIT TYFCB
  void submitTYFCB(BuildContext context) async {
    errorMessage.value = "";

    // 1. Validate Member
    if (selectedPerson.value.trim().isEmpty && selectedPersonId.value.trim().isEmpty) {
      const msg = "Please select a member to acknowledge";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    // 2. Validate Amount
    final amountText = amount.text.trim();
    if (amountText.isEmpty) {
      const msg = "Please enter the closed business amount";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    final parsedAmount = double.tryParse(amountText);
    if (parsedAmount == null || parsedAmount <= 0) {
      const msg = "Please enter a valid amount greater than ₹0";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    // 3. Validate Business Category
    if (businessCategory.value.trim().isEmpty) {
      const msg = "Please select a business category (e.g. New Business, Referral)";
      errorMessage.value = msg;
      AppSnackbar.error(msg);
      return;
    }

    // 4. Validate Description
    if (descriptionController.text.trim().isEmpty && comment.value.trim().isEmpty) {
      const msg = "Please enter deal description / business details";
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
      if (userSno == null) {
        throw Exception("Session expired. Please login again.");
      }

      List<int> givenUserIds = users
          .where((u) => u['name'] == selectedPerson.value)
          .map<int>((u) => int.parse(u['sno'].toString()))
          .toList();

      // Fallback: If not matched by name, resolve from selectedPersonId
      if (givenUserIds.isEmpty && selectedPersonId.value.isNotEmpty) {
        final parsedId = int.tryParse(selectedPersonId.value);
        if (parsedId != null) {
          givenUserIds = [parsedId];
        }
      }

      if (givenUserIds.isEmpty) {
        throw Exception("Unable to find selected member ID");
      }

      // Sync description text
      if (descriptionController.text.trim().isNotEmpty) {
        comment.value = descriptionController.text.trim();
      }

      await HomeApi.insertThankYou(
        userId: int.parse(userSno),
        amount: parsedAmount,
        businessCategory: businessCategory.value,
        referralType: referralType.value,
        description: comment.value,
        date: DateTime.now().toString().split(" ")[0],
        givenUserIds: givenUserIds,
      );

      // Auto-update linked referral status to "Got the business"
      if (linkedReferral.value != null) {
        try {
          final ref = linkedReferral.value!;
          final refSno = int.tryParse(ref["sno"].toString());
          final refUserId = int.tryParse((ref["referral_user_id"] ?? "").toString()) ??
              int.tryParse(userSno);

          if (refSno != null && refUserId != null) {
            await ReferralApi.updateReferral(
              sno: refSno,
              referralUserId: refUserId,
              referralType: (ref["referral_type"] ?? referralType.value).toString(),
              referralStatus: "Got the business",
              email: (ref["email"] ?? "").toString(),
              mobile: (ref["mobile"] ?? "").toString(),
              address: (ref["address"] ?? "").toString(),
              comment: (ref["comment"] ?? "").toString(),
              referralHotRating: (ref["referral_hot_rating"] ?? "HOT").toString(),
              date: (ref["date"] ?? DateTime.now().toString().split(" ")[0]).toString(),
            );
          }
        } catch (refErr) {
          debugPrint("Note: Auto-updating referral status skipped: $refErr");
        }
      }

      // Send Notification to each recipient
      try {
        final senderName = await NotificationHelperService.getSenderName();
        final catText = businessCategory.value;
        for (int recipientId in givenUserIds) {
          await NotificationHelperService.sendNotificationToUser(
            recipientUserId: recipientId,
            title: "New Business Punch Received! 🎉",
            detail: "$senderName punched business worth ₹$amountText ($catText) for you.",
          );
        }
      } catch (err) {
      }

      // Show success popup
      _showSuccessPopup(context);

    } catch (e) {
      String errorMsg = e.toString().replaceFirst("Exception: ", "").trim();
      if (errorMsg.isEmpty) {
        errorMsg = "Failed to submit acknowledgement. Please try again.";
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
                            gradient: LinearGradient(
                              colors: [Colors.green.shade400, Colors.green.shade700],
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
                      color: Colors.green.shade700,
                    ),
                  ),
                  const SizedBox(height: 10),
                  
                  Text(
                    "Acknowledgement Submitted\nSuccessfully",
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
                          valueColor: AlwaysStoppedAnimation<Color>(Colors.green),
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
        Get.offAll(() => BottomNavPage()); // Return to Dashboard
      }
    });
  }

  @override
  void onClose() {
    amount.removeListener(_clearError);
    descriptionController.removeListener(_clearError);
    amount.dispose();
    searchController.dispose();
    descriptionController.dispose();
    super.onClose();
  }
}