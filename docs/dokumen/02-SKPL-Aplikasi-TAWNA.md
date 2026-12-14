# Spesifikasi Kebutuhan Perangkat Lunak (SKPL) Aplikasi TAWNA

Dec 11, 2026 · @Muhammad Sholeh

## 1. Pendahuluan

**1.1 Tujuan.** SKPL ini menetapkan kebutuhan fungsional dan non-fungsional Aplikasi TAWNA, yaitu aplikasi web internal Kementerian PU untuk mengelola permohonan penugasan dan perizinan TAWNA sesuai SE Sekjen. Dokumen ini menjadi acuan pengembang, penguji, dan Biro PAKLN sebagai pemilik proses.

**1.2 Lingkup produk.** Aplikasi mencakup register TAWNA dan penugasan, permohonan Baru/Perpanjangan/EPO untuk 12 varian, verifikasi dokumen, pencatatan tahap K/L, perhitungan SLA, pengingat, pelaporan tahunan, dasbor, dan audit. Di luar lingkup: integrasi otomatis dengan sistem Kemensetneg, Kemnaker, Kemenlu, atau Kemenimipas; akun untuk TAWNA dan K/L; tanda tangan elektronik.

**1.3 Definisi dan singkatan.**

| Istilah | Arti |
| --- | --- |
| TAWNA | Tenaga Ahli Warga Negara Asing |
| Varian | Kombinasi jenis permohonan (A Baru, B Perpanjangan, C EPO) dan skema (1 G2G paspor dinas, 2 Colombo Plan-JICA, 3 G2G paspor umum, 4 B2G paspor umum) |
| Tahap K/L | Satu langkah perizinan di K/L mitra: SP Setneg, RPTKA Non-DKPTKA, Visa/Izin Tinggal Dinas/MERP, VITAS/ITAS/MERP, atau EPO |
| HK | Hari kerja, tidak termasuk Sabtu, Minggu, libur nasional, dan cuti bersama |
| Lengkap | Status ketika Biro PAKLN menyatakan semua dokumen wajib sesuai; titik awal SLA |
| Unor | Unit Organisasi (Eselon I) |
| KF / KNF | Kebutuhan fungsional / non-fungsional |
| BR | Aturan bisnis dari Dokumen Proses Bisnis |

**1.4 Referensi.**

- Draft SE Sekjen tentang Pedoman Proses Administrasi Penugasan dan Perizinan TAWNA (2026).
- Dokumen Proses Bisnis SE Sekjen Tenaga Ahli WNA (aturan BR-01 sampai BR-16).
- Analisis Proses Bisnis TAWNA (As-Is dan To-Be), masalah P1 sampai P9.
- UU Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.
- Perpres Nomor 95 Tahun 2018 tentang Sistem Pemerintahan Berbasis Elektronik (SPBE).

**1.5 Prioritas.** M = wajib ada pada rilis pertama, S = sebaiknya ada pada rilis pertama, C = dapat menyusul.

## 2. Deskripsi umum

**2.1 Perspektif produk.** Aplikasi baru yang berdiri sendiri, diakses melalui peramban di jaringan Kementerian PU (dan internet melalui HTTPS bila diizinkan). Aplikasi tidak bertukar data otomatis dengan sistem K/L; Biro PAKLN mencatat hasil koordinasi secara manual.

**2.2 Kelas pengguna.**

| Peran | Kode | Perkiraan jumlah | Kebutuhan utama |
| --- | --- | --- | --- |
| Operator Unit Kerja | OPERATOR\_UK | 1 sampai 2 per unit kerja yang memiliki TAWNA | Menyusun permohonan, mengunggah berkas, mengunggah laporan |
| Verifikator Unit Organisasi | VERIFIKATOR\_UNOR | 1 sampai 3 per Unor | Mengajukan permohonan sambil menugaskan Unit Kerja, menyetujui permohonan yang diajukan Unit Kerja, memantau TAWNA di unornya, mengesahkan laporan evaluasi |
| Operator Biro PAKLN | OPERATOR\_BIRO | 2 sampai 5 | Verifikasi kelengkapan, pencatatan tahap K/L, penutupan permohonan |
| Pimpinan | PIMPINAN | Sekjen, Kepala Biro, pimpinan Unor | Melihat dasbor dan rekap (baca saja) |
| Administrator | ADMIN | 1 sampai 2 di Biro PAKLN | Pengguna, data master, matriks syarat, hari libur, pengaturan pengingat |

