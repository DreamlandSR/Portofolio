<?php

namespace App\Services;

use App\Models\CvFile;
use App\Models\Profile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Pengelolaan file CV: disimpan dengan nama acak di disk privat `local` dan
 * menjaga tepat satu CV aktif bila ada CV (setiap perubahan dalam transaksi).
 */
final class CvService
{
    public const DISK = 'local';

    public const FOLDER = 'cv';

    /** Batas ukuran (KB) untuk validasi upload. */
    public const MAKS_KB = 5 * 1024;

    /**
     * Menyimpan PDF yang sudah tervalidasi dan menjadikannya aktif.
     */
    public function store(UploadedFile $file): CvFile
    {
        $path = $file->storeAs(self::FOLDER, Str::uuid().'.pdf', self::DISK);

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan file CV.');
        }

        try {
            return DB::transaction(function () use ($path, $file): CvFile {
                $cv = CvFile::query()->create([
                    'path' => $path,
                    'size_bytes' => (int) $file->getSize(),
                    'is_active' => false,
                ]);

                $this->jadikanAktif($cv);

                return $cv;
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($path);

            throw $e;
        }
    }

    public function activate(CvFile $cv): void
    {
        DB::transaction(fn () => $this->jadikanAktif($cv));
    }

    /**
     * Menghapus baris dan filenya. Bila yang dihapus sedang aktif, versi
     * terbaru yang tersisa menjadi aktif.
     */
    public function delete(CvFile $cv): void
    {
        DB::transaction(function () use ($cv): void {
            $tadinyaAktif = (bool) CvFile::query()->whereKey($cv->getKey())->lockForUpdate()->value('is_active');
            $cv->delete();

            if ($tadinyaAktif) {
                $pengganti = CvFile::query()->latest('id')->first();
                if ($pengganti !== null) {
                    $this->jadikanAktif($pengganti);
                }
            }
        });

        Storage::disk(self::DISK)->delete($cv->path);
    }

    public function active(): ?CvFile
    {
        return CvFile::query()->where('is_active', true)->latest('id')->first();
    }

    /**
     * Nama file unduhan, mis. `CV-Nama-Pemilik.pdf` (ASCII saja).
     */
    public function downloadName(): string
    {
        $nama = Str::of((string) Profile::query()->value('name'))
            ->ascii()
            ->replaceMatches('/[^A-Za-z0-9]+/', '-')
            ->trim('-')
            ->toString();

        return $nama === '' ? 'CV.pdf' : "CV-{$nama}.pdf";
    }

    /**
     * Dipanggil di dalam transaksi.
     */
    private function jadikanAktif(CvFile $cv): void
    {
        CvFile::query()->whereKeyNot($cv->getKey())->where('is_active', true)->lockForUpdate()->update(['is_active' => false]);

        // Update langsung ke DB: instance yang dioper bisa usang (mis. masih tercatat
        // aktif di memori), sehingga save() biasa akan dilewati karena tidak "dirty".
        CvFile::query()->whereKey($cv->getKey())->update(['is_active' => true]);
        $cv->is_active = true;
        $cv->syncOriginalAttribute('is_active');
    }
}
