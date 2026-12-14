<?php

namespace App\Listeners;

use App\Events\PermohonanStatusChanged;
use App\Services\NotifikasiService;

/**
 * Notifikasi ke pihak yang perlu bertindak pada setiap perubahan status (KF-08.01).
 */
class KirimNotifikasiPermohonan
{
    public function __construct(private NotifikasiService $notif) {}

    public function handle(PermohonanStatusChanged $e): void
    {
        $p = $e->permohonan->loadMissing('penugasan.unitKerja', 'penugasan.tawna');
        $uk = $p->penugasan->unit_kerja_id;
        $unor = $p->penugasan->unitKerja->unit_organisasi_id;
        $nomor = $p->nomorTampil();
        $nama = $p->penugasan->tawna->nama_lengkap;
        $tautan = '/permohonan/'.$p->id;
        $pengaju = fn () => $p->jalur_pengajuan === 'UNOR' ? $this->notif->verifikatorUnor($unor) : $this->notif->operatorUk($uk);
        $pihakUnit = fn () => $this->notif->operatorUk($uk)->merge($this->notif->verifikatorUnor($unor));
        $catatan = $e->catatan ? " Catatan: {$e->catatan}" : '';

        [$penerima, $judul, $isi] = match ($e->kode) {
            'T1', 'T5' => [$this->notif->verifikatorUnor($unor), "Permohonan {$nomor} menunggu persetujuan",
                "Permohonan untuk {$nama} diajukan Unit Kerja dan menunggu persetujuan Unit Organisasi."],
            'T3', 'T9' => [$this->notif->operatorBiro(), "Permohonan {$nomor} menunggu verifikasi",
                "Permohonan untuk {$nama} siap diverifikasi Biro PAKLN."],
            'T14' => [$this->notif->operatorBiro()->merge($this->notif->operatorUk($uk)), "Permohonan {$nomor} diajukan Unit Organisasi",
                "Permohonan untuk {$nama} diajukan Unit Organisasi dan langsung masuk verifikasi Biro PAKLN."],
            'T4' => [$this->notif->operatorUk($uk), "Permohonan {$nomor} dikembalikan Unor",
                "Permohonan untuk {$nama} dikembalikan Unit Organisasi.{$catatan}"],
            'T8' => [$pengaju(), "Permohonan {$nomor} dikembalikan Biro",
                "Ada dokumen yang perlu diperbaiki pada permohonan {$nama}.{$catatan}"],
            'T7' => [$pihakUnit(), "Permohonan {$nomor} dinyatakan lengkap",
                "Dokumen lengkap; permohonan {$nama} diproses K/L. Batas SLA {$p->sla_batas?->format('d-m-Y')}."],
            'T11', 'T13' => [$pihakUnit(), "Permohonan {$nomor} ditolak", "Permohonan untuk {$nama} ditolak.{$catatan}"],
            'T12' => [$pihakUnit(), "Permohonan {$nomor} selesai",
                "Seluruh izin untuk {$nama} sudah terbit dan tercatat di register."],
            default => [collect(), '', ''],
        };

        if ($judul !== '') {
            $this->notif->kirim($penerima, $judul, $isi, $tautan, $e->oleh->id);
        }
    }
}
