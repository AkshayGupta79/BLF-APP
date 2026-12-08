import 'dart:io';
import 'dart:ui' as ui;
import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:path_provider/path_provider.dart';
import 'package:google_fonts/google_fonts.dart';

class SlipPngExporter {
  /// Captures the RepaintBoundary widget referenced by [key], saves it to Downloads,
  /// and immediately opens WhatsApp to share the PNG image file!
  static Future<void> captureSaveAndSharePng({
    required GlobalKey key,
    required BuildContext context,
    required String fileNamePrefix,
    String? slipText,
  }) async {
    try {
      // 1. Capture PNG bytes
      final boundary = key.currentContext?.findRenderObject() as RenderRepaintBoundary?;
      if (boundary == null) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text("Error: Unable to capture slip view.")),
        );
        return;
      }

      final ui.Image image = await boundary.toImage(pixelRatio: 3.0);
      final ByteData? byteData = await image.toByteData(format: ui.ImageByteFormat.png);
      
      if (byteData == null) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text("Error: Could not convert image bytes.")),
        );
        return;
      }

      final Uint8List pngBytes = byteData.buffer.asUint8List();
      final timestamp = DateTime.now().millisecondsSinceEpoch;
      final String fileName = "${fileNamePrefix}_$timestamp.png";

      String? savedPath;

      // 2. Save via Native Android MediaStore / Downloads or iOS Photo Library & Documents
      if (Platform.isAndroid || Platform.isIOS) {
        try {
          const channel = MethodChannel('com.blf.app/media_store');
          savedPath = await channel.invokeMethod('saveImageToGallery', {
            'bytes': pngBytes,
            'fileName': fileName,
          });
        } catch (e) {
          debugPrint("MethodChannel MediaStore save error: $e");
        }
      }

      // Fallback file save if not saved via MethodChannel
      if (savedPath == null || savedPath.isEmpty) {
        Directory? saveDir;
        if (Platform.isAndroid) {
          saveDir = await getExternalStorageDirectory() ?? await getTemporaryDirectory();
        } else {
          saveDir = await getApplicationDocumentsDirectory();
        }

        savedPath = "${saveDir.path}/$fileName";
        final File file = File(savedPath);
        await file.writeAsBytes(pngBytes);
      }

      // Notify user of saving & copy caption to clipboard on iOS
      if (Platform.isIOS && slipText != null && slipText.isNotEmpty) {
        try {
          await Clipboard.setData(ClipboardData(text: slipText));
        } catch (_) {}
      }

      if (context.mounted) {
        final String message = Platform.isAndroid
            ? "PNG Slip saved to Downloads!\nOpening WhatsApp..."
            : "PNG Slip saved to Photos!\nCaption copied to clipboard.";

        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: const Color(0xFF1B5E20), // Dark Green
            behavior: SnackBarBehavior.floating,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            content: Row(
              children: [
                const Icon(Icons.file_download_done_rounded, color: Colors.white),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    message,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: Colors.white,
                    ),
                  ),
                ),
              ],
            ),
            duration: const Duration(seconds: 3),
          ),
        );
      }

      // 3. Share the PNG image via Native WhatsApp intent / iOS Share Activity
      if (Platform.isAndroid || Platform.isIOS) {
        try {
          const channel = MethodChannel('com.blf.app/media_store');
          await channel.invokeMethod('shareImage', {
            'filePath': savedPath,
            'text': slipText ?? "",
          });
        } catch (e) {
          debugPrint("MethodChannel share error: $e");
        }
      }
    } catch (e) {
      debugPrint("Error in captureSaveAndSharePng: $e");
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text("Action failed: $e")),
        );
      }
    }
  }

  /// Captures the RepaintBoundary widget referenced by [key] and saves it as PNG.
  static Future<String?> captureAndSavePng({
    required GlobalKey key,
    required BuildContext context,
    required String fileNamePrefix,
  }) async {
    await captureSaveAndSharePng(
      key: key,
      context: context,
      fileNamePrefix: fileNamePrefix,
    );
    return null;
  }
}
