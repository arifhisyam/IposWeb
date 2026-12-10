<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\ItemImageRequest;
use App\Http\Requests\ItemRequest;
use App\Models\Category;
use App\Models\CustomerGroup;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\ItemUnit;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\AssemblyCompositionService;
use App\Services\ItemImageService;
use App\Services\ItemListService;
use App\Services\ItemPriceService;
use App\Services\ItemSearchService;
use App\Services\ItemService;
use App\Services\ItemUsageService;
use App\Services\PriceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ItemController extends Controller
{
    public function __construct(
        private readonly ItemService $items,
        private readonly ItemImageService $images,
        private readonly ItemUsageService $usage,
        private readonly ItemPriceService $prices,
        private readonly AssemblyCompositionService $composition,
    ) {}

    public function index(Request $request, ItemListService $list): Response
    {
        $filters = $request->only(ItemListService::FILTERS);
        $canViewCost = $request->user()->canViewCost();

        $rows = $list->query($filters)->paginate(15)->withQueryString()
            ->through(function (Item $item) use ($canViewCost): array {
                $row = [
                    'id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'item_type' => $item->item_type,
                    'category' => $item->category?->name,
                    'unit' => $item->baseUnit?->code,
                    'barcode' => $item->itemUnits->first()?->barcode,
                    'stock_qty' => $item->isStockable() ? (string) ($item->stock_qty ?? 0) : null,
                    'min_stock' => (string) $item->min_stock,
                    'is_active' => $item->is_active,
                    'thumbnail_url' => $item->images->first()?->thumbnail_url,
                ];

                // HPP hanya dikirim bila pengguna berhak melihatnya.
                if ($canViewCost) {
                    $row['avg_cost'] = (string) $item->avg_cost;
                }

                return $row;
            });

        return Inertia::render('Master/Items/Index', [
            'items' => $rows,
            'filters' => (object) $filters,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'total' => Item::count(),
        ]);
    }

    public function search(Request $request, ItemSearchService $search): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'for' => ['nullable', Rule::in(['sale', 'purchase'])],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return response()->json([
            'data' => $search->search(
                (string) ($data['q'] ?? ''),
                $data['for'] ?? null,
                (int) ($data['limit'] ?? ItemSearchService::DEFAULT_LIMIT),
            ),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        $item = $this->items->create($request->validated(), $request->user());

        // Gambar butuh id item, jadi lanjut ke halaman ubah bila pengguna berhak.
        $next = $request->user()->hasPermission('master-data.items.edit')
            ? to_route('master-data.items.edit', $item)
            : to_route('master-data.items');

        return $next->with('success', "Item {$item->code} berhasil dibuat.");
    }

    public function edit(Item $item): Response
    {
        return $this->form($item);
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        $this->items->update($item, $request->validated(), $request->user());

        return to_route('master-data.items')->with('success', 'Item berhasil diubah.');
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        $this->items->delete($item, $request->user());

        return back()->with('success', 'Item dihapus.');
    }

    public function bulkDeactivate(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'exists:items,id'],
        ])['ids'];

        $count = $this->items->bulkDeactivate($ids, $request->user());

        return back()->with('success', "{$count} item dinonaktifkan.");
    }

    public function storeImage(ItemImageRequest $request, Item $item): RedirectResponse
    {
        $this->images->add($item, $request->file('image'), $request->validated('caption'), $request->user());

        return back()->with('success', 'Gambar ditambahkan.');
    }

    public function primaryImage(Request $request, Item $item, ItemImage $image): RedirectResponse
    {
        $this->images->setPrimary($image, $request->user());

        return back()->with('success', 'Gambar utama diubah.');
    }

    public function destroyImage(Request $request, Item $item, ItemImage $image): RedirectResponse
    {
        $this->images->delete($image, $request->user());

        return back()->with('success', 'Gambar dihapus.');
    }

    private function form(?Item $item): Response
    {
        $item?->load(['itemUnits' => fn ($q) => $q->orderByDesc('is_base')->orderBy('conversion_factor'), 'images']);
        $usedUnitIds = $item?->itemUnits->pluck('unit_id')->all() ?? [];

        return Inertia::render('Master/Items/Form', [
            'item' => $item === null ? null : [
                ...$item->only([
                    'id', 'code', 'name', 'item_type', 'assembly_mode', 'category_id', 'base_unit_id',
                    'default_supplier_id', 'brand', 'rack_location', 'min_stock', 'max_stock', 'uses_serial',
                    'allow_negative_stock', 'is_for_sale', 'is_for_purchase', 'notes', 'is_active', 'price_mode',
                ]),
                'prices' => $this->prices->formRows($item),
                'discount_chain' => $this->prices->discountChainOf($item),
                'components' => $this->composition->formRows($item),
                'units' => $item->itemUnits->map(fn (ItemUnit $u): array => $u->only([
                    'unit_id', 'conversion_factor', 'barcode', 'sku', 'is_default_purchase', 'is_default_sale',
                ]))->values(),
                'images' => $item->images->map(fn (ItemImage $i): array => $i->only([
                    'id', 'caption', 'is_primary', 'url', 'thumbnail_url',
                ]))->values(),
            ],
            'locks' => [
                'used' => $item !== null && $this->usage->isUsed($item),
                'conversion' => $item !== null && $this->usage->hasMutation($item),
            ],
            'units' => Unit::query()->where('is_active', true)->orWhereIn('id', $usedUnitIds)
                ->orderBy('name')->get(['id', 'code', 'name']),
            'categories' => Category::query()->where('is_active', true)->orWhere('id', $item?->category_id)
                ->orderBy('name')->get(['id', 'name']),
            'suppliers' => Supplier::query()->where('is_active', true)->orWhere('id', $item?->default_supplier_id)
                ->orderBy('name')->get(['id', 'name']),
            'maxImages' => ItemImageService::MAX_IMAGES,
            'priceLevels' => $this->priceLevels(),
        ]);
    }

    /**
     * Label kolom level harga dari nama grup pelanggan aktif, mis. level 1 = "Umum".
     *
     * @return list<array{level: int, label: string, has_group: bool}>
     */
    private function priceLevels(): array
    {
        $groups = CustomerGroup::query()
            ->where('is_active', true)
            ->orderBy('price_level')
            ->orderBy('name')
            ->get(['name', 'price_level'])
            ->groupBy('price_level');

        $levels = [];

        foreach (range(PriceService::LEVEL_MIN, PriceService::LEVEL_MAX) as $level) {
            $names = $groups->get($level)?->pluck('name')->all() ?? [];

            $levels[] = [
                'level' => $level,
                'label' => $names === [] ? "Level {$level}" : implode(' / ', $names),
                'has_group' => $names !== [],
            ];
        }

        return $levels;
    }
}
