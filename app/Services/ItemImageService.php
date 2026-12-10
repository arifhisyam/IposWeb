<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Gambar item: validasi tipe dan ukuran, simpan, buat thumbnail 300x300 (GD), gambar utama.
 * Thumbnail dipakai di layar transaksi supaya ringan.
 */
class ItemImageService
{
    public const MAX_IMAGES = 5;

    public const MAX_KB = 2048;

    public const THUMB_SIZE = 300;

    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * @return list<string>
     */
    public static function fileRules(): array
    {
        return [
            'required',
            'file',
            'mimes:jpg,jpeg,png,webp',
            'max:'.self::MAX_KB,
            'dimensions:min_width=100,min_height=100,max_width=4096,max_height=4096',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'image.required' => 'Pilih gambar terlebih dahulu.',
            'image.file' => 'Gambar tidak valid.',
            'image.uploaded' => 'Gambar gagal diunggah. Coba file yang lebih kecil.',
            'image.mimes' => 'Gambar harus berformat JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
            'image.dimensions' => 'Ukuran gambar minimal 100x100 dan maksimal 4096x4096 piksel.',
            'caption.max' => 'Keterangan gambar maksimal 150 karakter.',
        ];
    }

    public function add(Item $item, UploadedFile $file, ?string $caption = null, ?User $actor = null): ItemImage
    {
        Validator::make(
            ['image' => $file, 'caption' => $caption],
            ['image' => self::fileRules(), 'caption' => ['nullable', 'string', 'max:150']],
            self::messages(),
        )->validate();

        $source = (string) $file->getRealPath();
        $info = getimagesize($source);
        $type = $info === false ? 0 : $info[2];

        $extension = match ($type) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            default => throw ValidationException::withMessages(['image' => 'Gambar harus berformat JPG, PNG, atau WEBP.']),
        };

        $thumbnail = $this->makeThumbnail($source, $type);

        $name = (string) Str::uuid();
        $directory = "items/{$item->id}";
        $path = "{$directory}/{$name}.{$extension}";
        $thumbnailPath = "{$directory}/thumbs/{$name}.jpg";
        $disk = Storage::disk(ItemImage::DISK);

        $disk->putFileAs($directory, $file, "{$name}.{$extension}");
        $disk->put($thumbnailPath, $thumbnail);

        try {
            return DB::transaction(function () use ($item, $path, $caption, $actor): ItemImage {
                $locked = Item::query()->lockForUpdate()->findOrFail($item->id);
                $count = ItemImage::query()->where('item_id', $locked->id)->count();

                if ($count >= self::MAX_IMAGES) {
                    throw ValidationException::withMessages([
                        'image' => 'Maksimal '.self::MAX_IMAGES.' gambar per item.',
                    ]);
                }

                $image = ItemImage::create([
                    'item_id' => $locked->id,
                    'file_path' => $path,
                    'caption' => filled($caption) ? trim((string) $caption) : null,
                    'is_primary' => $count === 0,
                    'sort_order' => ((int) ItemImage::query()->where('item_id', $locked->id)->max('sort_order')) + 1,
                ]);

                $this->auditLog->record(
                    action: 'item.image.add',
                    auditable: $locked,
                    summary: "Menambahkan gambar item {$locked->code} ({$locked->name})",
                    newValues: ['file_path' => $path, 'is_primary' => $image->is_primary],
                    actor: $actor,
                );

                return $image;
            });
        } catch (Throwable $e) {
            $disk->delete([$path, $thumbnailPath]);

            throw $e;
        }
    }

    public function setPrimary(ItemImage $image, ?User $actor = null): ItemImage
    {
        return DB::transaction(function () use ($image, $actor): ItemImage {
            $item = Item::query()->lockForUpdate()->findOrFail($image->item_id);

            ItemImage::query()->where('item_id', $item->id)->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);

            $this->auditLog->record(
                action: 'item.image.primary',
                auditable: $item,
                summary: "Mengubah gambar utama item {$item->code} ({$item->name})",
                newValues: ['file_path' => $image->file_path],
                actor: $actor,
            );

            return $image->refresh();
        });
    }

    public function delete(ItemImage $image, ?User $actor = null): void
    {
        $paths = DB::transaction(function () use ($image, $actor): array {
            $item = Item::query()->lockForUpdate()->findOrFail($image->item_id);
            $paths = [$image->file_path, $image->thumbnailPath()];
            $wasPrimary = $image->is_primary;
            $filePath = $image->file_path;

            $image->delete();

            if ($wasPrimary) {
                ItemImage::query()
                    ->where('item_id', $item->id)
                    ->orderBy('sort_order')
                    ->first()
                    ?->update(['is_primary' => true]);
            }

            $this->auditLog->record(
                action: 'item.image.delete',
                auditable: $item,
                summary: "Menghapus gambar item {$item->code} ({$item->name})",
                oldValues: ['file_path' => $filePath],
                actor: $actor,
            );

            return $paths;
        });

        $this->deleteFiles($paths);
    }

    /**
     * Semua path file (gambar dan thumbnail) milik item. Ambil sebelum item dihapus.
     *
     * @return list<string>
     */
    public function pathsFor(Item $item): array
    {
        $paths = [];

        foreach (ItemImage::query()->where('item_id', $item->id)->get() as $image) {
            $paths[] = $image->file_path;
            $paths[] = $image->thumbnailPath();
        }

        return $paths;
    }

    /**
     * @param  list<string>  $paths
     */
    public function deleteFiles(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(ItemImage::DISK)->delete($paths);
        }
    }

    private function makeThumbnail(string $file, int $type): string
    {
        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : false,
            default => false,
        };

        if ($source === false) {
            throw ValidationException::withMessages([
                'image' => 'Gambar tidak bisa diproses. Pakai file JPG, PNG, atau WEBP yang valid.',
            ]);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $sourceX = intdiv($width - $side, 2);
        $sourceY = intdiv($height - $side, 2);

        $thumbnail = imagecreatetruecolor(self::THUMB_SIZE, self::THUMB_SIZE);
        imagefill($thumbnail, 0, 0, (int) imagecolorallocate($thumbnail, 255, 255, 255));
        imagecopyresampled(
            $thumbnail,
            $source,
            0,
            0,
            $sourceX,
            $sourceY,
            self::THUMB_SIZE,
            self::THUMB_SIZE,
            $side,
            $side,
        );

        ob_start();
        imagejpeg($thumbnail, null, 82);

        return (string) ob_get_clean();
    }
}
