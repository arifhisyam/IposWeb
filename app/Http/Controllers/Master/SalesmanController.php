<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalesmanRequest;
use App\Models\Salesman;
use App\Services\SalesmanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SalesmanController extends Controller
{
    public function __construct(private readonly SalesmanService $service) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'active']);

        return Inertia::render('Master/Salesmen/Index', [
            'salesmen' => $this->service->query($filters)->get(),
            'filters' => $filters,
        ]);
    }

    public function store(SalesmanRequest $request): RedirectResponse
    {
        $this->service->create($request->validated(), $request->user());

        return back()->with('success', 'Sales berhasil dibuat.');
    }

    public function update(SalesmanRequest $request, Salesman $salesman): RedirectResponse
    {
        $this->service->update($salesman, $request->validated(), $request->user());

        return back()->with('success', 'Sales berhasil diubah.');
    }

    public function destroy(Request $request, Salesman $salesman): RedirectResponse
    {
        $this->service->delete($salesman, $request->user());

        return back()->with('success', 'Sales dihapus.');
    }

    public function bulkDeactivate(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:salesmen,id'],
        ])['ids'];

        $n = $this->service->bulkDeactivate($ids, $request->user());

        return back()->with('success', "{$n} sales dinonaktifkan.");
    }
}
