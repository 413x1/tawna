# Deskripsi Perancangan Perangkat Lunak (DPPL) Aplikasi TAWNA

Dec 11, 2026 · @Muhammad Sholeh

## 1. Pendahuluan

DPPL ini menjabarkan bagaimana kebutuhan pada SKPL Aplikasi TAWNA (KF-01.01 sampai KF-12.03, KNF-01 sampai KNF-17) diwujudkan: arsitektur, modul, proses kunci, rute, keamanan, dan deployment. Struktur tabel basis data ada di dokumen Perancangan Basis Data; diagram UML rinci ada di dokumen Diagram Pemodelan Sistem.

**Keputusan desain utama.**

| No | Keputusan | Alasan |
| --- | --- | --- |
| D1 | Aplikasi monolit modular (satu basis kode, modul per fitur) | Skala pengguna kecil (di bawah 200), tim kecil, deployment sederhana |
| D2 | Aturan varian, syarat dokumen, tahap K/L, SLA, hari libur disimpan sebagai data master | Kebijakan dapat berubah tanpa rilis kode (KNF-14) |
| D3 | Alur status sebagai state machine terpusat di satu layanan | Semua transisi tervalidasi dan tercatat di satu tempat (KF-05.07) |
| D4 | Berkas di penyimpanan objek, basis data hanya menyimpan metadata | Ukuran basis data terjaga, enkripsi berkas terpisah (KNF-05) |
| D5 | Pekerjaan berat (surel, pengingat, pemindaian) lewat antrean | Respons halaman tetap cepat (KNF-01) |
| D6 | Teknologi Laravel + MySQL 8.4 + Garage | MySQL 8.4 dan Garage ditetapkan pengguna (11 Desember 2026). Laravel masih asumsi karena umum dipakai di lingkungan pemerintah dan mudah dicari pengembangnya |

## 2. Arsitektur sistem

Aplikasi berupa monolit modular tiga lapis (presentasi, layanan, data) dengan worker terpisah untuk pekerjaan latar. Basis data, antrean, dan berkas berjalan sebagai layanan terpisah agar dapat dicadangkan dan diskalakan sendiri-sendiri.

![arsitektur komponen · aplikasi, worker, 4 layanan pendukung](../diagram/03-arsitektur-komponen.png)

- **Presentasi:** halaman Blade dan komponen Livewire; validasi formulir di sisi server.
- **Layanan bisnis:** semua aturan (varian, syarat dokumen, transisi status, SLA) ada di sini dan diuji unit.
- **Akses data:** model Eloquent dengan global scope cakupan unit untuk pengguna UK dan Unor.
- **Worker:** memproses antrean surel, notifikasi, pemindaian berkas, ekspor besar, dan penjadwal harian.

## 3. Teknologi

| Lapisan | Teknologi | Versi minimum | Catatan |
| --- | --- | --- | --- |
| Bahasa dan kerangka kerja | PHP, Laravel | PHP 8.3, Laravel 11 | Struktur modul per fitur |
| Antarmuka | Blade, Livewire, Alpine.js, Tailwind CSS | Livewire 3 | Interaktif tanpa SPA terpisah |
| Basis data | MySQL (InnoDB) | 8.4 LTS | utf8mb4; kolom JSON untuk log audit; CHECK constraint; replikasi GTID ke replika |
| Antrean dan cache | Redis | 7 | Laravel Queue dan Horizon |
| Penyimpanan berkas | Garage, penyimpanan objek kompatibel S3 (on-premise, 3 node) | - | Bucket privat, URL bertanda tangan (presigned), SSE-C; Garage tidak mendukung versioning bucket, sehingga versi berkas dikelola tabel berkas |
| Penjadwal | Laravel Scheduler (cron) | - | Pengingat harian 06.00 WIB |
| Surel | SMTP kementerian | - | Melalui antrean |
| Antivirus | ClamAV | - | Opsional (KF-04.04) |
| Ekspor | Laravel Excel, DomPDF | - | Rekap Excel dan PDF |
| Server web | Nginx + PHP-FPM | - | Di belakang reverse proxy/WAF kementerian |
| Pemantauan | Log terpusat (ELK/Loki), Laravel Pulse | - | Sesuai fasilitas Pusdatin |

