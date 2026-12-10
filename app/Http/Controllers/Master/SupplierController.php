<?php

namespace App\Http\Controllers\Master;

use App\Exports\HeadingsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use App\Services\SupplierImportService;
use App\Services\SupplierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SupplierController extends Controller
{
    private const FILTERS = ['search', 'city', 'active', 'has_debt', 'sort', 'dir'];

    public function __construct(private readonly SupplierService $service) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(self::FILTERS);

        return Inertia::render('Master/Suppliers/Index', [
            'suppliers' => $this->service->query($filters)->paginate(15)->withQueryString(),
            'filters' => $filters,
            'cities' => Supplier::query()->whereNotNull('city')->where('city', '!=', '')->distinct()->orderBy('city')->pluck('city'),
            'total' => Supplier::count(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Master/Suppliers/Form', ['supplier' => null]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $this->service->create($request->validated(), $request->user());

        return to_route('master-data.suppliers')->with('success', 'Supplier berhasil dibuat.');
    }

    public function edit(Supplier $supplier): Response
    {
        return Inertia::render('Master/Suppliers/Form', ['supplier' => $supplier]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $this->service->update($supplier, $request->validated(), $request->user());

        return to_route('master-data.suppliers')->with('success', 'Supplier berhasil diubah.');
    }

    public function destroy(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->service->delete($supplier, $request->user());

        return back()->with('success', 'Supplier dihapus.');
    }

    public function bulkDeactivate(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:suppliers,id'],
        ])['ids'];

        $n = $this->service->bulkDeactivate($ids, $request->user());

        return back()->with('success', "{$n} supplier dinonaktifkan.");
    }

    public function print(Request $request): Response
    {
        $query = $this->service->query($request->only(self::FILTERS));
        if ($ids = $request->input('ids')) {
            $query->whereIn('id', (array) $ids);
        }

        return Inertia::render('Master/Suppliers/Print', [
            'suppliers' => $query->get(),
            'printedAt' => now()->format('d/m/Y H:i'),
        ]);
    }

    public function importTemplate(): BinaryFileResponse
    {
        return Excel::download(
            new HeadingsExport(
                SupplierImportService::HEADINGS,
                [['', 'PT Contoh Jaya', 'Bu Dewi', '0812 3456 7901', 'Jl. Mawar 1', 'Jakarta', 30]],
                ['D'],
            ),
            'templat-supplier.xlsx',
        );
    }

    public function import(Request $request, SupplierImportService $importer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048']]);

        $n = $importer->import($request->file('file'), $request->user());

        return back()->with('success', "{$n} supplier berhasil diimpor.");
    }
}
