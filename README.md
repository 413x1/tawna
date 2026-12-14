# TAWNA — Penugasan dan Perizinan Tenaga Ahli WNA

Aplikasi pengelolaan penugasan dan perizinan Tenaga Ahli Warga Negara Asing di lingkungan Kementerian Pekerjaan Umum.
Dibangun dari dokumen analisis dan perancangan di [docs/dokumen](docs/dokumen) (Proses Bisnis, SKPL, DPPL, ERD, UML) beserta mockup dan wireframe.

**Teknologi:** Laravel 13 · PHP 8.5 · Inertia.js v3 + Vue 3 · Tailwind CSS v4 · Vite · MySQL 8.4 (SQLite untuk pengembangan) · Redis · Garage S3 · ClamAV.

## Menjalankan secara lokal

```sh
composer install
npm install
npm run build              # atau `npm run dev` saat mengembangkan
cp .env.example .env       # lalu sesuaikan; lihat bagian Konfigurasi
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Proses latar yang dibutuhkan:

```sh
php artisan queue:work     # notifikasi surel dan pemindaian berkas
php artisan schedule:work  # pengingat harian tawna:pengingat pukul 06.00 WIB
```

Untuk pengembangan cepat, set `DB_CONNECTION=sqlite`, `TAWNA_DISK_BERKAS=berkas_lokal`, `TAWNA_OTP_AKTIF=false`, `CLAMAV_AKTIF=false`, dan `QUEUE_CONNECTION=sync`.

## Akun demo

Dibuat oleh `DemoSeeder` (hanya pada lingkungan `local`/`testing` atau bila `TAWNA_SEED_DEMO=true`). Kata sandi semua akun: `TawnaDemo2026`.

| Surel | Peran |
|---|---|
| admin@tawna.test | Administrator |
| biro@tawna.test | Operator Biro PAKLN |
| pimpinan@tawna.test | Pimpinan (hanya baca) |
| unor.sda@tawna.test, unor.bm@tawna.test, unor.ck@tawna.test | Verifikator Unit Organisasi |
| uk.brantas@tawna.test, uk.citarum@tawna.test, uk.bbpjn@tawna.test, uk.jateng@tawna.test | Operator Unit Kerja |

Data demo berisi tujuh TAWNA dalam berbagai status: aktif, diproses K/L dan terlambat SLA, menunggu verifikasi, dikembalikan, izin akan berakhir, draf, dan menunggu Unor.

## Konfigurasi

| Variabel | Keterangan |
|---|---|
| `TAWNA_ZONA` | Zona tampilan (default `Asia/Jakarta`); data disimpan dalam UTC |
| `TAWNA_DISK_BERKAS` | `berkas_s3` (Garage, produksi) atau `berkas_lokal` |
| `TAWNA_MAKS_UNGGAH_KB` | Batas ukuran unggah (default 10240) |
| `TAWNA_OTP_AKTIF` | OTP surel saat masuk (wajib `true` di produksi) |
| `TAWNA_SEED_DEMO` | Paksa pemuatan data demo |
| `GARAGE_*` | Endpoint, bucket, kredensial, dan kunci SSE-C (base64, 32 bita) |
| `CLAMAV_*` | Pemindaian berkas melalui clamd INSTREAM |

Hak akses basis data produksi ada di [docs/deploy/mysql-grant.sql](docs/deploy/mysql-grant.sql): akun aplikasi hanya boleh `SELECT`/`INSERT` pada `log_audit`.

## Pengujian

```sh
php artisan test
```

## Struktur utama

- `app/Services/WorkflowService.php` — mesin status permohonan (transisi T1–T14 dari DPPL).
- `app/Services/SyaratDokumenService.php` — daftar dokumen per varian dari matriks syarat.
- `app/Services/SlaService.php`, `KalenderKerja.php` — SLA hari kerja dan indikatornya.
- `app/Services/PengingatService.php` — pengingat 90/60/30 hari izin dan masa tugas.
- `app/Models/Concerns/DalamCakupan.php` — pembatasan data per Unit Kerja/Unor (data di luar cakupan → 404).
- `app/Models/Concerns/Auditable.php` — log audit otomatis.
- `resources/js/Pages` — halaman Vue (Inertia).
- `database/seeders/ReferensiSeeder.php` — 12 varian layanan, 22 jenis dokumen, matriks syarat, negara ISO.

## Penyimpangan dari DPPL

- **Vue 3 + Inertia** menggantikan Blade + Livewire (atas permintaan); arsitektur tetap monolit tunggal.
- **SSO** belum diterapkan; masuk memakai akun lokal + OTP surel.
- **Unduh berkas dialirkan lewat aplikasi**, bukan presigned URL, agar kunci SSE-C tidak keluar dari server dan setiap unduhan tercatat di log audit.
- Sel `-` pada matriks Lampiran C ditafsirkan sebagai *Tidak berlaku*; sel keputusan (D17 pada B.4, D13–D15 pada C.1/C.2) dibuat *Opsional*.
- Hari libur yang di-*seed* hanya tanggal tetap 2026–2027; libur keagamaan perlu diisi admin di menu Hari libur.
- Kolom tambahan dari ERD: `permohonan.sudah_keluar_indonesia` (BR-11), `laporan.diterima_oleh`, dan `created_by`/`updated_by` pada beberapa tabel.
- Pemversian matriks syarat (mockup M-09) belum diterapkan; permohonan berjalan memakai salinan syarat saat dibuat.
- Header SSE-C pada operasi baca Flysystem perlu diverifikasi di lingkungan staging dengan Garage.
