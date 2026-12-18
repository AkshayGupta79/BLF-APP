import 'package:blf/app/modules/home/home_controller.dart';
import 'package:blf/app/modules/more/profile_controller.dart';
import 'package:blf/app/modules/more/update_bio_api.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/app/services/member_directory_service.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:blf/widgets/custom_button.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';

class UpdateDatesPage extends StatefulWidget {
  const UpdateDatesPage({super.key});

  @override
  State<UpdateDatesPage> createState() => _UpdateDatesPageState();
}

class _UpdateDatesPageState extends State<UpdateDatesPage> {
  final dobDisplayController = TextEditingController();
  final anniversaryDisplayController = TextEditingController();

  String? _dobIso;
  String? _anniversaryIso;

  int? userSno;
  bool isLoading = true;
  bool isSaving = false;

  @override
  void initState() {
    super.initState();
    _loadUserData();
  }

  Future<void> _loadUserData() async {
    try {
      final user = await HomeApi.fetchUser();
      userSno = int.tryParse((user["sno"] ?? "").toString());

      final rawDob = (user["dob"] ?? "").toString().trim();
      final parsedDob = DateTime.tryParse(rawDob);
      if (parsedDob != null) {
        _dobIso = DateFormat('yyyy-MM-dd').format(parsedDob);
        dobDisplayController.text = DateFormat('dd MMM yyyy').format(parsedDob);
      } else if (rawDob.isNotEmpty && rawDob.toLowerCase() != "null") {
        _dobIso = rawDob;
        dobDisplayController.text = rawDob;
      }

      final rawAnniv = (user["anniversary"] ?? "").toString().trim();
      final parsedAnniv = DateTime.tryParse(rawAnniv);
      if (parsedAnniv != null) {
        _anniversaryIso = DateFormat('yyyy-MM-dd').format(parsedAnniv);
        anniversaryDisplayController.text =
            DateFormat('dd MMM yyyy').format(parsedAnniv);
      } else if (rawAnniv.isNotEmpty && rawAnniv.toLowerCase() != "null") {
        _anniversaryIso = rawAnniv;
        anniversaryDisplayController.text = rawAnniv;
      }
    } catch (_) {}

    if (mounted) {
      setState(() => isLoading = false);
    }
  }

  @override
  void dispose() {
    dobDisplayController.dispose();
    anniversaryDisplayController.dispose();
    super.dispose();
  }

  Future<void> _pickBirthday() async {
    final now = DateTime.now();
    final current = _dobIso != null ? DateTime.tryParse(_dobIso!) : null;
    final initial = (current != null && !current.isAfter(now))
        ? current
        : DateTime(1990, 1, 1);

    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime(1920),
      lastDate: now,
      builder: (ctx, child) => Theme(
        data: Theme.of(ctx).copyWith(
          colorScheme: const ColorScheme.light(primary: AppColors.primary),
        ),
        child: child!,
      ),
    );

