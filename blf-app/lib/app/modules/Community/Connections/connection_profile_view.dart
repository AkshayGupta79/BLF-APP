import 'dart:io';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../../utils/app_colors.dart';
import '../../../../widgets/custom_appbar.dart';
import '../../../services/member_activity_service.dart';
import '../../search/search_model.dart';

class ConnectionProfileView extends StatefulWidget {
  final SearchUser user;

  const ConnectionProfileView({super.key, required this.user});

  @override
  State<ConnectionProfileView> createState() => _ConnectionProfileViewState();
}

class _ConnectionProfileViewState extends State<ConnectionProfileView> {
  int _selectedTabIndex = 0; // 0 = BAC, 1 = Referrals, 2 = P2P, 3 = Appreciation
  bool _isLoading = true;

  List<Map<String, dynamic>> _bacList = [];
  List<Map<String, dynamic>> _referralsList = [];
  List<Map<String, dynamic>> _p2pList = [];
  List<Map<String, dynamic>> _appreciationList = [];

  @override
  void initState() {
    super.initState();
    _loadMemberActivities();
  }

  void _loadMemberActivities() async {
    final sno = widget.user.sno;
    if (sno.isEmpty) {
      setState(() => _isLoading = false);
      return;
    }

    try {
      final results = await Future.wait([
        MemberActivityService.fetchMemberBAC(sno),
        MemberActivityService.fetchMemberReferrals(sno),
        MemberActivityService.fetchMemberP2P(sno),
        MemberActivityService.fetchMemberAppreciation(sno),
      ]);

      if (mounted) {
        setState(() {
          _bacList = results[0];
          _referralsList = results[1];
          _p2pList = results[2];
          _appreciationList = results[3];
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: const CustomAppBar(title: "Member Profile", showBackButton: true),
      body: SingleChildScrollView(
        physics: const BouncingScrollPhysics(),
        child: Padding(
          padding: const EdgeInsets.all(16.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // ── PROFILE HEADER CARD ──
              _buildProfileHeader(),

              const SizedBox(height: 16),

              // ── CONTACT & BUSINESS INFO ──
              _buildInfoSection(),

              const SizedBox(height: 24),

              // ── MEMBER ACTIVITY SECTION HEADER ──
              Row(
                children: [
                  Container(
                    width: 4,
                    height: 20,
                    decoration: BoxDecoration(
                      color: AppColors.primaryDark,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    "MEMBER ACTIVITY HISTORY",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 15,
                      fontWeight: FontWeight.w800,
                      color: AppColors.textPrimary,
                      letterSpacing: 0.5,
                    ),
                  ),
                ],
              ),

              const SizedBox(height: 14),

              // ── STATS SUMMARY CARDS ──
              _buildStatsSummaryGrid(),

              const SizedBox(height: 18),

              // ── TAB BUTTONS ──
              _buildTabSelector(),

              const SizedBox(height: 14),

              // ── SELECTED TAB CONTENT ──
              _isLoading
                  ? const Padding(
                      padding: EdgeInsets.all(40.0),
                      child: Center(
                        child: CircularProgressIndicator(color: AppColors.primaryDark),
                      ),
                    )
                  : _buildTabContent(),

              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  // ── 1. Profile Header ──
  Widget _buildProfileHeader() {
    final user = widget.user;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        children: [
          Container(
            width: 90,
            height: 90,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              border: Border.all(color: AppColors.primaryDark, width: 3),
              boxShadow: [
                BoxShadow(
                  color: AppColors.primaryDark.withValues(alpha: 0.2),
                  blurRadius: 12,
                  spreadRadius: 2,
                ),
              ],
            ),
            child: ClipOval(
              child: user.image.isEmpty
                  ? const Icon(Icons.person, size: 50, color: AppColors.primaryDark)
                  : Image.network(
                      user.image.startsWith("http")
                          ? user.image
                          : "${SearchUser.imageBase}${user.image}",
                      fit: BoxFit.cover,
                      errorBuilder: (_, __, ___) => const Icon(
                        Icons.person,
                        size: 50,
                        color: AppColors.primaryDark,
                      ),
                    ),
            ),
          ),
          const SizedBox(height: 12),
          Text(
            user.name.isEmpty ? "Member Profile" : user.name,
            textAlign: TextAlign.center,
            style: GoogleFonts.kumbhSans(
              fontSize: 20,
              fontWeight: FontWeight.bold,
              color: AppColors.textPrimary,
            ),
          ),
          const SizedBox(height: 4),
          if (user.category.isNotEmpty)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
              decoration: BoxDecoration(
                color: AppColors.primaryDark.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Text(
                user.category,
                style: GoogleFonts.kumbhSans(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: AppColors.primaryDark,
                ),
              ),
            ),
        ],
      ),
    );
  }

  // ── 2. Info Section (Contact, Business, About) ──
  Widget _buildInfoSection() {
    final user = widget.user;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (user.businessName.isNotEmpty) ...[
            _infoRow(Icons.business_center_rounded, "Business", user.businessName),
            const Divider(height: 16),
          ],
          if (user.phone.isNotEmpty) ...[
            _infoRow(Icons.phone_rounded, "Phone", user.phone),
            const Divider(height: 16),
          ],
          if (user.email.isNotEmpty) ...[
            _infoRow(Icons.email_rounded, "Email", user.email),
            const Divider(height: 16),
          ],
          if (user.city.isNotEmpty) ...[
            _infoRow(Icons.location_city_rounded, "City", user.city),
            const Divider(height: 16),
          ],
          if (user.address.isNotEmpty) ...[
            _infoRow(
              Icons.location_on_rounded,
              "Address",
              user.address,
              onTap: () => _openMapWithAddress(user.address),
              trailing: _mapIconButton(user.address),
            ),
            const Divider(height: 16),
          ],
          if (user.businessAddress.isNotEmpty && user.businessAddress != user.address) ...[
            _infoRow(
              Icons.storefront_rounded,
              "Business Address",
              user.businessAddress,
              onTap: () => _openMapWithAddress(user.businessAddress, city: user.city),
              trailing: _mapIconButton(user.businessAddress, city: user.city),
            ),
            const Divider(height: 16),
          ],
          
          // 🎂 Date of Birth (DOB)
          if (user.rawJson.containsKey("dob") && user.rawJson["dob"] != null && user.rawJson["dob"].toString().trim().isNotEmpty) ...[
            const Divider(height: 16),
            _infoRow(Icons.cake_rounded, "Date of Birth", user.rawJson["dob"].toString().trim()),
          ],

          // 💍 Anniversary (Dynamic backend integration support)
          if (user.rawJson.containsKey("anniversary") && user.rawJson["anniversary"] != null && user.rawJson["anniversary"].toString().trim().isNotEmpty) ...[
            const Divider(height: 16),
            _infoRow(Icons.favorite_rounded, "Anniversary", user.rawJson["anniversary"].toString().trim()),
          ],

          if (user.about.isNotEmpty) ...[
            const Divider(height: 16),
            _infoRow(Icons.info_outline_rounded, "About", user.about),
          ],
          if (user.hobbies.isNotEmpty) ...[
            const Divider(height: 16),
            _infoRow(Icons.sports_esports_rounded, "Hobbies", user.hobbies),
          ],
        ],
      ),
    );
  }

  Widget _mapIconButton(String address, {String city = ""}) {
    return GestureDetector(
      onTap: () => _openMapWithAddress(address, city: city),
      child: Container(
        padding: const EdgeInsets.all(7),
        margin: const EdgeInsets.only(left: 6),
        decoration: BoxDecoration(
          color: AppColors.primaryDark.withValues(alpha: 0.08),
          shape: BoxShape.circle,
        ),
        child: const Icon(
          Icons.map_rounded,
          size: 18,
          color: AppColors.primaryDark,
        ),
      ),
    );
  }

  Future<void> _openMapWithAddress(String address, {String city = ""}) async {
    var cleanAddress = address.trim();
    if (cleanAddress.isEmpty) return;

    // Launch stored map URL directly if user pasted a link
    if (cleanAddress.startsWith("http://") || cleanAddress.startsWith("https://")) {
      final directUri = Uri.tryParse(cleanAddress);
      if (directUri != null) {
        await launchUrl(directUri, mode: LaunchMode.externalApplication);
        return;
      }
    }

    // Include city context when missing (e.g., short businessAddress) for accurate pin resolution
    final cleanCity = city.trim();
    if (cleanCity.isNotEmpty &&
        !cleanAddress.toLowerCase().contains(cleanCity.toLowerCase())) {
      cleanAddress = "$cleanAddress, $cleanCity";
    }

    final encoded = Uri.encodeComponent(cleanAddress);
    final googleMapsWebUrl =
        Uri.parse("https://www.google.com/maps/search/?api=1&query=$encoded");

    try {
      if (Platform.isIOS) {
        // Prefer Google Maps app on iOS if installed; fall back to Google Maps web, then Apple Maps
        final googleMapsAppUrl = Uri.parse("comgooglemaps://?q=$encoded");
        try {
          if (await canLaunchUrl(googleMapsAppUrl)) {
            final launched = await launchUrl(
              googleMapsAppUrl,
              mode: LaunchMode.externalApplication,
            );
            if (launched) return;
          }
        } catch (_) {}

        try {
          final launched = await launchUrl(
            googleMapsWebUrl,
            mode: LaunchMode.externalApplication,
          );
          if (launched) return;
        } catch (_) {}

        final appleMapsUrl = Uri.parse("https://maps.apple.com/?q=$encoded");
        try {
          final launched = await launchUrl(
            appleMapsUrl,
            mode: LaunchMode.externalApplication,
          );
          if (launched) return;
        } catch (_) {}
      }

      // Android (and final fallback): Google Maps URL, then geo: intent
      try {
        final launched = await launchUrl(
          googleMapsWebUrl,
          mode: LaunchMode.externalApplication,
        );
        if (launched) return;
      } catch (_) {}

      if (Platform.isAndroid) {
        final geoUrl = Uri.parse("geo:0,0?q=$encoded");
        try {
          final launched = await launchUrl(geoUrl, mode: LaunchMode.externalApplication);
          if (launched) return;
        } catch (_) {}
      }

      await launchUrl(googleMapsWebUrl, mode: LaunchMode.platformDefault);
    } catch (e) {
      debugPrint("Error launching maps: $e");
    }
  }

  Widget _infoRow(
    IconData icon,
    String label,
    String value, {
    VoidCallback? onTap,
    Widget? trailing,
  }) {
    final rowContent = Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 18, color: AppColors.primaryDark),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: GoogleFonts.kumbhSans(
                  fontSize: 11,
                  color: AppColors.textSecondary,
                  fontWeight: FontWeight.w500,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                value,
                style: GoogleFonts.kumbhSans(
                  fontSize: 13.5,
                  color: AppColors.textPrimary,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
        ),
        if (trailing != null) trailing,
      ],
    );

    if (onTap != null) {
      return InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(8),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 2),
          child: rowContent,
        ),
      );
    }

    return rowContent;
  }

  // ── 3. Stats Summary 2x2 Grid ──
  Widget _buildStatsSummaryGrid() {
    double totalBacAmt = 0;
    for (var item in _bacList) {
      final amt = double.tryParse(item["amount"]?.toString() ?? "0") ?? 0;
      totalBacAmt += amt;
    }

    return Row(
      children: [
        Expanded(
          child: _statCard(
            "💼 BAC",
            _bacList.length.toString(),
            "₹${totalBacAmt.toStringAsFixed(0)}",
            const Color(0xFF10B981),
            0,
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: _statCard(
            "🔄 Referrals",
            _referralsList.length.toString(),
            "Slips",
            const Color(0xFF3B82F6),
            1,
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: _statCard(
            "🤝 P2P",
            _p2pList.length.toString(),
            "Meetings",
            const Color(0xFF8B5CF6),
            2,
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: _statCard(
            "⭐ Product App.",
            _appreciationList.length.toString(),
            "Reviews",
            const Color(0xFFF59E0B),
            3,
          ),
        ),
      ],
    );
  }

  Widget _statCard(String title, String count, String subtitle, Color color, int tabIndex) {
    final isSelected = _selectedTabIndex == tabIndex;
    return GestureDetector(
      onTap: () => setState(() => _selectedTabIndex = tabIndex),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
        decoration: BoxDecoration(
          color: isSelected ? color : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: isSelected ? color : color.withValues(alpha: 0.3),
            width: 1.5,
          ),
          boxShadow: [
            BoxShadow(
              color: isSelected ? color.withValues(alpha: 0.3) : Colors.black.withValues(alpha: 0.03),
              blurRadius: 6,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          children: [
            Text(
              count,
              style: GoogleFonts.kumbhSans(
                fontSize: 16,
                fontWeight: FontWeight.w800,
                color: isSelected ? Colors.white : color,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              title,
              textAlign: TextAlign.center,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.kumbhSans(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: isSelected ? Colors.white : AppColors.textPrimary,
              ),
            ),
            Text(
              subtitle,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.kumbhSans(
                fontSize: 9.5,
                color: isSelected ? Colors.white.withValues(alpha: 0.9) : AppColors.textSecondary,
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ── 4. Tab Selector Pill Bar ──
  Widget _buildTabSelector() {
    final tabs = ["💼 BAC", "🔄 Referrals", "🤝 P2P", "⭐ Appreciation"];
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.black12),
      ),
      child: Row(
        children: List.generate(tabs.length, (index) {
          final isSelected = _selectedTabIndex == index;
          return Expanded(
            child: GestureDetector(
              onTap: () => setState(() => _selectedTabIndex = index),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 200),
                padding: const EdgeInsets.symmetric(vertical: 8),
                decoration: BoxDecoration(
                  color: isSelected ? AppColors.primaryDark : Colors.transparent,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  tabs[index],
                  textAlign: TextAlign.center,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 11.5,
                    fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                    color: isSelected ? Colors.white : AppColors.textSecondary,
                  ),
                ),
              ),
            ),
          );
        }),
      ),
    );
  }

  // ── 5. Tab Content ──
  Widget _buildTabContent() {
    switch (_selectedTabIndex) {
      case 0:
        return _buildBACList();
      case 1:
        return _buildReferralsList();
      case 2:
        return _buildP2PList();
      case 3:
        return _buildAppreciationList();
      default:
        return const SizedBox.shrink();
    }
  }

  // ── BAC List ──
  Widget _buildBACList() {
    if (_bacList.isEmpty) {
      return _buildEmptyActivityState("No BAC (Business Punch) records found");
    }
    return ListView.separated(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      itemCount: _bacList.length,
      separatorBuilder: (_, __) => const SizedBox(height: 10),
      itemBuilder: (context, index) {
        final item = _bacList[index];
        final amount = item["amount"] ?? "0";
        final category = item["business_category"] ?? "General";
        final type = item["referral_type"] ?? "";
        final desc = item["description"] ?? "";
        final date = item["date"] ?? "";

        return Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFF10B981).withValues(alpha: 0.3)),
          ),
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: const Color(0xFF10B981).withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.account_balance_wallet_rounded, color: Color(0xFF10B981), size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      "₹$amount",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                        color: const Color(0xFF10B981),
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      "$category ${type.isNotEmpty ? '• $type' : ''}",
                      style: GoogleFonts.kumbhSans(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.textPrimary),
                    ),
                    if (desc.toString().isNotEmpty)
                      Text(desc.toString(), maxLines: 2, overflow: TextOverflow.ellipsis, style: GoogleFonts.kumbhSans(fontSize: 11.5, color: AppColors.textSecondary)),
                  ],
                ),
              ),
              if (date.toString().isNotEmpty)
                Text(
                  date.toString(),
                  style: GoogleFonts.kumbhSans(fontSize: 11, color: AppColors.textSecondary),
                ),
            ],
          ),
        );
      },
    );
  }

  // ── Referrals List ──
  Widget _buildReferralsList() {
    if (_referralsList.isEmpty) {
      return _buildEmptyActivityState("No Referral records found");
    }
    return ListView.separated(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      itemCount: _referralsList.length,
      separatorBuilder: (_, __) => const SizedBox(height: 10),
      itemBuilder: (context, index) {
        final item = _referralsList[index];
        final type = item["referral_type"] ?? "Referral";
        final status = item["referral_status"] ?? "Pending";
        final rating = item["referral_hot_rating"] ?? "";
        final comment = item["comment"] ?? "";
        final date = item["date"] ?? "";
        final email = item["email"] ?? "";
        final mobile = item["mobile"] ?? "";

        return Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFF3B82F6).withValues(alpha: 0.3)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: const Color(0xFF3B82F6).withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      type,
                      style: GoogleFonts.kumbhSans(fontSize: 12, fontWeight: FontWeight.bold, color: const Color(0xFF3B82F6)),
                    ),
                  ),
                  if (rating.toString().isNotEmpty)
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: Colors.amber.withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        "🔥 $rating",
                        style: GoogleFonts.kumbhSans(fontSize: 11, fontWeight: FontWeight.w600, color: Colors.amber.shade900),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 8),
              if (comment.toString().isNotEmpty)
                Text(comment.toString(), style: GoogleFonts.kumbhSans(fontSize: 13, fontWeight: FontWeight.w500, color: AppColors.textPrimary)),
              if (mobile.toString().isNotEmpty || email.toString().isNotEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 4.0),
                  child: Text(
                    "${mobile.toString()} ${email.toString().isNotEmpty ? '• ${email.toString()}' : ''}",
                    style: GoogleFonts.kumbhSans(fontSize: 11.5, color: AppColors.textSecondary),
                  ),
                ),
              const SizedBox(height: 6),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text("Status: $status", style: GoogleFonts.kumbhSans(fontSize: 11, color: AppColors.textSecondary, fontWeight: FontWeight.w500)),
                  Text(date.toString(), style: GoogleFonts.kumbhSans(fontSize: 11, color: AppColors.textSecondary)),
                ],
              ),
            ],
          ),
        );
      },
    );
  }

  // ── P2P List ──
  Widget _buildP2PList() {
    if (_p2pList.isEmpty) {
      return _buildEmptyActivityState("No P2P Meetings found");
    }
    return ListView.separated(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      itemCount: _p2pList.length,
      separatorBuilder: (_, __) => const SizedBox(height: 10),
      itemBuilder: (context, index) {
        final item = _p2pList[index];
        final location = item["location"] ?? "1-on-1 Meeting";
        final agenda = item["agenda"] ?? "";
        final summary = item["meeting_summary"] ?? "";
        final date = item["meeting_date"] ?? item["date"] ?? "";

        return Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFF8B5CF6).withValues(alpha: 0.3)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.groups_rounded, color: Color(0xFF8B5CF6), size: 20),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      location.toString(),
                      style: GoogleFonts.kumbhSans(fontSize: 14, fontWeight: FontWeight.bold, color: AppColors.textPrimary),
                    ),
                  ),
                  if (date.toString().isNotEmpty)
                    Text(date.toString(), style: GoogleFonts.kumbhSans(fontSize: 11, color: AppColors.textSecondary)),
                ],
              ),
              if (agenda.toString().isNotEmpty) ...[
                const SizedBox(height: 6),
                Text("Agenda: ${agenda.toString()}", style: GoogleFonts.kumbhSans(fontSize: 12.5, fontWeight: FontWeight.w500, color: AppColors.textPrimary)),
              ],
              if (summary.toString().isNotEmpty) ...[
                const SizedBox(height: 4),
                Text(summary.toString(), maxLines: 2, overflow: TextOverflow.ellipsis, style: GoogleFonts.kumbhSans(fontSize: 11.5, color: AppColors.textSecondary)),
              ],
            ],
          ),
        );
      },
    );
  }

  // ── Appreciation List ──
  Widget _buildAppreciationList() {
    if (_appreciationList.isEmpty) {
      return _buildEmptyActivityState("No Product Appreciation feedback found");
    }
    return ListView.separated(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      itemCount: _appreciationList.length,
      separatorBuilder: (_, __) => const SizedBox(height: 10),
      itemBuilder: (context, index) {
        final item = _appreciationList[index];
        final feedback = item["feedback"] ?? item["testimonial"] ?? item["comment"] ?? "";
        final rating = item["rating"] ?? "";
        final date = item["date"] ?? "";

        return Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFF59E0B).withValues(alpha: 0.3)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Row(
                    children: [
                      Icon(Icons.star_rounded, color: Color(0xFFF59E0B), size: 18),
                      SizedBox(width: 6),
                      Text("Product Appreciation", style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13, color: Color(0xFFF59E0B))),
                    ],
                  ),
                  if (date.toString().isNotEmpty)
                    Text(date.toString(), style: GoogleFonts.kumbhSans(fontSize: 11, color: AppColors.textSecondary)),
                ],
              ),
              const SizedBox(height: 6),
              if (feedback.toString().isNotEmpty)
                Text(
                  "\"${feedback.toString()}\"",
                  style: GoogleFonts.kumbhSans(fontSize: 13, fontStyle: FontStyle.italic, color: AppColors.textPrimary),
                ),
              if (rating.toString().isNotEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 4.0),
                  child: Text("Rating: $rating ⭐", style: GoogleFonts.kumbhSans(fontSize: 11, color: Colors.amber.shade800, fontWeight: FontWeight.bold)),
                ),
            ],
          ),
        );
      },
    );
  }

  // ── Empty State ──
  Widget _buildEmptyActivityState(String message) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        children: [
          Icon(Icons.inbox_rounded, size: 40, color: AppColors.textSecondary.withValues(alpha: 0.3)),
          const SizedBox(height: 8),
          Text(
            message,
            textAlign: TextAlign.center,
            style: GoogleFonts.kumbhSans(fontSize: 13, color: AppColors.textSecondary, fontWeight: FontWeight.w500),
          ),
        ],
      ),
    );
  }
}
