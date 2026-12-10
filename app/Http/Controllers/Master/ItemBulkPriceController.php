<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\ItemBulkPriceRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Services\ItemBulkPriceService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ItemBulkPriceController extends Controller
{
    public function __construct(
        private readonly ItemBulkPriceService $bulk,
    ) {}

    public function show(): Response
    {
        return $this->page(null, null);
    }

    public function preview(ItemBulkPriceRequest $request): Response
    {
        $params = $request->safe()->except('signature');

        return $this->page($params, $this->bulk->preview($params));
    }

    public function apply(ItemBulkPriceRequest $request): RedirectResponse
    {
        $params = $request->safe()->except('signature');
        $summary = $this->bulk->apply($params, (string) $request->validated('signature'), $request->user());

        return to_route('master-data.items.bulk-price')
            ->with('success', "Harga diubah: {$summary['items_changed']} item, {$summary['rows_changed']} baris harga.");
    }

    /**
     * @param  array<string, mixed>|null  $params
     * @param  array<string, mixed>|null  $preview
     */
    private function page(?array $params, ?array $preview): Response
    {
        return Inertia::render('Master/Items/BulkPrice', [
            'params' => $params === null ? null : (object) $params,
            'preview' => $preview,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'priceModes' => [
                ['value' => Item::PRICE_SINGLE, 'label' => '1 harga'],
                ['value' => Item::PRICE_QTY_TIER, 'label' => 'Berdasar qty'],
                ['value' => Item::PRICE_CUSTOMER_LEVEL, 'label' => 'Berdasar level'],
                ['value' => Item::PRICE_UNIT, 'label' => 'Berdasar satuan'],
            ],
            'roundings' => ItemBulkPriceService::ROUNDINGS,
            'limits' => [
                'max_items' => ItemBulkPriceService::MAX_ITEMS,
                'preview_items' => ItemBulkPriceService::PREVIEW_ITEMS,
            ],
        ]);
    }
}
