/// Standalone backend configuration for the BLF mobile application.
class ApiConfig {
  static const String baseUrl = "https://blf.co.in/blf-app-dec26/";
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
