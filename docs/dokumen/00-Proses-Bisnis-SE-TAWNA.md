# Dokumen Proses Bisnis SE Sekjen Tenaga Ahli WNA

Dec 11, 2026 · @Muhammad Sholeh

## Pendahuluan

Dokumen ini memetakan proses bisnis penugasan dan perizinan Tenaga Ahli Warga Negara Asing (TAWNA) sesuai Draft SE Sekjen Kementerian Pekerjaan Umum Nomor .../SE/Sj/2026, sebagai dasar perancangan aplikasi web. Seluruh proses berbasis tiga jenis permohonan (Baru, Perpanjangan, EPO) pada empat skema (G to G paspor dinas, G to G Colombo Plan-JICA, G to G paspor umum, B to G paspor umum), sehingga ada 12 varian layanan.

**Tujuan SE.** Menjadi pedoman pejabat/pegawai yang menangani administrasi penugasan dan perizinan TAWNA, serta mewujudkan efisiensi, efektivitas, dan tertib administrasi melalui kejelasan persyaratan, pembakuan mekanisme, prosedur, dan dokumen.

**Ruang lingkup dokumen ini.**

- Pengajuan permohonan oleh Unit Organisasi/Unit Kerja ke Biro Perencanaan Anggaran dan Kerja Sama Luar Negeri (Biro PAKLN).
- Pemrosesan izin bertahap di Kementerian Sekretariat Negara, Kementerian Ketenagakerjaan, Kementerian Luar Negeri, dan Kementerian Imigrasi dan Pemasyarakatan.
- Pemantauan masa tugas, pelaporan perkembangan dan evaluasi tahunan, perpanjangan, dan pengakhiran (EPO).

**Dasar hukum yang dirujuk draft (komentar reviewer).** Peraturan Mensesneg Nomor 15 Tahun 2008, Permenaker Nomor 8 Tahun 2021, dan PP Nomor 40 Tahun 2023. SE ini akan mencabut SE Sekjen PUPR Nomor 2/SE/SJ/2024.

**Sumber.** Draft SE Sekjen Tenaga Ahli Warga Negara Asing.docx (berkas proyek), termasuk Lampiran A (matriks proses), B (alur dan estimasi waktu), dan C (matriks dokumen kelengkapan).

## Istilah dan definisi

| Istilah | Arti (ringkas, sesuai draft SE) | Diterbitkan oleh |
| --- | --- | --- |
| TAWNA | Orang asing yang ditugaskan mitra kerja sama teknik berdasarkan kebutuhan dan permintaan Pemerintah Indonesia | - |
| Kerja Sama Teknik | Bantuan hibah/sumbangan luar negeri di bidang teknik, ilmu pengetahuan, kebudayaan, ekonomi; tidak termasuk kredit dan PMA | - |
| SP Setneg | Surat Persetujuan penugasan TAWNA dari Pemerintah melalui Mensesneg (penugasan atau pengakhiran) | Kemensetneg |
| RPTKA Non-DKPTKA | Rencana penggunaan TKA pada jabatan dan jangka waktu tertentu, tanpa kewajiban dana kompensasi | Kemnaker |
| DKPTKA | Dana kompensasi penggunaan TKA (PNBP); tidak dikenakan untuk TAWNA kerja sama teknik | Kemnaker |
| Visa dan Izin Tinggal Dinas | Izin tinggal bagi pemegang paspor dinas | Kemenlu |
| VITAS dan ITAS | Visa dan Izin Tinggal Terbatas bagi pemegang paspor umum | Kemenimipas |
| MERP | Izin masuk kembali bagi pemegang Izin Tinggal | Kemenlu atau Kemenimipas |
| EPO | Izin keluar Indonesia dan tidak kembali, menandai akhir penugasan | Kemenlu atau Kemenimipas |
| G to G | Kerja sama antarpemerintah | - |
| B to G | Kerja sama badan usaha dengan pemerintah | - |
| Colombo Plan-JICA | Skema G to G khusus JICA; memakai Form A1 dan B1 Colombo Plan, paspor dinas maupun umum | - |

Singkatan dalam dokumen ini: Biro PAKLN (Biro Perencanaan Anggaran dan Kerja Sama Luar Negeri), Kemenimipas (Kementerian Imigrasi dan Pemasyarakatan), HK (hari kerja), KAK (Kerangka Acuan Kerja).

