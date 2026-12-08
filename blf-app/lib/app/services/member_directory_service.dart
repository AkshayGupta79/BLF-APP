import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:blf/utils/api_config.dart';
import 'package:blf/app/services/app_cache_manager.dart';

class MemberDirectoryService {
  static final Map<String, String> _names = {};
  static final Map<String, String> _images = {};
  static bool _isLoading = false;

  /// Loads members from local cache first, then refreshes from server.
  static Future<void> init() async {
    // 1. Read from local cache for instant 0ms availability
    try {
      final cached = AppCacheManager.readList("cached_search_users");
      if (cached != null && cached.isNotEmpty) {
        _populateFromList(cached);
      }
    } catch (e) {
      debugPrint("MemberDirectoryService cache read error: $e");
    }

    // 2. Fetch fresh directory from server if not already loaded or empty
    if (_names.length < 5 && !_isLoading) {
      await refresh();
    }
  }

  /// Populates in-memory lookup map from raw user list
  static void _populateFromList(List<dynamic> users) {
    for (var u in users) {
      if (u is Map) {
        final sno = (u["sno"] ?? "").toString().trim();
        final name = (u["name"] ?? "").toString().trim();
        final img = (u["profile_image"] ?? u["image"] ?? "").toString().trim();

        if (sno.isNotEmpty && name.isNotEmpty && name.toLowerCase() != "null") {
          _names[sno] = name;
          if (img.isNotEmpty) {
            _images[sno] = img;
          }
        }
      }
    }
  }

  /// Fetches all members from the user table in a single fast API call
  static Future<void> refresh() async {
    if (_isLoading) return;
    _isLoading = true;

    try {
      final url = "${ApiConfig.baseUrl}api/index.php";
      final response = await http
          .post(
            Uri.parse(url),
            headers: {"Content-Type": "application/json"},
            body: jsonEncode({
              "action": "fetch",
              "table": "user",
            }),
          )
          .timeout(const Duration(seconds: 15));

      if (response.statusCode == 200) {
        final decoded = jsonDecode(response.body);
        if (decoded["status"] == true && decoded["data"] is List) {
          final List data = decoded["data"];
          _populateFromList(data);
          // Update cached search users
          await AppCacheManager.write("cached_search_users", data);
        }
      }
    } catch (e) {
      debugPrint("MemberDirectoryService refresh error: $e");
    } finally {
      _isLoading = false;
    }
  }

  /// Synchronously returns member's real name in 0ms
  static String getName(String sno, {String fallback = "BLF Member"}) {
    final cleanId = sno.trim();
    if (cleanId.isEmpty || cleanId == "0") return fallback;

    final resolved = _names[cleanId];
    if (resolved != null &&
        resolved.isNotEmpty &&
        resolved.toLowerCase() != "null" &&
        resolved.toLowerCase() != "unknown" &&
        resolved.toLowerCase() != "member" &&
        resolved.toLowerCase() != "blf member") {
      return resolved;
    }

    return fallback;
  }

  /// Returns member's full profile image URL
  static String getImage(String sno) {
    final cleanId = sno.trim();
    if (cleanId.isEmpty || cleanId == "0") return "";

    final raw = _images[cleanId] ?? "";
    final clean = raw.replaceAll("../", "").trim();

    if (clean.isNotEmpty) {
      return clean.startsWith("http") ? clean : "${ApiConfig.baseUrl}$clean";
    }
    return "";
  }
}
