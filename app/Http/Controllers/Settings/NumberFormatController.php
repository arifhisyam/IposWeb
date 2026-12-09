<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateNumberFormatRequest;
use App\Models\NumberFormat;
use App\Services\DocumentNumberService;
use App\Services\NumberFormatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class NumberFormatController extends Controller
{
    public function __construct(
        private readonly NumberFormatService $numberFormatService,
    ) {}

    public function index(): Response
    {
        $now = Carbon::now(DocumentNumberService::TIMEZONE);

        return Inertia::render('settings/number-formats/index', [
            'formats' => $this->numberFormatService->listAll(),
            'sampleDate' => [
                'display' => $now->format('d/m/Y'),
                'yyyy' => $now->format('Y'),
                'yy' => $now->format('y'),
                'mm' => $now->format('m'),
                'dd' => $now->format('d'),
            ],
        ]);
    }

    public function update(UpdateNumberFormatRequest $request, NumberFormat $numberFormat): RedirectResponse
    {
        $updated = $this->numberFormatService->update(
            numberFormat: $numberFormat,
            data: $request->validated(),
            actor: $request->user(),
        );

        return to_route('settings.number-formats')
            ->with('success', "Format nomor {$updated->name} berhasil diperbarui.");
    }
}
