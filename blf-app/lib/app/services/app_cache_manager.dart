import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:get_storage/get_storage.dart';

class AppCacheManager {
  static final GetStorage _box = GetStorage();
  
  /// Cache validity duration: 2 Weeks (14 Days)
  static const int cacheMaxAgeDays = 14;

  /// Saves data to cache along with current timestamp.
  static Future<void> write(String key, dynamic data) async {
    try {
      final String dataKey = "${key}_data";
      final String timeKey = "${key}_time";
      
      final encodedData = jsonEncode(data);
      final int nowMillis = DateTime.now().millisecondsSinceEpoch;

      await _box.write(dataKey, encodedData);
      await _box.write(timeKey, nowMillis);
    } catch (e) {
      debugPrint("AppCacheManager write error for key '$key': $e");
    }
  }

  /// Reads cached data if it exists and is less than 2 weeks (14 days) old.
  /// If older than 2 weeks, automatically deletes the cache to save mobile storage!
  static dynamic read(String key) {
    try {
      final String dataKey = "${key}_data";
      final String timeKey = "${key}_time";

      final String? rawData = _box.read<String>(dataKey);
      final int? timestamp = _box.read<int>(timeKey);

      if (rawData == null || timestamp == null) {
        return null;
      }

      final savedDate = DateTime.fromMillisecondsSinceEpoch(timestamp);
      final ageInDays = DateTime.now().difference(savedDate).inDays;

      // Automatically delete if older than 2 weeks (14 days)
      if (ageInDays >= cacheMaxAgeDays) {
        debugPrint("AppCacheManager: Cache '$key' expired ($ageInDays days old). Automatically deleting to free up storage.");
        remove(key);
        return null;
      }

      return jsonDecode(rawData);
    } catch (e) {
      debugPrint("AppCacheManager read error for key '$key': $e");
      return null;
    }
  }

  /// Safely reads cached data as a Map<String, dynamic>.
  static Map<String, dynamic>? readMap(String key) {
    final data = read(key);
    if (data is Map) {
      return Map<String, dynamic>.from(data);
    }
    return null;
  }

  /// Safely reads cached data as a List of Maps.
  static List<Map<String, dynamic>>? readList(String key) {
    final data = read(key);
    if (data is List) {
      return data
          .whereType<Map>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
    }
    return null;
  }

  /// Removes a cached key and its timestamp.
  static Future<void> remove(String key) async {
    try {
      await _box.remove("${key}_data");
      await _box.remove("${key}_time");
    } catch (e) {
      debugPrint("AppCacheManager remove error: $e");
    }
  }

  /// Scans all cache keys on app boot and deletes any data older than 2 weeks (14 days).
  static Future<void> cleanExpiredCache() async {
    try {
      final keys = _box.getKeys();
      final List<String> expiredBaseKeys = [];

      for (var key in keys) {
        if (key.toString().endsWith("_time")) {
          final String baseKey = key.toString().replaceAll("_time", "");
          final int? timestamp = _box.read<int>(key.toString());
          if (timestamp != null) {
            final savedDate = DateTime.fromMillisecondsSinceEpoch(timestamp);
            if (DateTime.now().difference(savedDate).inDays >= cacheMaxAgeDays) {
              expiredBaseKeys.add(baseKey);
            }
          }
        }
      }

      for (var baseKey in expiredBaseKeys) {
        debugPrint("AppCacheManager Auto-Cleanup: Deleting 2-week old cache '$baseKey'");
        await remove(baseKey);
      }
    } catch (e) {
      debugPrint("AppCacheManager cleanExpiredCache error: $e");
    }
  }

  /// Clears all local cache.
  static Future<void> clearAllCache() async {
    try {
      await _box.erase();
    } catch (e) {
      debugPrint("AppCacheManager clearAllCache error: $e");
    }
  }
}
