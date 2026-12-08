import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:blf/utils/api_config.dart';

class AuthApi {
  static const String _url =
      "${ApiConfig.baseUrl}api/index.php";

  static Future<String> login(String email, String password) async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {
        "Content-Type": "application/json",
      },
      body: jsonEncode({
        "action": "user_login",
        "email": email,
        "password": password,
      }),
    );

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {
      return data["token"];
    } else {
      final msg = data["message"] ??
          "Your email ID or password is wrong. Please check properly and login again.";
      throw Exception(msg);
    }
  }
}