## Aktor dan peran

Pengguna aplikasi hanya pihak internal Kementerian PU: Unit Kerja, Unit Organisasi, Biro PAKLN, dan Pimpinan. TAWNA dan mitra kerja sama (Kemensetneg, Kemnaker, Kemenlu, Kemenimipas, serta mitra/donor) bukan aktor sistem. TAWNA berkoordinasi dengan Unit Kerja/Unit Organisasi di luar sistem, sedangkan mitra kerja sama berkoordinasi dengan Biro PAKLN di luar sistem; hasil koordinasi itu dicatat ke aplikasi oleh pengguna internal.

**Aktor sistem (pengguna aplikasi)**

| Aktor | Tanggung jawab menurut SE | Peran di aplikasi |
| --- | --- | --- |
| Unit Kerja (lokasi penugasan) | Menjamin keberadaan dan kegiatan TAWNA; menerbitkan Surat Pernyataan dan Jaminan, Surat Kuasa; menyusun laporan evaluasi tahunan; mengesahkan laporan perkembangan TAWNA | Pemohon: membuat draf permohonan, mengunggah dokumen dari TAWNA dan mitra/donor, mengunggah laporan perkembangan TAWNA, mengisi laporan evaluasi. Permohonan dari Unit Kerja melewati persetujuan Unit Organisasi |
| Unit Organisasi (Eselon I) | Bertanggung jawab atas penugasan dan perizinan TAWNA di lingkungannya; memantau kepatuhan TAWNA; mengevaluasi dan memutuskan perpanjangan; melengkapi dokumen soft copy ke Biro PAKLN | Penyetuju internal dan pemohon: menyetujui permohonan dari Unit Kerja, atau mengajukan sendiri sekaligus menugaskan Unit Kerja (langsung ke Biro PAKLN tanpa tahap persetujuan); memutuskan perpanjangan atau EPO |
| Biro PAKLN, Setjen | Fasilitasi dan koordinasi dengan Unit Organisasi dan K/L terkait; menerima dokumen; menerima tembusan laporan evaluasi | Verifikator dan operator: cek kelengkapan, mencatat proses dan hasil dari Kemensetneg, Kemnaker, Kemenlu, Kemenimipas |
| Pimpinan (Sekjen / Kepala Biro / pimpinan Unor) | Pemilik kebijakan; menerima laporan | Pemantau: dasbor dan rekap |

**Pihak di luar sistem (bukan pengguna aplikasi)**

| Pihak | Tanggung jawab menurut SE | Berkoordinasi dengan (di luar sistem) | Jejaknya di aplikasi |
| --- | --- | --- | --- |
| TAWNA | Bekerja profesional; mematuhi larangan (politik, komersial, agama, intelijen, penggalangan dana, dan lain-lain); menyusun laporan perkembangan minimal 1 kali per tahun | Unit Kerja / Unit Organisasi | Data dan dokumen TAWNA serta laporan perkembangannya diunggah oleh Unit Kerja atau Unit Organisasi |
| Mitra/Donor (termasuk JICA, badan usaha B to G) | Menugaskan TAWNA; menerbitkan dokumen kerja sama dan surat rekomendasi | Unit Kerja / Unit Organisasi | Dokumen kerja sama dan rekomendasi diunggah oleh Unit Kerja atau Unit Organisasi |
| Kemensetneg | Menerbitkan SP Setneg penugasan atau pengakhiran (pendaftaran online) | Biro PAKLN | Nomor registrasi, nomor dan berkas SP dicatat Biro PAKLN |
| Kemnaker | Mengesahkan RPTKA Non-DKPTKA | Biro PAKLN | Nomor dan berkas RPTKA dicatat Biro PAKLN |
| Kemenlu | Menerbitkan Visa, Izin Tinggal Dinas, MERP, dan EPO untuk paspor dinas dan Colombo Plan-JICA | Biro PAKLN | Nomor, masa berlaku, dan berkas izin dicatat Biro PAKLN |
| Kemenimipas | Menerbitkan VITAS, ITAS, MERP, dan EPO untuk paspor umum | Biro PAKLN | Nomor, masa berlaku, dan berkas izin dicatat Biro PAKLN |

## Peta proses tingkat tinggi