TAWNA dan K/L mitra bukan pengguna; datanya dimasukkan oleh pengguna internal.

**2.3 Lingkungan operasi.** Server Linux di pusat data Kementerian PU atau PDN; basis data MySQL 8.4 LTS; penyimpanan objek Garage (kompatibel S3) untuk berkas; peramban Chrome, Edge, atau Firefox dua versi terakhir; tampilan responsif hingga lebar 360 px.

**2.4 Batasan desain dan implementasi.**

- Mengikuti kebijakan SPBE dan standar keamanan aplikasi Pusdatin Kementerian PU.
- Masuk (login) melalui SSO kementerian bila tersedia; jika tidak, akun lokal dengan kata sandi dan OTP surel.
- Bahasa antarmuka Bahasa Indonesia.
- Berkas unggahan PDF atau JPG/PNG, maksimal 10 MB per berkas (dapat diatur admin).

**2.5 Asumsi dan ketergantungan.**

- Matriks syarat dokumen, urutan tahap K/L, dan SLA dapat berubah, sehingga disimpan sebagai data master, bukan kode.
- Tenggat resmi pengajuan perpanjangan/EPO belum ditetapkan; pengingat memakai default H-90/H-60/H-30 yang dapat diubah.
- Kalender hari libur nasional dan cuti bersama diisi admin setiap tahun.
- Data TAWNA aktif saat ini akan dimigrasikan dari rekap Biro PAKLN.

## 3. Kebutuhan fungsional

Ada 63 kebutuhan fungsional dalam 12 fitur; 53 di antaranya berprioritas M. Kode KF-xx.yy: xx = nomor fitur, yy = urutan.

### F-01 Pengguna dan hak akses

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-01.01 | Sistem menyediakan login dengan SSO kementerian atau akun lokal + OTP surel. | M |
| KF-01.02 | Admin dapat membuat, mengubah, menonaktifkan pengguna dan menetapkan peran serta Unor/Unit Kerja. | M |
| KF-01.03 | Sistem membatasi data sesuai cakupan: Operator UK hanya unit kerjanya, Verifikator Unor hanya unornya, Biro/Pimpinan/Admin seluruh data. | M |
| KF-01.04 | Sesi berakhir otomatis setelah 30 menit tanpa aktivitas. | M |
| KF-01.05 | Pengguna dapat mengubah profil dan kata sandi (akun lokal). | S |

### F-02 Register TAWNA dan penugasan

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-02.01 | Operator UK dan Verifikator Unor dapat menambah dan mengubah data TAWNA: identitas, kewarganegaraan, paspor (nomor, jenis dinas/umum, masa berlaku), pendidikan, kontak. | M |
| KF-02.02 | Sistem mencegah duplikasi TAWNA berdasarkan nomor paspor + kewarganegaraan. | M |
| KF-02.03 | Operator UK dan Verifikator Unor dapat mencatat penugasan: kerja sama/mitra, skema, Unit Kerja, jabatan, lokasi, tanggal mulai dan selesai (default 1 tahun). Verifikator Unor dapat menugaskan TAWNA ke Unit Kerja mana pun di unornya. | M |
| KF-02.04 | Sistem menyimpan riwayat penugasan per TAWNA, termasuk keterkaitan perpanjangan dengan penugasan sebelumnya. | M |
| KF-02.05 | Sistem menampilkan register izin per penugasan (SP Setneg, RPTKA, izin tinggal, MERP, EPO) beserta masa berlaku. | M |
| KF-02.06 | Pengguna dapat mencari dan menyaring TAWNA menurut nama, paspor, negara, Unor, skema, dan status. | M |

