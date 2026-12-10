<?php

namespace App\Http\Controllers\Master;

use App\Exports\HeadingsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Services\CustomerImportService;
use App\Services\CustomerService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomerController extends Controller
{
    private const FILTERS = ['search', 'group_id', 'active', 'has_receivable', 'sort', 'dir'];

    public function __construct(private readonly CustomerService $service) {}

    /**
     * @return Collection<int, CustomerGroup>
     */
    private function groups(): Collection
    {
        return CustomerGroup::query()->orderBy('price_level')->get(['id', 'code', 'name', 'price_level', 'is_active']);
    }

    public function index(Request $request): Response
    {
        $filters = $request->only(self::FILTERS);

        return Inertia::render('Master/Customers/Index', [
            'customers' => $this->service->query($filters)->paginate(15)->withQueryString(),
            'filters' => $filters,
            'groups' => $this->groups(),
            'total' => Customer::count(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Master/Customers/Form', [
            'customer' => null,
            'groups' => $this->groups()->where('is_active', true)->values(),
        ]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $this->service->create($request->validated(), $request->user());

        return to_route('master-data.customers')->with('success', 'Pelanggan berhasil dibuat.');
    }

    public function edit(Customer $customer): Response
    {
        abort_if($customer->is_general, 403, 'Pelanggan Umum tidak bisa diubah.');

        return Inertia::render('Master/Customers/Form', [
            'customer' => $customer,
            'groups' => $this->groups()->where('is_active', true)->values(),
        ]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->service->update($customer, $request->validated(), $request->user());

        return to_route('master-data.customers')->with('success', 'Pelanggan berhasil diubah.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $this->service->delete($customer, $request->user());

        return back()->with('success', 'Pelanggan dihapus.');
    }

    public function bulkDeactivate(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:customers,id'],
        ])['ids'];

        $n = $this->service->bulkDeactivate($ids, $request->user());

        return back()->with('success', "{$n} pelanggan dinonaktifkan.");
    }

    public function bulkGroup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:customers,id'],
            'customer_group_id' => ['required', 'integer', 'exists:customer_groups,id'],
        ]);

        $n = $this->service->bulkChangeGroup($data['ids'], (int) $data['customer_group_id'], $request->user());

        return back()->with('success', "Grup {$n} pelanggan diubah.");
    }

    public function print(Request $request): Response
    {
        $query = $this->service->query($request->only(self::FILTERS));
        if ($ids = $request->input('ids')) {
            $query->whereIn('id', (array) $ids);
        }

        return Inertia::render('Master/Customers/Print', [
            'customers' => $query->get(),
            'printedAt' => now()->format('d/m/Y H:i'),
        ]);
    }

    public function importTemplate(): BinaryFileResponse
    {
        return Excel::download(
            new HeadingsExport(
                CustomerImportService::HEADINGS,
                [['', 'Toko Contoh', 'Grosir', '0857 6600 1188', 'Jl. Melati 2', 5000000, 14]],
                ['D'],
            ),
            'templat-pelanggan.xlsx',
        );
    }

    public function import(Request $request, CustomerImportService $importer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048']]);

        $n = $importer->import($request->file('file'), $request->user());

        return back()->with('success', "{$n} pelanggan berhasil diimpor.");
    }
}