    if (picked != null && mounted) {
      setState(() {
        _dobIso = DateFormat('yyyy-MM-dd').format(picked);
        dobDisplayController.text = DateFormat('dd MMM yyyy').format(picked);
      });
    }
  }

  Future<void> _pickAnniversary() async {
    final now = DateTime.now();
    final current =
        _anniversaryIso != null ? DateTime.tryParse(_anniversaryIso!) : null;
    final initial = (current != null && !current.isAfter(now)) ? current : now;

    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime(1940),
      lastDate: now,
      builder: (ctx, child) => Theme(
        data: Theme.of(ctx).copyWith(
          colorScheme: const ColorScheme.light(primary: AppColors.primary),
        ),
        child: child!,
      ),
    );

    if (picked != null && mounted) {
      setState(() {
        _anniversaryIso = DateFormat('yyyy-MM-dd').format(picked);
        anniversaryDisplayController.text =
            DateFormat('dd MMM yyyy').format(picked);
      });
    }
  }

  void _clearAnniversary() {
    setState(() {
      _anniversaryIso = "";
      anniversaryDisplayController.clear();
    });
  }

  Future<void> _saveDates() async {
    if (userSno == null || isSaving) return;

    final dobVal = (_dobIso ?? "").trim();
    if (dobVal.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          backgroundColor: Colors.red,
          content: Text("Please select your birthday"),
        ),
      );
      return;
    }

    setState(() => isSaving = true);

    try {
      final success = await UpdateBioApi.updateUserBio(
        sno: userSno!,
        data: {
          "dob": dobVal,
          "anniversary": (_anniversaryIso ?? "").trim(),
        },
      );

      if (!mounted) return;

      if (success) {
        if (Get.isRegistered<ProfileController>()) {
          Get.find<ProfileController>().fetchUserProfile();
        }
        if (Get.isRegistered<HomeController>()) {
          Get.find<HomeController>().loadTodayMeetingNotification();
        }
        MemberDirectoryService.refresh();

        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            backgroundColor: AppColors.primary,
            content: Text("Birthday & Anniversary updated"),
          ),
        );
        Navigator.of(context).pop(true);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            backgroundColor: Colors.red,
            content: Text("Unable to update dates. Please try again."),
          ),
        );
      }
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          backgroundColor: Colors.red,
          content: Text("Something went wrong. Please try again."),
        ),
      );
    } finally {
      if (mounted) {
        setState(() => isSaving = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: const CustomAppBar(
        title: "Birthday & Anniversary",
        showBackButton: true,
      ),
      body: isLoading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              physics: const BouncingScrollPhysics(),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildDateField(
                    label: "Birthday",
                    hint: "Select your birthday",
                    controller: dobDisplayController,
                    icon: Icons.cake_outlined,
                    isMandatory: true,
                    onTap: _pickBirthday,
                  ),
                  _buildDateField(
                    label: "Anniversary",
                    hint: "Select anniversary (optional)",
                    controller: anniversaryDisplayController,
                    icon: Icons.favorite_border_rounded,
                    isMandatory: false,
                    onTap: _pickAnniversary,
                    onClear: (_anniversaryIso ?? "").isNotEmpty
                        ? _clearAnniversary
                        : null,
                  ),
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF0FDF4),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: const Color(0xFFBBF7D0)),
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(
                          Icons.celebration_outlined,
                          color: AppColors.primary,
                          size: 18,
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            "Your birthday and anniversary (optional) are used for chapter celebration alerts and member greetings.",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 12,
                              color: const Color(0xFF166534),
                              height: 1.4,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),
                  CustomButton(
                    text: isSaving ? "Updating..." : "Update Dates",
                    onTap: isSaving ? () {} : _saveDates,
                  ),
                ],
              ),
            ),
    );
  }

  Widget _buildDateField({
    required String label,
    required String hint,
    required TextEditingController controller,
    required IconData icon,
    required bool isMandatory,
    required VoidCallback onTap,
    VoidCallback? onClear,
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
              if (isMandatory)
                const Text(
                  " *",
                  style: TextStyle(
                    color: Colors.red,
                    fontWeight: FontWeight.bold,
                  ),
                )
              else
                Text(
                  " (optional)",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 11,
                    fontWeight: FontWeight.w500,
                    color: Colors.grey.shade500,
                  ),
                ),
            ],
          ),
          const SizedBox(height: 6),
          TextField(
            controller: controller,
            readOnly: true,
            onTap: onTap,
            style: GoogleFonts.kumbhSans(
              fontSize: 15,
              fontWeight: FontWeight.w500,
              color: Colors.black87,
            ),
            decoration: InputDecoration(
              hintText: hint,
              hintStyle: GoogleFonts.kumbhSans(
                fontSize: 14,
                color: Colors.grey.shade400,
              ),
              prefixIcon: Icon(icon, color: AppColors.primary, size: 20),
              suffixIcon: onClear != null
                  ? IconButton(
                      icon: Icon(
                        Icons.clear_rounded,
                        color: Colors.grey.shade500,
                        size: 20,
                      ),
                      onPressed: onClear,
                      tooltip: "Clear anniversary",
                    )
                  : Icon(
                      Icons.calendar_today_outlined,
                      color: Colors.grey.shade500,
                      size: 18,
                    ),
              filled: true,
              fillColor: Colors.grey.shade50,
              contentPadding:
                  const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: Colors.grey.shade200, width: 1),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: Colors.grey.shade200, width: 1),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide:
                    const BorderSide(color: AppColors.primary, width: 1.5),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
