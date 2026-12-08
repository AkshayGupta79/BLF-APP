import 'package:blf/app/modules/more/update_bio_api.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/widgets/custom_button.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:blf/widgets/custom_appbar.dart';

class MyBusinessAboutPage extends StatefulWidget {
  const MyBusinessAboutPage({super.key});

  @override
  State<MyBusinessAboutPage> createState() => _MyBusinessAboutPageState();
}

class _MyBusinessAboutPageState extends State<MyBusinessAboutPage> {
  final businessNameController = TextEditingController();
  final businessCategoryController = TextEditingController();
  final aboutController = TextEditingController();

  Map<String, dynamic>? userData;
  int? userSno;
  bool isLoading = true;

  @override
  void initState() {
    super.initState();
    loadUser();
  }

  Future<void> loadUser() async {
    try {
      final user = await HomeApi.fetchUser();

      userData = user;
      userSno = user["sno"];

      businessNameController.text = user["business_name"] ?? "";
      businessCategoryController.text = user["business_category"] ?? "";
      aboutController.text = user["business_address"] ?? "";

      setState(() {
        isLoading = false;
      });
    } catch (e) {
      setState(() {
        isLoading = false;
      });
    }
  }

  @override
  void dispose() {
    businessNameController.dispose();
    businessCategoryController.dispose();
    aboutController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: CustomAppBar(title: "My Business", showBackButton: true),
      body: isLoading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              physics: const BouncingScrollPhysics(),
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildInputField(
                    label: "Business Name",
                    controller: businessNameController,
                    icon: Icons.business_center_outlined,
                    isReadOnly: true,
                  ),

                  _buildInputField(
                    label: "Business Category",
                    controller: businessCategoryController,
                    icon: Icons.category_outlined,
                    isReadOnly: true,
                  ),

                  _buildInputField(
                    label: "About Business / Address",
                    controller: aboutController,
                    icon: Icons.store_outlined,
                    isMandatory: false,
                    maxLines: 4,
                  ),

                  const SizedBox(height: 24),

                  CustomButton(
                    text: "Update",
                    onTap: () async {
                      if (userData == null || userSno == null) return;

                      final payload = {
                        "name": userData!["name"],
                        "dob": userData!["dob"],
                        "email": userData!["email"],
                        "password": userData!["password"],
                        "mobile": userData!["mobile"],
                        "address1": userData!["address1"],
                        "address2": userData!["address2"],
                        "city": userData!["city"],
                        "state": userData!["state"],
                        "pincode": userData!["pincode"],
                        "profile_image": userData!["profile_image"],
                        "business_name": userData!["business_name"],
                        "business_category": userData!["business_category"],
                        "business_registration_no":
                            userData!["business_registration_no"],
                        "business_address": aboutController.text.trim(),
                        "business_website": userData!["business_website"],
                        "social_media_link": userData!["social_media_link"],
                        "business_year": userData!["business_year"],
                        "previous_job": userData!["previous_job"],
                        "spouse_children": userData!["spouse_children"],
                        "pets": userData!["pets"],
                        "hobbies": userData!["hobbies"],
                        "city_residence": userData!["city_residence"],
                        "city_year": userData!["city_year"],
                        "business_desire": userData!["business_desire"],
                        "something_aboutme": userData!["something_aboutme"],
                        "keyto_success": userData!["keyto_success"],
                        "date": userData!["date"],
                        "group_create_limit": userData!["group_create_limit"],
                        "status": userData!["status"],
                      };

                      final success = await UpdateBioApi.updateUserBio(
                        sno: userSno!,
                        data: payload,
                      );

                      if (success) {
                        if (!mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                            content: Text("Business Info Updated"),
                          ),
                        );
                        Navigator.of(context).pop(true);
                      }
                    },
                  ),
                ],
              ),
            ),
    );
  }

  Widget _buildInputField({
    required String label,
    required TextEditingController controller,
    required IconData icon,
    bool isMandatory = false,
    bool obscure = false,
    int maxLines = 1,
    TextInputType keyboardType = TextInputType.text,
    bool isReadOnly = false,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(
                label,
                style: GoogleFonts.kumbhSans(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: Colors.grey.shade700,
                ),
              ),
              if (isReadOnly) ...[
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade200,
                    borderRadius: BorderRadius.circular(4),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.lock_rounded, size: 10, color: Colors.grey.shade600),
                      const SizedBox(width: 3),
                      Text(
                        "Admin Managed",
                        style: GoogleFonts.kumbhSans(
                          fontSize: 10,
                          fontWeight: FontWeight.w600,
                          color: Colors.grey.shade600,
                        ),
                      ),
                    ],
                  ),
                ),
              ] else if (isMandatory) ...[
                const Text(
                  " *",
                  style: TextStyle(
                    color: Colors.red,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ] else ...[
                Text(
                  " (optional)",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 11,
                    fontWeight: FontWeight.w500,
                    color: Colors.grey.shade400,
                  ),
                ),
              ],
            ],
          ),
          const SizedBox(height: 6),
          TextField(
            controller: controller,
            readOnly: isReadOnly,
            obscureText: obscure,
            maxLines: maxLines,
            keyboardType: keyboardType,
            style: GoogleFonts.kumbhSans(
              fontSize: 15,
              fontWeight: FontWeight.w500,
              color: isReadOnly ? Colors.grey.shade700 : Colors.black87,
            ),
            decoration: InputDecoration(
              prefixIcon: Icon(icon, color: Colors.grey.shade400, size: 20),
              suffixIcon: isReadOnly
                  ? Icon(Icons.lock_outline_rounded, color: Colors.grey.shade400, size: 18)
                  : null,
              filled: true,
              fillColor: isReadOnly ? const Color(0xFFF1F3F5) : Colors.grey.shade50,
              contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: Colors.grey.shade200, width: 1),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(
                  color: isReadOnly ? Colors.grey.shade300 : Colors.grey.shade200,
                  width: 1,
                ),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(
                  color: isReadOnly ? Colors.grey.shade300 : AppColors.primary,
                  width: isReadOnly ? 1 : 1.5,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
