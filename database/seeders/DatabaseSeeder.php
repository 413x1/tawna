<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Referensi selalu diisi. Data contoh hanya di lingkungan lokal/testing atau bila TAWNA_SEED_DEMO=true.
     */
    public function run(): void
    {
        $this->call(ReferensiSeeder::class);

        if (app()->environment('local', 'testing') || env('TAWNA_SEED_DEMO')) {
            $this->call(DemoSeeder::class);
        }
    }
}