![siklus penugasan TAWNA · baru, perpanjangan, EPO](../diagram/00-siklus-penugasan.png)

Siklus ini berlaku untuk ke-12 varian: permohonan baru dan perpanjangan melewati verifikasi Biro PAKLN lalu izin K/L, evaluasi tahunan Unit Kerja menentukan perpanjangan, dan penugasan ditutup dengan EPO.

## Rincian proses bisnis (to-be)

Setiap permohonan melewati tahap internal yang sama, lalu tahap eksternal yang urutannya ditentukan oleh skema dan jenis paspor. Tahap internal di bawah ini sudah dikonfirmasi sesuai praktik dan sama untuk ke-12 varian; yang membedakan antarvarian hanya dokumen kelengkapan dan urutan izin K/L.

![alur internal permohonan · 4 aktor, 2 keputusan](../diagram/00-alur-internal-permohonan.png)

Permohonan yang ditolak Unit Organisasi atau tidak lengkap di Biro PAKLN kembali ke Unit Kerja; hitungan SLA baru dimulai saat Biro PAKLN menyatakan lengkap.

### Tahap internal (berlaku untuk semua varian)

1. **Penyusunan permohonan.** Unit Kerja memilih jenis permohonan (Baru, Perpanjangan, EPO) dan skema, mengisi data TAWNA dan penugasan, lalu mengunggah dokumen sesuai matriks kelengkapan.
2. **Persetujuan Unit Organisasi.** Unit Organisasi memeriksa dan menyetujui, lalu mengirim permohonan ke Biro PAKLN. Jika ditolak, permohonan kembali ke Unit Kerja dengan catatan.
3. **Verifikasi kelengkapan oleh Biro PAKLN.** Jika lengkap, status menjadi "Lengkap" dan hitungan estimasi waktu dimulai. Jika tidak lengkap, permohonan dikembalikan dengan daftar kekurangan.
4. **Pemrosesan eksternal.** Biro PAKLN mengajukan ke K/L sesuai urutan varian (tabel berikut). Setiap tahap dicatat: tanggal ajuan, nomor registrasi K/L, tanggal terbit, nomor dan berkas hasil.
5. **Penyampaian hasil.** Seluruh dokumen izin terbit dikirim ke Unit Organisasi dan Unit Kerja. Penugasan berstatus Aktif (Baru/Perpanjangan) atau Selesai (EPO).
6. **Pemantauan.** Sistem menghitung akhir masa tugas (1 tahun) dan masa berlaku izin, serta mengingatkan kewajiban laporan tahunan dan keputusan perpanjangan atau EPO.

### Urutan tahap eksternal per varian

| Kode | Jenis dan skema | Tahap 1 | Tahap 2 | Tahap 3 | Estimasi |
| --- | --- | --- | --- | --- | --- |
| A.1 / B.1 | Baru / Perpanjangan, G to G paspor dinas | SP Setneg Penugasan | Visa, Izin Tinggal Dinas, MERP (Kemenlu) | RPTKA Non-DKPTKA (Kemnaker) | 16 HK |
| A.2 / B.2 | Baru / Perpanjangan, G to G Colombo Plan-JICA | SP Setneg Penugasan | Visa, Izin Tinggal Dinas, MERP (Kemenlu) | RPTKA Non-DKPTKA (Kemnaker) | 16 HK |
| A.3 / B.3 | Baru / Perpanjangan, G to G paspor umum | SP Setneg Penugasan | RPTKA Non-DKPTKA (Kemnaker) | VITAS, ITAS, MERP (Kemenimipas) | 30 HK |
| A.4 / B.4 | Baru / Perpanjangan, B to G paspor umum | RPTKA Non-DKPTKA (Kemnaker) | VITAS, ITAS, MERP (Kemenimipas) | - | 11 HK |
| C.1 / C.2 | EPO, G to G paspor dinas / Colombo Plan-JICA | SP Setneg Pengakhiran | EPO (Kemenlu) | - | 11 HK |
| C.3 | EPO, G to G paspor umum | SP Setneg Pengakhiran | EPO (Kemenimipas) | - | 11 HK |
| C.4 | EPO, B to G paspor umum | EPO (Kemenimipas) | - | - | 11 HK |

