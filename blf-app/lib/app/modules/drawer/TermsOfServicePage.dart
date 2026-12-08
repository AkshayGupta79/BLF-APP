import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:blf/widgets/custom_appbar.dart';

class TermsOfServicePage extends StatelessWidget {
  const TermsOfServicePage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.grey.shade50,
      appBar: const CustomAppBar(
        title: "Terms of Service",
        showBackButton: true,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        physics: const BouncingScrollPhysics(),
        child: Column(
          children: [
            /// HEADER
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(22),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFF0F382C), Color(0xFF1B4E3B)],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(20),
                boxShadow: [
                  BoxShadow(
                    color: const Color(0xFF0F382C).withValues(alpha: 0.25),
                    blurRadius: 15,
                    offset: const Offset(0, 6),
                  ),
                ],
              ),
              child: Column(
                children: [
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.15),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(Icons.gavel_rounded, size: 48, color: Colors.white),
                  ),
                  const SizedBox(height: 12),

                  Text(
                    "BLF Terms of Service",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 21,
                      fontWeight: FontWeight.w800,
                      color: Colors.white,
                    ),
                  ),

                  const SizedBox(height: 6),

                  Text(
                    "Guidelines and conditions for using the BLF platform.",
                    textAlign: TextAlign.center,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 13,
                      fontWeight: FontWeight.w500,
                      color: Colors.white.withValues(alpha: 0.85),
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 20),

            _sectionCard(
              title: "Acceptance of Terms",
              bullets: [
                "By downloading, accessing, or using BLF: Know, Connect & Grow, you agree to comply with these Terms of Service.",
                "If you do not agree with these terms, please do not use the application."
              ],
            ),

            _sectionCard(
              title: "About BLF",
              bullets: [
                "BLF is a non-profit business networking organization.",
                "It supports collaboration, referrals and professional growth among members.",
                "The mobile app provides networking, communication and activity tracking."
              ],
            ),

            _sectionCard(
              title: "Member Eligibility",
              bullets: [
                "Membership is subject to approval by the BLF core team",
                "Minimum age: 25 years",
                "Minimum 5 years of business experience",
                "Family businesses may qualify with 3+ years experience (subject to review)",
                "Members must maintain ethical business practices",
                "BLF may limit members within specific business categories"
              ],
            ),

            _sectionCard(
              title: "Account Responsibility",
              bullets: [
                "Maintain confidentiality of your account",
                "All activities under your account are your responsibility",
                "Provide accurate and up-to-date information"
              ],
            ),

            _sectionCard(
              title: "Membership Fees & Payments",
              bullets: [
                "Membership may involve registration or participation fees",
                "Annual or event-related contributions may apply",
                "All fees will be communicated before payment"
              ],
            ),

            _sectionCard(
              title: "Participation Guidelines",
              bullets: [
                "Attend scheduled meetings and events",
                "Engage in networking and referral activities",
                "Update attendance status in the app when required",
                "Participation levels may be reviewed by BLF"
              ],
            ),

            _sectionCard(
              title: "Code of Conduct",
              bullets: [
                "Follow ethical and honest business practices",
                "Respect other members and maintain professional behavior",
                "Avoid fraudulent, misleading or harmful activities",
                "Contribute positively to the BLF community"
              ],
            ),

            _sectionCard(
              title: "Content & Platform Usage",
              bullets: [
                "You retain ownership of the content you share",
                "BLF receives limited license to display content within the platform",
                "Uploading unlawful or misleading content is prohibited"
              ],
            ),

            _sectionCard(
              title: "Suspension or Termination",
              bullets: [
                "BLF may suspend or terminate access if terms are violated",
                "Unethical or harmful behavior may lead to action",
                "Platform misuse may result in termination",
                "Decisions are at the discretion of BLF management"
              ],
            ),

            _sectionCard(
              title: "Data & Privacy",
              content:
                  "Your use of the platform is also governed by the BLF Privacy Policy. Please review it to understand how your information is handled.",
            ),

            _sectionCard(
              title: "Limitation of Liability",
              bullets: [
                "BLF does not guarantee business outcomes or referral success",
                "BLF does not guarantee financial gains",
                "BLF does not verify accuracy of member-provided information",
                "Members interact with each other at their own responsibility"
              ],
            ),

            _sectionCard(
              title: "Changes to Terms",
              content:
                  "BLF may update these Terms of Service from time to time. Continued use of the app after updates means you accept the revised terms.",
            ),

            _sectionCard(
              title: "Contact Us",
              child: Column(
                children: [
                  InkWell(
                    onTap: _launchEmail,
                    borderRadius: BorderRadius.circular(10),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                      decoration: BoxDecoration(
                        color: AppColors.primary.withValues(alpha: 0.06),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: AppColors.primary.withValues(alpha: 0.15)),
                      ),
                      child: Row(
                        children: [
                          const Icon(Icons.email_outlined, color: AppColors.primary, size: 20),
                          const SizedBox(width: 12),
                          Text(
                            "official@blf.co.in",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 14,
                              fontWeight: FontWeight.w700,
                              color: AppColors.primary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),

                  const SizedBox(height: 10),

                  InkWell(
                    onTap: _launchWebsite,
                    borderRadius: BorderRadius.circular(10),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                      decoration: BoxDecoration(
                        color: AppColors.primary.withValues(alpha: 0.06),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: AppColors.primary.withValues(alpha: 0.15)),
                      ),
                      child: Row(
                        children: [
                          const Icon(Icons.language_rounded, color: AppColors.primary, size: 20),
                          const SizedBox(width: 12),
                          Text(
                            "www.blf.co.in",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 14,
                              fontWeight: FontWeight.w700,
                              color: AppColors.primary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 30),
          ],
        ),
      ),
    );
  }

  Future<void> _launchEmail() async {
    final Uri emailUri =
        Uri.parse("mailto:official@blf.co.in?subject=BLF Support");

    await launchUrl(emailUri, mode: LaunchMode.externalApplication);
  }

  Future<void> _launchWebsite() async {
    final Uri webUri = Uri.parse("https://www.blf.co.in");

    await launchUrl(webUri, mode: LaunchMode.externalApplication);
  }

  Widget _sectionCard({
    required String title,
    String? content,
    List<String>? bullets,
    Widget? child,
  }) {
    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: Colors.grey.shade200),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 4,
                height: 18,
                decoration: BoxDecoration(
                  color: const Color(0xFF2E7D32),
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
              const SizedBox(width: 10),
              Text(
                title,
                style: GoogleFonts.kumbhSans(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: const Color(0xFF0F382C),
                ),
              ),
            ],
          ),

          const SizedBox(height: 12),
          Divider(color: Colors.grey.shade100, height: 1),
          const SizedBox(height: 12),

          if (content != null)
            Text(
              content,
              style: GoogleFonts.kumbhSans(
                fontSize: 13.5,
                height: 1.6,
                color: Colors.grey.shade800,
              ),
            ),

          if (bullets != null)
            Column(
              children: bullets.map((e) {
                return Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Padding(
                        padding: const EdgeInsets.only(top: 3),
                        child: Icon(
                          Icons.check_circle_outline_rounded,
                          size: 15,
                          color: const Color(0xFF2E7D32),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          e,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 13.5,
                            height: 1.5,
                            color: Colors.grey.shade800,
                          ),
                        ),
                      ),
                    ],
                  ),
                );
              }).toList(),
            ),

          if (child != null) ...[const SizedBox(height: 8), child],
        ],
      ),
    );
  }
}