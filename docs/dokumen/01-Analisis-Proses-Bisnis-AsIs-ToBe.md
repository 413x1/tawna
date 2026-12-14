# Analisis Proses Bisnis TAWNA (As-Is dan To-Be)

Dec 11, 2026 · @Muhammad Sholeh

## Ringkasan

Aplikasi TAWNA mengganti pertukaran berkas lewat surel/pesan dan rekap manual dengan satu alur permohonan terlacak, dari pengaju sampai izin K/L tercatat. Tahap bisnisnya tidak berubah: Unit Kerja atau Unit Organisasi menyusun dan mengajukan, Unit Organisasi menyetujui pengajuan dari Unit Kerja, Biro PAKLN memverifikasi lalu berkoordinasi dengan K/L, dan hasil diserahkan. Yang berubah adalah cara kerjanya.

- Daftar dokumen wajib dan opsional muncul otomatis dari 12 varian layanan, sehingga permohonan tidak lengkap tertahan sebelum dikirim.
- Batas SLA (16, 30, atau 11 hari kerja sejak lengkap) dihitung sistem, termasuk keterlambatan per tahap K/L.
- Masa tugas, masa berlaku izin, dan kewajiban laporan tahunan dipantau dengan pengingat otomatis.
- Seluruh berkas, keputusan, dan riwayat status tersimpan di satu register yang dapat diaudit.

TAWNA dan K/L mitra (Kemensetneg, Kemnaker, Kemenlu, Kemenimipas) tetap di luar sistem; koordinasi dengan mereka tetap berjalan seperti sekarang.

## Ruang lingkup, sumber, dan asumsi

**Ruang lingkup.** Penugasan dan perizinan TAWNA dalam rangka kerja sama teknik luar negeri di Kementerian PU: permohonan Baru, Perpanjangan, dan EPO untuk skema G to G (paspor dinas, Colombo Plan-JICA, paspor umum) dan B to G (paspor umum), serta pelaporan tahunan.

**Sumber.**

- Draft SE Sekjen tentang Pedoman Proses Administrasi Penugasan dan Perizinan TAWNA (2026), termasuk Lampiran A, B, dan C.
- Dokumen Proses Bisnis SE Sekjen Tenaga Ahli WNA beserta keputusan yang dikonfirmasi pada 11 Desember 2026.

**Asumsi As-Is (perlu divalidasi Biro PAKLN).** Gambaran proses saat ini disusun dari isi SE (dokumen disampaikan dalam bentuk soft copy ke Biro PAKLN) dan pola umum administrasi; belum dari observasi lapangan.

- Berkas soft copy dikirim melalui surel, pesan instan, atau tautan penyimpanan awan.
- Kelengkapan diperiksa manual dengan membandingkan ke matriks Lampiran C.
- Status permohonan dan masa berlaku izin direkap di lembar kerja (spreadsheet) Biro PAKLN.
- Pengingat masa tugas dan laporan tahunan dilakukan manual atau tidak ada.

**Keputusan yang berlaku untuk To-Be.**

- Pengguna sistem: Unit Kerja, Unit Organisasi, Biro PAKLN, Pimpinan, dan Admin.
- TAWNA berkoordinasi dengan Unit Kerja/Unit Organisasi, dan K/L mitra dengan Biro PAKLN, di luar sistem.
- Tahap internal sama untuk 12 varian; yang berbeda hanya dokumen kelengkapan dan urutan izin K/L.
- Surat diterima sebagai soft file yang sudah ditandatangani; tidak ada alur tanda tangan elektronik.
- Permohonan dapat diajukan oleh Unit Kerja atau Unit Organisasi. Bila Unit Organisasi yang mengajukan, Unit Organisasi sekaligus menugaskan Unit Kerja, dan permohonan langsung masuk verifikasi Biro PAKLN tanpa tahap persetujuan Unor (keputusan 11 Desember 2026).

## Proses As-Is

Saat ini permohonan berpindah antarpihak sebagai lampiran surel, dan Biro PAKLN menjadi satu-satunya pihak yang mengetahui status lengkapnya (asumsi, perlu divalidasi).

![alur As-Is · 4 lajur, langkah manual diarsir](../diagram/01-alur-as-is.png)

