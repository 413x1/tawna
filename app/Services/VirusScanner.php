<?php

namespace App\Services;

use RuntimeException;

/**
 * Klien clamd minimal (perintah INSTREAM) untuk KF-04.04.
 */
class VirusScanner
{
    /** @return bool true bila bersih */
    public function pindai($stream): bool
    {
        $sock = @fsockopen(config('tawna.clamav.host'), config('tawna.clamav.port'), $errno, $errstr, 5);
        if (! $sock) {
            throw new RuntimeException("ClamAV tidak dapat dihubungi: {$errstr}");
        }
        fwrite($sock, "zINSTREAM\0");
        while (! feof($stream)) {
            $chunk = fread($stream, 8192);
            if ($chunk === '' || $chunk === false) {
                break;
            }
            fwrite($sock, pack('N', strlen($chunk)).$chunk);
        }
        fwrite($sock, pack('N', 0));
        $hasil = trim((string) fgets($sock));
        fclose($sock);

        return str_ends_with(rtrim($hasil, "\0"), 'OK');
    }
}
