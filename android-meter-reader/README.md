# Waterworks Meter Reader (Android)

Standalone native Android application (Kotlin, Jetpack Compose, Room, WorkManager, Bluetooth ESC/POS) for municipal waterworks meter readers, integrating offline-first with the `elguMAIN` Waterworks Mobile API (`/api/waterworks/v1/*`).

## Prerequisites

1. **elguMAIN Backend**:
   - Run `php spark migrate` to apply `CreateWaterworksMobileTokens` (`waterworks_mobile_tokens` table and `waterworks_transactions.client_uuid`).
   - Ensure the staff user's role has the `billing.manage` Waterworks permission.
2. **Android Build**:
   - Android Studio Ladybug+ (or Gradle 8.x with JDK 17 and Android SDK 35).

## Building the APK

1. Open `android-meter-reader/` in Android Studio.
2. Let Gradle sync dependencies from `gradle/libs.versions.toml`.
3. Run unit tests: `./gradlew test`
4. Build debug APK: `./gradlew assembleDebug` (output in `app/build/outputs/apk/debug/app-debug.apk`).

## Field Workflow

1. Sign in with the `elguMAIN` server URL (e.g., `http://10.0.2.2:8080/` for emulator or your HTTPS server URL) and staff credentials.
2. Select a **Barangay**, **Area**, or **Billing Batch** and tap **Download Route** to cache consumers, tariffs, and surcharge rates locally.
3. Read meters offline; the app computes consumption and estimated total locally using the exact `elguMAIN` tariff rules.
4. Tap **Save & Print** to queue the reading for sync and print a 58mm/80mm ESC/POS water bill stub over Bluetooth.
5. `WorkManager` automatically syncs queued readings when connectivity returns, using `client_uuid` for idempotency.
