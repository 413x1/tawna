<?php

namespace App\Jobs;

use App\Mail\NotifikasiMail;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class KirimSurelNotifikasi implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(public int $notifikasiId) {}

    public function handle(): void
    {
        $n = Notifikasi::find($this->notifikasiId);
        if (! $n || $n->surel_terkirim_at) {
            return;
        }
        $u = User::find($n->pengguna_id);
        if (! $u) {
            return;
        }
        Mail::to($u->email)->send(new NotifikasiMail($n));
        $n->update(['surel_terkirim_at' => now()]);
    }
}