| No | Langkah | Pelaku | Media | Output |
| --- | --- | --- | --- | --- |
| 1 | Mengumpulkan dokumen dari TAWNA dan mitra/donor, menyiapkan surat pernyataan, surat kuasa, laporan evaluasi | Unit Kerja | Surel, pesan instan | Kumpulan soft copy |
| 2 | Memeriksa dan meneruskan berkas ke Biro PAKLN | Unit Organisasi | Surel dengan surat pengantar | Berkas diterima Biro |
| 3 | Mencocokkan berkas dengan matriks Lampiran C | Biro PAKLN | Manual | Lengkap atau daftar kekurangan |
| 4 | Meminta kekurangan dokumen, lalu menunggu kiriman ulang | Biro PAKLN ke Unit Kerja | Surel, telepon | Berkas susulan |
| 5 | Mendaftar online ke Kemensetneg dan mengajukan ke Kemnaker, Kemenlu, atau Kemenimipas sesuai varian | Biro PAKLN | Kanal masing-masing K/L | SP Setneg, RPTKA, izin tinggal, MERP, atau EPO |
| 6 | Merekap nomor dan tanggal izin | Biro PAKLN | Spreadsheet | Rekap TAWNA |
| 7 | Mengirim dokumen izin ke Unit Organisasi dan Unit Kerja | Biro PAKLN | Surel | Izin diterima pemohon |
| 8 | Mengingat masa tugas, kedaluwarsa izin, dan laporan tahunan | Masing-masing pihak | Kalender pribadi atau tidak ada | Pengajuan perpanjangan/EPO |

## Masalah dan hambatan proses As-Is

Masalah terbesar adalah tidak adanya satu sumber data: status, berkas, dan tenggat tersebar di surel dan lembar kerja, sehingga keterlambatan baru diketahui setelah terjadi.

| No | Masalah | Akibat | Pihak terdampak |
| --- | --- | --- | --- |
| P1 | Daftar dokumen per varian (22 dokumen x 12 varian) dicek manual | Permohonan bolak-balik karena kurang dokumen; SLA tertunda karena hitungan baru dimulai saat lengkap | Unit Kerja, Biro PAKLN |
| P2 | Berkas tersebar di surel, pesan instan, dan folder pribadi | Versi berkas tidak jelas, sulit dicari untuk perpanjangan tahun berikutnya | Semua |
| P3 | Status permohonan tidak terlihat oleh pemohon | Unit Kerja dan Unit Organisasi menanyakan status secara berulang ke Biro PAKLN | Unit Kerja, Unit Organisasi, Biro PAKLN |
| P4 | SLA 16/30/11 hari kerja tidak dihitung secara sistematis | Keterlambatan per tahap K/L tidak terukur | Biro PAKLN, Pimpinan |
| P5 | Masa tugas dan masa berlaku izin (ITAS, Izin Tinggal Dinas, MERP, RPTKA) dipantau manual | Risiko izin kedaluwarsa sebelum perpanjangan diajukan | Unit Kerja, Biro PAKLN |
| P6 | Laporan perkembangan dan evaluasi tahunan tidak terpantau | Perpanjangan tertahan karena laporan evaluasi belum ada | Unit Kerja, Unit Organisasi |
| P7 | Rekap jumlah TAWNA aktif per unit, skema, dan negara disusun manual | Data untuk pimpinan lambat dan rawan selisih | Pimpinan, Biro PAKLN |
| P8 | Tidak ada jejak audit keputusan dan perubahan data | Sulit menelusuri siapa mengubah apa dan kapan | Biro PAKLN, pengawas internal |
| P9 | Data pribadi TAWNA (paspor, rekening, KTP penjamin) beredar lewat kanal tidak terkendali | Risiko kebocoran data pribadi | Semua |

Daftar ini berbasis asumsi As-Is di atas dan perlu dikonfirmasi dalam wawancara dengan Biro PAKLN dan 1 sampai 2 Unit Organisasi.

## Proses To-Be

Dengan aplikasi, setiap permohonan menjadi satu catatan dengan status yang dilihat semua pengguna internal, dan sistem mengerjakan pemeriksaan dokumen, hitung SLA, notifikasi, serta pengingat.

![alur To-Be · 4 lajur, 2 keputusan](../diagram/01-alur-to-be.png)

| No | Langkah | Pelaku | Dukungan aplikasi | Status setelahnya |
| --- | --- | --- | --- | --- |
| 1 | Memilih TAWNA dan penugasan (atau membuat baru), memilih jenis permohonan dan skema. Bila Unit Organisasi yang mengajukan, Unit Organisasi juga menetapkan Unit Kerja penugasan | Unit Kerja atau Unit Organisasi | Sistem menentukan varian (A.1 sampai C.4) dan daftar dokumen wajib/opsional | Draf |
| 2 | Mengunggah dokumen dan mengirim | Unit Kerja atau Unit Organisasi | Tombol kirim terkunci bila dokumen wajib kosong | Menunggu persetujuan Unor (pengaju Unit Kerja) atau Menunggu verifikasi Biro (pengaju Unor) |
| 3 | Menyetujui atau mengembalikan dengan catatan (hanya untuk permohonan yang diajukan Unit Kerja) | Unit Organisasi | Notifikasi ke Unit Kerja bila dikembalikan | Diajukan ke Biro / Dikembalikan Unor |
| 4 | Memverifikasi tiap dokumen (sesuai / perlu perbaikan) | Biro PAKLN | Daftar periksa per dokumen; tanggal Lengkap tercatat otomatis | Lengkap / Dikembalikan Biro |
| 5 | Berkoordinasi dengan K/L di luar sistem, lalu mencatat tiap tahap: tanggal ajuan, nomor registrasi, hasil, nomor izin, masa berlaku, berkas | Biro PAKLN | Tahap berikutnya terbuka setelah tahap sebelumnya selesai; SLA per tahap dan total dihitung dalam hari kerja | Diproses K/L |
| 6 | Menutup permohonan | Biro PAKLN | Izin masuk register penugasan; notifikasi ke Unit Kerja dan Unit Organisasi | Selesai |
| 7 | Pemantauan berkala | Sistem | Pengingat masa tugas dan izin (default H-90/H-60/H-30), pengingat laporan tahunan | - |
| 8 | Mengunggah laporan perkembangan TAWNA dan mengisi laporan evaluasi | Unit Kerja, disahkan Unit Organisasi | Laporan evaluasi menjadi dokumen wajib permohonan Perpanjangan dan EPO | - |

