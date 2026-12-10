<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerGroupRequest;
use App\Models\CustomerGroup;
use App\Services\CustomerGroupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerGroupController extends Controller
{
    public function __construct(private readonly CustomerGroupService $service) {}

    public function index(): Response
    {
        return Inertia::render('Master/CustomerGroups/Index', [
            'groups' => CustomerGroup::query()->withCount('customers')->orderBy('price_level')->orderBy('code')->get(),
        ]);
    }

    public function store(CustomerGroupRequest $request): RedirectResponse
    {
        $this->service->create($request->validated(), $request->user());

        return back()->with('success', 'Grup pelanggan dibuat.');
    }

    public function update(CustomerGroupRequest $request, CustomerGroup $customerGroup): RedirectResponse
    {
        $this->service->update($customerGroup, $request->validated(), $request->user());

        return back()->with('success', 'Grup pelanggan diubah.');
    }

    public function destroy(Request $request, CustomerGroup $customerGroup): RedirectResponse
    {
        $this->service->delete($customerGroup, $request->user());

        return back()->with('success', 'Grup pelanggan dihapus.');
    }
}
