<?php

namespace Tests\Feature\Master;

use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Unit;
use App\Models\User;
use App\Services\ItemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SignsInAsMaster;
use Tests\TestCase;

class ItemPageTest extends TestCase
{
    use RefreshDatabase, SignsInAsMaster;

    private Unit $pcs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pcs = Unit::create(['code' => 'PCS', 'name' => 'Pcs', 'is_active' => true]);
    }

    private function payload(array $o = []): array
    {
        return array_merge(['name' => 'Kabel', 'item_type' => 'goods', 'base_unit_id' => $this->pcs->id], $o);
    }

    private function item(array $o = []): Item
    {
        return app(ItemService::class)->create($this->payload($o));
    }

    public function test_list_filters_by_type_and_status(): void
    {
        $this->signIn();
        $this->item();
        $this->item(['name' => 'Pasang', 'item_type' => 'service']);
        $this->item(['name' => 'Lama', 'is_active' => false]);

        $this->get(route('master-data.items', ['type' => 'goods', 'status' => 'active']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Master/Items/Index', false)
                ->has('items.data', 1)
                ->where('items.data.0.name', 'Kabel')
                ->where('total', 3));
    }

    public function test_low_stock_filter(): void
    {
        $this->signIn();
        $this->item(['name' => 'Menipis', 'min_stock' => 5]);
        $this->item(['name' => 'Tanpa minimum']);

        $this->get(route('master-data.items', ['low_stock' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Master/Items/Index', false)
                ->has('items.data', 1)
                ->where('items.data.0.name', 'Menipis'));
    }

    public function test_store_update_and_bulk_deactivate(): void
    {
        $this->signIn();

        $this->post(route('master-data.items.store'), $this->payload())->assertSessionHasNoErrors();
        $item = Item::firstOrFail();

        $this->get(route('master-data.items.edit', $item))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Master/Items/Form', false)
                ->has('item.units', 1)
                ->missing('item.avg_cost'));

        $this->put(route('master-data.items.update', $item), $this->payload(['name' => 'Kabel 2m']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Kabel 2m', $item->refresh()->name);

        $this->post(route('master-data.items.bulk-deactivate'), ['ids' => [$item->id]])->assertSessionHasNoErrors();
        $this->assertFalse($item->refresh()->is_active);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $item = $this->item();
        $this->actingAs(User::factory()->create(['is_active' => true]));

        $this->get(route('master-data.items'))->assertForbidden();
        $this->post(route('master-data.items.store'), $this->payload())->assertForbidden();
        $this->post(route('master-data.items.bulk-deactivate'), ['ids' => [$item->id]])->assertForbidden();
    }

    public function test_image_of_another_item_cannot_be_touched(): void
    {
        $this->signIn();
        $first = $this->item();
        $second = $this->item(['name' => 'Lain']);
        $image = ItemImage::create(['item_id' => $second->id, 'file_path' => 'items/x.png', 'is_primary' => true]);

        $this->delete(route('master-data.items.images.destroy', [$first, $image]))->assertNotFound();
        $this->assertDatabaseHas('item_images', ['id' => $image->id]);
    }
}
