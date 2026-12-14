<?php

namespace App\Models;

use App\Enums\StatusPermohonan;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\DalamCakupan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permohonan extends Model
{
    use Auditable, DalamCakupan;

    protected $table = 'permohonan';

    protected $guarded = ['id', 'slot_aktif'];

    protected function casts(): array
    {
        return [
            'status' => StatusPermohonan::class,
            'tgl_dikirim' => 'datetime',
            'tgl_disetujui_unor' => 'datetime',
            'tgl_lengkap' => 'date:Y-m-d',
            'sla_batas' => 'date:Y-m-d',
            'tgl_selesai' => 'datetime',
            'sudah_keluar_indonesia' => 'boolean',
        ];
    }

    protected function cakupanRelasi(): ?string
    {
        return 'penugasan';
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class);
    }

    public function varian(): BelongsTo
    {
        return $this->belongsTo(VarianLayanan::class, 'varian_kode', 'kode');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenPermohonan::class);
    }

    public function tahap(): HasMany
    {
        return $this->hasMany(TahapPermohonan::class)->orderBy('urutan');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class)->orderBy('created_at')->orderBy('id');
    }

    public function nomorTampil(): string
    {
        return $this->nomor ?? 'Draf #'.$this->id;
    }
}
