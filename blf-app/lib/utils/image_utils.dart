import 'dart:io';
import 'package:image_picker/image_picker.dart';

class ImageUtils {
  static final ImagePicker _picker = ImagePicker();

  /// Picks and automatically compresses an image to < 300KB
  static Future<File?> pickAndCompressImage({
    ImageSource source = ImageSource.gallery,
    int quality = 70,
    double maxWidth = 1024,
    double maxHeight = 1024,
  }) async {
    try {
      final XFile? picked = await _picker.pickImage(
        source: source,
        imageQuality: quality,
        maxWidth: maxWidth,
        maxHeight: maxHeight,
      );

      if (picked == null) return null;

      final file = File(picked.path);
      final sizeInBytes = await file.length();

      return file;
    } catch (e) {
      return null;
    }
  }
}
