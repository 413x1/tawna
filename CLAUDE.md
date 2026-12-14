# TAWNA — catatan untuk agen

Lihat README.md untuk ringkasan, setup, dan penyimpangan desain. Sumber kebenaran kebutuhan ada di `docs/dokumen` (SKPL: KF/KNF, DPPL: transisi T1–T14, ERD).

- Di mesin ini `php` hanya tersedia lewat PowerShell (Herd), tidak di Git Bash.
- Stack: Laravel 13 + Inertia v3 + Vue 3 + Tailwind v4. Tidak memakai Livewire, Ziggy tidak dipakai (URL ditulis langsung).
- Bahasa kode domain: Indonesia (model `Permohonan`, `Tawna`, tabel `pengguna` dengan kolom `password_hash`).
- Perubahan status permohonan hanya lewat `WorkflowService::jalankan()`; jangan update kolom `status` langsung.
- Query data transaksi selalu lewat scope `dalamCakupan($user)` + `findOrFail` (luar cakupan → 404). Pembatasan peran lewat middleware `peran:...` (→ 403).
- Constraint CHECK dan FULLTEXT hanya diterapkan pada MySQL lewat `App\Support\SkemaDb`; pengembangan dan tes memakai SQLite.
- `log_audit` hanya-tambah: model memblokir update/delete.
- Verifikasi: `php artisan test`, `npm run build`, `php artisan migrate:fresh --seed`.
