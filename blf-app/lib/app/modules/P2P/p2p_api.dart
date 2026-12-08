import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:blf/utils/api_config.dart';

class P2PApi {
  static const String _url =
      "${ApiConfig.baseUrl}api/index.php";

  static Future<List<Map<String, dynamic>>> fetchMeetings({
    required String userId,
  }) async {
    try {
      final response = await http
          .post(
            Uri.parse(_url),
            headers: {"Content-Type": "application/json"},
            body: jsonEncode({
              "action": "fetch",
              "table": "meeting_one_to_one",
              "where": {"user_id": userId}
            }),
          )
          .timeout(const Duration(seconds: 15));

      final data = jsonDecode(response.body);

      if (response.statusCode == 200 &&
          data["status"] == true) {
        return List<Map<String, dynamic>>.from(
            data["data"]);
      } else {
        throw Exception("P2P data not found");
      }
    } catch (e) {
      throw Exception("P2P API error: $e");
    }
  }

  static Future<List<Map<String, dynamic>>> fetchReceivedMeetings({
    required String userId,
  }) async {
    try {
      final response = await http
          .post(
            Uri.parse(_url),
            headers: {"Content-Type": "application/json"},
            body: jsonEncode({
              "action": "fetch",
              "table": "meeting_one_to_one",
              "where": {"with_user_id": userId}
            }),
          )
          .timeout(const Duration(seconds: 15));

      final data = jsonDecode(response.body);

      if (response.statusCode == 200 &&
          data["status"] == true) {
        return List<Map<String, dynamic>>.from(
            data["data"]);
      } else {
        throw Exception("Received P2P data not found");
      }
    } catch (e) {
      throw Exception("Received P2P API error: $e");
    }
  }

  static Future<void> deleteMeeting(int sno) async {
  try {
    final response = await http
        .post(
          Uri.parse(_url),
          headers: {"Content-Type": "application/json"},
          body: jsonEncode({
            "action": "delete",
            "table": "meeting_one_to_one",
            "id": sno
          }),
        )
        .timeout(const Duration(seconds: 15));

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 &&
        data["status"] == true) {
      return;
    } else {
      throw Exception(
          data["message"] ?? "Delete failed");
    }
  } catch (e) {
    throw Exception("Delete error: $e");
  }
}

  static Future<bool> updateMeeting({
    required int sno,
    required String location,
    required String meetingDate,
    required String agenda,
    required String meetingSummary,
    required String initiatedBy,
  }) async {
    try {
      final response = await http
          .post(
            Uri.parse(_url),
            headers: {"Content-Type": "application/json"},
            body: jsonEncode({
              "action": "update",
              "table": "meeting_one_to_one",
              "data": {
                "location": location,
                "meeting_date": meetingDate,
                "agenda": agenda,
                "meeting_summary": meetingSummary,
                "initiated_by": initiatedBy,
              },
              "where": {"sno": sno}
            }),
          )
          .timeout(const Duration(seconds: 15));

      final data = jsonDecode(response.body);
      return response.statusCode == 200 && data["status"] == true;
    } catch (e) {
      throw Exception("Update P2P error: $e");
    }
  }
}