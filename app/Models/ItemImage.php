<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ItemImage extends Model
{
    public const DISK = 'public';

    protected $fillable = [
        'item_id',
        'file_path',
        'caption',
        'is_primary',
        'sort_order',
    ];

    protected $appends = [
        'url',
        'thumbnail_url',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Thumbnail disimpan di folder thumbs dengan nama dasar yang sama, selalu JPEG.
     */
    public function thumbnailPath(): string
    {
        return dirname($this->file_path).'/thumbs/'.pathinfo($this->file_path, PATHINFO_FILENAME).'.jpg';
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => Storage::disk(self::DISK)->url($this->file_path));
    }

    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(fn (): string => Storage::disk(self::DISK)->url($this->thumbnailPath()));
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
