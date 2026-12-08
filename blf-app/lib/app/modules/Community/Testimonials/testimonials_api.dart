import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:blf/utils/api_config.dart';

class TestimonialsApi {
    static const String baseImageUrl =
      ApiConfig.baseUrl;
  static const String _url =
      "${ApiConfig.baseUrl}api/index.php";

  /// RECEIVED → given_user_id = sno AND status = 1
  static Future<List<dynamic>> fetchReceived(String userSno) async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "fetch",
        "table": "thankyou_given",
        "where": {"given_user_id": userSno, "status": 1},
      }),
    );

    final data = jsonDecode(response.body);
    if (response.statusCode == 200 && data["status"] == true) {
      return data["data"];
    }
    return [];
  }

  static Future<bool> acceptTestimonial(int sno) async {
  final response = await http.post(
    Uri.parse(_url),
    headers: {"Content-Type": "application/json"},
    body: jsonEncode({
      "action": "update",
      "table": "thankyou_given",
      "data": {"status": "1"},
      "where": {"sno": sno}
    }),
  );

  final data = jsonDecode(response.body);

  return response.statusCode == 200 && data["status"] == true;
}

static Future<bool> rejectTestimonial(int sno) async {
  final response = await http.post(
    Uri.parse(_url),
    headers: {"Content-Type": "application/json"},
    body: jsonEncode({
      "action": "update",
      "table": "thankyou_given",
      "data": {"status": "2"},
      "where": {"sno": sno}
    }),
  );

  final data = jsonDecode(response.body);

  return response.statusCode == 200 && data["status"] == true;
}

  static Future<Map<String, dynamic>?> fetchUserBySno(String sno) async {
  try {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "fetch",
        "table": "user",
        "where": {"sno": sno},
      }),
    );

    if (response.statusCode != 200) return null;

    final data = jsonDecode(response.body);

    if (data["status"] == true && data["data"] != null && data["data"].isNotEmpty) {
      return data["data"][0];
    }

    return null;
  } catch (_) {
    return null;
  }
}

  /// GIVEN → user_id = sno AND status = 1
  static Future<List<dynamic>> fetchGiven(String userSno) async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "fetch",
        "table": "thankyou_given",
        "where": {"user_id": userSno, "status": 1},
      }),
    );

    final data = jsonDecode(response.body);
    if (response.statusCode == 200 && data["status"] == true) {
      return data["data"];
    }
    return [];
  }

  /// REQUESTS → given_user_id = sno AND status = 0
  static Future<List<dynamic>> fetchRequests(String userSno) async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "fetch",
        "table": "thankyou_given",
        "where": {"given_user_id": userSno, "status": 0},
      }),
    );

    final data = jsonDecode(response.body);
    if (response.statusCode == 200 && data["status"] == true) {
      return data["data"];
    }
    return [];
  }

  static Future<bool> deleteTestimonial(int id, {String table = "thankyou_given"}) async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "delete",
        "table": table,
        "id": id,
      }),
    );

    final data = jsonDecode(response.body);

    return response.statusCode == 200 && data["status"] == true;
  }

  static Future<bool> updateBAC({
    required int sno,
    required double amount,
    required String businessCategory,
    required String referralType,
    required String description,
  }) async {
    try {
      final response = await http.post(
        Uri.parse(_url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "update",
          "table": "thankyou_given",
          "data": {
            "amount": amount,
            "business_category": businessCategory,
            "referral_type": referralType,
            "description": description,
          },
          "where": {"sno": sno},
        }),
      );
      final data = jsonDecode(response.body);
      return response.statusCode == 200 && data["status"] == true;
    } catch (e) {
      throw Exception("Update BAC error: $e");
    }
  }

  static Future<bool> updateProductAppreciation({
    required int sno,
    required String message,
  }) async {
    try {
      final response = await http.post(
        Uri.parse(_url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "update",
          "table": "feedback_testimonial",
          "data": {
            "message": message,
          },
          "where": {"sno": sno},
        }),
      );
      final data = jsonDecode(response.body);
      return response.statusCode == 200 && data["status"] == true;
    } catch (e) {
      throw Exception("Update Appreciation error: $e");
    }
  }
}
