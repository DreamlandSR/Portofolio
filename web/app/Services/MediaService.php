<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Models\Media;
use App\Services\Data\OptimizedImage;
use App\Services\Exceptions\MediaUploadFailed;
use App\Services\Exceptions\ServiceRejected;
use App\Services\Exceptions\ServiceUnavailable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * SATU-SATUNYA jalur unggah gambar (web/AGENTS.md): optimasi di service Rust →
 * simpan WebP full + thumb bernama UUID di disk `public` → baris `Media`.
 *
 * Panggilan service dilakukan sebelum menulis apa pun, sehingga kegagalan service
 * tidak meninggalkan file atau baris. Bila pembuatan baris gagal, file yang sudah
 * tertulis dihapus kembali.
 */
final class MediaService
{
    public const FOLDER = 'media';

    public function __construct(private readonly ServiceClient $service) {}

    /**
     * Mengoptimasi gambar lewat service (tanpa menyimpan apa pun).
     *
     * @throws MediaUploadFailed
     */
    public function optimize(UploadedFile $file, MediaCollection $collection): OptimizedImage
    {
        try {
            return $this->service->optimizeImage($file, $collection->maxWidth(), $collection->thumbWidth());
        } catch (ServiceUnavailable|ServiceRejected $e) {
            report($e);

            throw MediaUploadFailed::dari($e);
        }
    }

    /**
     * Mengoptimasi lalu melampirkan gambar ke pemiliknya.
     *
     * @throws MediaUploadFailed
     */
    public function store(Model $owner, MediaCollection $collection, UploadedFile $file, string $alt, bool $replace = false): Media
    {
        return $this->attach($owner, $collection, $this->optimize($file, $collection), $alt, $replace);
    }

    /**
     * Menulis kedua file lalu membuat baris `Media`. Dengan `$replace`, media lama di
     * koleksi yang sama dihapus (barisnya di transaksi ini, filenya setelah commit).
     */
    public function attach(Model $owner, MediaCollection $collection, OptimizedImage $gambar, string $alt, bool $replace = false): Media
    {
        $disk = Storage::disk(Media::DISK);
        $nama = self::FOLDER.'/'.Str::uuid();
        $path = $nama.'.webp';
        $thumbPath = $nama.'-thumb.webp';

        try {
            $disk->put($path, $gambar->full->bytes);
            $disk->put($thumbPath, $gambar->thumb->bytes);

            return DB::transaction(function () use ($owner, $collection, $gambar, $alt, $replace, $path, $thumbPath): Media {
                if ($replace) {
                    Media::query()
                        ->whereMorphedTo('mediable', $owner)
                        ->where('collection', $collection)
                        ->get()
                        ->each(fn (Media $lama) => $this->delete($lama));
                }

                $sekoleksi = fn () => $this->sekoleksi($owner->getMorphClass(), $owner->getKey(), $collection);

                $media = new Media([
                    'collection' => $collection,
                    'path' => $path,
                    'thumb_path' => $thumbPath,
                    'width' => $gambar->full->width,
                    'height' => $gambar->full->height,
                    'size_bytes' => strlen($gambar->full->bytes),
                    'alt' => $alt,
                    // Gambar baru di urutan terakhir; yang pertama otomatis menjadi sampul.
                    'sort_order' => (int) $sekoleksi()->lockForUpdate()->max('sort_order') + 1,
                    'is_cover' => $collection->hasCover() && ! $sekoleksi()->where('is_cover', true)->exists(),
                ]);
                $media->mediable()->associate($owner);
                $media->save();

                return $media;
            });
        } catch (Throwable $e) {
            $disk->delete([$path, $thumbPath]);

            throw $e;
        }
    }

    /**
     * Menghapus baris lalu kedua filenya (setelah transaksi, bila ada, berhasil).
     * Bila yang dihapus adalah sampul, gambar berikutnya menjadi sampul.
     */
    public function delete(Media $media): void
    {
        DB::transaction(function () use ($media): void {
            $media->delete();

            if ($media->is_cover) {
                $this->sekoleksi($media->mediable_type, $media->mediable_id, $media->collection)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->first()
                    ?->update(['is_cover' => true]);
            }
        });

        DB::afterCommit(fn () => Storage::disk(Media::DISK)->delete([$media->path, $media->thumb_path]));
    }

    /**
     * Menghapus semua media milik `$owner` (dipakai saat pemiliknya dihapus).
     */
    public function deleteAllFor(Model $owner): void
    {
        $semua = Media::query()->whereMorphedTo('mediable', $owner)->get();

        DB::transaction(fn () => Media::query()->whereKey($semua->modelKeys())->delete());

        DB::afterCommit(fn () => Storage::disk(Media::DISK)->delete(
            $semua->flatMap(fn (Media $m): array => [$m->path, $m->thumb_path])->all(),
        ));
    }

    /**
     * @return Builder<Media>
     */
    private function sekoleksi(string $mediableType, int|string $mediableId, MediaCollection $collection): Builder
    {
        return Media::query()
            ->where('mediable_type', $mediableType)
            ->where('mediable_id', $mediableId)
            ->where('collection', $collection);
    }
}
