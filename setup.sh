#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT_DIR"

echo "=== BLF Platform Standalone Setup ==="

if [ ! -f ".env" ] && [ -f ".env.example" ]; then
  cp .env.example .env
  echo "[OK] Created .env from .env.example (fill in DB & SMTP passwords)."
else
  echo "[OK] .env already exists."
fi

mkdir -p img

if command -v composer >/dev/null 2>&1; then
  for dir in "Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4" "OtherPanel_FGH55453w359Z46G654EvF5fgvbh45GjY" "api"; do
    if [ -f "$dir/composer.json" ]; then
      echo "Installing Composer packages in $dir..."
      (cd "$dir" && composer install --no-interaction)
    fi
  done
else
  echo "[WARN] composer not found — install Composer to restore vendor/ (Dompdf + PHPMailer)."
fi

if command -v flutter >/dev/null 2>&1 && [ -f "blf-app/pubspec.yaml" ]; then
  echo "Running flutter pub get in blf-app..."
  (cd blf-app && flutter pub get)
else
  echo "[WARN] flutter not found — install Flutter SDK and run 'cd blf-app && flutter pub get'."
fi

echo ""
echo "=== Remaining Manual Prerequisites (Not Stored in Public Git) ==="
check_secret() {
  if [ -f "$1" ]; then
    echo "  [OK] $1 present"
  else
    echo "  [MISSING] $1 ($2)"
  fi
}
check_secret "firebase-service-account.json" "Needed for server FCM push notifications"
check_secret "blf-app/android/app/google-services.json" "Required for Android Gradle build"
check_secret "blf-app/ios/Runner/GoogleService-Info.plist" "Required for iOS Firebase build"
check_secret "blf-app/android/key.properties" "Only needed for Play Store release signing"

echo ""
echo "Database schema: import database_schema.sql into local XAMPP MySQL database 'blf-admin'."