Skema B to G tidak memerlukan SP Setneg (ditandai X pada Lampiran A). Perpanjangan memakai urutan yang sama dengan permohonan baru, ditambah laporan evaluasi dan dokumen penugasan tahun sebelumnya.

### Proses pendukung

- **Laporan perkembangan TAWNA:** minimal 1 kali per tahun, diketahui dan disahkan pimpinan Unit Kerja.
- **Laporan evaluasi Unit Kerja:** minimal 1 kali per tahun kepada pimpinan Unit Organisasi, tembusan Kepala Biro PAKLN. Isi minimal: nama proyek, lokasi dan jangka waktu; rincian tugas, rencana kerja dan capaian; perkembangan proyek dan hasil kerja sama; alih pengetahuan dan teknologi; saran dan rekomendasi, termasuk justifikasi bila diusulkan perpanjangan.
- **Pemantauan kepatuhan:** Unit Organisasi memantau larangan bagi TAWNA (bagian D angka 4 SE).

## Dokumen persyaratan, input dan output

SE menetapkan 22 jenis dokumen input (soft copy), dan kebutuhannya berbeda per varian. Matriks di bawah diambil dari Lampiran C draft SE: sel kosong berarti wajib (✓), sel berarsir abu-abu berarti tidak dibutuhkan atau opsional (–). Arti arsir ini sudah dikonfirmasi.

| No | Dokumen | A.1 | A.2 | A.3 | A.4 | B.1 | B.2 | B.3 | B.4 | C.1/C.2 | C.3 | C.4 |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | Dokumen Kerja Sama (Grant Agreement, RoD) | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| 2 | Surat Rekomendasi Badan/Negara Donor | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| 3 | Form A1 Colombo Plan | – | ✓ | – | – | – | ✓ | – | – | – | – | – |
| 4 | Form B1 Colombo Plan | – | ✓ | – | – | – | ✓ | – | – | – | – | – |
| 5 | KAK Individu/Proyek | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | – | – | – |
| 6 | Daftar Riwayat Hidup | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | – | – | – |
| 7 | Salinan Paspor | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| 8 | Rencana Kerja | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | – | – | – |
| 9 | Pas Foto 3x4 latar putih | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| 10 | Ijazah pendidikan terakhir | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | – | – | – |
| 11 | Polis asuransi kesehatan | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | – | – | – |
| 12 | Bukti rekening 3 bulan terakhir, saldo min. USD 2.000 | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | – | – | – |
| 13 | Surat Pernyataan dan Jaminan Unit Kerja | – | – | ✓ | ✓ | – | – | ✓ | ✓ | – | ✓ | ✓ |
| 14 | Surat Kuasa Unit Kerja | – | – | ✓ | ✓ | – | – | ✓ | ✓ | – | ✓ | ✓ |
| 15 | Salinan KTP Penjamin | – | – | ✓ | ✓ | – | – | ✓ | ✓ | – | ✓ | ✓ |
| 16 | Laporan Evaluasi Unit Kerja | – | – | – | – | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| 17 | SP Setneg tahun sebelumnya | – | – | – | – | ✓ | ✓ | ✓ | – | ✓ | ✓ | – |
| 18 | RPTKA Non-DKPTKA tahun sebelumnya | – | – | – | – | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| 19 | VITAS, ITAS, MERP tahun sebelumnya (Kemenimipas) | – | – | – | – | – | – | ✓ | ✓ | – | ✓ | ✓ |
| 20 | Visa, Izin Tinggal Dinas, MERP tahun sebelumnya (Kemenlu) | – | – | – | – | ✓ | ✓ | – | – | ✓ | – | – |
| 21 | Tiket pesawat kepulangan | – | – | – | – | – | – | – | – | ✓ | ✓ | ✓ |
| 22 | Boarding pass dan stempel imigrasi (jika sudah keluar Indonesia) | – | – | – | – | – | – | – | – | ✓ | ✓ | ✓ |

Keterangan kode: A = Baru, B = Perpanjangan, C = EPO; angka 1 = G to G paspor dinas, 2 = G to G Colombo Plan-JICA, 3 = G to G paspor umum, 4 = B to G paspor umum.

### Output per tahap

