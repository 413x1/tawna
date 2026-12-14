<?php

namespace App\Events;

use App\Enums\StatusPermohonan;
use App\Models\Permohonan;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class PermohonanStatusChanged
{
    use Dispatchable;

    public function __construct(
        public Permohonan $permohonan,
        public string $kode,
        public StatusPermohonan $dari,
        public StatusPermohonan $ke,
        public User $oleh,
        public ?string $catatan = null,
    ) {}
}
