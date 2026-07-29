# ChildStory Backend

Backend API dan web admin berbasis Laravel 10.

## Struktur dan runtime

- `app/`: controller, model, middleware, dan domain code.
- `routes/`: route HTTP.
- `database/migrations/`: perubahan skema.
- `database/seeders/`: data bootstrap.
- `resources/views/`: Blade admin.
- `storage/app/public/`: file upload pada disk `public`.
- `tests/`: test PHPUnit.

Runtime: PHP `^8.1`, Composer 2, Laravel `^10.10`, serta Node.js/npm untuk
asset frontend.

## Instalasi dan database

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
```

Default contoh environment menggunakan MySQL database `childstory`. Sesuaikan
`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.

Untuk SQLite, buat `database/database.sqlite`, lalu atur:

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=C:/path/absolut/database/database.sqlite
```

File `.env` dan database lokal tidak boleh di-commit.

## Migration, seeding, dan admin bootstrap

```bash
php artisan migrate
php artisan db:seed
# atau untuk database development yang boleh dihapus:
php artisan migrate:fresh --seed
```

`AdminUserSeeder` membuat/memperbarui akun admin. Development memiliki fallback
lokal, tetapi sebaiknya override melalui `ADMIN_BOOTSTRAP_EMAIL` dan
`ADMIN_BOOTSTRAP_PASSWORD` di `.env`. Production tidak memiliki fallback:
keduanya wajib berasal dari deployment environment/secret manager.

Jangan simpan password plaintext di source, log, response, view, atau database.
Ganti password melalui UI jika alurnya tersedia, atau secara lokal:

```bash
php artisan tinker
```

```php
$user = App\Models\User::where('email', 'admin@example.test')->firstOrFail();
$user->password = Illuminate\Support\Facades\Hash::make('password-baru-kuat');
$user->save();
```

## Public storage

Set `FILESYSTEM_DISK=public`. File disimpan di `storage/app/public` dan
ditayangkan melalui URL `${APP_URL}/storage/...`. Buat symbolic link setelah
setup/deploy:

```bash
php artisan storage:link
```

Upload runtime dan symlink `public/storage` tidak boleh masuk Git.

## Menjalankan

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Di terminal lain:

```bash
npm run dev
```

Default server tersedia di `http://127.0.0.1:8000`.

## Lint, test, dan build

```bash
composer validate --strict
./vendor/bin/pint --test
php artisan test
php artisan route:list
npm ci
npm run build
```

Gunakan `vendor/bin/pint --test` pada Windows PowerShell bila bentuk `./...`
tidak dikenali.

## API cerita

Kontrak daftar/detail, aturan `position ASC, id ASC`, dan mekanisme versioning
offline didokumentasikan di README root. Endpoint cerita tersebut belum
diimplementasikan pada skeleton saat dokumentasi ini ditulis.
