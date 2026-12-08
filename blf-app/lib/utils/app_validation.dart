import 'app_snackbar.dart';

class AppValidator {
  // 🔹 Required Field
  static bool required(String value, String field) {
    if (value.trim().isEmpty) {
      AppSnackbar.error("$field is required");
      return false;
    }
    return true;
  }

  // 🔹 Email Validation
  static bool email(String value, {String? fieldName}) {
    final trimmed = value.trim();

    if (trimmed.isEmpty) {
      AppSnackbar.error("${fieldName ?? 'Email address'} is required");
      return false;
    }

    final regex = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');

    if (!regex.hasMatch(trimmed)) {
      AppSnackbar.error("Please enter a valid email address");
      return false;
    }

    return true;
  }

  // 🔹 Phone Validation
  static bool phone(String value, {int length = 10, String? fieldName}) {
    final trimmed = value.trim();

    if (trimmed.isEmpty) {
      AppSnackbar.error("${fieldName ?? 'Phone number'} is required");
      return false;
    }

    if (!RegExp(r'^[0-9]+$').hasMatch(trimmed)) {
      AppSnackbar.error("Phone number must contain digits only");
      return false;
    }

    if (trimmed.length != length) {
      AppSnackbar.error("Phone number must be $length digits");
      return false;
    }

    return true;
  }

  // 🔹 Password Validation
  static bool password(String value, {int minLength = 1, String? fieldName}) {
    final trimmed = value.trim();

    if (trimmed.isEmpty) {
      AppSnackbar.error("${fieldName ?? 'Password'} is required");
      return false;
    }

    if (trimmed.length < minLength) {
      AppSnackbar.error("Password must be at least $minLength characters");
      return false;
    }

    return true;
  }

  // 🔹 OTP Validation
  static bool otp(String value, {int length = 4}) {
    final trimmed = value.trim();

    if (trimmed.isEmpty) {
      AppSnackbar.error("Please enter the OTP");
      return false;
    }

    if (!RegExp(r'^[0-9]+$').hasMatch(trimmed)) {
      AppSnackbar.error("OTP must contain numbers only");
      return false;
    }

    if (trimmed.length != length) {
      AppSnackbar.error("Please enter a complete $length-digit OTP");
      return false;
    }

    return true;
  }
}