## 4. Dekomposisi modul dan layanan

Kode dibagi menjadi 11 modul. Setiap modul memiliki controller/komponen Livewire (presentasi), kelas layanan (logika bisnis), dan model Eloquent (data). Logika bisnis hanya boleh berada di kelas layanan.

| Modul | Fitur SKPL | Kelas layanan utama | Tabel utama |
| --- | --- | --- | --- |
| Auth | F-01 | AuthService, ScopeService | pengguna, peran |
| Register | F-02 | TawnaService, PenugasanService | tawna, penugasan, izin |
| Permohonan | F-03 | PermohonanService, VarianResolver, SyaratDokumenService | permohonan, dokumen\_permohonan |
| Berkas | F-04 | BerkasService, VirusScanner | berkas |
| Alur kerja | F-05 | WorkflowService (state machine) | permohonan, riwayat\_status |
| Tahap K/L | F-06 | TahapKlService | tahap\_permohonan |
| SLA dan pengingat | F-07 | KalenderKerja, SlaService, PengingatJob | hari\_libur, pengaturan\_pengingat |
| Notifikasi | F-08 | NotifikasiService | notifikasi |
| Pelaporan | F-09 | LaporanService | laporan |
| Master dan admin | F-10, F-12 | MasterService, AuditLogger | unit\_organisasi, unit\_kerja, negara, mitra, kerja\_sama, jenis\_dokumen, varian\_layanan, syarat\_dokumen, tahap\_varian, log\_audit |
| Dasbor | F-11 | RekapService, EksporService | tampilan (view) rekap |

**Aturan ketergantungan.** Modul hanya memanggil modul lain melalui kelas layanannya. Setiap perubahan status permohonan melalui WorkflowService, yang memicu event (PermohonanStatusChanged) untuk Notifikasi, SLA, dan Audit.

## 5. Desain alur status permohonan

WorkflowService hanya mengizinkan 14 transisi di bawah; transisi lain ditolak dengan galat 422. Setiap transisi berjalan dalam satu transaksi basis data, menulis riwayat\_status, lalu memicu event notifikasi. Diagram state ada di dokumen Diagram Pemodelan Sistem.

| No | Dari | Aksi | Ke | Pelaku | Syarat dan efek |
| --- | --- | --- | --- | --- | --- |
| T1 | DRAF | kirim | MENUNGGU\_UNOR | OPERATOR\_UK | Semua dokumen wajib terunggah; nomor permohonan terbit |
| T2 | DRAF | batalkan | DIBATALKAN | Pengaju (OPERATOR\_UK atau VERIFIKATOR\_UNOR) | - |
| T3 | MENUNGGU\_UNOR | setujui | MENUNGGU\_VERIFIKASI | VERIFIKATOR\_UNOR | Notifikasi ke Operator Biro |
| T4 | MENUNGGU\_UNOR | kembalikan | DIKEMBALIKAN\_UNOR | VERIFIKATOR\_UNOR | Catatan wajib |
| T5 | DIKEMBALIKAN\_UNOR | kirim ulang | MENUNGGU\_UNOR | OPERATOR\_UK | Dokumen wajib lengkap |
| T6 | DIKEMBALIKAN\_UNOR | batalkan | DIBATALKAN | OPERATOR\_UK | - |
| T7 | MENUNGGU\_VERIFIKASI | nyatakan lengkap | DIPROSES\_KL | OPERATOR\_BIRO | Semua dokumen wajib Sesuai; isi tgl\_lengkap dan sla\_batas; buat baris tahap K/L sesuai varian |
| T8 | MENUNGGU\_VERIFIKASI | kembalikan | DIKEMBALIKAN\_BIRO | OPERATOR\_BIRO | Minimal satu dokumen Perlu Perbaikan atau catatan |
| T9 | DIKEMBALIKAN\_BIRO | kirim ulang | MENUNGGU\_VERIFIKASI | Pengaju (OPERATOR\_UK atau VERIFIKATOR\_UNOR) | Dokumen yang ditandai sudah diganti |
| T10 | DIKEMBALIKAN\_BIRO | batalkan | DIBATALKAN | Pengaju (OPERATOR\_UK atau VERIFIKATOR\_UNOR) | - |
| T11 | MENUNGGU\_VERIFIKASI | tolak | DITOLAK | OPERATOR\_BIRO | Alasan wajib |
| T12 | DIPROSES\_KL | tutup | SELESAI | OPERATOR\_BIRO | Tahap terakhir Terbit; perbarui penugasan dan izin (EPO: penugasan Selesai) |
| T13 | DIPROSES\_KL | tolak | DITOLAK | OPERATOR\_BIRO | Salah satu tahap Ditolak K/L; alasan wajib |
| T14 | DRAF | kirim (jalur Unor) | MENUNGGU\_VERIFIKASI | VERIFIKATOR\_UNOR | Permohonan dibuat Verifikator Unor; Unit Kerja penugasan sudah ditetapkan; dokumen wajib lengkap; jalur\_pengajuan = UNOR, tgl\_disetujui\_unor = tgl\_dikirim; notifikasi ke Operator Biro dan Unit Kerja yang ditugaskan |

