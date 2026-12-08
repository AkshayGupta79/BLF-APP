import 'package:blf/app/modules/more/update_bio_api.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/widgets/custom_button.dart';
import 'package:flutter/material.dart';
import 'package:geocoding/geocoding.dart';
import 'package:geolocator/geolocator.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:blf/widgets/custom_appbar.dart';

class UpdateAddressPage extends StatefulWidget {
  const UpdateAddressPage({super.key});

  @override
  State<UpdateAddressPage> createState() => _UpdateAddressPageState();
}

class _UpdateAddressPageState extends State<UpdateAddressPage> {
  final address1Controller = TextEditingController();
  final address2Controller = TextEditingController();
  final cityController = TextEditingController();
  final stateController = TextEditingController();
  final pincodeController = TextEditingController();

  Map<String, dynamic>? userData;
  int? userSno;
  bool isLoading = true;
  bool isLocating = false;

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

      address1Controller.text = user["address1"] ?? "";
      address2Controller.text = user["address2"] ?? "";
      cityController.text = user["city"] ?? "";
      stateController.text = user["state"] ?? "";
      pincodeController.text = user["pincode"] ?? "";

      setState(() {
        isLoading = false;
      });
    } catch (e) {
      setState(() {
        isLoading = false;
      });
    }
  }

  /// Fill address fields from the phone's current GPS location
  Future<void> _useCurrentLocation() async {
    if (isLocating) return;
    setState(() => isLocating = true);

    try {
      if (!await Geolocator.isLocationServiceEnabled()) {
        _showMessage(
          "Please turn on Location (GPS) and try again.",
          actionLabel: "Settings",
          onAction: Geolocator.openLocationSettings,
        );
        return;
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied) {
        _showMessage("Location permission is needed to fetch your address.");
        return;
      }
      if (permission == LocationPermission.deniedForever) {
        _showMessage(
          "Location permission is blocked. Please allow it in App Settings.",
          actionLabel: "Settings",
          onAction: Geolocator.openAppSettings,
        );
        return;
      }

      final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 20),
        ),
      );

      final places = await Geocoding().placemarkFromCoordinates(
        position.latitude,
        position.longitude,
      );
      if (places.isEmpty) {
        _showMessage("Could not find an address for your location.");
        return;
      }
      final p = places.first;

      String clean(String? v) => (v ?? "").trim();
      final line1Parts = <String>[];
      for (final part in [
        clean(p.subThoroughfare),
        clean(p.thoroughfare),
        clean(p.subLocality),
      ]) {
        if (part.isNotEmpty && !line1Parts.contains(part)) line1Parts.add(part);
      }
      if (line1Parts.isEmpty && clean(p.name).isNotEmpty) {
        line1Parts.add(clean(p.name));
      }

      setState(() {
        if (line1Parts.isNotEmpty) address1Controller.text = line1Parts.join(", ");
        final city = clean(p.locality).isNotEmpty
            ? clean(p.locality)
            : clean(p.subAdministrativeArea);
        if (city.isNotEmpty) cityController.text = city;
        if (clean(p.administrativeArea).isNotEmpty) {
          stateController.text = clean(p.administrativeArea);
        }
        if (clean(p.postalCode).isNotEmpty) {
          pincodeController.text = clean(p.postalCode);
        }
      });

      _showMessage("Address filled from your current location. Please check and tap Update.");
    } catch (e) {
      _showMessage("Could not fetch your location. Please try again.");
    } finally {
      if (mounted) setState(() => isLocating = false);
    }
  }

  void _showMessage(String text, {String? actionLabel, Future<bool> Function()? onAction}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(text),
        action: actionLabel != null && onAction != null
            ? SnackBarAction(label: actionLabel, onPressed: () => onAction())
            : null,
      ),
    );
  }

  Widget _currentLocationButton() {
    return Padding(
      padding: const EdgeInsets.only(bottom: 18),
      child: SizedBox(
        width: double.infinity,
        child: OutlinedButton.icon(
          onPressed: isLocating ? null : _useCurrentLocation,
          icon: isLocating
              ? SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(
                    strokeWidth: 2,
                    color: AppColors.primaryDark,
                  ),
                )
              : Icon(Icons.my_location, color: AppColors.primaryDark, size: 20),
          label: Text(
            isLocating ? "Fetching your location..." : "Use my current location",
            style: GoogleFonts.kumbhSans(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: AppColors.primaryDark,
            ),
          ),
          style: OutlinedButton.styleFrom(
            padding: const EdgeInsets.symmetric(vertical: 13),
            side: BorderSide(color: AppColors.primaryDark.withValues(alpha: 0.4)),
            backgroundColor: AppColors.primaryDark.withValues(alpha: 0.05),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
          ),
        ),
      ),
    );
  }

  @override
  void dispose() {
    address1Controller.dispose();
    address2Controller.dispose();
    cityController.dispose();
    stateController.dispose();
    pincodeController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: CustomAppBar(title: "Update Address", showBackButton: true),
      body: isLoading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              physics: const BouncingScrollPhysics(),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _currentLocationButton(),

                  _buildInputField(
                    label: "Address Line 1",
                    controller: address1Controller,
                    icon: Icons.location_on_outlined,
                    isMandatory: true,
                  ),

                  _buildInputField(
                    label: "Address Line 2",
                    controller: address2Controller,
                    icon: Icons.location_city_outlined,
                    isMandatory: false,
                  ),

                  _buildInputField(
                    label: "City",
                    controller: cityController,
                    icon: Icons.map_outlined,
                    isMandatory: true,
                  ),

                  _buildInputField(
                    label: "State",
                    controller: stateController,
                    icon: Icons.explore_outlined,
                    isMandatory: true,
                  ),

                  _buildInputField(
                    label: "Pincode",
                    controller: pincodeController,
                    icon: Icons.pin_drop_outlined,
                    isMandatory: true,
                    keyboardType: TextInputType.number,
                  ),

                  const SizedBox(height: 20),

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
                        "address1": address1Controller.text,
                        "address2": address2Controller.text,
                        "city": cityController.text,
                        "state": stateController.text,
                        "pincode": pincodeController.text,
                        "profile_image": userData!["profile_image"],
                        "business_name": userData!["business_name"],
                        "business_category": userData!["business_category"],
                        "business_registration_no":
                            userData!["business_registration_no"],
                        "business_address": userData!["business_address"],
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
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text("Address Updated")),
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
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          RichText(
            text: TextSpan(
              text: label,
              style: GoogleFonts.kumbhSans(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: Colors.grey.shade700,
              ),
              children: [
                if (isMandatory)
                  const TextSpan(
                    text: " *",
                    style: TextStyle(
                      color: Colors.red,
                      fontWeight: FontWeight.bold,
                    ),
                  )
                else
                  TextSpan(
                    text: " (optional)",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 11,
                      fontWeight: FontWeight.w500,
                      color: Colors.grey.shade400,
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 6),
          TextField(
            controller: controller,
            obscureText: obscure,
            maxLines: maxLines,
            keyboardType: keyboardType,
            style: GoogleFonts.kumbhSans(
              fontSize: 15,
              fontWeight: FontWeight.w500,
              color: Colors.black87,
            ),
            decoration: InputDecoration(
              prefixIcon: Icon(icon, color: Colors.grey.shade400, size: 20),
              filled: true,
              fillColor: Colors.grey.shade50,
              contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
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
                borderSide: BorderSide(color: AppColors.primary, width: 1.5),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