### F-03 Permohonan

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-03.01 | Operator UK atau Verifikator Unor dapat membuat permohonan Baru, Perpanjangan, atau EPO untuk satu penugasan. | M |
| KF-03.02 | Sistem menentukan varian (A.1 sampai C.4) dari jenis permohonan, skema, dan jenis paspor. | M |
| KF-03.03 | Sistem menampilkan daftar dokumen wajib dan opsional sesuai matriks syarat varian (BR-08). | M |
| KF-03.04 | Sistem menolak pengiriman bila ada dokumen wajib yang belum diunggah. | M |
| KF-03.05 | Permohonan Perpanjangan dan EPO hanya dapat dibuat untuk penugasan berstatus Aktif dan otomatis menautkan dokumen tahun sebelumnya yang sudah ada di sistem. | M |
| KF-03.06 | Perpanjangan mensyaratkan laporan evaluasi Unit Kerja berisi justifikasi (BR-06). | M |
| KF-03.07 | Pengaju (Operator UK atau Verifikator Unor) dapat menyimpan draf, mengubah, dan membatalkan permohonan sebelum dikirim. | M |
| KF-03.08 | Sistem memberi nomor permohonan unik, format TAWNA/{tahun}/{urut 5 digit}. | M |
| KF-03.09 | Permohonan yang diajukan Verifikator Unor langsung berstatus Menunggu Verifikasi tanpa tahap persetujuan Unor (T14); Unit Kerja penugasan wajib sudah ditetapkan, dan jalur pengajuan (Unit Kerja atau Unor) tercatat pada permohonan. | M |

### F-04 Manajemen berkas

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-04.01 | Pengguna dapat mengunggah berkas PDF/JPG/PNG maksimal 10 MB per berkas. | M |
| KF-04.02 | Sistem menyimpan versi berkas; unggahan ulang tidak menghapus versi lama. | M |
| KF-04.03 | Pengguna dapat melihat pratinjau dan mengunduh berkas sesuai hak akses. | M |
| KF-04.04 | Sistem memindai berkas terhadap malware dan memvalidasi tipe MIME. | S |

### F-05 Alur kerja dan persetujuan

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-05.01 | Sistem menjalankan status: Draf, Menunggu Unor, Dikembalikan Unor, Menunggu Verifikasi, Dikembalikan Biro, Diproses K/L, Selesai, Ditolak, Dibatalkan. | M |
| KF-05.02 | Verifikator Unor dapat menyetujui atau mengembalikan permohonan dengan catatan wajib. | M |
| KF-05.03 | Operator Biro dapat menandai tiap dokumen Sesuai atau Perlu Perbaikan dengan catatan. | M |
| KF-05.04 | Operator Biro dapat menyatakan Lengkap hanya bila semua dokumen wajib Sesuai; sistem mencatat tanggal Lengkap. | M |
| KF-05.05 | Operator Biro dapat mengembalikan permohonan ke pengajunya (Unit Kerja atau Unor); permohonan yang diperbaiki kembali ke Menunggu Verifikasi tanpa melalui persetujuan Unor. | S |
| KF-05.06 | Operator Biro dapat menyatakan Ditolak dengan alasan (misal ditolak K/L). | M |
| KF-05.07 | Sistem mencatat riwayat setiap perubahan status: dari, ke, oleh, waktu, catatan. | M |

### F-06 Pelacakan tahap K/L

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-06.01 | Saat Lengkap, sistem membuat daftar tahap K/L sesuai urutan varian (BR-04). | M |
| KF-06.02 | Operator Biro dapat mencatat per tahap: tanggal ajuan, nomor registrasi, status, tanggal terbit, nomor dokumen, masa berlaku, berkas hasil, catatan. | M |
| KF-06.03 | Tahap berikutnya hanya dapat dimulai setelah tahap sebelumnya berstatus Terbit. | M |
| KF-06.04 | Saat tahap terakhir Terbit, Operator Biro dapat menutup permohonan; sistem memperbarui penugasan (Aktif atau Selesai untuk EPO) dan register izin. | M |

