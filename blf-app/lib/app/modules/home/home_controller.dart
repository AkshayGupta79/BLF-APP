import 'dart:async';
import 'package:blf/app/services/app_session.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/app/services/app_cache_manager.dart';
import 'package:blf/app/services/fcm_service.dart';
import 'package:blf/app/services/session_guard.dart';
import 'package:blf/app/modules/Referral/referral_api.dart';
import 'package:blf/app/modules/Testimonials_Quick/testi_api.dart';
import 'package:blf/app/modules/Community/Testimonials/testimonials_api.dart';
import 'package:blf/app/modules/Community/Testimonials/testimonials_controller.dart';
import 'package:blf/app/modules/Referral/referral_controller.dart';
import 'package:blf/app/modules/P2P/p2p_api.dart';
import 'package:blf/app/modules/P2P/p2p_controller.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_api.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_controller.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';
import 'package:blf/utils/api_config.dart';

class HomeController extends GetxController with WidgetsBindingObserver {
  /// ───────────────── HEADER INFO ─────────────────
  var userName = ''.obs;
  var userEmail = ''.obs;
  var company = ''.obs;
  var status = 'Active'.obs;
  var dueDate = 'Due Date: 04/01/2021'.obs;
  var selectedPeriod = '3 Months'.obs;
  RxString profileImageUrl = ''.obs;
  Timer? autoRefreshTimer;

  /// 📅 MEETING DATA
  RxString nextMeeting = ''.obs;
  RxString meetingPlace = ''.obs;

  RxList<Map<String, dynamic>> meetingNotifications =
      <Map<String, dynamic>>[].obs;

  /// ✅ ATTENDANCE STATE
  RxString attendanceStatus = ''.obs; // present / absent
  RxBool showReasonField = false.obs;

  /// 📝 ABSENT REASON
  TextEditingController absentReasonController = TextEditingController();

