# Diagram Pemodelan Sistem Aplikasi TAWNA (UML dan Flowchart)

Dec 11, 2026 · @Muhammad Sholeh

## Ringkasan

Dokumen ini memuat lima diagram yang memodelkan perilaku Aplikasi TAWNA. Diagram merujuk kebutuhan SKPL (KF-xx.yy), transisi status DPPL (T1 sampai T14), dan tabel pada Perancangan Basis Data.

| No | Diagram | Jenis | Menjawab pertanyaan |
| --- | --- | --- | --- |
| 1 | Use case | UML use case | Siapa melakukan apa di sistem |
| 2 | Pengajuan sampai penutupan | UML activity dengan lajur | Urutan langkah dan keputusan lintas peran |
| 3 | Status permohonan | UML state machine | Status apa saja dan transisi mana yang sah |
| 4 | Kirim dan nyatakan lengkap | UML sequence | Bagaimana komponen bekerja sama dalam satu aksi |
| 5 | Penjadwal pengingat | Flowchart | Logika pengingat harian |

Diagram kelas tidak dibuat terpisah karena struktur data sudah dimodelkan pada ERD; kelas layanan tercantum di DPPL bagian 4.

## 1. Use case diagram

Ada 15 use case (14 digambar, ditambah Login) untuk lima aktor manusia dan satu aktor sistem (Penjadwal). TAWNA dan K/L mitra tidak muncul karena bukan pengguna sistem. Use case biru adalah inti alur permohonan.

![use case diagram · 6 aktor, 14 use case](../diagram/05-use-case.png)

Agar diagram tetap terbaca, beberapa asosiasi tidak digambar: Login (UC01) dipakai semua aktor; Lihat dasbor (UC11) juga dipakai Operator UK, Verifikator Unor, dan Operator Biro; Lihat log audit (UC14) juga dipakai Operator Biro.

| Kode | Use case | Aktor | Kebutuhan SKPL | Ringkasan skenario utama |
| --- | --- | --- | --- | --- |
| UC01 | Login | Semua | KF-01.01, KF-01.04 | Masuk lewat SSO atau akun lokal + OTP; sistem memuat peran dan cakupan unit |
| UC02 | Kelola TAWNA dan penugasan | Operator UK, Verifikator Unor | KF-02.01 sampai KF-02.06 | Tambah/ubah TAWNA, cek duplikasi paspor, catat penugasan; Verifikator Unor dapat menugaskan Unit Kerja di unornya |
| UC03 | Buat dan kirim permohonan | Operator UK, Verifikator Unor | KF-03.01 sampai KF-03.08 | Pilih penugasan dan jenis, sistem menentukan varian dan daftar dokumen, kirim (T1/T5/T9); bila diajukan Verifikator Unor langsung ke Biro (T14) |
| UC04 | Unggah dokumen | Operator UK, Verifikator Unor | KF-04.01 sampai KF-04.04 | Bagian dari UC03 (include); unggah atau ganti versi berkas |
| UC05 | Unggah laporan tahunan | Operator UK | KF-09.01, KF-09.02 | Unggah laporan perkembangan, isi laporan evaluasi |
| UC06 | Setujui / kembalikan permohonan | Verifikator Unor | KF-05.02 | T3 atau T4 dengan catatan |
| UC07 | Terima laporan evaluasi | Verifikator Unor | KF-09.03 | Tandai diterima; Biro mendapat tembusan |
| UC08 | Verifikasi dokumen | Operator Biro | KF-05.03 sampai KF-05.05 | Tandai tiap dokumen, lalu T7 (lengkap) atau T8 (kembalikan) |
| UC09 | Catat tahap K/L | Operator Biro | KF-06.01 sampai KF-06.03 | Isi data ajuan dan hasil per tahap berurutan |
| UC10 | Tutup / tolak permohonan | Operator Biro | KF-06.04, KF-05.06 | T12 (selesai) atau T11/T13 (tolak) |
| UC11 | Lihat dasbor dan rekap | Semua kecuali Admin | KF-11.01 sampai KF-11.05 | Lihat ringkasan sesuai cakupan, ekspor Excel/PDF |
| UC12 | Kelola master dan matriks | Admin | KF-10.01 sampai KF-10.07 | Ubah data master, syarat dokumen, tahap, SLA, hari libur, pengingat |
| UC13 | Kelola pengguna | Admin | KF-01.02 | Buat, ubah, nonaktifkan akun dan peran |
| UC14 | Lihat log audit | Admin, Operator Biro | KF-12.02 | Cari log per pengguna, entitas, waktu |
| UC15 | Kirim pengingat | Penjadwal | KF-07.04, KF-07.05 | Lihat flowchart bagian 5 |