### F-07 SLA dan pengingat

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-07.01 | Sistem menghitung batas SLA dalam hari kerja sejak tanggal Lengkap sesuai SLA varian (16/30/11 HK). | M |
| KF-07.02 | Sistem menampilkan sisa HK dan penanda Tepat waktu, Mendekati batas (sisa kurang dari 3 HK), atau Terlambat. | M |
| KF-07.03 | Sistem mencatat durasi HK per tahap K/L. | S |
| KF-07.04 | Sistem mengirim pengingat sebelum masa tugas dan masa berlaku izin berakhir pada jarak hari yang diatur admin (default 90, 60, 30). | M |
| KF-07.05 | Sistem mengirim pengingat laporan tahunan 30 hari sebelum ulang tahun penugasan. | M |
| KF-07.06 | Sistem memperingatkan bila paspor TAWNA berakhir sebelum tanggal selesai penugasan. | S |

### F-08 Notifikasi

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-08.01 | Sistem mengirim notifikasi di aplikasi dan surel setiap perubahan status ke pihak yang perlu bertindak. | M |
| KF-08.02 | Pengguna dapat melihat daftar notifikasi dan menandainya sudah dibaca. | M |
| KF-08.03 | Sistem mengirim ringkasan harian ke Operator Biro: permohonan menunggu verifikasi dan yang mendekati batas SLA. | C |

### F-09 Pelaporan tahunan

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-09.01 | Operator UK dapat mengunggah laporan perkembangan TAWNA per periode beserta tanggal pengesahan pimpinan Unit Kerja. | M |
| KF-09.02 | Operator UK dapat mengisi laporan evaluasi sesuai format SE F.3 (proyek, tugas dan capaian, perkembangan proyek, alih pengetahuan, saran, rekomendasi lanjut/akhiri, justifikasi) dan mengunggah berkas bertanda tangan. | M |
| KF-09.03 | Verifikator Unor dapat menerima laporan evaluasi; Biro PAKLN menerima tembusan otomatis. | M |
| KF-09.04 | Sistem menampilkan status kepatuhan laporan per TAWNA (sudah/belum untuk periode berjalan). | S |

### F-10 Data master dan referensi

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-10.01 | Admin dapat mengelola Unor, Unit Kerja, negara, mitra/donor, dan dokumen kerja sama. | M |
| KF-10.02 | Admin dapat mengelola jenis dokumen (22 jenis awal). | M |
| KF-10.03 | Admin dapat mengatur matriks syarat dokumen per varian: Wajib, Opsional, atau Tidak berlaku. | M |
| KF-10.04 | Admin dapat mengatur tahap K/L dan urutannya per varian, serta SLA HK per varian. | M |
| KF-10.05 | Admin dapat mengelola kalender hari libur dan cuti bersama. | M |
| KF-10.06 | Admin dapat mengatur jarak hari pengingat. | M |
| KF-10.07 | Perubahan matriks hanya berlaku untuk permohonan yang dibuat setelah perubahan. | S |

### F-11 Dasbor dan rekap

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-11.01 | Dasbor menampilkan jumlah TAWNA aktif per Unor, skema, dan negara. | M |
| KF-11.02 | Dasbor menampilkan permohonan per status dan jumlah yang terlambat SLA. | M |
| KF-11.03 | Dasbor menampilkan izin dan masa tugas yang berakhir dalam 90 hari. | M |
| KF-11.04 | Pengguna dapat mengekspor rekap TAWNA dan permohonan ke Excel dan PDF. | S |
| KF-11.05 | Dasbor menampilkan rata-rata durasi HK per varian dan per tahap K/L. | C |

### F-12 Audit