**Status tahap K/L.** BELUM\_DIMULAI, DIAJUKAN, TERBIT, DITOLAK. Tahap ke-n hanya dapat DIAJUKAN bila tahap ke-(n-1) TERBIT.

**Status penugasan.** DRAF (belum pernah ada izin), AKTIF, SELESAI (EPO terbit), BERAKHIR (lewat tanggal selesai tanpa perpanjangan/EPO, ditandai oleh penjadwal untuk ditindaklanjuti).

## 6. Desain proses kunci

### 6.1 Penentuan varian (VarianResolver)

Varian ditentukan dari tiga masukan: jenis permohonan, skema kerja sama, dan apakah penugasan memakai skema Colombo Plan-JICA. Hasilnya kunci ke tabel varian\_layanan, yang menyimpan SLA, tahap K/L, dan syarat dokumen.

```
fungsi tentukanVarian(jenis, skema, jicaColombo, jenisPaspor):
  huruf = {BARU: 'A', PERPANJANGAN: 'B', EPO: 'C'}[jenis]
  jika skema == 'B2G':          angka = 4
  lainnya jika jicaColombo:     angka = 2      # paspor dinas atau umum, tetap Kemenlu
  lainnya jika jenisPaspor == 'DINAS': angka = 1
  lainnya:                      angka = 3
  kembalikan huruf + '.' + angka   # contoh 'B.3'
```

### 6.2 Daftar dokumen permohonan (SyaratDokumenService)

1. Ambil baris syarat\_dokumen untuk kode varian dengan status WAJIB atau OPSIONAL.
2. Untuk Perpanjangan dan EPO, isi otomatis dokumen tahun sebelumnya (SP Setneg, RPTKA, izin tinggal) dari register izin penugasan bila berkasnya ada.
3. Simpan salinan status wajib/opsional di dokumen\_permohonan saat permohonan dibuat, agar perubahan matriks tidak mengubah permohonan berjalan (KF-10.07).
4. Tombol kirim aktif bila semua baris WAJIB punya berkas.

### 6.3 Hitung hari kerja dan batas SLA (KalenderKerja, SlaService)

```
fungsi tambahHariKerja(tanggalMulai, n):
  t = tanggalMulai
  hitung = 0
  selama hitung < n:
    t = t + 1 hari
    jika t bukan Sabtu/Minggu dan t tidak ada di hari_libur:
      hitung = hitung + 1
  kembalikan t

sla_batas = tambahHariKerja(tgl_lengkap, varian.sla_hk)
sisa_hk   = jumlahHariKerja(hari_ini, sla_batas)
indikator = TERLAMBAT jika hari_ini > sla_batas
            MENDEKATI jika sisa_hk < 3
            TEPAT_WAKTU selainnya
```