| Tahap | Output | Data yang dicatat di sistem |
| --- | --- | --- |
| Verifikasi Biro PAKLN | Status Lengkap / Dikembalikan | Tanggal lengkap (awal hitung SLA), catatan kekurangan |
| Kemensetneg | SP Setneg Penugasan atau Pengakhiran | Nomor, tanggal, masa berlaku, berkas PDF |
| Kemnaker | Pengesahan RPTKA Non-DKPTKA | Nomor, jabatan, jangka waktu, berkas |
| Kemenlu | Visa, Izin Tinggal Dinas, MERP, atau EPO | Nomor, tanggal terbit, tanggal kedaluwarsa, berkas |
| Kemenimipas | VITAS, ITAS, MERP, atau EPO | Nomor, tanggal terbit, tanggal kedaluwarsa, berkas |
| Laporan tahunan | Laporan perkembangan TAWNA, laporan evaluasi Unit Kerja | Periode, tanggal pengesahan, rekomendasi (lanjut/akhiri) |

## SLA dan tenggat waktu

Estimasi waktu proses dihitung dalam hari kerja (HK) sejak dokumen dinyatakan lengkap, bukan sejak permohonan diajukan. Karena itu tanggal "Lengkap" adalah titik awal SLA yang wajib dicatat sistem.

| Varian | Estimasi proses | Titik awal | Titik akhir (usulan) |
| --- | --- | --- | --- |
| G to G paspor dinas / Colombo Plan-JICA, Baru atau Perpanjangan | 16 HK | Dokumen lengkap | Izin terakhir (RPTKA) terbit |
| G to G paspor umum, Baru atau Perpanjangan | 30 HK | Dokumen lengkap | ITAS dan MERP terbit |
| B to G paspor umum, Baru atau Perpanjangan | 11 HK | Dokumen lengkap | ITAS dan MERP terbit |
| EPO paspor dinas / Colombo Plan-JICA | 11 HK | Dokumen lengkap | EPO terbit |
| EPO paspor umum (G to G dan B to G) | 11 HK | Dokumen lengkap | EPO terbit |

**Tenggat lain yang diatur SE**

- Masa penugasan TAWNA: 1 tahun, dapat diperpanjang berdasarkan evaluasi Unit Organisasi.
- Laporan perkembangan TAWNA dan laporan evaluasi Unit Kerja: minimal 1 kali per tahun.

**Tenggat yang perlu ditetapkan (belum ada di SE)**

- Berapa HK sebelum masa tugas atau izin berakhir permohonan perpanjangan atau EPO harus masuk ke Biro PAKLN. Usulan pengingat sistem: H-90, H-60, H-30.
- Batas waktu Unit Kerja melengkapi dokumen yang dikembalikan.
- Pembagian SLA per tahap (misal Setneg, Kemenlu, Kemnaker) agar keterlambatan bisa dilacak per K/L.
- Kalender hari libur nasional dan cuti bersama untuk menghitung HK.

## Titik persetujuan dan kewenangan

Ada empat titik keputusan internal dan sampai tiga titik keputusan eksternal per siklus penugasan. Keputusan internal dilakukan di aplikasi; keputusan eksternal hanya dicatat hasilnya.

| No | Titik keputusan | Pemutus | Pilihan hasil | Dasar |
| --- | --- | --- | --- | --- |
| 1 | Pengesahan laporan perkembangan TAWNA | Pimpinan Unit Kerja | Disahkan / Revisi | SE bagian F.1 |
| 2 | Evaluasi dan usulan perpanjangan | Pimpinan Unit Organisasi | Perpanjang / Akhiri (EPO) | SE bagian D.7 dan F.2 |
| 3 | Persetujuan pengajuan permohonan | Unit Organisasi | Ajukan ke Biro PAKLN / Kembalikan | SE bagian D.6 dan F.6 |
| 4 | Verifikasi kelengkapan | Biro PAKLN | Lengkap / Dikembalikan | Usulan; diturunkan dari SLA "setelah kelengkapan dokumen terpenuhi" |
| 5 | Surat Persetujuan (penugasan atau pengakhiran) | Kemensetneg | Terbit / Ditolak / Perlu perbaikan | SE bagian D.1 dan F.4 |
| 6 | Pengesahan RPTKA Non-DKPTKA | Kemnaker | Disahkan / Ditolak | SE bagian F.5 |
| 7 | Izin tinggal, MERP, EPO | Kemenlu atau Kemenimipas | Terbit / Ditolak | SE bagian F.5 |