| Kode | Kebutuhan | Prioritas |
| --- | --- | --- |
| KF-12.01 | Sistem mencatat log audit untuk login, buat/ubah/hapus data, unduh berkas data pribadi, dan perubahan status. | M |
| KF-12.02 | Admin dapat mencari log audit menurut pengguna, entitas, dan rentang waktu. | M |
| KF-12.03 | Log audit tidak dapat diubah atau dihapus melalui aplikasi. | M |

## 4. Matriks hak akses

C = buat, R = lihat, U = ubah/proses, A = setujui/putuskan, X = tidak ada akses. Cakupan data mengikuti KF-01.03.

| Fungsi | Operator UK | Verifikator Unor | Operator Biro | Pimpinan | Admin |
| --- | --- | --- | --- | --- | --- |
| Data TAWNA dan penugasan | C R U (unit kerjanya) | C R U (unornya, termasuk menugaskan Unit Kerja) | R U | R | R |
| Membuat dan mengirim permohonan | C R U | C R U (unornya) | R | R | X |
| Menyetujui / mengembalikan (Unor) | X | A | R | R | X |
| Verifikasi dokumen dan status Lengkap | X | R | A | R | X |
| Mencatat tahap K/L dan menutup permohonan | R | R | C U | R | X |
| Unggah dan unduh berkas | C R | R | C R | R | X |
| Laporan perkembangan dan evaluasi | C R U | R A | R | R | X |
| Dasbor dan ekspor rekap | R (unit kerjanya) | R (unornya) | R | R | R |
| Data master, matriks syarat, SLA, hari libur, pengingat | R | R | R | X | C R U |
| Pengguna dan peran | X | X | X | X | C R U |
| Log audit | X | X | R | X | R |

## 5. Kebutuhan antarmuka eksternal

**5.1 Antarmuka pengguna.** Aplikasi web responsif dengan navigasi samping per peran, tabel data dengan pencarian dan penyaring, formulir bertahap untuk permohonan, dan penanda status berwarna. Rincian tata letak ada di dokumen Desain Antarmuka.

**5.2 Antarmuka perangkat lunak.**

| Sistem | Arah | Data | Prioritas |
| --- | --- | --- | --- |
| SSO Kementerian PU | Masuk | Identitas pengguna (NIP, nama, surel, unit) | S |
| Server surel (SMTP) kementerian | Keluar | Notifikasi, pengingat, OTP | M |
| Penyimpanan objek kompatibel S3 (Garage) | Dua arah | Berkas unggahan | M |
| Antivirus (ClamAV) | Keluar | Pemindaian berkas | S |
| Sistem Kemensetneg, Kemnaker, Kemenlu, Kemenimipas | Tidak ada | Dicatat manual oleh Biro PAKLN | Di luar lingkup |

**5.3 Antarmuka komunikasi.** HTTPS (TLS 1.2 atau lebih baru) untuk seluruh akses; SMTP dengan STARTTLS untuk surel.

## 6. Kebutuhan non-fungsional