Hari pertama dihitung sejak hari kerja berikutnya setelah tanggal Lengkap. Durasi per tahap K/L dihitung dengan jumlahHariKerja(tgl\_ajuan, tgl\_terbit).

### 6.4 Penjadwal pengingat (PengingatJob)

Berjalan setiap hari pukul 06.00 WIB.

1. Untuk setiap penugasan AKTIF dan setiap izin aktif, hitung selisih hari ke tanggal berakhir.
2. Bila selisih kurang dari atau sama dengan salah satu nilai pengaturan\_pengingat (default 90, 60, 30) yang belum terkirim dan belum ada permohonan Perpanjangan/EPO berjalan, kirim notifikasi ke Operator UK dan Verifikator Unor, tembusan Operator Biro.
3. Untuk laporan tahunan, kirim pengingat 30 hari sebelum ulang tahun tanggal mulai penugasan bila laporan periode itu belum ada.
4. Tandai penugasan BERAKHIR bila tanggal selesai lewat tanpa permohonan Perpanjangan atau EPO.
5. Catat pengingat yang terkirim agar tidak terkirim dua kali (kunci: entitas, jenis, hari\_sebelum).

## 7. Desain rute dan antarmuka program

Aplikasi menyajikan halaman web (rute web, sesi + CSRF). Tidak ada API publik pada rilis pertama; rute internal JSON hanya untuk komponen antarmuka. Semua rute di bawah memakai middleware auth, pemeriksaan peran, dan policy cakupan data.

| Metode | Rute | Fungsi | Peran |
| --- | --- | --- | --- |
| GET | /dasbor | Dasbor sesuai peran | Semua |
| GET | /tawna | Daftar dan pencarian TAWNA | Semua kecuali Admin |
| GET/POST | /tawna/baru | Tambah TAWNA | OPERATOR\_UK, VERIFIKATOR\_UNOR |
| GET/PUT | /tawna/{id} | Detail dan ubah TAWNA, riwayat penugasan, register izin | Sesuai cakupan |
| POST | /tawna/{id}/penugasan | Tambah penugasan | OPERATOR\_UK, VERIFIKATOR\_UNOR (menugaskan Unit Kerja) |
| GET | /permohonan | Daftar permohonan dengan penyaring status, varian, SLA | Semua kecuali Admin |
| GET/POST | /permohonan/baru | Wizard permohonan (pilih penugasan, jenis, dokumen) | OPERATOR\_UK, VERIFIKATOR\_UNOR |
| GET | /permohonan/{id} | Detail, dokumen, tahap K/L, riwayat | Sesuai cakupan |
| POST | /permohonan/{id}/dokumen | Unggah atau ganti dokumen | Pengaju (OPERATOR\_UK atau VERIFIKATOR\_UNOR) |
| POST | /permohonan/{id}/transisi | Jalankan aksi T1 sampai T14 (body: aksi, catatan) | Sesuai tabel transisi |
| PUT | /permohonan/{id}/dokumen/{dok}/verifikasi | Tandai Sesuai / Perlu Perbaikan | OPERATOR\_BIRO |
| PUT | /permohonan/{id}/tahap/{tahap} | Catat data tahap K/L | OPERATOR\_BIRO |
| GET | /berkas/{id} | Unduh berkas melalui URL bertanda tangan berumur 5 menit | Sesuai cakupan |
| GET/POST | /laporan | Daftar dan unggah laporan perkembangan/evaluasi | OPERATOR\_UK, VERIFIKATOR\_UNOR |
| GET | /rekap/ekspor | Ekspor Excel/PDF | Semua kecuali Admin |
| GET | /notifikasi | Daftar notifikasi | Semua |
| GET/POST/PUT | /admin/{master} | Kelola data master, matriks syarat, tahap varian, SLA, hari libur, pengingat | ADMIN |
| GET/POST/PUT | /admin/pengguna | Kelola pengguna | ADMIN |
| GET | /admin/audit | Pencarian log audit | ADMIN, OPERATOR\_BIRO |

