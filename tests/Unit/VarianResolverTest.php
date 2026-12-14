<?php

namespace Tests\Unit;

use App\Enums\JenisPermohonan;
use App\Services\VarianResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** DPPL 6.1, KF-03.02, BR-03. */
class VarianResolverTest extends TestCase
{
    public static function kasus(): array
    {
        return [
            'G2G dinas' => [JenisPermohonan::BARU, 'G2G', false, 'DINAS', 'A.1'],
            'JICA dinas' => [JenisPermohonan::BARU, 'G2G', true, 'DINAS', 'A.2'],
            'JICA paspor umum tetap Kemenlu' => [JenisPermohonan::PERPANJANGAN, 'G2G', true, 'UMUM', 'B.2'],
            'G2G umum' => [JenisPermohonan::PERPANJANGAN, 'G2G', false, 'UMUM', 'B.3'],
            'B2G' => [JenisPermohonan::EPO, 'B2G', false, 'UMUM', 'C.4'],
            'B2G mengalahkan JICA' => [JenisPermohonan::BARU, 'B2G', true, 'DINAS', 'A.4'],
            'EPO dinas' => [JenisPermohonan::EPO, 'G2G', false, 'DINAS', 'C.1'],
        ];
    }

    #[DataProvider('kasus')]
    public function test_varian_ditentukan_dari_jenis_skema_dan_paspor(JenisPermohonan $j, string $skema, bool $jica, string $paspor, string $harap): void
    {
        $this->assertSame($harap, (new VarianResolver)->tentukan($j, $skema, $jica, $paspor));
    }
}