  /// 📅 UPCOMING EVENTS & MEETINGS LISTS
  RxList<Map<String, dynamic>> upcomingEvents = <Map<String, dynamic>>[].obs;
  RxList<Map<String, dynamic>> adminUpcomingEvents = <Map<String, dynamic>>[].obs;
  RxList<Map<String, dynamic>> personalUpcomingEvents = <Map<String, dynamic>>[].obs;

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused) {
      autoRefreshTimer?.cancel();
    } else if (state == AppLifecycleState.resumed) {
      startAutoRefresh();
      refreshHome(); // ADD THIS
    }
  }

  @override
  void onClose() {
    WidgetsBinding.instance.removeObserver(this);
    autoRefreshTimer?.cancel();
    absentReasonController.dispose();
    super.onClose();
  }

  void controllerUpdateSlips(Map<String, dynamic> data) {
    slips[0]['displayValue'].value =
        (data["thankyou"]?["given_Thankyou_count"] ?? 0).toString();

    slips[1]['displayValue'].value =
        ((data["referral"]?["inside_count"] ?? 0) +
                (data["referral"]?["outside_count"] ?? 0))
            .toString();

    slips[2]['displayValue'].value = (data["person_to_person_count"] ?? 0)
        .toString();

    slips[3]['displayValue'].value = productAppreciationCount.value.toString();

    slips[4]['displayValue'].value = (data["visitor_count"] ?? 0).toString();
  }

  Future<void> refreshHomeNotificationsOnly() async {
    try {
      if (userSno.value.isEmpty) return;

      final isActive = await SessionGuard.verifyActiveAccount();
      if (!isActive) return;

      // 1. Fetch fresh dashboard count metrics
      final dashboard = await HomeApi.fetchDashboard(userSno.value);
      _populateDashboardMetrics(dashboard);

      // 2. Fetch fresh notifications & events
      final notificationData = await HomeApi.fetchTodayMeetingNotification(
        userId: userSno.value,
      );
      meetingNotifications.value = notificationData;
      if (Get.isRegistered<NotificationController>()) {
        Get.find<NotificationController>().loadNotifications(silent: true);
      }
      await loadUpcomingEvents();
    } catch (e) {
      debugPrint("Lightweight auto-refresh error: $e");
    }
  }

  /// ⏱️ 30-Second Auto-Refresh Timer
  void startAutoRefresh() {
    autoRefreshTimer?.cancel();

    autoRefreshTimer = Timer.periodic(const Duration(seconds: 30), (
      timer,
    ) async {
      if (isRefreshing) return;

      isRefreshing = true;
      try {
        await refreshHomeNotificationsOnly();
      } catch (_) {}
      isRefreshing = false;
    });
  }

  Future<void> loadMonthlyDashboard(int months) async {
    try {
      if (userSno.value.isEmpty) return;

      // ⚡ Read cache first for 0ms instant render
      final cachedMonthly = AppCacheManager.readMap("cached_monthly_${userSno.value}_$months");
      if (cachedMonthly != null) {
        updateAllDashboardValues(cachedMonthly);
      }

      final data = await HomeApi.fetchMonthlyDashboard(
        sno: userSno.value,
        periodMonths: months,
      );

      // Save fresh data to local cache
      await AppCacheManager.write("cached_monthly_${userSno.value}_$months", data);
      updateAllDashboardValues(data);
    } catch (e) {
      debugPrint("Error loading monthly dashboard: $e");
      final cachedMonthly = AppCacheManager.readMap("cached_monthly_${userSno.value}_$months");
      if (cachedMonthly == null) {
        resetValues();
      }
    }
  }

  Future<void> markAttendance({
    required int sno,
    required String status,
    required String attend,
  }) async {
    final success = await HomeApi.updateAttendance(
      sno: sno,
      status: status,
      attend: attend,
    );

    if (success) {
      Get.snackbar("Success", "Attendance updated to $status",
          backgroundColor: Colors.green, colorText: Colors.white);
      await loadTodayMeetingNotification();
      FcmService.syncDeviceToken();
    } else {
      Get.snackbar("Error", "Failed to update attendance",
          backgroundColor: Colors.red, colorText: Colors.white);
    }
  }

  Future<void> loadTodayMeetingNotification() async {
    if (userSno.value.isEmpty) return;

    final rawData = await HomeApi.fetchTodayMeetingNotification(
      userId: userSno.value,
    );

    final activeAdminEvents = await HomeApi.fetchActiveAdminEvents();

    final List<Map<String, dynamic>> filteredData = [];
    for (var item in rawData) {
      final uploadBy = (item["upload_by"] ?? "").toString().toLowerCase().trim();
      if (uploadBy == "admin" || uploadBy == "system") {
        final hasActive = HomeApi.isNotificationAssignedActiveAdminEvent(
          item,
          activeAdminEvents,
          userSno.value,
        );
        if (hasActive) {
          filteredData.add(item);
        }
      } else {
        filteredData.add(item);
      }
    }

    meetingNotifications.value = filteredData;
    await loadUpcomingEvents();
  }

  Future<void> loadReceivedReferralsAndAppreciation() async {
    if (userSno.value.isEmpty) return;

    // ⚡ Read cached values first
    final cachedTestiRec = AppCacheManager.readList("cached_testi_received_${userSno.value}");
    if (cachedTestiRec != null) {
      receivedTestimonialsList = List<Map<String, dynamic>>.from(cachedTestiRec);
      productAppreciationReceivedCount.value = receivedTestimonialsList.length;
    }

    final cachedTestiGiv = AppCacheManager.readList("cached_testi_given_${userSno.value}");
    if (cachedTestiGiv != null) {
      givenTestimonialsList = List<Map<String, dynamic>>.from(cachedTestiGiv);
      productAppreciationGivenCount.value = givenTestimonialsList.length;
    }

    productAppreciationCount.value = productAppreciationGivenCount.value + productAppreciationReceivedCount.value;

    final cachedRefRec = AppCacheManager.readList("cached_referrals_rec_${userSno.value}");
    if (cachedRefRec != null) {
      receivedReferralsList = List<Map<String, dynamic>>.from(cachedRefRec);
      int inRec = 0;
      int outRec = 0;
      for (var ref in receivedReferralsList) {
        final type = (ref["referral_type"] ?? "").toString().toLowerCase().trim();
        if (type.contains("outside")) {
          outRec++;
        } else {
          inRec++;
        }
      }
      insideReferralReceived.value = inRec;
      outsideReferralReceived.value = outRec;
      ReferralRecieved.value = receivedReferralsList.length;
    }

    final cachedRefGiv = AppCacheManager.readList("cached_referrals_giv_${userSno.value}");
    if (cachedRefGiv != null) {
      final givenRefList = List<Map<String, dynamic>>.from(cachedRefGiv);
      int inGiv = 0;
      int outGiv = 0;
      for (var ref in givenRefList) {
        final type = (ref["referral_type"] ?? "").toString().toLowerCase().trim();
        if (type.contains("outside")) {
          outGiv++;
        } else {
          inGiv++;
        }
      }
      insideReferralCount.value = inGiv;
      outsideReferralCount.value = outGiv;
      dashboardReferralGiven.value = givenRefList.length;
    }

    // 1. Fetch Product Appreciation Received & Given concurrently
    try {
      final results = await Future.wait([
        TestimonialApi.fetchReceived(userSno.value),
        TestimonialApi.fetchGiven(userSno.value),
      ]);

      receivedTestimonialsList = results[0];
      givenTestimonialsList = results[1];

      productAppreciationReceivedCount.value = receivedTestimonialsList.length;
      productAppreciationGivenCount.value = givenTestimonialsList.length;
      productAppreciationCount.value = productAppreciationGivenCount.value + productAppreciationReceivedCount.value;

      await AppCacheManager.write("cached_testi_received_${userSno.value}", receivedTestimonialsList);
      await AppCacheManager.write("cached_testi_given_${userSno.value}", givenTestimonialsList);
    } catch (e) {
      debugPrint("Error fetching product appreciation: $e");
    }

    // 2. Fetch Received & Given Referrals concurrently
    try {
      final results = await Future.wait([
        ReferralApi.fetchReferralsByField(field: "referral_user_id", value: userSno.value),
        ReferralApi.fetchReferralsByField(field: "user_id", value: userSno.value),
      ]);

      final receivedReferrals = results[0];
      final givenReferrals = results[1];

      int insideRec = 0;
      int outsideRec = 0;

      for (var ref in receivedReferrals) {
        final type = (ref["referral_type"] ?? "").toString().toLowerCase().trim();
        if (type.contains("outside")) {
          outsideRec++;
        } else {
          insideRec++;
        }
      }

      receivedReferralsList = receivedReferrals;
      insideReferralReceived.value = insideRec;
      outsideReferralReceived.value = outsideRec;
      ReferralRecieved.value = receivedReferrals.length;

      int insideGiv = 0;
      int outsideGiv = 0;

      for (var ref in givenReferrals) {
        final type = (ref["referral_type"] ?? "").toString().toLowerCase().trim();
        if (type.contains("outside")) {
          outsideGiv++;
        } else {
          insideGiv++;
        }
      }

      insideReferralCount.value = insideGiv;
      outsideReferralCount.value = outsideGiv;
      dashboardReferralGiven.value = givenReferrals.length;

      await AppCacheManager.write("cached_referrals_rec_${userSno.value}", receivedReferrals);
      await AppCacheManager.write("cached_referrals_giv_${userSno.value}", givenReferrals);
    } catch (e) {
      debugPrint("Error fetching referrals: $e");
    }

    // 3. Fetch BAC Received & sum amount
    try {
      final cachedBacRec = AppCacheManager.readList("cached_testi_rec_list");
      if (cachedBacRec != null) {
        double sumAmt = 0.0;
        for (var item in cachedBacRec) {
          sumAmt += (double.tryParse(item["amount"]?.toString() ?? "0") ?? 0.0);
        }
        if (sumAmt > 0) thankYouReceivedAmount.value = sumAmt;
      }

      final bacRecList = await TestimonialsApi.fetchReceived(userSno.value);
      double sumAmt = 0.0;
      for (var item in bacRecList) {
        sumAmt += (double.tryParse(item["amount"]?.toString() ?? "0") ?? 0.0);
      }
      thankYouReceivedAmount.value = sumAmt;
    } catch (e) {
      debugPrint("Error fetching BAC received amount: $e");
    }
  }

  Future<void> loadHomeData() async {
    try {
      final userSnoSession = AppSession.userSno;
      if (userSnoSession != null && userSnoSession.isNotEmpty) {
        userSno.value = userSnoSession;
        // ⚡ Cache-First: Instant Render Dashboard & Group Info from disk (0ms)
        final cachedDashboard = AppCacheManager.readMap("cached_dashboard_$userSnoSession");
        if (cachedDashboard != null) {
          _populateDashboardMetrics(cachedDashboard);
        }
        final cachedGroupName = AppCacheManager.read("cached_group_name_$userSnoSession");
        if (cachedGroupName != null && cachedGroupName.toString().isNotEmpty) {
          userGroupName.value = cachedGroupName.toString();
        }
        final cachedGroupImg = AppCacheManager.read("cached_group_img_$userSnoSession");
        if (cachedGroupImg != null && cachedGroupImg.toString().isNotEmpty) {
          userGroupImageUrl.value = cachedGroupImg.toString();
        }
        final cachedProfile = AppCacheManager.readMap("cached_user_profile_$userSnoSession");
        if (cachedProfile != null) {
          if (userName.value.isEmpty) {
            userName.value = (cachedProfile["name"] ?? "").toString();
          }
          if (userEmail.value.isEmpty) {
            userEmail.value = (cachedProfile["email"] ?? "").toString();
          }
          if (company.value.isEmpty) {
            company.value = (cachedProfile["business_name"] ?? "").toString();
          }
          if (profileImageUrl.value.isEmpty) {
            profileImageUrl.value = (cachedProfile["profile_image_url"] ?? "").toString();
          }
          if (userJoiningDate.value.isEmpty) {
            userJoiningDate.value = (cachedProfile["joining_date"] ?? "").toString();
          }
        }
      }

      final userData = await HomeApi.fetchUser();

      if (SessionGuard.isMembershipBlocked(userData)) {
        SessionGuard.forceLogoutBlocked(userData);
        return;
      }

      userName.value = userData["name"] ?? "";
      userEmail.value = userData["email"] ?? "";
      company.value = userData["business_name"] ?? "";
      status.value = userData["status"] == 1 ? "Active" : "Inactive";
      userJoiningDate.value = (userData["joining_date"] ?? userData["date"] ?? "")
          .toString()
          .split(' ')
          .first
          .split('T')
          .first
          .trim();

      nextMeeting.value = userData["date"] ?? "";
      meetingPlace.value = userData["business_address"] ?? "";

      userSno.value = userData["sno"].toString();

      final String imagePath = userData["profile_image"] ?? "";

      profileImageUrl.value = ApiConfig.resolveImageUrl(imagePath);

      await AppCacheManager.write("cached_user_profile_${userSno.value}", {
        "name": userName.value,
        "email": userEmail.value,
        "business_name": company.value,
        "profile_image_url": profileImageUrl.value,
        "joining_date": userJoiningDate.value,
      });

      // ⚡ FAST: Load group details immediately so it doesn't wait for other calls!
      await loadUserGroupInfo(userSno.value);

      await loadTodayMeetingNotification();
      FcmService.syncDeviceToken();

      /// DASHBOARD API
      try {
        final dashboard = await HomeApi.fetchDashboard(
          userData["sno"].toString(),
        );

        // Save fresh dashboard data to local cache
        await AppCacheManager.write("cached_dashboard_${userData["sno"]}", dashboard);
        _populateDashboardMetrics(dashboard);
      } catch (e) {
        debugPrint("Error loading dashboard metrics: $e");
      }

      await loadReceivedReferralsAndAppreciation();
      await loadP2PAndMonthlyMeetingMetrics();
    } catch (e) {
      debugPrint("API Error: $e");
    }
  }

  Future<void> loadUserGroupInfo(String userId) async {
    if (userId.isEmpty) return;
    try {
      final groupInfo = await HomeApi.fetchUserGroupDetails(userId);
      if (groupInfo != null) {
        final gName = (groupInfo["name"] ?? "").toString().trim();
        if (gName.isNotEmpty) {
          userGroupName.value = gName;
          await AppCacheManager.write("cached_group_name_$userId", gName);
        }

        String img = (groupInfo["profile_image"] ?? "").toString().trim();
        if (img.isNotEmpty) {
          String cleanImg = img.replaceAll("../img/", "").replaceAll("../", "");
          String fullUrl = "${ApiConfig.baseUrl}img/$cleanImg";
          userGroupImageUrl.value = Uri.encodeFull(fullUrl);
          await AppCacheManager.write("cached_group_img_$userId", userGroupImageUrl.value);
        }
      }
    } catch (e) {
      debugPrint("Error loading user group info: $e");
    }
  }

  void _populateDashboardMetrics(Map<String, dynamic> dashboard) {
    final int meetingTotal = dashboard["meeting"]?["total"] ?? 0;
    final int referralReceived = dashboard["referral"]?["received"] ?? 0;
    final double totalAmount = (dashboard["thankyou"]?["total_amount"] ?? 0).toDouble();
    final int givenThankyouCount = dashboard["thankyou"]?["given_Thankyou_count"] ?? 0;
    final int recieveThankyouCount = dashboard["thankyou"]?["received_Thankyou_count"] ?? 0;
    final int referralGiven = dashboard["referral"]?["given"] ?? 0;

    /// HEADER
    meetingsCount.value = meetingTotal;
    referralsCount.value = referralReceived;
    revenueCount.value = totalAmount;

    dashboardReferralGiven.value = referralGiven;
    dashboardReferralReceived.value = referralReceived;

    /// GRID
    thankYouGivenCount.value = givenThankyouCount;
    thankYouGivenAmount.value = totalAmount;
    thankYouReceivedCount.value = recieveThankyouCount;
    final double recAmtDash = (dashboard["thankyou"]?["received_amount"] ?? dashboard["thankyou"]?["received_Thankyou_amount"] ?? dashboard["thankyou"]?["received_total_amount"] ?? 0.0).toDouble();
    if (recAmtDash > 0) {
      thankYouReceivedAmount.value = recAmtDash;
    }
    int incGiv = (dashboard["referral"]?["inside_given"] ?? dashboard["referral"]?["given_inside"] ?? dashboard["referral"]?["inside_count"] ?? 0);
    int outGiv = (dashboard["referral"]?["outside_given"] ?? dashboard["referral"]?["given_outside"] ?? dashboard["referral"]?["outside_count"] ?? referralGiven);
    insideReferralCount.value = incGiv;
    outsideReferralCount.value = outGiv;
    p2pMeetingCount.value = meetingTotal;

    // Initialize Referral Received breakdowns
    int incRec = (dashboard["referral"]?["inside_received"] ?? dashboard["referral"]?["received_inside"] ?? 0);
    int outRec = (dashboard["referral"]?["outside_received"] ?? dashboard["referral"]?["received_outside"] ?? 0);
    insideReferralReceived.value = incRec;
    outsideReferralReceived.value = outRec;
    ReferralRecieved.value = referralReceived;
  }

  /// ✅ PRESENT CLICK
  void markPresent() {
    attendanceStatus.value = 'present';
    showReasonField.value = false;
  }

  /// ❌ ABSENT CLICK
  void markAbsent() {
    showReasonField.value = true;
    attendanceStatus.value = ''; // keep empty until submit
  }

  /// 📤 SUBMIT ABSENT
  void submitAttendance() {
    if (absentReasonController.text.trim().isEmpty) {
      Get.snackbar(
        'Reason required',
        'Please enter a reason for absence',
        snackPosition: SnackPosition.BOTTOM,
      );
      return;
    }

    attendanceStatus.value = 'absent';
    showReasonField.value = false;
  }

  List<String> periods = ['3 Months', '6 Months', '12 Months'];
  List<String> months = [
    'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
    'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
  ];

  void clearDateFilter() {
    selectedDate.value = null;
    selectedMonth.value = null;
    selectedPeriod.value = '3 Months';
    if (userSno.value.isNotEmpty) {
      loadMonthlyDashboard(3);
    }
  }

  /// ───────────────── MAIN COUNTS ─────────────────
  var meetingsCount = 0.obs;
  var referralsCount = 0.obs;
  var revenueCount = 0.0.obs;

  /// ───────────────── QUICK STATS ─────────────────
  var tyfcbCount = 0.obs;
  var visitorsCount = 0.obs;
  var speakersCount = 0.obs;
  RxString userSno = ''.obs;
  RxBool isPeriodMode = true.obs; // true = 3/6/12 mode, false = dropdown mode
  bool isRefreshing = false;

  /// ───────────────── THANK YOU STATS ─────────────────
  var thankYouGivenAmount = 0.0.obs;
  var thankYouGivenCount = 0.obs;

  var thankYouReceivedAmount = 0.0.obs;
  var thankYouReceivedCount = 0.obs;

  var ReferralGiven = 0.obs;
  var ReferralRecieved = 0.obs;

  /// ───────────────── REFERRALS & P2P & APPRECIATION ─────────────────
  var outsideReferralCount = 0.obs;
  var insideReferralCount = 0.obs;
  var insideReferralReceived = 0.obs;
  var outsideReferralReceived = 0.obs;
  var p2pMeetingCount = 0.obs;
  var p2pGivenCount = 0.obs;
  var p2pReceivedCount = 0.obs;
  List<Map<String, dynamic>> p2pGivenList = [];
  List<Map<String, dynamic>> p2pReceivedList = [];

  var monthlyMeetingTotal = 0.obs;
  var monthlyMeetingPresent = 0.obs;
  var monthlyMeetingSubstitute = 0.obs;
  var monthlyMeetingAbsent = 0.obs;
  var monthlyMeetingMedical = 0.obs;
  var userJoiningDate = ''.obs;
  List<Map<String, dynamic>> _monthlyMeetingEvents = [];
  List<Map<String, dynamic>> _monthlyMeetingNotifs = [];

  var productAppreciationCount = 0.obs;
  var productAppreciationGivenCount = 0.obs;
  var productAppreciationReceivedCount = 0.obs;
  List<Map<String, dynamic>> receivedTestimonialsList = [];
  List<Map<String, dynamic>> givenTestimonialsList = [];
  List<Map<String, dynamic>> receivedReferralsList = [];

  var dashboardReferralGiven = 0.obs;
  var dashboardReferralReceived = 0.obs;

  RxString userGroupName = "".obs;
  RxString userGroupImageUrl = "".obs;

  // Month & Date filters
  RxnString selectedMonth = RxnString(); // null by default
  Rxn<DateTime> selectedDate = Rxn<DateTime>(); // null by default

  void selectDate(DateTime date) {
    selectedDate.value = date;
    selectedMonth.value = null; // reset month when date is picked
    if (userSno.value.isNotEmpty) {
      loadMonthlyDashboard(3);
    }
  }

  var stats = <Map<String, dynamic>>[
    {
      'title': 'Person to Person (P2P)',
      'type': 'number',
      'displayValue': '0'.obs,
    },
    {'title': 'Outside Referrals', 'type': 'number', 'displayValue': '0'.obs},
    {'title': 'Inside Referrals', 'type': 'number', 'displayValue': '0'.obs},
    {
      'title': 'Business Acknowledgement Given',
      'type': 'number',
      'displayValue': '0'.obs,
    },
    {
      'title': 'Business Acknowledgement Given (Amount)',
      'type': 'amount',
      'displayValue': '0'.obs,
    },
    {
      'title': 'Business Acknowledgement Received',
      'type': 'number',
      'displayValue': '0'.obs,
    },
    {
      'title': 'Business Acknowledgement Received (Amount)',
      'type': 'amount',
      'displayValue': '0'.obs,
    },
    {'title': 'Visitors', 'type': 'number', 'displayValue': '0'.obs},
  ].obs;
  var slips = <Map<String, dynamic>>[
    {'title': 'Business Acknowledgement', 'value': 5, 'displayValue': '0'.obs},
    {'title': 'Referrals', 'value': 8, 'displayValue': '0'.obs},
    {'title': 'Person to Person (P2P)', 'value': 3, 'displayValue': '0'.obs},
    {'title': 'Events', 'value': 6, 'displayValue': '0'.obs},
    {'title': 'Visitors', 'value': 10, 'displayValue': '0'.obs},
  ].obs;

  /// ───────────────── FINAL TARGET VALUES ─────────────────
  final int finalMeetings = 24;
  final int finalReferrals = 12;
  final double finalRevenue = 5200.0;

  final int finalTYFCB = 5;
  final int finalVisitors = 10;
  final int finalSpeakers = 2;

  final double finalThankYouGivenAmount = 12500.0;
  final int finalThankYouGivenCount = 18;

  final double finalThankYouReceivedAmount = 9800.0;
  final int finalThankYouReceivedCount = 14;

  final int finalOutsideReferralCount = 9;
  final int finalInsideReferralCount = 21;
  final int finalP2PMeetingCount = 7;

  /// ───────────────── INIT ─────────────────
  @override
  void onInit() {
    super.onInit();

    WidgetsBinding.instance.addObserver(this); // ADD THIS

    loadHomeData().then((_) async {
      await loadUpcomingEvents();
    });

    startAutoRefresh();
  }

  Future<void> loadUpcomingEvents() async {
    if (userSno.value.isEmpty) return;

    final rawData = await HomeApi.fetchUpcomingEvents(userId: userSno.value);

    final activeAdminEvents = await HomeApi.fetchActiveAdminEvents();

    final String todayStr = DateFormat('yyyy-MM-dd').format(DateTime.now());

    // 1. ADMIN EVENTS: Strictly sourced from Admin Panel events (admin_event_create)
    final List<Map<String, dynamic>> adminList = [];
    final currentUserId = userSno.value.trim();

    for (var ae in activeAdminEvents) {
      // User assignment check: only show to assigned users (empty = nobody assigned)
      final String targetUserIdsRaw = (ae["user_id"] ?? "").toString().trim();
      if (targetUserIdsRaw.isEmpty) {
        continue;
      }
      if (targetUserIdsRaw != "all" && targetUserIdsRaw != "0") {
        final List<String> targetIds = targetUserIdsRaw
            .split(',')
            .map((id) => id.trim())
            .where((id) => id.isNotEmpty)
            .toList();
        if (!targetIds.contains(currentUserId)) {
          continue; // User is not in the assigned users list for this event
        }
      }

      // Date check: If event date has passed before today, do not show
      final String rawEndDate = (ae["end_date_time"] ?? ae["start_date_time"] ?? ae["date"] ?? "").toString();
      final String cleanEndDate = rawEndDate.split(' ').first.split('T').first.trim();
      if (cleanEndDate.isNotEmpty && cleanEndDate.compareTo(todayStr) < 0) {
        continue; // Event date is in the past, do not show
      }

      final String rawStartDate = (ae["start_date_time"] ?? ae["date"] ?? "").toString();
      final String cleanStartDate = rawStartDate.split(' ').first.split('T').first.trim();

      // Cross-reference user's notification to read attendance status
      final String aeSno = (ae["sno"] ?? "").toString().trim();
      Map<String, dynamic>? matchingNotif;
      for (var n in rawData) {
        final nUploadBy = (n["upload_by"] ?? "").toString().toLowerCase().trim();
        if (nUploadBy != "admin" && nUploadBy != "system") continue;
        final nEventId = (n["event_id"] ?? "").toString().trim();
        if (aeSno.isNotEmpty && nEventId.isNotEmpty && nEventId != "0" && nEventId == aeSno) {
          matchingNotif = n;
          break;
        }
        final nTitle = (n["notification_title"] ?? "").toString().toLowerCase().trim();
        final aeTitle = (ae["name"] ?? "").toString().toLowerCase().trim();
        final nDate = (n["notification_push_date"] ?? n["date"] ?? "").toString().split(' ').first.split('T').first.trim();
        if (nTitle == aeTitle && (nDate == cleanStartDate || nDate == cleanEndDate)) {
          matchingNotif = n;
          break;
        }
      }

      final int eventSno = int.tryParse(matchingNotif?["sno"]?.toString() ?? ae["sno"]?.toString() ?? "0") ?? 0;
      final String attendStatus = (matchingNotif?["attend_status"] ?? "").toString();
      final String attendRemark = (matchingNotif?["attend_remark"] ?? "").toString();
      final String actualStatus = (matchingNotif?["actual_status"] ?? "").toString();
      final String actualUpdatedAt = (matchingNotif?["actual_updated_at"] ?? "").toString();

      final String location = (ae["location"] ?? "").toString().trim();
      final String about = (ae["about_event"] ?? "").toString().trim();
      String detail = "";
      if (location.isNotEmpty && about.isNotEmpty) {
        detail = "Location: $location\n$about";
      } else if (location.isNotEmpty) {
        detail = "Location: $location";
      } else {
        detail = about;
      }

      adminList.add({
        "sno": eventSno,
        "title": ae["name"] ?? "Monthly Meeting",
        "detail": detail,
        "date": cleanStartDate,
        "raw_event": matchingNotif ?? ae,
        "is_admin": true,
        "is_meeting": true,
        "attend_status": attendStatus,
        "attend_remark": attendRemark,
        "actual_status": actualStatus,
        "actual_updated_at": actualUpdatedAt,
        "icon": Icons.groups_rounded,
      });
    }

    adminUpcomingEvents.value = adminList;

    // 2. PERSONAL EVENTS: Every personal notification until it gets marked read (user_seen == "0")
    final List<Map<String, dynamic>> personalList = [];
    for (var n in rawData) {
      final uploadBy = (n["upload_by"] ?? n["created_by"] ?? "").toString().toLowerCase().trim();
      final bool isAdmin = (uploadBy == "admin" || uploadBy == "system");
      if (isAdmin) continue;

      final seen = n["user_seen"]?.toString() ?? "0";
      final bool isUnread = (seen == "0" || seen.isEmpty);
      if (!isUnread) continue;

      final String rawDate = (n["notification_push_date"] ?? n["date"] ?? "").toString();
      final String cleanDate = rawDate.split(' ').first.split('T').first;

      personalList.add({
        "sno": n["sno"],
        "title": n["notification_title"] ?? "Personal Event",
        "detail": n["notification_detail"] ?? "",
        "date": cleanDate,
        "raw_event": n,
        "is_admin": false,
        "user_seen": seen,
        "is_meeting": false,
        "icon": _getIconFromTitle(n["notification_title"] ?? ""),
      });
    }

    personalUpcomingEvents.value = personalList;
    upcomingEvents.value = [...adminList, ...personalList];
  }

  Future<void> refreshHome() async {
    try {
      await loadHomeData();

      if (userSno.value.isNotEmpty) {
        if (selectedMonth.value != null && selectedMonth.value!.isNotEmpty) {
          await changeMonth(selectedMonth.value!);
        } else if (selectedPeriod.value.isNotEmpty) {
          int months = int.tryParse(selectedPeriod.value.split(" ")[0]) ?? 3;
          await loadMonthlyDashboard(months);
        }
        await loadUpcomingEvents();
      }

      // Seamlessly sync active child controllers
      if (Get.isRegistered<TestimonialsController>()) {
        Get.find<TestimonialsController>().loadAllData();
      }
      if (Get.isRegistered<ReferralController>()) {
        Get.find<ReferralController>().loadReferrals();
      }
      if (Get.isRegistered<P2PController>()) {
        Get.find<P2PController>().loadMeetings();
      }
    } catch (_) {}
  }

  IconData _getIconFromTitle(String title) {
    final lower = title.toLowerCase();

    if (lower.contains("birthday")) return Icons.cake;
    if (lower.contains("anniversary")) return Icons.favorite;
    if (lower.contains("meeting")) return Icons.groups;
    if (lower.contains("payment")) return Icons.payments;
    if (lower.contains("project")) return Icons.work;

    return Icons.notifications;
  }

  /// ───────────────── ANIMATIONS ─────────────────
  void startAnimations() {
    animateValue(meetingsCount, finalMeetings, 1500);
    animateValue(referralsCount, finalReferrals, 1500);
    animateDoubleValue(revenueCount, finalRevenue, 1500);

    animateValue(tyfcbCount, finalTYFCB, 1200);
    animateValue(visitorsCount, finalVisitors, 1200);
    animateValue(speakersCount, finalSpeakers, 1200);

    animateDoubleValue(
      thankYouGivenAmount,
      finalThankYouGivenAmount,
      1400,
    );
    animateValue(thankYouGivenCount, finalThankYouGivenCount, 1200);

    animateDoubleValue(
      thankYouReceivedAmount,
      finalThankYouReceivedAmount,
      1400,
    );
    animateValue(thankYouReceivedCount, finalThankYouReceivedCount, 1200);

    animateValue(outsideReferralCount, finalOutsideReferralCount, 1200);
    animateValue(insideReferralCount, finalInsideReferralCount, 1200);
    animateValue(p2pMeetingCount, finalP2PMeetingCount, 1200);

    for (int i = 0; i < stats.length; i++) {
      animateObservableString(
        stats[i]['displayValue'] as RxString,
        stats[i]['value'] as int,
        1000 + (i * 150),
      );
    }
  }

  /// ───────────────── ANIMATION HELPERS ─────────────────
  void animateValue(RxInt observable, int target, int duration) {
    final steps = 30;
    final stepDuration = duration ~/ steps;
    final increment = target / steps;
    double current = 0;

    Timer.periodic(Duration(milliseconds: stepDuration), (timer) {
      current += increment;
      if (current >= target) {
        observable.value = target;
        timer.cancel();
      } else {
        observable.value = current.round();
      }
    });
  }

  void animateDoubleValue(RxDouble observable, double target, int duration) {
    final steps = 30;
    final stepDuration = duration ~/ steps;
    final increment = target / steps;
    double current = 0;

    Timer.periodic(Duration(milliseconds: stepDuration), (timer) {
      current += increment;
      if (current >= target) {
        observable.value = target;
        timer.cancel();
      } else {
        observable.value = double.parse(current.toStringAsFixed(2));
      }
    });
  }

  void animateObservableString(RxString observable, int target, int duration) {
    final steps = 30;
    final stepDuration = duration ~/ steps;
    final increment = target / steps;
    double current = 0;

    Timer.periodic(Duration(milliseconds: stepDuration), (timer) {
      current += increment;
      if (current >= target) {
        observable.value = target.toString();
        timer.cancel();
      } else {
        observable.value = current.round().toString();
      }
    });
  }

  /// ───────────────── UTILITIES ─────────────────
  String getFormattedRevenue() {
    final formatter = NumberFormat.currency(locale: 'en_IN', symbol: '₹', decimalDigits: 0);
    return formatter.format(revenueCount.value);
  }

  void changeTimePeriod(String period) {
    selectedPeriod.value = period;
    isPeriodMode.value = true;

    // Clear month filter
    selectedMonth.value = null;

    int months = int.parse(period.split(" ")[0]);

    loadMonthlyDashboard(months);
  }

  Future<void> changeMonth(String month) async {
    selectedMonth.value = month;
    isPeriodMode.value = false;

    // Deselect period visually
    selectedPeriod.value = '';

    if (userSno.value.isEmpty) return;

    // Map month names (e.g. "Jan", "Feb", "Jul") to numeric strings ("01", "07")
    final Map<String, String> monthMap = {
      'Jan': '01', 'Feb': '02', 'Mar': '03', 'Apr': '04',
      'May': '05', 'Jun': '06', 'Jul': '07', 'Aug': '08',
      'Sep': '09', 'Oct': '10', 'Nov': '11', 'Dec': '12',
    };

    final String numericMonth = monthMap[month] ?? month;
    final String currentYear = DateTime.now().year.toString();
    final String formattedMonth = "$currentYear-$numericMonth";

    // ⚡ Cache-First: Read local cache for 0ms instant update
    final cachedData = AppCacheManager.readMap("cached_month_${userSno.value}_$formattedMonth");
    if (cachedData != null) {
      updateAllDashboardValues(cachedData);
    }

    try {
      final data = await HomeApi.fetchMonthlyByMonth(
        sno: userSno.value,
        month: formattedMonth,
      );

      // Save fresh data to local cache
      await AppCacheManager.write("cached_month_${userSno.value}_$formattedMonth", data);
      updateAllDashboardValues(data);
    } catch (e) {
      debugPrint("No data found for month: $e");
      // Only reset values to 0 if we have no cached data to show
      if (cachedData == null) {
        resetValues();
      }
    }
  }

  double _safeDouble(dynamic val) {
    if (val == null) return 0.0;
    if (val is num) return val.toDouble();
    if (val is String) return double.tryParse(val) ?? 0.0;
    return 0.0;
  }

  int _safeInt(dynamic val) {
    if (val == null) return 0;
    if (val is num) return val.toInt();
    if (val is String) return int.tryParse(val) ?? 0;
    return 0;
  }

  void updateAllDashboardValues(Map<String, dynamic> data) {
    /// STATS LIST UPDATE

    stats[0]['displayValue'].value = _safeInt(data["person_to_person_count"]).toString();

    stats[1]['displayValue'].value = _safeInt(data["referral"]?["outside_count"]).toString();

    stats[2]['displayValue'].value = _safeInt(data["referral"]?["inside_count"]).toString();

    final numberFormatter = NumberFormat.decimalPattern('en_IN');

    stats[3]['displayValue'].value =
        _safeInt(data["thankyou"]?["given_Thankyou_count"]).toString();

    stats[4]['displayValue'].value = numberFormatter.format(
        _safeDouble(data["thankyou"]?["given_Thankyou_total_amount"]));

    stats[5]['displayValue'].value =
        _safeInt(data["thankyou"]?["received_Thankyou_count"]).toString();

    stats[6]['displayValue'].value = numberFormatter.format(
        _safeDouble(data["thankyou"]?["received_Thankyou_total_amount"]));

    stats[7]['displayValue'].value = _safeInt(data["visitor_count"]).toString();

    /// slips
    slips[0]['displayValue'].value =
        _safeInt(data["thankyou"]?["given_Thankyou_count"]).toString();

    slips[1]['displayValue'].value =
        (_safeInt(data["referral"]?["inside_count"]) +
                _safeInt(data["referral"]?["outside_count"]))
            .toString();

    slips[2]['displayValue'].value = _safeInt(data["person_to_person_count"])
        .toString();

    slips[3]['displayValue'].value = productAppreciationCount.value.toString();

    slips[4]['displayValue'].value = _safeInt(data["visitor_count"]).toString();

    /// GRID
    thankYouGivenCount.value = _safeInt(data["thankyou"]?["given_Thankyou_count"]);

    thankYouGivenAmount.value =
        _safeDouble(data["thankyou"]?["given_Thankyou_total_amount"]);

    thankYouReceivedCount.value =
        _safeInt(data["thankyou"]?["received_Thankyou_count"]);

    thankYouReceivedAmount.value =
        _safeDouble(data["thankyou"]?["received_Thankyou_total_amount"]);

    final referral = data["referral"] ?? {};

    insideReferralCount.value = _safeInt(referral["inside_count"]);
    outsideReferralCount.value = _safeInt(referral["outside_count"]);

    int insideRec = 0;
    int outsideRec = 0;

    if (selectedMonth.value != null && selectedMonth.value!.isNotEmpty) {
      final Map<String, String> monthMap = {
        'Jan': '01', 'Feb': '02', 'Mar': '03', 'Apr': '04',
        'May': '05', 'Jun': '06', 'Jul': '07', 'Aug': '08',
        'Sep': '09', 'Oct': '10', 'Nov': '11', 'Dec': '12',
      };
      final targetMonthNum = monthMap[selectedMonth.value] ?? selectedMonth.value;

      for (var ref in receivedReferralsList) {
        final dateStr = (ref["date"] ?? "").toString();
        if (dateStr.length >= 7) {
          final itemMonth = dateStr.substring(5, 7);
          if (itemMonth == targetMonthNum) {
            final type = (ref["referral_type"] ?? "").toString().toLowerCase().trim();
            if (type == "outside") {
              outsideRec++;
            } else {
              insideRec++;
            }
          }
        }
      }
    } else if (selectedPeriod.value.isNotEmpty) {
      int months = int.tryParse(selectedPeriod.value.split(" ")[0]) ?? 3;
      final now = DateTime.now();
      final cutoff = DateTime(now.year, now.month - months + 1, 1);

      for (var ref in receivedReferralsList) {
        final dateStr = (ref["date"] ?? "").toString();
        try {
          final parsedDate = DateTime.parse(dateStr);
          if (parsedDate.isAfter(cutoff) || parsedDate.isAtSameMomentAs(cutoff)) {
            final type = (ref["referral_type"] ?? "").toString().toLowerCase().trim();
            if (type == "outside") {
              outsideRec++;
            } else {
              insideRec++;
            }
          }
        } catch (_) {
          final type = (ref["referral_type"] ?? "").toString().toLowerCase().trim();
          if (type == "outside") {
            outsideRec++;
          } else {
            insideRec++;
          }
        }
      }
    } else {
      for (var ref in receivedReferralsList) {
        final type = (ref["referral_type"] ?? "").toString().toLowerCase().trim();
        if (type == "outside") {
          outsideRec++;
        } else {
          insideRec++;
        }
      }
    }

    insideReferralReceived.value = insideRec;
    outsideReferralReceived.value = outsideRec;
    ReferralRecieved.value = insideRec + outsideRec;

    ReferralGiven.value = insideReferralCount.value + outsideReferralCount.value;

    p2pMeetingCount.value = data["person_to_person_count"] ?? 0;

    if (data.containsKey("product_appreciation_count")) {
      productAppreciationCount.value = (data["product_appreciation_count"] ?? 0);
    } else if (data.containsKey("product_appreciation")) {
      productAppreciationCount.value = (data["product_appreciation"] ?? 0);
    } else if (data.containsKey("testimonial_count")) {
      productAppreciationCount.value = (data["testimonial_count"] ?? 0);
    } else {
      if (selectedMonth.value != null && selectedMonth.value!.isNotEmpty) {
        final Map<String, String> monthMap = {
          'Jan': '01', 'Feb': '02', 'Mar': '03', 'Apr': '04',
          'May': '05', 'Jun': '06', 'Jul': '07', 'Aug': '08',
          'Sep': '09', 'Oct': '10', 'Nov': '11', 'Dec': '12',
        };
        final targetMonthNum = monthMap[selectedMonth.value] ?? selectedMonth.value;

        int count = 0;
        for (var item in receivedTestimonialsList) {
          final dateStr = (item["date"] ?? "").toString();
          if (dateStr.length >= 7) {
            final itemMonth = dateStr.substring(5, 7);
            if (itemMonth == targetMonthNum) {
              count++;
            }
          }
        }
        productAppreciationCount.value = count;
      } else if (selectedPeriod.value.isNotEmpty) {
        int months = int.tryParse(selectedPeriod.value.split(" ")[0]) ?? 3;
        final now = DateTime.now();
        final cutoff = DateTime(now.year, now.month - months + 1, 1);

        int count = 0;
        for (var item in receivedTestimonialsList) {
          final dateStr = (item["date"] ?? "").toString();
          try {
            final parsedDate = DateTime.parse(dateStr);
            if (parsedDate.isAfter(cutoff) || parsedDate.isAtSameMomentAs(cutoff)) {
              count++;
            }
          } catch (_) {
            count++;
          }
        }
        productAppreciationCount.value = count;
      } else {
        productAppreciationCount.value = receivedTestimonialsList.length;
      }
    }

    slips[3]['displayValue'].value = productAppreciationCount.value.toString();
    _recomputeP2PAndMeetingMetrics();
  }

  bool _matchesActivePeriodFilter(String rawDate) {
    final clean = rawDate.split(' ').first.split('T').first.trim();
    if (selectedMonth.value != null && selectedMonth.value!.isNotEmpty) {
      const Map<String, String> monthMap = {
        'Jan': '01', 'Feb': '02', 'Mar': '03', 'Apr': '04',
        'May': '05', 'Jun': '06', 'Jul': '07', 'Aug': '08',
        'Sep': '09', 'Oct': '10', 'Nov': '11', 'Dec': '12',
      };
      final targetMonthNum = monthMap[selectedMonth.value] ?? selectedMonth.value;
      if (clean.length >= 7) {
        return clean.substring(5, 7) == targetMonthNum;
      }
      return false;
    }
    if (selectedPeriod.value.isNotEmpty) {
      final int months = int.tryParse(selectedPeriod.value.split(" ")[0]) ?? 3;
      final now = DateTime.now();
      final cutoff = DateTime(now.year, now.month - months + 1, 1);
      final parsed = DateTime.tryParse(clean);
      if (parsed == null) return true;
      return !parsed.isBefore(cutoff);
    }
    return true;
  }

  Future<void> loadP2PAndMonthlyMeetingMetrics() async {
    if (userSno.value.isEmpty) return;
    try {
      final results = await Future.wait([
        P2PApi.fetchMeetings(userId: userSno.value)
            .catchError((_) => <Map<String, dynamic>>[]),
        P2PApi.fetchReceivedMeetings(userId: userSno.value)
            .catchError((_) => <Map<String, dynamic>>[]),
        HomeApi.fetchActiveAdminEvents()
            .catchError((_) => <Map<String, dynamic>>[]),
        NotificationApi.fetchNotifications(userId: userSno.value)
            .catchError((_) => <Map<String, dynamic>>[]),
      ]);

      p2pGivenList = results[0];
      p2pReceivedList = results[1];
      _monthlyMeetingEvents = results[2];
      _monthlyMeetingNotifs = results[3];

      _recomputeP2PAndMeetingMetrics();
    } catch (e) {
      debugPrint("Error loading P2P & Monthly Meeting metrics: $e");
    }
  }

  void _recomputeP2PAndMeetingMetrics() {
    // 1. P2P Logged by Me & Logged with Me
    if (p2pGivenList.isNotEmpty || p2pReceivedList.isNotEmpty) {
      int giv = 0;
      for (final m in p2pGivenList) {
        final d = (m["meeting_date"] ?? m["date"] ?? "").toString();
        if (_matchesActivePeriodFilter(d)) giv++;
      }
      int rec = 0;
      for (final m in p2pReceivedList) {
        final d = (m["meeting_date"] ?? m["date"] ?? "").toString();
        if (_matchesActivePeriodFilter(d)) rec++;
      }
      p2pGivenCount.value = giv;
      p2pReceivedCount.value = rec;
    } else {
      p2pGivenCount.value = p2pMeetingCount.value;
    }

    // 2. Admin Events — Monthly Meetings (since joining date)
    final currentUid = userSno.value.trim();
    final joinDate = DateTime.tryParse(userJoiningDate.value.trim());
    int mTotal = 0;
    int mPresent = 0;
    int mSubstitute = 0;
    int mAbsent = 0;
    int mMedical = 0;

    for (final ae in _monthlyMeetingEvents) {
      final tag = (ae["event_tag"] ?? "").toString().toLowerCase().trim();
      final name = (ae["name"] ?? "").toString().toLowerCase().trim();
      final isMonthly = tag == "monthly meeting" ||
          (tag.isEmpty && name.contains("monthly meeting"));
      if (!isMonthly) continue;

      final targetUsers = (ae["user_id"] ?? "").toString().trim();
      if (targetUsers.isEmpty) continue;
      if (targetUsers != "all" && targetUsers != "0") {
        final ids = targetUsers
            .split(',')
            .map((e) => e.trim())
            .where((e) => e.isNotEmpty)
            .toList();
        if (!ids.contains(currentUid)) continue;
      }

      final rawStart =
          (ae["start_date_time"] ?? ae["date"] ?? "").toString().trim();
      final cleanStart = rawStart.split(' ').first.split('T').first.trim();
      final eventDate = DateTime.tryParse(cleanStart);
      if (joinDate != null && eventDate != null) {
        final joinDay = DateTime(joinDate.year, joinDate.month, joinDate.day);
        final evDay = DateTime(eventDate.year, eventDate.month, eventDate.day);
        if (evDay.isBefore(joinDay)) continue;
      }

      if (!_matchesActivePeriodFilter(cleanStart)) continue;

      mTotal++;

      final aeSno = (ae["sno"] ?? "").toString().trim();
      Map<String, dynamic>? matchedNotif;
      for (final n in _monthlyMeetingNotifs) {
        final upBy = (n["upload_by"] ?? "").toString().toLowerCase().trim();
        if (upBy != "admin" && upBy != "system") continue;
        final nEvId = (n["event_id"] ?? "").toString().trim();
        if (aeSno.isNotEmpty && nEvId.isNotEmpty && nEvId != "0" && nEvId == aeSno) {
          matchedNotif = n;
          break;
        }
        final nTitle = (n["notification_title"] ?? "").toString().toLowerCase().trim();
        final nDate = (n["notification_push_date"] ?? n["date"] ?? "")
            .toString()
            .split(' ')
            .first
            .split('T')
            .first
            .trim();
        if (nTitle == name && nDate == cleanStart) {
          matchedNotif = n;
          break;
        }
      }

      // Only count Admin-confirmed Meeting Day Status (actual_status), not unverified member punches
      final actual = (matchedNotif?["actual_status"] ?? "")
          .toString()
          .toLowerCase()
          .trim();
      if (actual.isEmpty || actual == "0" || actual == "pending") {
        continue;
      }

      if (actual == "present" || actual == "attended") {
        mPresent++;
      } else if (actual == "substitute" || actual == "substitute attended") {
        mSubstitute++;
      } else if (actual == "absent" ||
          actual == "no-show" ||
          actual == "no show" ||
          actual == "uninformed absent") {
        mAbsent++;
      } else if (actual == "medical emergency" ||
          actual == "excused absent") {
        mMedical++;
      }
    }

    monthlyMeetingTotal.value = mTotal;
    monthlyMeetingPresent.value = mPresent;
    monthlyMeetingSubstitute.value = mSubstitute;
    monthlyMeetingAbsent.value = mAbsent;
    monthlyMeetingMedical.value = mMedical;
  }

  void resetValues() {
    meetingsCount.value = 0;
    referralsCount.value = 0;
    revenueCount.value = 0;

    tyfcbCount.value = 0;
    visitorsCount.value = 0;
    speakersCount.value = 0;

    thankYouGivenAmount.value = 0;
    thankYouGivenCount.value = 0;
    thankYouReceivedAmount.value = 0;
    thankYouReceivedCount.value = 0;

    outsideReferralCount.value = 0;
    insideReferralCount.value = 0;
    p2pMeetingCount.value = 0;
    p2pGivenCount.value = 0;
    p2pReceivedCount.value = 0;
    monthlyMeetingTotal.value = 0;
    monthlyMeetingPresent.value = 0;
    monthlyMeetingSubstitute.value = 0;
    monthlyMeetingAbsent.value = 0;
    monthlyMeetingMedical.value = 0;
    productAppreciationCount.value = 0;

    for (final stat in stats) {
      (stat['displayValue'] as RxString).value = '0';
    }
  }
}