Surat Pernyataan dan Jaminan, Surat Kuasa, dan surat pengantar diunggah sebagai soft file yang sudah ditandatangani, sehingga aplikasi tidak menjalankan alur tanda tangan; persetujuan di aplikasi hanya mencatat keputusan pada titik 3 dan 4.

## Aturan bisnis untuk sistem

Aturan berikut diturunkan langsung dari draft SE dan menjadi validasi atau logika aplikasi. Kode BR dipakai untuk merujuk aturan di spesifikasi dan pengujian.

| Kode | Aturan | Sumber |
| --- | --- | --- |
| BR-01 | Penugasan TAWNA skema G to G wajib memiliki SP Setneg sebelum proses izin lain dimulai. | D.1, D.2, Lampiran A |
| BR-02 | Skema B to G tidak melalui Kemensetneg; proses dimulai dari RPTKA Non-DKPTKA. | Lampiran A |
| BR-03 | Paspor dinas dan Colombo Plan-JICA (termasuk yang berpaspor umum) diproses izin tinggalnya di Kemenlu; paspor umum di luar Colombo Plan-JICA diproses di Kemenimipas. | D.2, F.5 |
| BR-04 | Urutan tahap eksternal mengikuti tabel varian; tahap berikutnya hanya bisa dibuka setelah hasil tahap sebelumnya dicatat. | Lampiran A |
| BR-05 | RPTKA yang diajukan adalah Non-DKPTKA (tanpa dana kompensasi). | F.5 |
| BR-06 | Masa penugasan 1 tahun; perpanjangan hanya bila ada laporan evaluasi Unit Kerja yang memuat justifikasi perpanjangan. | D.7, F.3.e |
| BR-07 | Permohonan Perpanjangan dan EPO wajib melampirkan dokumen penugasan tahun sebelumnya sesuai matriks. | Lampiran A dan C |
| BR-08 | Daftar dokumen wajib ditentukan otomatis dari kombinasi jenis permohonan dan skema (matriks Lampiran C). Permohonan tidak dapat dikirim bila ada dokumen wajib yang kosong; dokumen bertanda – tetap boleh diunggah sebagai opsional. Status wajib/opsional per dokumen dan varian disimpan sebagai data master yang dapat diubah admin tanpa perubahan kode. | F.6, Lampiran C |
| BR-09 | Bukti rekening mencakup minimal 3 bulan terakhir dengan saldo minimal USD 2.000. | F.6.l |
| BR-10 | Pas foto berukuran 3x4 berlatar putih. | F.6.i |
| BR-11 | Boarding pass dan stempel imigrasi hanya wajib pada EPO bila TAWNA sudah keluar Indonesia. | F.6.v |
| BR-12 | Hitungan SLA dimulai pada tanggal dokumen dinyatakan lengkap oleh Biro PAKLN dan dihitung dalam hari kerja. | Lampiran B |
| BR-13 | Laporan perkembangan TAWNA dan laporan evaluasi Unit Kerja wajib minimal 1 kali per tahun; evaluasi ditembuskan ke Kepala Biro PAKLN. | F.1, F.2 |
| BR-14 | Setiap TAWNA terikat pada satu Unit Organisasi dan satu Unit Kerja lokasi penugasan yang bertanggung jawab. | D.5, D.6 |
| BR-15 | Permohonan SP Setneg didaftarkan secara online di sistem Kemensetneg; aplikasi menyimpan nomor registrasi sebagai rujukan. | F.4 |
| BR-16 | Penugasan berakhir dengan EPO; setelah EPO terbit status TAWNA menjadi Selesai dan tidak bisa diperpanjang. | Lampiran A, definisi EPO |

## Implikasi kebutuhan aplikasi web

Aplikasi berperan sebagai sistem pelacakan permohonan dan register TAWNA satu pintu di Biro PAKLN, bukan pengganti sistem K/L eksternal. Modul minimum yang diturunkan dari proses di atas:

