# ChildStory Flutter

Aplikasi client Flutter untuk membaca cerita.

## Struktur dan runtime

- `lib/main.dart`: entry point aplikasi.
- `test/`: unit/widget test.
- `android/`, `ios/`, `web/`, `windows/`, `linux/`, `macos/`: target platform.
- `pubspec.yaml`: dependency; project mensyaratkan Dart `^3.9.0`.

Gunakan versi Flutter yang menyertakan Dart 3.9 dan verifikasi dengan
`flutter --version`.

## API base URL

Salin `.env.example` untuk referensi konfigurasi tanpa secret. Nilai runtime
diberikan melalui Dart define:

```bash
flutter run \
  --dart-define=API_BASE_URL=https://childstory.epicstorypedia.com/api \
  --dart-define=MEDIA_BASE_URL=https://childstory.epicstorypedia.com
```

Kode membacanya dengan:

```dart
const apiBaseUrl = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'https://childstory.epicstorypedia.com/api',
);
const mediaBaseUrl = String.fromEnvironment(
  'MEDIA_BASE_URL',
  defaultValue: 'https://childstory.epicstorypedia.com',
);
```

`MEDIA_BASE_URL` dipakai untuk melengkapi URL gambar Laravel yang relatif,
misalnya `/stories/1/page.jpg`. Untuk development lokal, gunakan `10.0.2.2`
untuk Android Emulator, `127.0.0.1` untuk iOS Simulator, atau IP LAN komputer
untuk perangkat fisik. Konfigurasi ini bukan tempat untuk menyimpan secret
karena nilai Dart define dapat diekstrak dari aplikasi.

## Menjalankan

```bash
flutter pub get
flutter devices
flutter run \
  --dart-define=API_BASE_URL=https://childstory.epicstorypedia.com/api \
  --dart-define=MEDIA_BASE_URL=https://childstory.epicstorypedia.com
```

## Format, lint, test, dan build

```bash
dart format --output=none --set-exit-if-changed .
flutter analyze
flutter test
flutter test --coverage
flutter build apk
flutter build appbundle
flutter build web
```

Untuk target lain gunakan `flutter build windows`, `linux`, `macos`, atau
`ios` pada OS dan toolchain yang mendukungnya. Folder `build/`, `.dart_tool/`,
coverage, IDE metadata, dan file `.env` aktual tidak boleh di-commit.
