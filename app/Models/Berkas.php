<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Berkas extends Model
{
    protected $table = 'berkas';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $hidden = ['path_objek'];

    public function sebelumnya(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_sebelumnya_id');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    /** Nomor versi = panjang rantai berkas_sebelumnya_id + 1. */
    public function versi(): int
    {
        $n = 1;
        $b = $this;
        while ($b->berkas_sebelumnya_id && $n < 100) {
            $b = $b->sebelumnya;
            $n++;
        }

        return $n;
    }

    public function ringkas(): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama_asli,
            'ukuran' => $this->ukuran_byte,
            'mime' => $this->mime,
            'status_pindai' => $this->status_pindai,
            'versi' => $this->versi(),
            'diunggah' => $this->created_at?->toIso8601String(),
        ];
    }
}
