import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:flutter/material.dart';
import 'package:get_storage/get_storage.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/utils/app_colors.dart';

class ShareUtils {
  static const String defaultLink = "https://chat.whatsapp.com/invite/YOUR_WHATSAPP_GROUP_LINK";

  static String getSavedGroupLink() {
    final box = GetStorage();
    return box.read<String>("whatsapp_group_link") ?? "";
  }

  static void saveGroupLink(String link) {
    final box = GetStorage();
    box.write("whatsapp_group_link", link);
  }

  /// Copy text to clipboard and launch WhatsApp group or ask for configuration
  static Future<void> shareToWhatsAppGroup({
    required BuildContext context,
    required String text,
  }) async {
    final savedLink = getSavedGroupLink();

    if (savedLink.isEmpty || savedLink.contains("YOUR_WHATSAPP_GROUP_LINK")) {
      // Show link configuration dialog
      _showConfigureLinkDialog(context, text);
    } else {
      await _executeShare(context, savedLink, text);
    }
  }

  static Future<void> _executeShare(BuildContext context, String groupLink, String text) async {
    try {
      // 1. Copy the formatted text to clipboard
      await Clipboard.setData(ClipboardData(text: text));

      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text("Slip copied! Opening WhatsApp group chat..."),
          duration: Duration(seconds: 2),
        ),
      );

      // 2. Launch WhatsApp Group Link
      final Uri groupUri = Uri.parse(groupLink);
      
      if (await canLaunchUrl(groupUri)) {
        await launchUrl(groupUri, mode: LaunchMode.externalApplication);
      } else {
        // Fallback: Open general WhatsApp sharing link with text prefilled
        final Uri shareUri = Uri.parse("https://api.whatsapp.com/send?text=${Uri.encodeComponent(text)}");
        if (await canLaunchUrl(shareUri)) {
          await launchUrl(shareUri, mode: LaunchMode.externalApplication);
        } else {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text("Could not open WhatsApp. Clipboard content is ready to paste."),
            ),
          );
        }
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text("Error sharing: $e")),
      );
    }
  }

  static void _showConfigureLinkDialog(BuildContext context, String pendingText) {
    final controller = TextEditingController();

    showDialog(
      context: context,
      builder: (context) {
        return AlertDialog(
          backgroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Text(
            "Configure WhatsApp Group",
            style: GoogleFonts.kumbhSans(
              fontSize: 18,
              fontWeight: FontWeight.bold,
              color: Colors.black87,
            ),
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                "Please paste your WhatsApp Group Invitation Link below to share slips directly to your group.",
                style: GoogleFonts.kumbhSans(
                  fontSize: 13,
                  color: Colors.grey.shade600,
                  height: 1.4,
                ),
              ),
              const SizedBox(height: 14),
              TextField(
                controller: controller,
                style: GoogleFonts.kumbhSans(fontSize: 14),
                decoration: InputDecoration(
                  hintText: "https://chat.whatsapp.com/...",
                  filled: true,
                  fillColor: Colors.grey.shade50,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                    borderSide: BorderSide(color: Colors.grey.shade200),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                    borderSide: BorderSide(color: Colors.grey.shade200),
                  ),
                  focusedBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                    borderSide: BorderSide(color: AppColors.primary, width: 1.5),
                  ),
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: Text(
                "Cancel",
                style: GoogleFonts.kumbhSans(
                  fontWeight: FontWeight.w600,
                  color: Colors.grey.shade600,
                ),
              ),
            ),
            ElevatedButton(
              onPressed: () {
                final link = controller.text.trim();
                if (link.isEmpty || !link.startsWith("https://chat.whatsapp.com/")) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text("Please enter a valid WhatsApp group link")),
                  );
                  return;
                }
                saveGroupLink(link);
                Navigator.pop(context);
                _executeShare(context, link, pendingText);
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.primary,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              ),
              child: Text(
                "Save & Share",
                style: GoogleFonts.kumbhSans(
                  fontWeight: FontWeight.bold,
                  color: Colors.white,
                ),
              ),
            ),
          ],
        );
      },
    );
  }
}
