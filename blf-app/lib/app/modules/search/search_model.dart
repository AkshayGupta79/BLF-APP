import 'package:blf/utils/api_config.dart';
class SearchUser {
  final String sno;
  final String image;
  final String name;
  final String category;

  final String phone;
  final String email;
  final String city;
  final String address;
  final String businessAddress;
  final String businessName;
  final String about;
  final String hobbies;
  final Map<String, dynamic> rawJson;

  static const String imageBase =
      "${ApiConfig.baseUrl}img/";

  SearchUser({
    required this.sno,
    required this.image,
    required this.name,
    required this.category,
    required this.phone,
    required this.email,
    required this.city,
    required this.address,
    required this.businessAddress,
    required this.businessName,
    required this.about,
    required this.hobbies,
    required this.rawJson,
  });

  factory SearchUser.fromJson(Map<String, dynamic> json) {
    String img = json["profile_image"] ?? "";
    String userSno = json["sno"]?.toString() ?? json["user_id"]?.toString() ?? json["id"]?.toString() ?? "";

    String addr1 = (json["address1"] ?? json["address"] ?? "").toString().trim();
    String addr2 = (json["address2"] ?? "").toString().trim();
    String cty = (json["city"] ?? "").toString().trim();
    String st = (json["state"] ?? "").toString().trim();
    String pin = (json["pincode"] ?? "").toString().trim();

    List<String> addressParts = [];
    if (addr1.isNotEmpty) addressParts.add(addr1);
    if (addr2.isNotEmpty) addressParts.add(addr2);
    if (cty.isNotEmpty) addressParts.add(cty);
    if (st.isNotEmpty) addressParts.add(st);
    if (pin.isNotEmpty) addressParts.add(pin);

    String fullAddr = addressParts.join(", ");
    String bAddress = (json["business_address"] ?? "").toString().trim();

    return SearchUser(
      sno: userSno,
      image: img.isEmpty ? "" : (img.startsWith("http") ? img : imageBase + img),
      name: json["name"] ?? "",
      category: json["business_category"] ?? "",
      phone: json["mobile"] ?? json["phone"] ?? "",
      email: json["email"] ?? "",
      city: cty,
      address: fullAddr,
      businessAddress: bAddress,
      businessName: json["business_name"] ?? "",
      about: json["something_aboutme"] ?? "",
      hobbies: json["hobbies"] ?? "",
      rawJson: json,
    );
  }

  Map<String, dynamic> toJson() => rawJson;
}