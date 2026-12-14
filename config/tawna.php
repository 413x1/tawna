<?php

return [
    /* Zona waktu tampilan dan perhitungan "hari ini" (data disimpan UTC). */
    'zona' => env('TAWNA_ZONA', 'Asia/Jakarta'),

    /* Disk penyimpanan berkas: 'berkas_lokal' (dev) atau 'berkas_s3' (Garage, produksi). */
    'disk_berkas' => env('TAWNA_DISK_BERKAS', 'berkas_lokal'),

    /* Batas ukuran unggahan dalam KB (KF-04.01, default 10 MB). */
    'maks_unggah_kb' => (int) env('TAWNA_MAKS_UNGGAH_KB', 10240),

    /* OTP surel setelah kata sandi (KF-01.01). */
    'otp_aktif' => (bool) env('TAWNA_OTP_AKTIF', true),
    'otp_menit' => 10,

    /* Pemindaian ClamAV (KF-04.04, prioritas S). */
    'clamav' => [
        'aktif' => (bool) env('CLAMAV_AKTIF', false),
        'host' => env('CLAMAV_HOST', '127.0.0.1'),
        'port' => (int) env('CLAMAV_PORT', 3310),
    ],

    /* Ambang indikator SLA "mendekati batas" (sisa HK kurang dari nilai ini). */
    'sla_mendekati_hk' => 3,

    /* Jam penjadwal pengingat harian (WIB). */
    'jam_pengingat' => '06:00',
];
