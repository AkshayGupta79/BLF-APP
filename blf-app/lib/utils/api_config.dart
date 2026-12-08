/// Backend switch: local XAMPP (testing) vs live server.
/// ⚠️ Set [useLocal] = false before building a release / Play Store APK.
class ApiConfig {
  static const bool useLocal = false;

  /// Mac's WiFi IP running XAMPP (phone & Mac must be on the same WiFi).
  /// Android emulator can also use "http://10.0.2.2/blf-admin-7-oct/".
  static const String localBaseUrl = "http://192.168.1.35/blf-admin-7-oct/";
  static const String liveBaseUrl = "https://blf.co.in/app-admin-2026-oct/";

  static const String baseUrl = useLocal ? localBaseUrl : liveBaseUrl;
  static const String apiUrl = "${baseUrl}api/index.php";
  static const String imgUrl = "${baseUrl}img/";

  /// Normalizes DB image values ("../img/x.jpg", "img/x.jpg", "x.jpg", or URL)
  /// into a valid full HTTP image URL.
  static String resolveImageUrl(dynamic rawPath) {
    final raw = (rawPath ?? "").toString().trim();
    if (raw.isEmpty || raw.toLowerCase() == "null") return "";
    if (raw.startsWith("http")) return raw;
    var clean = raw.replaceAll("../", "").replaceFirst(RegExp(r"^/+"), "");
    if (clean.isEmpty || clean == "img/") return "";
    if (!clean.startsWith("img/")) clean = "img/$clean";
    return "$baseUrl$clean";
  }
}
