<?php

namespace Tests\Feature\Master;

use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Unit;
use App\Models\User;
use App\Services\ItemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsInAsMaster;
use Tests\TestCase;

class ItemSearchTest extends TestCase
{
    use RefreshDatabase, SignsInAsMaster;

    private Unit $pcs;

    private Unit $box;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pcs = Unit::create(['code' => 'PCS', 'name' => 'Pcs', 'is_active' => true]);
        $this->box = Unit::create(['code' => 'BOX', 'name' => 'Box', 'is_active' => true]);
    }

    private function item(string $code, string $name, array $extra = []): Item
    {
        return app(ItemService::class)->create(array_merge([
            'code' => $code, 'name' => $name, 'item_type' => 'goods', 'base_unit_id' => $this->pcs->id,
        ], $extra));
    }

    private function search(string $q, array $params = [])
    {
        return $this->getJson(route('master-data.items.search', ['q' => $q] + $params));
    }

    public function test_finds_by_code_and_name(): void
    {
        $this->signIn();
        $this->item('KBL-01', 'Kabel USB');
        $this->item('MSE-01', 'Mouse');

        $this->search('kbl')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'KBL-01');
        $this->search('ous')->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'MSE-01');
    }

    public function test_barcode_match_returns_units_and_matched_unit(): void
    {
        $this->signIn();
        $this->item('KBL-01', 'Kabel USB', ['units' => [
            ['unit_id' => $this->pcs->id, 'conversion_factor' => 1],
            ['unit_id' => $this->box->id, 'conversion_factor' => 12, 'barcode' => '8990001'],
        ]]);

        $this->search('8990001')
            ->assertOk()
            ->assertJsonCount(2, 'data.0.units')
            ->assertJsonPath('data.0.matched_unit_id', $this->box->id)
            ->assertJsonPath('data.0.units.1.conversion_factor', '12.0000')
            ->assertJsonPath('data.0.thumbnail_url', null);
    }

    public function test_returns_primary_thumbnail_and_no_cost_fields(): void
    {
        $this->signIn();
        $item = $this->item('KBL-01', 'Kabel USB');
        ItemImage::create(['item_id' => $item->id, 'file_path' => "items/{$item->id}/a.png", 'is_primary' => true]);

        $row = $this->search('KBL')->json('data.0');

        $this->assertStringEndsWith("items/{$item->id}/thumbs/a.jpg", $row['thumbnail_url']);
        $this->assertArrayNotHasKey('avg_cost', $row);
        $this->assertArrayNotHasKey('last_purchase_cost', $row);
    }

    public function test_skips_inactive_and_respects_purpose(): void
    {
        $this->signIn();
        $this->item('A-1', 'Barang Nonaktif', ['is_active' => false]);
        $this->item('A-2', 'Barang Tidak Dijual', ['is_for_sale' => false]);

        $this->search('Barang')->assertJsonCount(1, 'data');
        $this->search('Barang', ['for' => 'sale'])->assertJsonCount(0, 'data');
    }

    public function test_wildcards_are_literal_and_blank_returns_nothing(): void
    {
        $this->signIn();
        $this->item('A-1', 'Kabel');

        $this->search('%')->assertJsonCount(0, 'data');
        $this->search('_')->assertJsonCount(0, 'data');
        $this->search('')->assertJsonCount(0, 'data');
    }

    public function test_requires_login_and_permission(): void
    {
        $this->search('a')->assertUnauthorized();

        $this->actingAs(User::factory()->create(['is_active' => true]));
        $this->search('a')->assertForbidden();
    }
}
