import 'dart:convert';
import 'dart:io';
import 'package:http/http.dart' as http;
import 'package:intl/intl.dart';
import 'package:blf/utils/api_config.dart';

class GalleryApi {
  static const String url =
      "${ApiConfig.baseUrl}api/index.php";

  static const String fileBaseUrl =
      "${ApiConfig.baseUrl}img/";

  static Future<Map<String, dynamic>> insertGallery({
    required String userId,
    required File file,
  }) async {

    final currentDate = DateFormat('yyyy-MM-dd').format(DateTime.now());



    var request = http.MultipartRequest('POST', Uri.parse(url));

    request.fields['action'] = "insert";
    request.fields['table'] = "gallery";

    request.fields['data[user_id]'] = userId;
    request.fields['data[date]'] = currentDate;


    request.files.add(await http.MultipartFile.fromPath('file', file.path));



    var response = await request.send();


    var responseData = await response.stream.bytesToString();


    final data = jsonDecode(responseData);


    if (response.statusCode == 200 && data["status"] == true) {
      return data;
    } else {
      throw Exception(data["message"] ?? "Gallery upload failed");
    }
  }

    static Future<List<Map<String, dynamic>>> fetchGallery({
    required String userId,
  }) async {


    final payload = {
      "action": "fetch",
      "table": "gallery",
      "where": {"user_id": userId}
    };


    final response = await http.post(
      Uri.parse(url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode(payload),
    );


    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {

      List<Map<String, dynamic>> gallery =
          List<Map<String, dynamic>>.from(data["data"]);

      // Fetch users to map uploader information
      Map<String, Map<String, dynamic>> userMapById = await _fetchUserMap();

      /// Convert relative paths to full URLs and attach uploader details
      for (var item in gallery) {
        String file = item["file"];

        if (!file.startsWith("http")) {
          file = file.replaceAll("../img/", "");
          item["file"] = fileBaseUrl + file;
        }

        String uId = item["user_id"]?.toString() ?? "";
        if (userMapById.containsKey(uId)) {
          item["rawUser"] = userMapById[uId];
          item["user_name"] = userMapById[uId]!["name"] ?? "";
          item["profile_image"] = userMapById[uId]!["profile_image"] ?? "";
          item["business_category"] = userMapById[uId]!["business_category"] ?? "";
        }
      }

      return gallery;
    } else {
      throw Exception("Gallery fetch failed");
    }
  }

  static Future<List<Map<String, dynamic>>> fetchUsersGallery({
    required String userId,
  }) async {

    final payload = {
      "action": "fetchWithFilters",
      "table": "gallery",
      "filters": {
        "user_id_not": userId
      }
    };


    final response = await http.post(
      Uri.parse(url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode(payload),
    );


    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {
      List<Map<String, dynamic>> gallery =
          List<Map<String, dynamic>>.from(data["data"]);

      // Fetch users to map uploader information
      Map<String, Map<String, dynamic>> userMapById = await _fetchUserMap();

      for (var item in gallery) {
        String file = item["file"];

        if (!file.startsWith("http")) {
          file = file.replaceAll("../img/", "");
          item["file"] = fileBaseUrl + file;
        }

        String uId = item["user_id"]?.toString() ?? "";
        if (userMapById.containsKey(uId)) {
          item["rawUser"] = userMapById[uId];
          item["user_name"] = userMapById[uId]!["name"] ?? "";
          item["profile_image"] = userMapById[uId]!["profile_image"] ?? "";
          item["business_category"] = userMapById[uId]!["business_category"] ?? "";
        }
      }

      return gallery;
    } else {
      throw Exception("Users gallery fetch failed");
    }
  }

  static Future<Map<String, Map<String, dynamic>>> _fetchUserMap() async {
    try {
      final response = await http.post(
        Uri.parse(url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "fetch",
          "table": "user",
          "where": {}
        }),
      );

      Map<String, Map<String, dynamic>> userMapById = {};
      if (response.statusCode == 200) {
        final usersData = jsonDecode(response.body);
        if (usersData["status"] == true && usersData["data"] != null) {
          for (var u in usersData["data"]) {
            userMapById[u["sno"]?.toString() ?? ""] = Map<String, dynamic>.from(u);
          }
        }
      }
      return userMapById;
    } catch (_) {
      return {};
    }
  }
}
