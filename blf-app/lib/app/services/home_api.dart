import 'dart:convert';
import 'dart:io';
import 'package:blf/app/services/app_session.dart';
import 'package:http/http.dart' as http;
import 'package:intl/intl.dart';
import 'package:flutter/foundation.dart';
import 'package:blf/utils/api_config.dart';

class HomeApi {
  static const String _url =
      "${ApiConfig.baseUrl}api/index.php";

  static Future<Map<String, dynamic>> fetchUser() async {
    final token = AppSession.token;

    if (token == null || token.isEmpty) {
      throw Exception("Token not found");
    }

    final response = await http
        .post(
          Uri.parse(_url),
          headers: {"Content-Type": "application/json"},
          body: jsonEncode({
            "action": "fetch",
            "table": "user",
            "where": {"api_token": token},
          }),
        )
        .timeout(const Duration(seconds: 15));

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 &&
        data["status"] == true &&
        data["data"] is List &&
        (data["data"] as List).isNotEmpty) {
      return Map<String, dynamic>.from(data["data"][0]);
    } else {
      throw Exception("User not found");
    }
  }

 static Future<List<Map<String, dynamic>>> fetchTodayMeetingNotification({
    required String userId,
  }) async {
    try {
      final response = await http.post(
        Uri.parse(_url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "fetch",
          "table": "notification",
          "where": {
            "user_id": userId,
          }
        }),
      );

      final data = jsonDecode(response.body);

      if (response.statusCode == 200 && data["status"] == true && data["data"] is List) {
        return List<Map<String, dynamic>>.from(data["data"]);
      }
    } catch (e) {
    }
    return [];
  }

 static Future<bool> updateAttendance({
  required int sno,
  required String status,
  required String attend,
}) async {
  try {
    final response = await http.post(
      Uri.parse(_url),
      headers: {
        "Content-Type": "application/json",
      },
      body: jsonEncode({
        "action": "update",
        "table": "notification",
        "id": sno,
        "data": {
          "attend_status": status,
          "attend_remark": attend
        },
        "where": {
          "sno": sno
        }
      }),
    );

    if (response.statusCode != 200) {
      return false;
    }

    final Map<String, dynamic> data = jsonDecode(response.body);

    if (data.containsKey("status") && data["status"] == true) {
      return true;
    }

    return false;
  } catch (e) {
    return false;
  }
}

  static Future<List<Map<String, dynamic>>> fetchUpcomingEvents({
    required String userId,
  }) async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "fetch",
        "table": "notification",
        "where": {"user_id": userId},
      }),
    );

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true && data["data"] is List) {
      List<Map<String, dynamic>> list = List<Map<String, dynamic>>.from(data["data"]);
      list.sort((a, b) {
        final dateA = a["notification_push_date"]?.toString() ?? a["date"]?.toString() ?? "";
        final dateB = b["notification_push_date"]?.toString() ?? b["date"]?.toString() ?? "";
        return dateB.compareTo(dateA);
      });
      return list;
    } else {
      return [];
    }
  }

  static Future<Map<String, dynamic>> fetchMonthlyDashboard({
    required String sno,
    required int periodMonths,
  }) async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "user_dashboard_monthly",
        "sno": sno,
        "period_months": periodMonths,
        "date_field": "date",
      }),
    );

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {
      return data;
    } else {
      throw Exception("Monthly dashboard data not found");
    }
  }

  static Future<Map<String, dynamic>> insertThankYou({
    required int userId,
    required double amount,
    required String businessCategory,
    required String referralType,
    required String description,
    required String date,
    required List<int> givenUserIds,
  }) async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "insert_thankyou",
        "data": {
          "user_id": userId,
          "amount": amount.toStringAsFixed(2),
          "business_category": businessCategory,
          "referral_type": referralType,
          "description": description,
          "date": date,
          "given_user_id": givenUserIds,
          "status":1
        },
      }),
    );

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {
      return data;
    } else {
      throw Exception("Failed to insert thank you");
    }
  }

  static Future<List<Map<String, dynamic>>> fetchAllUsers() async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({"action": "fetch", "table": "user"}),
    );

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {
      return List<Map<String, dynamic>>.from(data["data"]);
    } else {
      throw Exception("Users not found");
    }
  }

  static Future<Map<String, dynamic>> fetchMonthlyByMonth({
    required String sno,
    required String month,
  }) async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "user_dashboard_monthly",
        "sno": sno,
        "month": month,
        "date_field": "date",
      }),
    );

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {
      return data;
    } else {
      throw Exception("Monthly (by month) data not found");
    }
  }

  static Future<Map<String, dynamic>> fetchDashboard(String sno) async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({"action": "user_dashboard", "sno": sno}),
    );

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {
      return data;
    } else {
      throw Exception("Dashboard data not found");
    }
  }
  static Future<Map<String, dynamic>?> fetchUserGroupDetails(String userId) async {
    try {
      final cleanUid = userId.trim();
      if (cleanUid.isEmpty) return null;

      final intUid = int.tryParse(cleanUid);

      http.Response? joinResponse;
      try {
        joinResponse = await http.post(
          Uri.parse(_url),
          headers: {"Content-Type": "application/json"},
          body: jsonEncode({
            "action": "fetch",
            "table": "group_join",
            "where": {"user_id": intUid ?? cleanUid},
          }),
        ).timeout(const Duration(seconds: 8));
      } catch (e) {
        debugPrint("joinResponse error: $e");
      }

      if (joinResponse != null && joinResponse.statusCode == 200) {
        final joinData = jsonDecode(joinResponse.body);
        if (joinData["status"] == true && joinData["data"] is List && joinData["data"].isNotEmpty) {
          final int groupId = int.tryParse(joinData["data"][0]["group_id"].toString()) ?? 0;
          if (groupId <= 0) return null;

          final groupResponse = await http.post(
            Uri.parse(_url),
            headers: {"Content-Type": "application/json"},
            body: jsonEncode({
              "action": "fetch",
              "table": "group",
              "where": {"sno": groupId},
            }),
          ).timeout(const Duration(seconds: 8));

          if (groupResponse.statusCode == 200) {
            final groupData = jsonDecode(groupResponse.body);
            if (groupData["status"] == true && groupData["data"] is List && groupData["data"].isNotEmpty) {
              return Map<String, dynamic>.from(groupData["data"][0]);
            }
          }
        }
      }
    } catch (e) {
      debugPrint("Error in fetchUserGroupDetails: $e");
    }
    return null;
  }

  static Future<List<Map<String, dynamic>>> fetchActiveAdminEvents() async {
    try {
      final response = await http.post(
        Uri.parse(_url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "fetch",
          "table": "admin_event_create"
        }),
      );
      final data = jsonDecode(response.body);
      if (response.statusCode == 200 && data["status"] == true) {
        return List<Map<String, dynamic>>.from(data["data"]);
      }
    } catch (_) {}
    return [];
  }

  /// Checks whether an admin notification belongs to an active admin_event_create
  /// record that is currently assigned to [userId].
  static bool isNotificationAssignedActiveAdminEvent(
    Map<String, dynamic> item,
    List<Map<String, dynamic>> activeAdminEvents,
    String userId,
  ) {
    final itemEventId = (item["event_id"] ?? "").toString().trim();
    final title =
        (item["notification_title"] ?? "").toString().toLowerCase().trim();
    final rawDate =
        (item["notification_push_date"] ?? item["date"] ?? "").toString();
    final cleanDate = rawDate.split(' ').first.split('T').first.trim();

    return activeAdminEvents.any((ae) {
      final aeUsersRaw = (ae["user_id"] ?? "").toString().trim();
      if (aeUsersRaw.isEmpty) return false;
      if (aeUsersRaw != "all" && aeUsersRaw != "0") {
        final ids = aeUsersRaw
            .split(',')
            .map((e) => e.trim())
            .where((e) => e.isNotEmpty)
            .toList();
        if (!ids.contains(userId.trim())) return false;
      }

      final aeSno = (ae["sno"] ?? "").toString().trim();
      if (itemEventId.isNotEmpty &&
          itemEventId != "0" &&
          aeSno == itemEventId) {
        return true;
      }

      final aeName = (ae["name"] ?? "").toString().toLowerCase().trim();
      final aeStart = (ae["start_date_time"] ?? "")
          .toString()
          .split(' ')
          .first
          .split('T')
          .first
          .trim();
      final aeEnd = (ae["end_date_time"] ?? "")
          .toString()
          .split(' ')
          .first
          .split('T')
          .first
          .trim();
      return aeName == title &&
          (aeStart == cleanDate || aeEnd == cleanDate || cleanDate.isEmpty);
    });
  }

  static Future<Map<String, dynamic>> insertMeeting({
    required int userId,
    required List<int> withUserIds,
    required String location,
    required DateTime meetingDate,
    required String initiatedBy,
    required String agenda,
    required String meetingSummary,
    required File? image,
  }) async {
    final formattedMeetingDate = DateFormat('yyyy-MM-dd').format(meetingDate);

    final currentDate = DateFormat('yyyy-MM-dd').format(DateTime.now());


    if (image != null) {
    } else {
    }

    var request = http.MultipartRequest('POST', Uri.parse(_url));

    request.fields['action'] = "insert_meeting";

    request.fields['data[user_id]'] = userId.toString();
    for (int i = 0; i < withUserIds.length; i++) {
      request.fields['data[with_user_id][$i]'] = withUserIds[i].toString();
    }
    request.fields['data[location]'] = location;
    request.fields['data[meeting_date]'] = formattedMeetingDate;
    request.fields['data[initiated_by]'] = initiatedBy;
    request.fields['data[agenda]'] = agenda;
    request.fields['data[date]'] = currentDate;
    request.fields['data[meeting_summary]'] = meetingSummary;

    request.fields.forEach((key, value) {
    });

    if (image != null) {
      request.files.add(await http.MultipartFile.fromPath('image', image.path));
    }


    var response = await request.send();


    var responseData = await response.stream.bytesToString();


    final data = jsonDecode(responseData);

    if (response.statusCode == 200 && data["status"] == true) {
      return data;
    } else {
      throw Exception(data["message"] ?? "Failed to schedule meeting");
    }
  }

  static Future<Map<String, dynamic>> insertReferral({
    required int userId,
    required List<int> referralUserIds,
    required String referralType,
    required String referralStatus,
    required String email,
    required String mobile,
    required String address,
    required String comment,
    required String referralHotRating,
  }) async {
    final currentDate = DateFormat('yyyy-MM-dd').format(DateTime.now());

    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "insert_referral",
        "data": {
          "user_id": userId,
          "referral_user_id": referralUserIds,
          "referral_type": referralType,
          "referral_status": referralStatus,
          "email": email,
          "mobile": mobile,
          "address": address,
          "comment": comment,
          "referral_hot_rating": referralHotRating,
          "date": currentDate,
        },
      }),
    );

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {
      return data;
    } else {
      throw Exception("Failed to confirm referral");
    }
  }

  static Future<List<Map<String, dynamic>>> fetchVisitors({
    required String joinReferralId,
  }) async {

    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "fetch",
        "table": "visitor",
        "where": {"join_referral_id": joinReferralId},
      }),
    );


    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {
      return List<Map<String, dynamic>>.from(data["data"]);
    } else {
      throw Exception("Visitors not found");
    }
  }
}