| Kode | Kategori | Kebutuhan | Ukuran penerimaan |
| --- | --- | --- | --- |
| KNF-01 | Kinerja | Halaman daftar dan detail termuat cepat | 95% permintaan selesai di bawah 2 detik pada 50 pengguna bersamaan |
| KNF-02 | Kinerja | Unggah berkas 10 MB | Selesai di bawah 10 detik pada jaringan kantor |
| KNF-03 | Ketersediaan | Layanan tersedia pada jam kerja | 99% per bulan, 07.00 sampai 19.00 WIB hari kerja |
| KNF-04 | Keamanan | Seluruh lalu lintas terenkripsi | HTTPS wajib, HSTS aktif |
| KNF-05 | Keamanan | Berkas data pribadi terenkripsi saat disimpan | Berkas dienkripsi AES-256 dengan SSE-C (kunci dikelola aplikasi) di Garage, ditambah enkripsi disk server penyimpanan |
| KNF-06 | Keamanan | Kata sandi akun lokal | Hash bcrypt/argon2, minimal 12 karakter, OTP surel |
| KNF-07 | Keamanan | Tahan serangan umum | Lulus uji OWASP Top 10 dan uji penetrasi sebelum operasi |
| KNF-08 | Privasi | Akses data pribadi minimum sesuai peran | Uji akses: pengguna tidak dapat membuka data di luar cakupannya |
| KNF-09 | Privasi | Retensi data | Data penugasan selesai disimpan 5 tahun (dapat diatur), lalu diarsipkan |
| KNF-10 | Keandalan | Cadangan data | Basis data dan berkas dicadangkan harian, retensi 30 hari, uji pemulihan tiap 3 bulan |
| KNF-11 | Keandalan | Target pemulihan | RPO 24 jam, RTO 8 jam |
| KNF-12 | Kegunaan | Mudah dipakai operator baru | Operator UK dapat mengirim permohonan pertama tanpa bantuan setelah pelatihan 1 jam |
| KNF-13 | Kegunaan | Responsif | Tampil benar pada lebar 360 px sampai 1920 px |
| KNF-14 | Pemeliharaan | Aturan dapat diubah tanpa kode | Matriks syarat, tahap K/L, SLA, pengingat, hari libur dikelola lewat menu Admin |
| KNF-15 | Pemeliharaan | Kode terdokumentasi dan teruji | Cakupan uji otomatis minimal 70% pada lapisan layanan |
| KNF-16 | Kepatuhan | Sesuai SPBE dan UU PDP | Lulus penilaian keamanan Pusdatin; tersedia pemberitahuan pemrosesan data pribadi |
| KNF-17 | Skalabilitas | Volume data | Mendukung minimal 2.000 TAWNA dan 10.000 permohonan tanpa penurunan KNF-01 |

## 7. Ketertelusuran kebutuhan

Setiap aturan bisnis SE dan masalah As-Is memiliki minimal satu kebutuhan fungsional yang memenuhinya.

| Aturan bisnis / masalah | Kebutuhan yang memenuhi |
| --- | --- |
| BR-01 SP Setneg wajib untuk G to G | KF-06.01, KF-10.04 |
| BR-02 B to G tanpa Setneg | KF-06.01, KF-10.04 |
| BR-03 Kemenlu vs Kemenimipas per jenis paspor | KF-03.02, KF-10.04 |
| BR-04 Urutan tahap K/L | KF-06.01, KF-06.03 |
| BR-05 RPTKA Non-DKPTKA | KF-06.02 |
| BR-06 Masa tugas 1 tahun, perpanjangan dengan evaluasi | KF-02.03, KF-03.06 |
| BR-07 Dokumen tahun sebelumnya | KF-03.05 |
| BR-08 Daftar dokumen wajib/opsional otomatis | KF-03.03, KF-03.04, KF-10.03 |
| BR-09 sampai BR-11 Ketentuan dokumen tertentu | KF-10.02 (keterangan jenis dokumen), KF-05.03 |
| BR-12 SLA sejak Lengkap, dalam HK | KF-05.04, KF-07.01, KF-10.05 |
| BR-13 Laporan tahunan | KF-07.05, KF-09.01 sampai KF-09.04 |
| BR-14 Satu Unor dan Unit Kerja per TAWNA | KF-02.03, KF-01.03 |
| BR-15 Nomor registrasi Setneg dicatat | KF-06.02 |
| BR-16 EPO menutup penugasan | KF-06.04 |
| P1 Cek dokumen manual | KF-03.03, KF-03.04, KF-05.03 |
| P2 Berkas tersebar | KF-04.01 sampai KF-04.03 |
| P3 Status tidak terlihat | KF-05.07, KF-08.01 |
| P4 SLA tidak terukur | KF-07.01 sampai KF-07.03 |
| P5 Izin kedaluwarsa | KF-02.05, KF-07.04 |
| P6 Laporan tahunan tidak terpantau | KF-07.05, KF-09.04 |
| P7 Rekap manual | KF-11.01 sampai KF-11.05 |
| P8 Tanpa jejak audit | KF-12.01 sampai KF-12.03 |
| P9 Data pribadi tidak terkendali | KF-01.03, KNF-05, KNF-08 |