**Format galat.** 403 bila peran tidak berhak atas fungsi, 404 bila data tidak ada atau berada di luar cakupan unit pengguna (agar keberadaan data tidak bocor), 422 untuk validasi atau transisi tidak sah dengan pesan berbahasa Indonesia.

## 8. Desain keamanan dan privasi

| Ancaman / kebutuhan | Kontrol desain | Rujukan |
| --- | --- | --- |
| Akses tanpa hak | Login SSO atau akun lokal + OTP; RBAC 5 peran; Laravel Policy per model yang memeriksa unit\_kerja\_id/unit\_organisasi\_id | KF-01.01, KF-01.03 |
| Pengambilalihan sesi | Cookie HttpOnly, Secure, SameSite=Lax; regenerasi sesi saat login; timeout 30 menit | KF-01.04 |
| Injeksi SQL dan XSS | Query builder/ORM berparameter; escape keluaran Blade; Content-Security-Policy | KNF-07 |
| CSRF | Token CSRF pada semua formulir | KNF-07 |
| Berkas berbahaya | Validasi ekstensi dan MIME, batas ukuran, pemindaian ClamAV, nama berkas acak (UUID) | KF-04.01, KF-04.04 |
| Kebocoran berkas | Bucket privat; unduh lewat URL bertanda tangan 5 menit setelah policy lolos; log setiap unduhan | KF-04.03, KF-12.01 |
| Data pribadi saat disimpan | SSE-C di Garage (kunci dikelola aplikasi) dan enkripsi disk server penyimpanan; kolom nomor paspor dan nomor rekening dienkripsi di level aplikasi; cadangan terenkripsi | KNF-05 |
| Percobaan login berulang | Pembatasan 5 kali per 15 menit per akun dan IP | KNF-07 |
| Jejak audit | log\_audit hanya-tambah (tanpa izin UPDATE/DELETE bagi pengguna basis data aplikasi) | KF-12.03 |
| Rahasia konfigurasi | Kunci di variabel lingkungan atau vault, tidak di repositori | KNF-07 |
| Minimasi data | Hanya data yang diminta SE yang dikumpulkan; pemberitahuan pemrosesan data pribadi di halaman login | KNF-16 |

## 9. Desain deployment

Produksi memakai delapan server virtual aplikasi dan data (termasuk replika basis data dan tiga node Garage) di tiga zona jaringan; hanya WAF/proxy kementerian yang menerima lalu lintas dari pengguna.

![deployment produksi · 3 zona, 8 server](../diagram/03-deployment-produksi.png)

| Lingkungan | Tujuan | Spesifikasi usulan | Data |
| --- | --- | --- | --- |
| Pengembangan | Kerja harian pengembang | Docker Compose di laptop/server dev | Data contoh |
| Staging | UAT oleh Biro PAKLN dan uji keamanan | 1 VM 4 vCPU, 8 GB RAM (semua komponen) | Data samaran (anonim) |
| Produksi | Operasional | 2 VM aplikasi 4 vCPU/8 GB, 1 VM worker 2 vCPU/4 GB, 1 VM MySQL 8.4 4 vCPU/16 GB + 1 replika, 3 VM Garage 2 vCPU/4 GB masing-masing 500 GB disk (faktor replikasi 3) | Data nyata |

**Rilis.** Kode di repositori Git; pipeline CI menjalankan uji otomatis, analisis statis, dan pemindaian dependensi, lalu rilis ke staging; rilis ke produksi setelah persetujuan Biro PAKLN. Migrasi basis data dijalankan otomatis saat rilis dan harus dapat dibatalkan (rollback).

**Pemantauan.** Log aplikasi dan akses dikirim ke log terpusat; peringatan bila galat 5xx lebih dari 1% dalam 5 menit, antrean tertahan lebih dari 15 menit, atau disk penyimpanan lebih dari 80%.
