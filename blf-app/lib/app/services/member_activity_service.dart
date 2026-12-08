import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:blf/utils/api_config.dart';

class MemberActivityService {
  static const String _url =
      "${ApiConfig.baseUrl}api/index.php";

  /// 💼 Fetch member BAC (Business Acknowledgement) in PARALLEL for maximum speed
  static Future<List<Map<String, dynamic>>> fetchMemberBAC(String userSno) async {
    try {
      final results = await Future.wait([
        http.post(
          Uri.parse(_url),
          headers: {"Content-Type": "application/json"},
          body: jsonEncode({
            "action": "fetch",
            "table": "thankyou_given",
            "where": {"user_id": userSno}
          }),
        ).timeout(const Duration(seconds: 8)),
        http.post(
          Uri.parse(_url),
          headers: {"Content-Type": "application/json"},
          body: jsonEncode({
            "action": "fetch",
            "table": "thankyou_given",
            "where": {"given_user_id": userSno}
          }),
        ).timeout(const Duration(seconds: 8)),
      ]);

      List<Map<String, dynamic>> list = [];

      if (results[0].statusCode == 200) {
        final data1 = jsonDecode(results[0].body);
        if (data1["status"] == true && data1["data"] is List) {
          list.addAll(List<Map<String, dynamic>>.from(data1["data"]));
        }
      }

      if (results[1].statusCode == 200) {
        final data2 = jsonDecode(results[1].body);
        if (data2["status"] == true && data2["data"] is List) {
          final recList = List<Map<String, dynamic>>.from(data2["data"]);
          for (var item in recList) {
            if (!list.any((e) => e["sno"].toString() == item["sno"].toString())) {
              list.add(item);
            }
          }
        }
      }
      return list;
    } catch (e) {
      return [];
    }
  }

  /// 🔄 Fetch member Referrals
  static Future<List<Map<String, dynamic>>> fetchMemberReferrals(String userSno) async {
    try {
      final res1 = await http.post(
        Uri.parse(_url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "fetch",
          "table": "referral",
          "where": {"user_id": userSno}
        }),
      ).timeout(const Duration(seconds: 8));

      List<Map<String, dynamic>> list = [];
      if (res1.statusCode == 200) {
        final data = jsonDecode(res1.body);
        if (data["status"] == true && data["data"] is List) {
          list.addAll(List<Map<String, dynamic>>.from(data["data"]));
        }
      }
      return list;
    } catch (e) {
      return [];
    }
  }

  /// 🤝 Fetch member P2P (1-to-1 Meetings)
  static Future<List<Map<String, dynamic>>> fetchMemberP2P(String userSno) async {
    try {
      final res = await http.post(
        Uri.parse(_url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "fetch",
          "table": "meeting_one_to_one",
          "where": {"user_id": userSno}
        }),
      ).timeout(const Duration(seconds: 8));

      if (res.statusCode == 200) {
        final data = jsonDecode(res.body);
        if (data["status"] == true && data["data"] is List) {
          return List<Map<String, dynamic>>.from(data["data"]);
        }
      }
      return [];
    } catch (e) {
      return [];
    }
  }

  /// ⭐ Fetch member Product Appreciation in PARALLEL
  static Future<List<Map<String, dynamic>>> fetchMemberAppreciation(String userSno) async {
    try {
      final results = await Future.wait([
        http.post(
          Uri.parse(_url),
          headers: {"Content-Type": "application/json"},
          body: jsonEncode({
            "action": "fetch",
            "table": "feedback_testimonial",
            "where": {"user_id": userSno}
          }),
        ).timeout(const Duration(seconds: 8)),
        http.post(
          Uri.parse(_url),
          headers: {"Content-Type": "application/json"},
          body: jsonEncode({
            "action": "fetch",
            "table": "feedback_testimonial",
            "where": {"member_id": userSno}
          }),
        ).timeout(const Duration(seconds: 8)),
      ]);

      List<Map<String, dynamic>> list = [];

      if (results[0].statusCode == 200) {
        final data1 = jsonDecode(results[0].body);
        if (data1["status"] == true && data1["data"] is List) {
          list.addAll(List<Map<String, dynamic>>.from(data1["data"]));
        }
      }

      if (results[1].statusCode == 200) {
        final data2 = jsonDecode(results[1].body);
        if (data2["status"] == true && data2["data"] is List) {
          final list2 = List<Map<String, dynamic>>.from(data2["data"]);
          for (var item in list2) {
            if (!list.any((e) => e["sno"].toString() == item["sno"].toString())) {
              list.add(item);
            }
          }
        }
      }
      return list;
    } catch (e) {
      return [];
    }
  }
}
