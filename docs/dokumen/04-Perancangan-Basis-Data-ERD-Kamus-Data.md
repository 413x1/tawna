# Perancangan Basis Data Aplikasi TAWNA (ERD dan Kamus Data)

Dec 11, 2026 · @Muhammad Sholeh

## Ringkasan dan konvensi

Basis data MySQL 8.4 LTS (mesin InnoDB, karakter utf8mb4) terdiri dari 24 tabel: 12 tabel master/referensi, 8 tabel transaksi inti, dan 4 tabel sistem. Aturan yang dapat berubah (varian, syarat dokumen, tahap K/L, SLA, hari libur, pengingat) disimpan sebagai data, sesuai keputusan D2 di DPPL. Berkas fisik disimpan di Garage; basis data hanya menyimpan metadata dan kunci objeknya.

**Konvensi.**

- Nama tabel dan kolom huruf kecil dengan garis bawah, bentuk tunggal (contoh: permohonan, unit\_kerja).
- Kunci utama id bertipe BIGINT UNSIGNED AUTO\_INCREMENT, kecuali tabel referensi berkode alami (negara.kode, varian\_layanan.kode).
- Kunci asing bernama {tabel}\_id dan wajib berindeks.
- Setiap tabel transaksi memiliki created\_at, updated\_at (DATETIME, disimpan dalam UTC dan ditampilkan dalam WIB), serta created\_by dan updated\_by (FK pengguna) bila diubah pengguna.
- Status disimpan sebagai VARCHAR dengan CHECK constraint (ditegakkan MySQL sejak 8.0.16), bukan tipe ENUM, agar mudah ditambah lewat migrasi.
- Penghapusan data transaksi memakai soft delete (deleted\_at); log\_audit tidak pernah dihapus.
- Kolom bertanda (E) dienkripsi di level aplikasi; disimpan sebagai TEXT.

**Notasi kamus data.** PK = kunci utama, FK = kunci asing, UQ = unik, NN = tidak boleh kosong.

## ERD

Satu TAWNA dapat memiliki banyak penugasan (rantai perpanjangan), satu penugasan memiliki banyak permohonan, izin, dan laporan, dan setiap permohonan membawa dokumen, tahap K/L, serta riwayat statusnya sendiri.

