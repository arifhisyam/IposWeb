<?php

namespace Tests\Feature\Master;

use App\Models\Item;
use App\Models\ItemImage;
use App\Models\StockBalance;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ItemImageService;
use App\Services\ItemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ItemImageServiceTest extends TestCase
{
    use RefreshDatabase;

    private Unit $unit;

    private User $actor;

    private ItemService $items;

    private ItemImageService $images;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Ekstensi PHP GD tidak aktif.');
        }

        Storage::fake(ItemImage::DISK);

        $this->unit = Unit::create(['code' => 'PCS', 'name' => 'Pcs', 'is_active' => true]);
        $this->actor = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);
        $this->items = app(ItemService::class);
        $this->images = app(ItemImageService::class);
    }

    private function makeItem(): Item
    {
        return $this->items->create([
            'name' => 'Kabel USB-C 1m',
            'item_type' => 'goods',
            'base_unit_id' => $this->unit->id,
        ], $this->actor);
    }

    private function assertInvalid(callable $callback, string $key): void
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());

            return;
        }

        $this->fail("Seharusnya gagal pada kolom {$key}.");
    }

    // ---------- Simpan dan thumbnail ----------

    public function test_upload_stores_file_and_square_thumbnail(): void
    {
        $item = $this->makeItem();

        $image = $this->images->add($item, UploadedFile::fake()->image('kabel.jpg', 800, 600), 'Tampak depan', $this->actor);

        $disk = Storage::disk(ItemImage::DISK);
        $this->assertStringStartsWith("items/{$item->id}/", $image->file_path);
        $this->assertStringEndsWith('.jpg', $image->file_path);
        $disk->assertExists($image->file_path);
        $disk->assertExists($image->thumbnailPath());

        $size = getimagesizefromstring($disk->get($image->thumbnailPath()));
        $this->assertSame(300, $size[0]);
        $this->assertSame(300, $size[1]);
        $this->assertSame('Tampak depan', $image->caption);
        $this->assertDatabaseHas('audit_logs', ['action' => 'item.image.add', 'auditable_id' => $item->id]);
    }

    public function test_file_name_comes_from_content_not_from_client_name(): void
    {
        $item = $this->makeItem();

        $image = $this->images->add($item, UploadedFile::fake()->image('../../evil.png', 400, 400), null, $this->actor);

        $this->assertStringStartsWith("items/{$item->id}/", $image->file_path);
        $this->assertStringNotContainsString('evil', $image->file_path);
        $this->assertStringEndsWith('.png', $image->file_path);
    }

    public function test_first_image_is_primary_and_next_ones_are_not(): void
    {
        $item = $this->makeItem();

        $first = $this->images->add($item, UploadedFile::fake()->image('a.jpg', 400, 400), null, $this->actor);
        $second = $this->images->add($item, UploadedFile::fake()->image('b.png', 400, 400), null, $this->actor);

        $this->assertTrue($first->is_primary);
        $this->assertFalse($second->is_primary);
        $this->assertGreaterThan($first->sort_order, $second->sort_order);
    }

    public function test_webp_is_accepted_when_server_supports_it(): void
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromwebp')) {
            $this->markTestSkipped('GD server ini tidak mendukung WEBP.');
        }

        $item = $this->makeItem();

        $image = $this->images->add($item, UploadedFile::fake()->image('a.webp', 400, 400), null, $this->actor);

        $this->assertStringEndsWith('.webp', $image->file_path);
        Storage::disk(ItemImage::DISK)->assertExists($image->thumbnailPath());
    }

    public function test_urls_are_available_for_transactions(): void
    {
        $item = $this->makeItem();

        $image = $this->images->add($item, UploadedFile::fake()->image('a.jpg', 400, 400), null, $this->actor);

        $this->assertStringContainsString($image->file_path, $image->url);
        $this->assertStringContainsString('thumbs', $image->thumbnail_url);
    }

    // ---------- Validasi ----------

    public function test_non_image_types_are_rejected(): void
    {
        $item = $this->makeItem();

        $this->assertInvalid(
            fn () => $this->images->add($item, UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'), null, $this->actor),
            'image',
        );
    }

    public function test_text_file_renamed_to_jpg_is_rejected(): void
    {
        $item = $this->makeItem();

        $this->assertInvalid(
            fn () => $this->images->add($item, UploadedFile::fake()->createWithContent('palsu.jpg', 'ini bukan gambar'), null, $this->actor),
            'image',
        );
    }

    public function test_file_larger_than_two_megabytes_is_rejected(): void
    {
        $item = $this->makeItem();

        $this->assertInvalid(
            fn () => $this->images->add($item, UploadedFile::fake()->image('besar.jpg', 800, 600)->size(3000), null, $this->actor),
            'image',
        );
    }

    public function test_too_small_image_is_rejected(): void
    {
        $item = $this->makeItem();

        $this->assertInvalid(
            fn () => $this->images->add($item, UploadedFile::fake()->image('kecil.jpg', 50, 50), null, $this->actor),
            'image',
        );
    }

    public function test_caption_longer_than_150_characters_is_rejected(): void
    {
        $item = $this->makeItem();

        $this->assertInvalid(
            fn () => $this->images->add($item, UploadedFile::fake()->image('a.jpg', 400, 400), str_repeat('x', 151), $this->actor),
            'caption',
        );
    }

    public function test_rejected_upload_leaves_no_files_or_rows(): void
    {
        $item = $this->makeItem();

        try {
            $this->images->add($item, UploadedFile::fake()->image('kecil.jpg', 50, 50), null, $this->actor);
        } catch (ValidationException) {
        }

        $this->assertSame(0, ItemImage::count());
        $this->assertSame([], Storage::disk(ItemImage::DISK)->allFiles("items/{$item->id}"));
    }

    public function test_maximum_five_images_per_item(): void
    {
        $item = $this->makeItem();

        for ($i = 1; $i <= ItemImageService::MAX_IMAGES; $i++) {
            $this->images->add($item, UploadedFile::fake()->image("g{$i}.jpg", 300, 300), null, $this->actor);
        }

        $this->assertInvalid(
            fn () => $this->images->add($item, UploadedFile::fake()->image('lebih.jpg', 300, 300), null, $this->actor),
            'image',
        );

        $this->assertSame(5, ItemImage::where('item_id', $item->id)->count());
        $this->assertCount(10, Storage::disk(ItemImage::DISK)->allFiles("items/{$item->id}"));
    }

    // ---------- Gambar utama, hapus ----------

    public function test_set_primary_keeps_exactly_one_primary(): void
    {
        $item = $this->makeItem();
        $this->images->add($item, UploadedFile::fake()->image('a.jpg', 300, 300), null, $this->actor);
        $second = $this->images->add($item, UploadedFile::fake()->image('b.jpg', 300, 300), null, $this->actor);
        $this->images->add($item, UploadedFile::fake()->image('c.jpg', 300, 300), null, $this->actor);

        $this->images->setPrimary($second, $this->actor);

        $primaries = ItemImage::where('item_id', $item->id)->where('is_primary', true)->get();
        $this->assertCount(1, $primaries);
        $this->assertSame($second->id, $primaries->first()->id);
    }

    public function test_deleting_primary_promotes_next_and_removes_files(): void
    {
        $item = $this->makeItem();
        $first = $this->images->add($item, UploadedFile::fake()->image('a.jpg', 300, 300), null, $this->actor);
        $second = $this->images->add($item, UploadedFile::fake()->image('b.jpg', 300, 300), null, $this->actor);
        $disk = Storage::disk(ItemImage::DISK);
        $firstPath = $first->file_path;
        $firstThumb = $first->thumbnailPath();

        $this->images->delete($first, $this->actor);

        $disk->assertMissing($firstPath);
        $disk->assertMissing($firstThumb);
        $this->assertDatabaseMissing('item_images', ['id' => $first->id]);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertDatabaseHas('audit_logs', ['action' => 'item.image.delete', 'auditable_id' => $item->id]);
    }

    public function test_deleting_item_removes_its_image_files(): void
    {
        $item = $this->makeItem();
        $this->images->add($item, UploadedFile::fake()->image('a.jpg', 300, 300), null, $this->actor);
        $this->images->add($item, UploadedFile::fake()->image('b.jpg', 300, 300), null, $this->actor);

        $this->items->delete($item, $this->actor);

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        $this->assertDatabaseCount('item_images', 0);
        $this->assertSame([], Storage::disk(ItemImage::DISK)->allFiles("items/{$item->id}"));
    }

    public function test_used_item_keeps_its_image_files_when_delete_is_refused(): void
    {
        $item = $this->makeItem();
        $image = $this->images->add($item, UploadedFile::fake()->image('a.jpg', 300, 300), null, $this->actor);
        $warehouse = Warehouse::create(['code' => 'GD-TES', 'name' => 'Gudang Tes', 'is_active' => true]);
        StockBalance::create(['item_id' => $item->id, 'warehouse_id' => $warehouse->id, 'qty_on_hand' => 1]);

        $this->assertInvalid(fn () => $this->items->delete($item, $this->actor), 'base');

        Storage::disk(ItemImage::DISK)->assertExists($image->file_path);
        $this->assertDatabaseHas('item_images', ['id' => $image->id]);
    }
}
