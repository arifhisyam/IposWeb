<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateAppearanceRequest;
use App\Http\Requests\Settings\UpdateCompanyRequest;
use App\Http\Requests\Settings\UpdateGeneralSettingsRequest;
use App\Services\GeneralSettingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class GeneralSettingController extends Controller
{
    public function __construct(
        private readonly GeneralSettingService $generalSettingService,
    ) {}

    public function index(): Response
    {
        return Inertia::render('settings/general/index', $this->generalSettingService->getPageData());
    }

    public function updateCompany(UpdateCompanyRequest $request): RedirectResponse
    {
        $this->generalSettingService->updateCompany(
            data: $request->validated(),
            logoFile: $request->file('logo'),
            actor: $request->user(),
        );

        return to_route('settings.general')
            ->with('success', 'Profil perusahaan berhasil disimpan.');
    }

    public function updateGeneral(UpdateGeneralSettingsRequest $request): RedirectResponse
    {
        $this->generalSettingService->updateGeneral(
            data: $request->validated(),
            actor: $request->user(),
        );

        return to_route('settings.general')
            ->with('success', 'Pengaturan umum berhasil disimpan.');
    }

    public function updateAppearance(UpdateAppearanceRequest $request): RedirectResponse
    {
        $this->generalSettingService->updateAppearance(
            data: $request->validated(),
            backgroundFile: $request->file('background'),
            actor: $request->user(),
        );

        return to_route('settings.general')
            ->with('success', 'Pengaturan tampilan berhasil disimpan.');
    }
}
