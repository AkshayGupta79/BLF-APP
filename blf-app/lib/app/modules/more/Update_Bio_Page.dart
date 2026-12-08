import 'package:blf/app/modules/more/update_bio_api.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:blf/widgets/custom_button.dart';

class UpdateBioPage extends StatefulWidget {
  const UpdateBioPage({super.key});

  @override
  State<UpdateBioPage> createState() => _UpdateBioPageState();
}

class _UpdateBioPageState extends State<UpdateBioPage> {
  final businessYearsController = TextEditingController();
  final previousJobController = TextEditingController();
  final jobTypeController = TextEditingController();
  final spouseChildrenController = TextEditingController();
  final petsController = TextEditingController();
  final hobbiesController = TextEditingController();
  final cityController = TextEditingController();
  final cityYearsController = TextEditingController();
  final businessDesireController = TextEditingController();
  final secretController = TextEditingController();
  final successController = TextEditingController();
  int? userSno;
  Map<String, dynamic>? userData;

  bool isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadUserData();
  }

  Future<void> _loadUserData() async {
    try {
      final user = await HomeApi.fetchUser();

      userData = user;
      userSno = user["sno"];

      businessYearsController.text = user["business_year"] ?? "";
      previousJobController.text = user["previous_job"] ?? "";
      jobTypeController.text = user["business_category"] ?? "";
      spouseChildrenController.text = user["spouse_children"] ?? "";
      petsController.text = user["pets"] ?? "";
      hobbiesController.text = user["hobbies"] ?? "";
      cityController.text = user["city_residence"] ?? "";
      cityYearsController.text = user["city_year"] ?? "";
      businessDesireController.text = user["business_desire"] ?? "";
      secretController.text = user["something_aboutme"] ?? "";
      successController.text = user["keyto_success"] ?? "";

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
    businessYearsController.dispose();
    previousJobController.dispose();
    jobTypeController.dispose();
    spouseChildrenController.dispose();
    petsController.dispose();
    hobbiesController.dispose();
    cityController.dispose();
    cityYearsController.dispose();
    businessDesireController.dispose();
    secretController.dispose();
    successController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: const CustomAppBar(title: "Update Bio", showBackButton: true),
      body: isLoading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              physics: const BouncingScrollPhysics(),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildInputField(
                    label: "Years in Business",
                    controller: businessYearsController,
                    icon: Icons.timer_outlined,
                    isMandatory: false,
                    keyboardType: TextInputType.number,
                  ),

                  _buildInputField(
                    label: "Previous Type of Job",
                    controller: previousJobController,
                    icon: Icons.history_outlined,
                    isMandatory: false,
                  ),

                  _buildInputField(
                    label: "Current Job / Business Type",
                    controller: jobTypeController,
                    icon: Icons.work_outline,
                    isReadOnly: true,
                  ),

                  _buildInputField(
                    label: "Spouse / Children",
                    controller: spouseChildrenController,
                    icon: Icons.people_outline,
                    isMandatory: false,
                  ),

                  _buildInputField(
                    label: "Pets",
                    controller: petsController,
                    icon: Icons.pets_outlined,
                    isMandatory: false,
                  ),

                  _buildInputField(
                    label: "Hobbies",
                    controller: hobbiesController,
                    icon: Icons.palette_outlined,
                    isMandatory: false,
                  ),

                  _buildInputField(
                    label: "City of Residence",
                    controller: cityController,
                    icon: Icons.location_city_outlined,
                    isMandatory: false,
                  ),

                  _buildInputField(
                    label: "Years in This City",
                    controller: cityYearsController,
                    icon: Icons.timeline_outlined,
                    isMandatory: false,
                    keyboardType: TextInputType.number,
                  ),

                  _buildInputField(
                    label: "Business Desire",
                    controller: businessDesireController,
                    icon: Icons.ads_click_outlined,
                    isMandatory: false,
                    maxLines: 3,
                  ),

                  _buildInputField(
                    label: "Something No One Knows About Me",
                    controller: secretController,
                    icon: Icons.visibility_off_outlined,
                    isMandatory: false,
                    maxLines: 3,
                  ),

                  _buildInputField(
                    label: "My Key to Success",
                    controller: successController,
                    icon: Icons.vpn_key_outlined,
                    isMandatory: false,
                    maxLines: 3,
                  ),

                  const SizedBox(height: 20),

                  CustomButton(
                    text: "Update Bio",
                    onTap: () async {
                      if (userSno == null || userData == null) return;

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
                        "business_address": userData!["business_address"],
                        "business_website": userData!["business_website"],
                        "social_media_link": userData!["social_media_link"],
                        "business_year": businessYearsController.text,
                        "previous_job": previousJobController.text,
                        "spouse_children": spouseChildrenController.text,
                        "pets": petsController.text,
                        "hobbies": hobbiesController.text,
                        "city_residence": cityController.text,
                        "city_year": cityYearsController.text,
                        "business_desire": businessDesireController.text,
                        "something_aboutme": secretController.text,
                        "keyto_success": successController.text,
                        "date": userData!["date"],
                        "group_create_limit": userData!["group_create_limit"],
                        "status": userData!["status"],
                      };

                      final success = await UpdateBioApi.updateUserBio(
                        sno: userSno!,
                        data: payload,
                      );

                      if (success) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text("Bio Updated")),
                        );

                        Future.microtask(() {
                          Navigator.of(context).pop(true);
                        });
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