![ERD · 20 dari 24 tabel, notasi crow's foot](../diagram/04-erd.png)

Relasi yang tidak digambar agar diagram tetap terbaca: varian\_layanan ke tahap\_varian (1:N); berkas dirujuk oleh dokumen\_permohonan, izin, dan tahap\_permohonan selain laporan; pengguna dirujuk oleh kolom created\_by, oleh, dan diunggah\_oleh; tahap\_permohonan ke izin (1:0..1). Tabel hari\_libur, pengaturan\_pengingat, pengingat\_terkirim, dan negara berdiri sendiri atau hanya dirujuk lewat kode.

## Kamus data: tabel master dan referensi

### unit\_organisasi

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| kode | VARCHAR(20) | UQ, NN | Kode Unor |
| nama | VARCHAR(200) | NN | Nama Unit Organisasi Eselon I |
| aktif | BOOLEAN | NN, default true |  |

### unit\_kerja

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| unit\_organisasi\_id | BIGINT | FK, NN | Unor induk |
| kode | VARCHAR(30) | UQ, NN |  |
| nama | VARCHAR(200) | NN | Nama Unit Kerja (misal Balai) |
| alamat | TEXT |  | Lokasi penugasan |
| aktif | BOOLEAN | NN |  |

### pengguna

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| nip | VARCHAR(18) | UQ | NIP ASN |
| nama | VARCHAR(150) | NN |  |
| email | VARCHAR(150) | UQ, NN | Untuk notifikasi dan OTP |
| password\_hash | VARCHAR(255) |  | Kosong bila memakai SSO |
| peran | VARCHAR(20) | NN, CHECK | OPERATOR\_UK, VERIFIKATOR\_UNOR, OPERATOR\_BIRO, PIMPINAN, ADMIN |
| unit\_organisasi\_id | BIGINT | FK | Wajib untuk VERIFIKATOR\_UNOR dan OPERATOR\_UK |
| unit\_kerja\_id | BIGINT | FK | Wajib untuk OPERATOR\_UK |
| aktif | BOOLEAN | NN |  |
| last\_login\_at | DATETIME |  |  |

### negara

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| kode | CHAR(2) | PK | ISO 3166-1 alpha-2 |
| nama | VARCHAR(100) | NN |  |

### mitra

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| nama | VARCHAR(200) | NN | Negara donor, lembaga (misal JICA), atau badan usaha |
| jenis | VARCHAR(20) | NN, CHECK | NEGARA, LEMBAGA, BADAN\_USAHA |
| negara\_kode | CHAR(2) | FK |  |

### kerja\_sama

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| mitra\_id | BIGINT | FK, NN |  |
| unit\_organisasi\_id | BIGINT | FK, NN | Unor pelaksana |
| judul | VARCHAR(300) | NN | Nama proyek/kerja sama |
| nomor\_dokumen | VARCHAR(100) |  | Grant Agreement, RoD, dll. |
| skema | VARCHAR(5) | NN, CHECK | G2G, B2G |
| colombo\_plan\_jica | BOOLEAN | NN, default false | Penentu varian 2 |
| tgl\_mulai, tgl\_selesai | DATE |  | Masa kerja sama |

### jenis\_dokumen

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| kode | VARCHAR(10) | UQ, NN | D01 sampai D22 sesuai urutan Lampiran C |
| nama | VARCHAR(200) | NN |  |
| keterangan | TEXT |  | Ketentuan khusus, misal saldo min. USD 2.000, foto 3x4 latar putih |
| format\_diizinkan | VARCHAR(50) | NN, default 'pdf,jpg,png' |  |

### varian\_layanan

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| kode | VARCHAR(4) | PK | A.1 sampai C.4 |
| jenis\_permohonan | VARCHAR(15) | NN, CHECK | BARU, PERPANJANGAN, EPO |
| skema\_kode | SMALLINT | NN, CHECK 1 sampai 4 | 1 dinas, 2 Colombo-JICA, 3 G2G umum, 4 B2G |
| nama | VARCHAR(150) | NN |  |
| sla\_hk | SMALLINT | NN | 16, 30, atau 11 |

### tahap\_varian

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| varian\_kode | VARCHAR(4) | FK, NN |  |
| urutan | SMALLINT | NN, UQ bersama varian\_kode | 1, 2, 3 |
| nama\_tahap | VARCHAR(100) | NN | Misal SP Setneg Penugasan |
| instansi | VARCHAR(20) | NN, CHECK | KEMENSETNEG, KEMNAKER, KEMENLU, KEMENIMIPAS |
| jenis\_izin | VARCHAR(30) | NN | SP\_SETNEG, RPTKA, IZIN\_TINGGAL\_DINAS, ITAS, EPO |

### syarat\_dokumen

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| varian\_kode | VARCHAR(4) | PK, FK |  |
| jenis\_dokumen\_id | BIGINT | PK, FK |  |
| status | VARCHAR(15) | NN, CHECK | WAJIB, OPSIONAL, TIDAK\_BERLAKU |

### hari\_libur

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| tanggal | DATE | PK |  |
| keterangan | VARCHAR(150) | NN | Libur nasional atau cuti bersama |

### pengaturan\_pengingat

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| jenis | VARCHAR(20) | NN, CHECK | MASA\_TUGAS, IZIN, LAPORAN |
| hari\_sebelum | SMALLINT | NN | Default 90, 60, 30 (MASA\_TUGAS, IZIN) dan 30 (LAPORAN) |
| aktif | BOOLEAN | NN |  |

## Kamus data: tabel transaksi inti

### tawna

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| nama\_lengkap | VARCHAR(200) | NN | Sesuai paspor |
| jenis\_kelamin | CHAR(1) | CHECK | L, P |
| tempat\_lahir | VARCHAR(100) |  |  |
| tgl\_lahir | DATE | NN |  |
| kewarganegaraan | CHAR(2) | FK negara, NN |  |
| no\_paspor | TEXT | NN (E) | Nomor paspor terenkripsi |
| no\_paspor\_hash | CHAR(64) | NN | SHA-256 untuk cek duplikasi; UQ bersama kewarganegaraan |
| jenis\_paspor | VARCHAR(6) | NN, CHECK | DINAS, UMUM |
| paspor\_berlaku\_sampai | DATE | NN |  |
| pendidikan\_terakhir | VARCHAR(100) |  |  |
| keahlian | VARCHAR(200) |  |  |
| email, telepon | VARCHAR(150), VARCHAR(30) |  | Kontak |

### penugasan

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| tawna\_id | BIGINT | FK, NN |  |
| kerja\_sama\_id | BIGINT | FK, NN |  |
| unit\_kerja\_id | BIGINT | FK, NN | Lokasi penugasan (cakupan data); ditetapkan Verifikator Unor bila Unor yang menugaskan |
| ditugaskan\_oleh | BIGINT | FK pengguna | Verifikator Unor yang menugaskan Unit Kerja; kosong bila dicatat Operator UK |
| jabatan | VARCHAR(150) | NN | Sesuai RPTKA |
| lokasi | VARCHAR(200) |  |  |
| tgl\_mulai | DATE | NN |  |
| tgl\_selesai | DATE | NN | Default tgl\_mulai + 1 tahun |
| status | VARCHAR(10) | NN, CHECK | DRAF, AKTIF, SELESAI, BERAKHIR |
| penugasan\_sebelumnya\_id | BIGINT | FK penugasan | Tautan rantai perpanjangan |

### izin

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| penugasan\_id | BIGINT | FK, NN |  |
| tahap\_permohonan\_id | BIGINT | FK | Sumber pencatatan |
| jenis\_izin | VARCHAR(30) | NN, CHECK | SP\_SETNEG, RPTKA, IZIN\_TINGGAL\_DINAS, ITAS, VITAS, MERP, EPO |
| nomor | VARCHAR(100) | NN |  |
| tgl\_terbit | DATE | NN |  |
| berlaku\_mulai, berlaku\_sampai | DATE |  | Dipakai pengingat |
| berkas\_id | BIGINT | FK |  |

### permohonan

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| nomor | VARCHAR(20) | UQ | TAWNA/2027/00001, terbit saat kirim |
| penugasan\_id | BIGINT | FK, NN |  |
| varian\_kode | VARCHAR(4) | FK, NN | Hasil VarianResolver |
| status | VARCHAR(25) | NN, CHECK | 9 status pada DPPL bagian 5 |
| jalur\_pengajuan | VARCHAR(10) | NN, CHECK | UNIT\_KERJA atau UNOR; UNOR melewati persetujuan Unor (T14) |
| tgl\_dikirim | DATETIME |  | T1 pertama |
| tgl\_disetujui\_unor | DATETIME |  | T3; pada jalur Unor diisi saat T14 |
| tgl\_lengkap | DATE |  | T7, awal SLA |
| sla\_batas | DATE |  | tgl\_lengkap + sla\_hk hari kerja |
| tgl\_selesai | DATETIME |  | T12 atau T11/T13 |
| alasan\_tolak | TEXT |  |  |
| created\_by | BIGINT | FK pengguna, NN | Pengaju: Operator UK atau Verifikator Unor |
| slot\_aktif | TINYINT, generated | UQ bersama penugasan\_id | 1 selama permohonan berjalan, NULL bila final |

### dokumen\_permohonan

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| permohonan\_id | BIGINT | FK, NN |  |
| jenis\_dokumen\_id | BIGINT | FK, NN | UQ bersama permohonan\_id |
| status\_syarat | VARCHAR(10) | NN | Salinan WAJIB/OPSIONAL saat dibuat (KF-10.07) |
| berkas\_id | BIGINT | FK | Versi terbaru; versi lama tetap di tabel berkas |
| status\_verifikasi | VARCHAR(15) | NN, CHECK | BELUM, SESUAI, PERLU\_PERBAIKAN |
| catatan\_verifikasi | TEXT |  |  |
| diverifikasi\_oleh, diverifikasi\_at | BIGINT, DATETIME |  |  |

### tahap\_permohonan

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| permohonan\_id | BIGINT | FK, NN |  |
| tahap\_varian\_id | BIGINT | FK, NN | Nama, instansi, urutan |
| urutan | SMALLINT | NN | Disalin dari tahap\_varian |
| status | VARCHAR(15) | NN, CHECK | BELUM\_DIMULAI, DIAJUKAN, TERBIT, DITOLAK |
| tgl\_ajuan | DATE |  |  |
| no\_registrasi | VARCHAR(100) |  | Nomor registrasi di sistem K/L |
| tgl\_terbit | DATE |  |  |
| no\_dokumen | VARCHAR(100) |  | Nomor SP, RPTKA, izin |
| berlaku\_mulai, berlaku\_sampai | DATE |  |  |
| berkas\_id | BIGINT | FK | Berkas hasil |
| catatan | TEXT |  |  |

### riwayat\_status

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| permohonan\_id | BIGINT | FK, NN |  |
| kode\_transisi | VARCHAR(4) | NN | T1 sampai T14 |
| status\_dari, status\_ke | VARCHAR(25) | NN |  |
| oleh | BIGINT | FK pengguna, NN |  |
| catatan | TEXT |  | Wajib untuk kembalikan dan tolak |
| created\_at | DATETIME | NN |  |

### laporan

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| penugasan\_id | BIGINT | FK, NN |  |
| jenis | VARCHAR(15) | NN, CHECK | PERKEMBANGAN, EVALUASI |
| periode\_mulai, periode\_selesai | DATE | NN |  |
| ringkasan\_tugas | TEXT |  | Isian format SE F.3 (evaluasi) |
| capaian | TEXT |  |  |
| perkembangan\_proyek | TEXT |  |  |
| alih\_pengetahuan | TEXT |  |  |
| saran | TEXT |  |  |
| rekomendasi | VARCHAR(10) | CHECK | LANJUT, AKHIRI (evaluasi) |
| justifikasi\_perpanjangan | TEXT |  | Wajib bila rekomendasi LANJUT |
| tgl\_pengesahan | DATE |  | Oleh pimpinan Unit Kerja |
| berkas\_id | BIGINT | FK, NN | Laporan bertanda tangan |
| diterima\_unor\_at | DATETIME |  | KF-09.03 |

## Kamus data: tabel sistem

### berkas

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| uuid | CHAR(36) | UQ, NN | Nama objek di penyimpanan |
| nama\_asli | VARCHAR(255) | NN |  |
| mime | VARCHAR(100) | NN |  |
| ukuran\_byte | BIGINT | NN | Maks. 10 MB (pengaturan) |
| sha256 | CHAR(64) | NN | Integritas berkas |
| path\_objek | VARCHAR(300) | NN | bucket/tahun/bulan/uuid |
| berkas\_sebelumnya\_id | BIGINT | FK berkas | Rantai versi |
| status\_pindai | VARCHAR(10) | CHECK | BELUM, BERSIH, TERINFEKSI |
| diunggah\_oleh | BIGINT | FK pengguna, NN |  |
| created\_at | DATETIME | NN |  |

### notifikasi

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| pengguna\_id | BIGINT | FK, NN | Penerima |
| judul | VARCHAR(200) | NN |  |
| isi | TEXT | NN |  |
| tautan | VARCHAR(300) |  | Rute tujuan |
| dibaca\_at | DATETIME |  |  |
| surel\_terkirim\_at | DATETIME |  |  |
| created\_at | DATETIME | NN |  |

### pengingat\_terkirim

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| entitas | VARCHAR(20) | NN | PENUGASAN, IZIN, LAPORAN |
| entitas\_id | BIGINT | NN |  |
| hari\_sebelum | SMALLINT | NN | UQ bersama entitas, entitas\_id (anti kirim ganda) |
| created\_at | DATETIME | NN |  |

### log\_audit

| Kolom | Tipe | Ket. | Deskripsi |
| --- | --- | --- | --- |
| id | BIGINT | PK |  |
| pengguna\_id | BIGINT | FK | Kosong untuk proses sistem |
| aksi | VARCHAR(30) | NN | LOGIN, CREATE, UPDATE, DELETE, TRANSISI, UNDUH\_BERKAS |
| entitas | VARCHAR(50) | NN | Nama tabel |
| entitas\_id | BIGINT |  |  |
| data\_lama, data\_baru | JSON |  | Kolom terenkripsi disamarkan |
| ip | VARCHAR(45) |  |  |
| user\_agent | VARCHAR(300) |  |  |
| created\_at | DATETIME | NN |  |

## Indeks, constraint, dan data awal

**Indeks penting.**

| Tabel | Indeks | Tujuan |
| --- | --- | --- |
| tawna | UQ (no\_paspor\_hash, kewarganegaraan) | Cegah duplikasi (KF-02.02) |
| tawna | FULLTEXT dengan parser ngram pada nama\_lengkap | Pencarian nama |
| penugasan | (unit\_kerja\_id, status), (status, tgl\_selesai) | Cakupan data dan pengingat |
| izin | (berlaku\_sampai) | Pengingat kedaluwarsa |
| permohonan | (status, sla\_batas), (penugasan\_id) | Daftar kerja Biro dan SLA |
| permohonan | UQ (penugasan\_id, slot\_aktif); slot\_aktif adalah kolom generated bernilai 1 selama status belum SELESAI/DITOLAK/DIBATALKAN dan NULL setelahnya, pengganti indeks parsial yang tidak ada di MySQL | Satu permohonan berjalan per penugasan |
| dokumen\_permohonan | UQ (permohonan\_id, jenis\_dokumen\_id) |  |
| tahap\_permohonan | UQ (permohonan\_id, urutan) |  |
| log\_audit | (entitas, entitas\_id), (pengguna\_id, created\_at) | Pencarian audit |

**Constraint bisnis di basis data.**

- penugasan.tgl\_selesai > tgl\_mulai.
- laporan: bila jenis = 'EVALUASI' dan rekomendasi = 'LANJUT', justifikasi\_perpanjangan NOT NULL.
- pengguna: bila peran = 'OPERATOR\_UK', unit\_kerja\_id NOT NULL; bila peran = 'VERIFIKATOR\_UNOR', unit\_organisasi\_id NOT NULL.
- Hak pengguna basis data aplikasi pada log\_audit hanya INSERT dan SELECT.

**Data awal (seed).**

| Tabel | Isi awal | Sumber |
| --- | --- | --- |
| varian\_layanan | 12 baris A.1 sampai C.4; sla\_hk 16 (skema 1, 2 untuk A/B), 30 (skema 3 untuk A/B), 11 (skema 4 dan semua C) | Lampiran B SE |
| tahap\_varian | A/B.1 dan A/B.2: SP Setneg, Kemenlu, Kemnaker. A/B.3: SP Setneg, Kemnaker, Kemenimipas. A/B.4: Kemnaker, Kemenimipas. C.1, C.2: SP Setneg Pengakhiran, EPO Kemenlu. C.3: SP Setneg Pengakhiran, EPO Kemenimipas. C.4: EPO Kemenimipas | Lampiran A SE |
| jenis\_dokumen | 22 jenis D01 sampai D22 | Lampiran C SE |
| syarat\_dokumen | 22 x 12 = 264 baris dari matriks Dokumen Proses Bisnis (termasuk keputusan opsional B.4 dan C.1/C.2) | Lampiran C dan keputusan 11 Des 2026 |
| pengaturan\_pengingat | MASA\_TUGAS 90/60/30, IZIN 90/60/30, LAPORAN 30 | Keputusan 11 Des 2026 |
| hari\_libur | Libur nasional dan cuti bersama 2027 | SKB 3 Menteri, diisi admin |
| negara | Daftar ISO 3166-1 | Standar ISO |
| unit\_organisasi, unit\_kerja | Struktur organisasi Kementerian PU | Biro Organisasi |

Kolom C.1 dan C.2 digabung di Lampiran C; seed mengisi baris yang sama untuk keduanya.
