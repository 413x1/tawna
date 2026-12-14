{{ $notifikasi->judul }}

{{ $notifikasi->isi }}

@if ($notifikasi->tautan)
Buka: {{ url($notifikasi->tautan) }}
@endif

--
Aplikasi TAWNA · Kementerian Pekerjaan Umum
Surel ini dikirim otomatis, mohon tidak dibalas.