## 2. Activity diagram: pengajuan sampai penutupan

Permohonan melewati tiga keputusan sebelum Lengkap (dua bila diajukan Unor), lalu berulang per tahap K/L (1 sampai 3 kali sesuai varian). Setiap penolakan sebelum Lengkap kembali ke langkah unggah dokumen.

![activity diagram · 3 lajur, 6 keputusan](../diagram/05-activity.png)

- Kiriman ulang setelah dikembalikan Unor masuk lagi ke Unor (T5); setelah dikembalikan Biro langsung ke Biro tanpa Unor (T9).
- Lajur pertama dikerjakan pengaju: Operator UK, atau Verifikator Unor yang sekaligus menugaskan Unit Kerja. Permohonan dari Unor tidak melewati keputusan Disetujui Unor? dan langsung ke verifikasi Biro (T14).
- Keputusan Wajib lengkap? diperiksa sistem; tombol kirim tidak aktif selama ada dokumen wajib kosong (KF-03.04).
- Tahap K/L dikerjakan di luar sistem; Operator Biro hanya mencatat ajuan dan hasilnya.

## 3. State machine diagram: status permohonan

Permohonan memiliki sembilan status; tiga di antaranya akhir (Selesai, Ditolak, Dibatalkan). Pembatalan hanya bisa dilakukan pengaju (Operator UK atau Verifikator Unor) sebelum Lengkap.

![state machine permohonan · 9 status, 14 transisi](../diagram/05-state-machine.png)

| Kode | Transisi | Pelaku |
| --- | --- | --- |
| T1 | Draf ke Menunggu Unor (kirim) | Operator UK |
| T2 | Draf ke Dibatalkan | Pengaju (Operator UK atau Verifikator Unor) |
| T3 | Menunggu Unor ke Menunggu verifikasi (setujui) | Verifikator Unor |
| T4 | Menunggu Unor ke Dikembalikan Unor | Verifikator Unor |
| T5 | Dikembalikan Unor ke Menunggu Unor (kirim ulang) | Operator UK |
| T6 | Dikembalikan Unor ke Dibatalkan | Operator UK |
| T7 | Menunggu verifikasi ke Diproses K/L (nyatakan lengkap) | Operator Biro |
| T8 | Menunggu verifikasi ke Dikembalikan Biro | Operator Biro |
| T9 | Dikembalikan Biro ke Menunggu verifikasi (kirim ulang) | Pengaju (Operator UK atau Verifikator Unor) |
| T10 | Dikembalikan Biro ke Dibatalkan | Pengaju (Operator UK atau Verifikator Unor) |
| T11 | Menunggu verifikasi ke Ditolak | Operator Biro |
| T12 | Diproses K/L ke Selesai (tutup) | Operator Biro |
| T13 | Diproses K/L ke Ditolak (ditolak K/L) | Operator Biro |
| T14 | Draf ke Menunggu verifikasi (kirim, jalur Unor) | Verifikator Unor |

## 4. Sequence diagram: nyatakan lengkap (T7)

Aksi Nyatakan lengkap adalah transisi dengan efek terbanyak: memvalidasi dokumen, menghitung batas SLA, membuat baris tahap K/L, dan memicu notifikasi, semuanya dalam satu transaksi basis data.

![sequence diagram T7 · 7 partisipan, 15 pesan](../diagram/05-sequence-t7.png)

Aksi lain (kirim T1, setujui T3, tutup T12) mengikuti pola yang sama: Controller memanggil WorkflowService.jalankan(kode), WorkflowService memvalidasi syarat transisi, menulis status dan riwayat dalam satu transaksi, lalu menerbitkan event StatusChanged yang diproses worker antrean untuk notifikasi dan surel.

## 5. Flowchart: penjadwal pengingat harian

Penjadwal berjalan setiap hari pukul 06.00 WIB. Untuk setiap penugasan aktif dan izin aktif, pengingat dikirim saat memasuki ambang 90, 60, dan 30 hari sebelum berakhir, sekali per ambang, dan dilewati bila permohonan Perpanjangan atau EPO sudah berjalan.

![flowchart penjadwal pengingat · 4 keputusan, 1 perulangan](../diagram/05-flowchart-pengingat.png)

- Sisa hari dihitung dengan hari kalender (bukan hari kerja), karena masa tugas dan masa berlaku izin dinyatakan dalam tanggal kalender.
- Penerima: Operator UK dan Verifikator Unor pemilik penugasan, tembusan Operator Biro (KF-07.04).
- Kondisi ambang memakai sisa hari kurang dari atau sama dengan ambang (90, 60, 30) yang belum terkirim, sehingga bila penjadwal gagal satu hari, ambang itu tetap terkirim keesokan harinya.
