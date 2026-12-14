<?php

namespace App\Services;

use App\Enums\Peran;
use App\Jobs\PindaiBerkas;
use App\Models\Berkas;
use App\Models\DokumenPermohonan;
use App\Models\Izin;
use App\Models\Laporan;
use App\Models\Penugasan;
use App\Models\TahapPermohonan;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Manajemen berkas (F-04): simpan dengan versi, validasi tipe, unduh sesuai cakupan.
 * Basis data hanya menyimpan metadata; objek berada di disk berkas (Garage di produksi).
 */
class BerkasService
{
    public const MIME_DIIZINKAN = ['application/pdf', 'image/jpeg', 'image/png'];

    public function __construct(private AuditLogger $audit) {}

    public function disk(): Filesystem
    {
        return Storage::disk(config('tawna.disk_berkas'));
    }

    /** Aturan validasi unggahan untuk dipakai FormRequest/controller. */
    public static function aturan(bool $wajib = true): array
    {
        return [$wajib ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png',
            'mimetypes:'.implode(',', self::MIME_DIIZINKAN), 'max:'.config('tawna.maks_unggah_kb')];
    }

    public function simpan(UploadedFile $file, User $oleh, ?Berkas $sebelumnya = null): Berkas
    {
        $mime = $file->getMimeType();
        if (! in_array($mime, self::MIME_DIIZINKAN, true)) {
            throw ValidationException::withMessages(['berkas' => 'Format berkas harus PDF, JPG, atau PNG.']);
        }

        $uuid = (string) Str::uuid();
        $path = now()->format('Y/m').'/'.$uuid;
        $this->disk()->putFileAs(dirname($path), $file, basename($path));

        $berkas = Berkas::create([
            'uuid' => $uuid,
            'nama_asli' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime' => $mime,
            'ukuran_byte' => $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()),
            'path_objek' => $path,
            'berkas_sebelumnya_id' => $sebelumnya?->id,
            'status_pindai' => 'BELUM',
            'diunggah_oleh' => $oleh->id,
        ]);

        if (config('tawna.clamav.aktif')) {
            PindaiBerkas::dispatch($berkas->id);
        }

        return $berkas;
    }

    public function unduh(Berkas $berkas, bool $inline = true): StreamedResponse
    {
        if ($berkas->status_pindai === 'TERINFEKSI') {
            abort(403, 'Berkas terdeteksi malware dan diblokir.');
        }

        $this->audit->catat('UNDUH_BERKAS', 'berkas', $berkas->id, null, ['nama' => $berkas->nama_asli]);

        $disposisi = $inline ? 'inline' : 'attachment';

        return $this->disk()->response($berkas->path_objek, $berkas->nama_asli, [
            'Content-Type' => $berkas->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $disposisi);
    }

    /**
     * Pemeriksaan akses: Biro dan Pimpinan semua berkas; Operator UK dan Verifikator Unor hanya berkas
     * yang terkait penugasan dalam cakupannya; Admin tidak (matriks hak akses SKPL).
     */
    public function bolehAkses(User $u, Berkas $berkas): bool
    {
        if ($u->adalah(Peran::OPERATOR_BIRO, Peran::PIMPINAN)) {
            return true;
        }
        if (! $u->pengaju()) {
            return false;
        }

        $ids = $this->rantaiId($berkas);
        $penugasanIds = collect()
            ->merge(DokumenPermohonan::whereIn('berkas_id', $ids)->with('permohonan:id,penugasan_id')->get()
                ->pluck('permohonan.penugasan_id'))
            ->merge(TahapPermohonan::whereIn('berkas_id', $ids)->with('permohonan:id,penugasan_id')->get()
                ->pluck('permohonan.penugasan_id'))
            ->merge(Izin::whereIn('berkas_id', $ids)->pluck('penugasan_id'))
            ->merge(Laporan::whereIn('berkas_id', $ids)->pluck('penugasan_id'))
            ->filter()->unique();

        if ($penugasanIds->isEmpty()) {
            // Berkas belum terpasang di mana pun: hanya pengunggahnya.
            return $berkas->diunggah_oleh === $u->id;
        }

        return Penugasan::dalamCakupan($u)->whereIn('id', $penugasanIds)->exists();
    }

    /** Id berkas ini dan semua versi penerusnya (versi lama dirujuk lewat versi terbaru). */
    private function rantaiId(Berkas $berkas): array
    {
        $ids = [$berkas->id];
        $cur = $berkas->id;
        for ($i = 0; $i < 50; $i++) {
            $next = Berkas::where('berkas_sebelumnya_id', $cur)->value('id');
            if (! $next) {
                break;
            }
            $ids[] = $cur = $next;
        }

        return $ids;
    }
}
