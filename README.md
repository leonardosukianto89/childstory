# ChildStory

Monorepo ChildStory terdiri dari aplikasi pembaca Flutter dan backend/admin
Laravel.

## Struktur

```text
.
├── childstory/                         # aplikasi Flutter
│   ├── lib/                            # source Dart (entry point: main.dart)
│   ├── test/                           # widget/unit test
│   ├── android, ios, web, ...          # target platform
│   └── pubspec.yaml                    # dependency dan constraint Dart
└── childstorybackend/childstorybackend/ # Laravel API dan web admin
    ├── app/                            # model, controller, middleware
    ├── database/                       # migration, factory, seeder
    ├── resources/                      # Blade dan frontend assets
    ├── routes/                         # route web/API
    ├── storage/app/public/             # upload pada disk public
    └── tests/                          # test PHPUnit
```

## Runtime

- Flutter dengan Dart `^3.9.0` (gunakan rilis Flutter yang menyediakan Dart
  3.9).
- PHP `^8.1`, Composer 2, Laravel `^10.10`.
- Node.js/npm diperlukan untuk asset frontend Laravel.
- MySQL direkomendasikan; SQLite dapat digunakan untuk development/test lokal.

Lihat versi efektif dengan `flutter --version`, `dart --version`,
`php --version`, `composer --version`, dan `node --version`.

## Mulai cepat

Backend:

```bash
cd childstorybackend/childstorybackend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
php artisan serve
```

Sesuaikan kredensial `DB_*` di `.env`. Untuk SQLite, buat
`database/database.sqlite`, kemudian gunakan `DB_CONNECTION=sqlite` dan
`DB_DATABASE` berupa path absolut file tersebut. Upload publik disimpan melalui
disk `public` di `storage/app/public`; `storage:link` membuat
`public/storage`.

Flutter:

```bash
cd childstory
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

Android Emulator mengakses host melalui `10.0.2.2`; iOS Simulator biasanya
melalui `127.0.0.1`. Pada perangkat fisik, gunakan IP LAN komputer. Jangan
akhiri base URL dengan `/` bila client menggabungkan path sendiri.

## Migration, seeding, dan admin

```bash
php artisan migrate
php artisan db:seed
# reset development database:
php artisan migrate:fresh --seed
```

`AdminUserSeeder` membuat atau memperbarui administrator. Untuk development,
nilai dapat dioverride melalui `ADMIN_BOOTSTRAP_EMAIL` dan
`ADMIN_BOOTSTRAP_PASSWORD`. Production wajib menyediakan keduanya melalui
secret manager/environment sebelum seeding; jangan commit password.

Setelah login, ganti password melalui alur perubahan password aplikasi jika
tersedia. Alternatif lokal melalui Tinker:

```bash
php artisan tinker
```

```php
$user = App\Models\User::where('email', 'admin@example.test')->firstOrFail();
$user->password = Illuminate\Support\Facades\Hash::make('password-baru-kuat');
$user->save();
```

## Kontrak API cerita (target)

Endpoint cerita belum tersedia pada skeleton saat dokumentasi ini ditulis.
Implementasinya harus mengikuti kontrak versioned berikut.

`GET /api/v1/stories` mengembalikan daftar/pagination:

```json
{
  "data": [
    {
      "id": 12,
      "title": "Judul",
      "cover_url": "http://localhost:8000/storage/stories/12/cover.jpg",
      "version": 4,
      "updated_at": "2026-07-29T08:00:00Z"
    }
  ],
  "meta": {
    "next_cursor": "opaque-cursor-or-null",
    "catalog_version": 31
  },
  "deleted": [{"id": 9, "deleted_version": 30}]
}
```

`GET /api/v1/stories/{id}` mengembalikan detail:

```json
{
  "data": {
    "id": 12,
    "title": "Judul",
    "description": "Ringkasan",
    "version": 4,
    "updated_at": "2026-07-29T08:00:00Z",
    "images": [
      {"id": 101, "position": 1, "url": "http://localhost:8000/storage/stories/12/01.jpg"}
    ]
  }
}
```

Gambar selalu diurutkan berdasarkan `position ASC`, lalu `id ASC` sebagai
tie-breaker. Backend harus menolak atau menormalisasi posisi duplikat agar
urutan tetap deterministik.

Untuk sinkronisasi offline, `version` cerita bertambah setiap kali cerita atau
gambarnya berubah. `catalog_version` bertambah pada create/update/delete dan
menjadi cursor sinkronisasi global. Client menyimpan kedua versi, mengunduh
detail hanya jika versi server lebih baru, serta memproses tombstone `deleted`.
Cursor kedaluwarsa atau perubahan skema harus menghasilkan sinyal full resync.
Perubahan kontrak yang breaking menggunakan prefix baru, misalnya `/api/v2`.

## Pemeriksaan

Flutter:

```bash
dart format --output=none --set-exit-if-changed .
flutter analyze
flutter test
flutter build apk
flutter build appbundle
flutter build web
```

Laravel:

```bash
composer validate --strict
./vendor/bin/pint --test
php artisan test
php artisan route:list
npm ci
npm run build
```

Build iOS/macOS memerlukan macOS dan Xcode; build desktop lain memerlukan
toolchain platform terkait.

## Workflow Git

Gunakan branch valid dan konsisten, misalnya `main-development`. Buat checkpoint
kecil setelah pemeriksaan yang relevan lulus dan push checkpoint ke branch
development, bukan langsung ke `main`.

```bash
git switch -c main-development
git add <file-terkait>
git commit -m "docs: document local setup"
git push -u origin main-development
```

Setelah seluruh lint/test/build lulus, buka merge request/pull request dari
`main-development` ke `main`, lakukan review, lalu integrasikan. Secret, `.env`
aktual, database lokal, upload runtime, dependency, log/cache, coverage, dan
artefak build tidak boleh masuk Git.
