import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/widgets/custom_appbar.dart';

class AboutAppPage extends StatelessWidget {
  const AboutAppPage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.grey.shade50,
      appBar: const CustomAppBar(
        title: "About Us",
        showBackButton: true,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        physics: const BouncingScrollPhysics(),
        child: Column(
          children: [
            /// APP HEADER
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
                    child: const Icon(Icons.groups_rounded, size: 48, color: Colors.white),
                  ),
                  const SizedBox(height: 12),

                  Text(
                    "BLF: Know, Connect, Grow",
                    textAlign: TextAlign.center,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 21,
                      fontWeight: FontWeight.w800,
                      color: Colors.white,
                    ),
                  ),

                  const SizedBox(height: 6),

                  Text(
                    "Connect with BLF members, share referrals, and grow your business network.",
                    textAlign: TextAlign.center,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 13,
                      fontWeight: FontWeight.w500,
                      color: Colors.white.withValues(alpha: 0.85),
                      height: 1.4,
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 20),

            _sectionCard(
              title: "Welcome",
              content:
                  "Welcome to BLF: Know, Connect & Grow – the official platform for members of the BLF mentorship program.\n\nBLF is more than just a networking group – it’s a community of growth-driven entrepreneurs committed to helping each other succeed. This app simplifies networking, strengthens relationships, and unlocks new business opportunities.",
            ),

            _sectionCard(
              title: "What is BLF",
              bullets: [
                "BLF is a non-profit business organization focused on ethical growth and collaboration.",
                "All contributions are utilized for member development and activities.",
                "No personal financial benefits are taken by the core team.",
                "Financial records are maintained and audited for transparency."
              ],
            ),

            _sectionCard(
              title: "Vision & Mission",
              bullets: [
                "Create a trusted, ethical and growth-oriented business community.",
                "Connect meaningfully",
                "Collaborate effectively",
                "Grow sustainably",
                "Follow the principle of 'Givers Gain'."
              ],
            ),

            _sectionCard(
              title: "Key Features",
              bullets: [
                "Member Networking – Connect with verified BLF members",
                "Referral Sharing – Exchange and track referrals",
                "Learning & Mentorship – Access growth sessions",
                "Meeting Management – Event and meeting updates",
                "Business Visibility – Promote your services"
              ],
            ),

            _sectionCard(
              title: "The BLF Advantage",
              bullets: [
                "Strong trust-based community",
                "Structured networking",
                "Continuous business learning",
                "Every member acts as a growth partner"
              ],
            ),

            _sectionCard(
              title: "Membership Guidelines",
              bullets: [
                "Monthly Meeting: 2nd Saturday every month",
                "Minimum Age: 25 years",
                "Minimum Business Experience: 5 years",
                "Maximum 2 members per business category"
              ],
            ),

            _sectionCard(
              title: "Financial Structure",
              bullets: [
                "₹5,100 – Registration Fee",
                "₹12,000 – Annual Contribution",
                "Total: ₹17,100 per year",
                "Referral earnings contribution is voluntary"
              ],
            ),

            _sectionCard(
              title: "Message from the Core Team",
              content:
                  "BLF is a family built on trust, contribution and growth.\n\nThe more you give, the more you grow.\n\nLet’s connect, collaborate and rise together.",
            ),

            const SizedBox(height: 30)
          ],
        ),
      ),
    );
  }

  Widget _sectionCard({
    required String title,
    String? content,
    List<String>? bullets,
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
        ],
      ),
    );
  }
}