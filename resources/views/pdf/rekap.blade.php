<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $judul }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111827; }
    h1 { font-size: 15px; margin: 0 0 2px; }
    .sub { color: #4b5563; margin-bottom: 10px; }
    .kartu { display: inline-block; border: 1px solid #d1d5db; border-radius: 4px; padding: 6px 10px; margin-right: 6px; }
    .kartu b { font-size: 14px; display: block; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #f3f4f6; text-align: left; font-size: 8px; text-transform: uppercase; }
    th, td { border: 1px solid #e5e7eb; padding: 4px 5px; }
    table.kop { margin: 0 0 10px; } table.kop td { border: 0; padding: 0; vertical-align: middle; }
    .kaki { margin-top: 12px; color: #6b7280; font-size: 8px; }
</style>
</head>
<body>
    <table class="kop"><tr>
        <td style="width:40px"><img src="{{ public_path('images/logopu.png') }}" alt="" style="width:34px;height:34px"></td>
        <td><h1>{{ $judul }}</h1>
    <div class="sub">Aplikasi TAWNA · Kementerian Pekerjaan Umum · dicetak {{ $waktu->format('d-m-Y H:i') }} WIB oleh {{ $pengguna->nama }} ({{ $pengguna->uraianPeran() }})</div></td>
    </tr></table>
    <div>
        <span class="kartu">TAWNA aktif<b>{{ $ringkasan['tawna_aktif'] }}</b></span>
        <span class="kartu">Permohonan berjalan<b>{{ $ringkasan['permohonan_berjalan'] }}</b></span>
        <span class="kartu">Terlambat SLA<b>{{ $ringkasan['terlambat_sla'] }}</b></span>
        <span class="kartu">Izin/masa tugas berakhir &le; 90 hari<b>{{ $ringkasan['berakhir_90'] }}</b></span>
    </div>
    <table>
        <thead><tr><th>No</th>@foreach ($kolom as $k)<th>{{ $k }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($baris as $i => $b)
            <tr><td>{{ $i + 1 }}</td>@foreach ($b as $sel)<td>{{ $sel }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($kolom) + 1 }}">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="kaki">Dokumen ini memuat data pribadi yang dilindungi UU 27/2022. Jangan disebarluaskan di luar keperluan kedinasan.</div>
</body>
</html>