1. **Register TAWNA dan penugasan.** Data pribadi, paspor (jenis dinas/umum), skema kerja sama, mitra/donor, proyek, Unit Organisasi, Unit Kerja, masa tugas.
2. **Permohonan.** Formulir per jenis (Baru, Perpanjangan, EPO) dengan daftar dokumen otomatis dari matriks (BR-08), unggah soft copy, dan riwayat versi dokumen.
3. **Alur kerja dan persetujuan.** Status: Draf, Diajukan ke Unit Organisasi, Dikembalikan, Diajukan ke Biro PAKLN, Lengkap, Proses Setneg, Proses Kemenlu/Kemnaker/Kemenimipas, Selesai, Ditolak.
4. **Pelacakan tahap eksternal.** Biro PAKLN mencatat nomor registrasi, tanggal ajuan dan terbit, nomor izin, masa berlaku, dan berkas hasil per tahap; koordinasi dengan K/L tetap berlangsung di luar sistem.
5. **SLA dan pengingat.** Kalkulasi hari kerja sejak Lengkap, indikator terlambat, pengingat masa tugas dan izin akan berakhir, pengingat laporan tahunan.
6. **Pelaporan.** Unggah laporan perkembangan TAWNA (diterima Unit Kerja di luar sistem) dan formulir laporan evaluasi Unit Kerja sesuai format F.3, dengan pengesahan pimpinan.
7. **Dasbor dan rekap.** Jumlah TAWNA aktif per Unit Organisasi, skema, negara/donor; permohonan berjalan dan terlambat; izin yang akan kedaluwarsa.
8. **Pengguna dan hak akses.** Peran Unit Kerja, Unit Organisasi, Biro PAKLN, dan Pimpinan saja (TAWNA dan K/L mitra tidak memiliki akun); jejak audit untuk setiap perubahan status.
9. **Referensi.** Master Unit Organisasi/Unit Kerja, negara, mitra, jenis dokumen, matriks persyaratan, dan SLA yang dapat diubah admin bila SE direvisi.

Data pribadi TAWNA (paspor, rekening, ijazah, KTP penjamin) termasuk data pribadi yang dilindungi, sehingga perlu pembatasan akses per Unit Organisasi dan enkripsi penyimpanan berkas.

## Isu terbuka dan hal yang perlu dikonfirmasi

Hal-hal berikut ditemukan saat memetakan draft SE dan perlu jawaban Biro PAKLN sebelum aplikasi dirancang rinci.

- [x] Selesai: tahap internal sudah dikonfirmasi sama untuk semua varian; perbedaan hanya pada dokumen kelengkapan. Gambar alur Lampiran B tetap perlu disisipkan ke draft SE.
- [x] Selesai: arsir abu-abu pada matriks Lampiran C berarti dokumen tidak dibutuhkan atau opsional.
- [x] Selesai: urutan disengaja. Paspor dinas melalui izin Kemenlu sebelum RPTKA, sedangkan paspor umum melalui RPTKA lebih dulu. Perubahan akan didiskusikan kembali bila ada.
- [x] Selesai: SP Setneg tahun sebelumnya pada B.4 (Perpanjangan B to G) tetap tercantum, tetapi bersifat opsional (matriks diubah menjadi –).
- [x] Selesai: Colombo Plan-JICA, baik paspor dinas maupun umum, tetap diproses di Kemenlu.
- [x] Selesai: Surat Pernyataan, Surat Kuasa, dan KTP Penjamin pada EPO paspor dinas/Colombo Plan-JICA (C.1/C.2) dibuat opsional. Aplikasi harus bisa mengubahnya menjadi wajib lewat pengaturan matriks bila kebijakan berubah.
- [x] Selesai: alur B2G di Lampiran B berlaku untuk Baru dan Perpanjangan karena prosesnya hampir sama (11 HK). Saran redaksi judul untuk draft SE: "Alur Proses Administrasi Penugasan TAWNA B2G Menggunakan Paspor Umum (Baru/Perpanjangan)".
- [x] Selesai (pendekatan disetujui): tenggat resmi pengajuan perpanjangan atau EPO masih TBD; aplikasi menyediakan pengingat yang jaraknya dapat diatur admin (usulan awal H-90, H-60, H-30).
- [x] Selesai: aplikasi tidak mengatur pejabat penandatangan, karena surat dari Unit Kerja dan Unit Organisasi diterima sebagai soft file yang sudah jadi (sudah ditandatangani).
- [x] Selesai: komentar reviewer tentang istilah tambahan (Permensesneg 15/2008) tidak ditindaklanjuti dalam dokumen ini.