## Analisis kesenjangan As-Is vs To-Be

Setiap masalah P1 sampai P9 punya satu fitur To-Be yang menutupnya. Kode fitur (F-xx) dirujuk di SKPL.

| Aspek | As-Is | To-Be | Fitur | Menutup |
| --- | --- | --- | --- | --- |
| Kelengkapan dokumen | Cek manual ke Lampiran C | Daftar wajib/opsional otomatis per varian; kirim terkunci bila wajib kosong | F-03 Permohonan, F-10 Master syarat dokumen | P1 |
| Penyimpanan berkas | Surel, pesan, folder pribadi | Repositori berkas terpusat dengan versi dan hak akses | F-04 Manajemen berkas | P2, P9 |
| Transparansi status | Tanya ke Biro PAKLN | Status dan riwayat terlihat oleh Unit Kerja dan Unit Organisasi, plus notifikasi | F-05 Alur kerja, F-08 Notifikasi | P3 |
| SLA | Tidak terukur | Hitung hari kerja sejak Lengkap, batas SLA, penanda terlambat per tahap | F-06 Pelacakan K/L, F-07 SLA | P4 |
| Pemantauan izin dan masa tugas | Manual | Register izin dengan tanggal kedaluwarsa dan pengingat H-90/H-60/H-30 (dapat diatur) | F-02 Register penugasan, F-07 Pengingat | P5 |
| Laporan tahunan | Tidak terpantau | Unggah laporan perkembangan dan isi laporan evaluasi, dengan pengingat | F-09 Pelaporan | P6 |
| Rekap pimpinan | Disusun manual | Dasbor dan ekspor rekap | F-11 Dasbor dan rekap | P7 |
| Jejak audit | Tidak ada | Log setiap perubahan status dan data | F-12 Audit | P8 |
| Keamanan data pribadi | Kanal tidak terkendali | Akses berbasis peran dan unit, enkripsi berkas, HTTPS | F-01 Pengguna dan hak akses, F-04 | P9 |

**Yang tidak berubah.** Urutan tahap bisnis, kewenangan persetujuan, koordinasi dengan K/L mitra dan TAWNA, serta pendaftaran online SP Setneg di sistem Kemensetneg.

## Dampak perubahan per peran dan indikator keberhasilan

| Peran | Sebelum | Sesudah | Kebutuhan adaptasi |
| --- | --- | --- | --- |
| Unit Kerja | Mengirim berkas lewat surel, menanyakan status | Mengisi formulir, mengunggah berkas, melihat status sendiri, menerima pengingat | Pelatihan pengisian permohonan; akun per operator |
| Unit Organisasi | Meneruskan surel, sulit memantau semua unit kerja | Menyetujui atau mengembalikan di aplikasi, atau mengajukan sendiri sambil menugaskan Unit Kerja; memantau semua TAWNA di unornya | Pelatihan persetujuan dan dasbor unor |
| Biro PAKLN | Memeriksa berkas manual, rekap di lembar kerja | Verifikasi dengan daftar periksa otomatis, mencatat tahap K/L, SLA dihitung sistem | Migrasi data TAWNA aktif; SOP pencatatan tahap K/L |
| Pimpinan | Meminta rekap ke Biro PAKLN | Membuka dasbor kapan saja | Akses baca saja |
| Admin | Tidak ada | Mengelola pengguna, data master, matriks syarat, hari libur, pengingat | Penunjukan admin di Biro PAKLN |

**Indikator keberhasilan (target usulan, 6 bulan setelah operasi).**

- 100% permohonan baru diajukan melalui aplikasi.
- Permohonan dikembalikan karena tidak lengkap turun minimal 50% dibanding baseline.
- Minimal 90% permohonan selesai dalam SLA (16/30/11 HK).
- Tidak ada izin TAWNA aktif yang kedaluwarsa tanpa pengajuan perpanjangan atau EPO.
- 100% TAWNA aktif memiliki laporan evaluasi tahunan.

Baseline untuk angka kedua dan ketiga perlu diambil dari rekap Biro PAKLN tahun 2025 sampai 2026 sebelum aplikasi berjalan.
