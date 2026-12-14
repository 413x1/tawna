<?php

namespace App\Jobs;

use App\Models\Berkas;
use App\Services\BerkasService;
use App\Services\VirusScanner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PindaiBerkas implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $berkasId) {}

    public function handle(BerkasService $berkas, VirusScanner $scanner): void
    {
        $b = Berkas::find($this->berkasId);
        if (! $b) {
            return;
        }
        $stream = $berkas->disk()->readStream($b->path_objek);
        $bersih = $scanner->pindai($stream);
        $b->update(['status_pindai' => $bersih ? 'BERSIH' : 'TERINFEKSI']);
    }
}
