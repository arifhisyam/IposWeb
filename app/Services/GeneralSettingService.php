<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Setting;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class GeneralSettingService
{
    /** @var list<int> */
    public const ROUNDING_UNITS = [0, 100, 500, 1000];

    /** @var list<string> */
    public const ROUNDING_MODES = ['nearest', 'up', 'down'];

    /** @var list<string> */
    public const THEME_COLORS = ['blue', 'emerald', 'indigo', 'amber', 'rose', 'slate'];

    /** @var list<string> */
    public const THEME_MODES = ['light', 'dark'];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function getCompany(): Company
    {
        $company = Company::query()->where('code', 'MAIN')->first()
            ?? Company::query()->orderBy('id')->first();

        if ($company !== null) {
            return $company;
        }

        return Company::query()->create([
            'code' => 'MAIN',
            'name' => config('app.name', 'IPOS 4.0'),
            'currency_code' => 'IDR',
            'timezone' => 'Asia/Jakarta',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getSharedPayload(): array
    {
        $company = Company::query()->where('code', 'MAIN')->first()
            ?? Company::query()->orderBy('id')->first();
        $settings = $this->getTypedSettingsMap();
        $defaultWarehouse = $this->resolveDefaultWarehouse($settings['default_warehouse_id'] ?? null);

        $themeColor = (string) ($settings['theme_color'] ?? 'blue');
        if (! in_array($themeColor, self::THEME_COLORS, true)) {
            $themeColor = 'blue';
        }

        $themeMode = (string) ($settings['theme_mode'] ?? 'light');
        if (! in_array($themeMode, self::THEME_MODES, true)) {
            $themeMode = 'light';
        }

        $backgroundPath = $settings['background_path'] ?? null;

        return [
            'company' => [
                'name' => $company?->name ?? config('app.name', 'IPOS 4.0'),
                'address' => $company?->address,
                'phone' => $company?->phone,
                'logo_url' => $this->publicFileUrl($company?->logo_path),
                'receipt_header' => $company?->receipt_header,
                'receipt_footer' => $company?->receipt_footer,
            ],
            'general' => [
                'default_warehouse_id' => $defaultWarehouse?->id,
                'default_warehouse_name' => $defaultWarehouse?->name,
                'allow_negative_stock' => (bool) ($settings['allow_negative_stock'] ?? false),
                'pos_rounding_unit' => (int) ($settings['pos_rounding_unit'] ?? 0),
                'pos_rounding_mode' => (string) ($settings['pos_rounding_mode'] ?? 'nearest'),
            ],
            'appearance' => [
                'theme_color' => $themeColor,
                'theme_mode' => $themeMode,
                'background_url' => $this->publicFileUrl(is_string($backgroundPath) ? $backgroundPath : null),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getPageData(): array
    {
        $company = $this->getCompany();
        $shared = $this->getSharedPayload();

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'is_default']);

        return [
            'company' => [
                'id' => $company->id,
                'code' => $company->code,
                'name' => $company->name,
                'legal_name' => $company->legal_name ?? '',
                'address' => $company->address ?? '',
                'city' => $company->city ?? '',
                'phone' => $company->phone ?? '',
                'email' => $company->email ?? '',
                'website' => $company->website ?? '',
                'npwp' => $company->npwp ?? '',
                'logo_url' => $shared['company']['logo_url'],
                'receipt_header' => $company->receipt_header ?? '',
                'receipt_footer' => $company->receipt_footer ?? '',
            ],
            'general' => $shared['general'],
            'appearance' => $shared['appearance'],
            'warehouses' => $warehouses->map(fn (Warehouse $wh): array => [
                'id' => $wh->id,
                'code' => $wh->code,
                'name' => $wh->name,
                'is_default' => (bool) $wh->is_default,
            ])->values()->all(),
        ];
    }

    public function updateCompany(
        array $data,
        ?UploadedFile $logoFile = null,
        ?User $actor = null,
    ): Company {
        $storedPath = null;
        $oldPathToDelete = null;

        try {
            if ($logoFile !== null) {
                $storedPath = $logoFile->store('company', 'public');
            }

            $company = DB::transaction(function () use ($data, $storedPath, $actor, &$oldPathToDelete): Company {
                $company = Company::query()
                    ->where('id', $this->getCompany()->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $oldValues = [
                    'name' => $company->name,
                    'legal_name' => $company->legal_name,
                    'address' => $company->address,
                    'city' => $company->city,
                    'phone' => $company->phone,
                    'email' => $company->email,
                    'website' => $company->website,
                    'npwp' => $company->npwp,
                    'logo_path' => $company->logo_path,
                ];

                $logoPath = $company->logo_path;
                $removeLogo = (bool) ($data['remove_logo'] ?? false);

                if ($storedPath !== null) {
                    if ($company->logo_path !== null && $company->logo_path !== '') {
                        $oldPathToDelete = $company->logo_path;
                    }
                    $logoPath = $storedPath;
                } elseif ($removeLogo) {
                    if ($company->logo_path !== null && $company->logo_path !== '') {
                        $oldPathToDelete = $company->logo_path;
                    }
                    $logoPath = null;
                }

                $company->fill([
                    'name' => trim((string) $data['name']),
                    'legal_name' => $this->nullableTrim($data['legal_name'] ?? null),
                    'address' => $this->nullableTrim($data['address'] ?? null),
                    'city' => $this->nullableTrim($data['city'] ?? null),
                    'phone' => $this->nullableTrim($data['phone'] ?? null),
                    'email' => $this->nullableTrim($data['email'] ?? null),
                    'website' => $this->nullableTrim($data['website'] ?? null),
                    'npwp' => $this->nullableTrim($data['npwp'] ?? null),
                    'logo_path' => $logoPath,
                ]);
                $company->save();

                $newValues = [
                    'name' => $company->name,
                    'legal_name' => $company->legal_name,
                    'address' => $company->address,
                    'city' => $company->city,
                    'phone' => $company->phone,
                    'email' => $company->email,
                    'website' => $company->website,
                    'npwp' => $company->npwp,
                    'logo_path' => $company->logo_path,
                ];

                $this->auditLogService->record(
                    action: 'settings.company.updated',
                    auditable: $company,
                    summary: "Memperbarui profil perusahaan: {$company->name}",
                    oldValues: $oldValues,
                    newValues: $newValues,
                    actor: $actor,
                );

                return $company;
            });

            if ($oldPathToDelete !== null && $oldPathToDelete !== $storedPath) {
                Storage::disk('public')->delete($oldPathToDelete);
            }

            return $company;
        } catch (\Throwable $e) {
            if ($storedPath !== null) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function updateGeneral(array $data, ?User $actor = null): array
    {
        return DB::transaction(function () use ($data, $actor): array {
            $warehouseId = (int) $data['default_warehouse_id'];

            $warehouse = Warehouse::query()
                ->where('id', $warehouseId)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($warehouse === null) {
                throw ValidationException::withMessages([
                    'default_warehouse_id' => 'Gudang default tidak ditemukan atau tidak aktif.',
                ]);
            }

            $company = Company::query()
                ->where('id', $this->getCompany()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentSettings = $this->getTypedSettingsMap();
            $currentDefaultWarehouse = $this->resolveDefaultWarehouse($currentSettings['default_warehouse_id'] ?? null);

            $oldValues = [
                'default_warehouse_id' => $currentDefaultWarehouse?->id,
                'allow_negative_stock' => (bool) ($currentSettings['allow_negative_stock'] ?? false),
                'pos_rounding_unit' => (int) ($currentSettings['pos_rounding_unit'] ?? 0),
                'pos_rounding_mode' => (string) ($currentSettings['pos_rounding_mode'] ?? 'nearest'),
                'receipt_header' => $company->receipt_header,
                'receipt_footer' => $company->receipt_footer,
            ];

            Warehouse::query()->where('is_default', true)->where('id', '!=', $warehouse->id)->lockForUpdate()->update(['is_default' => false]);
            $warehouse->forceFill(['is_default' => true])->save();

            $allowNegativeStock = (bool) $data['allow_negative_stock'];
            $roundingUnit = (int) $data['pos_rounding_unit'];
            $roundingMode = (string) $data['pos_rounding_mode'];

            $this->upsertSetting('general', 'default_warehouse_id', (string) $warehouse->id, 'integer', 'Gudang default aplikasi', $actor?->id);
            $this->upsertSetting('inventory', 'allow_negative_stock', $allowNegativeStock ? 'true' : 'false', 'boolean', 'Izinkan stok minus secara global', $actor?->id);
            $this->upsertSetting('pos', 'pos_rounding_unit', (string) $roundingUnit, 'integer', 'Satuan pembulatan total struk kasir', $actor?->id);
            $this->upsertSetting('pos', 'pos_rounding_mode', $roundingMode, 'string', 'Arah pembulatan total struk kasir', $actor?->id);

            $company->fill([
                'receipt_header' => $this->nullableTrim($data['receipt_header'] ?? null),
                'receipt_footer' => $this->nullableTrim($data['receipt_footer'] ?? null),
            ]);
            $company->save();

            $newValues = [
                'default_warehouse_id' => $warehouse->id,
                'allow_negative_stock' => $allowNegativeStock,
                'pos_rounding_unit' => $roundingUnit,
                'pos_rounding_mode' => $roundingMode,
                'receipt_header' => $company->receipt_header,
                'receipt_footer' => $company->receipt_footer,
            ];

            $this->auditLogService->record(
                action: 'settings.general.updated',
                auditable: $company,
                summary: 'Memperbarui pengaturan umum aplikasi',
                oldValues: $oldValues,
                newValues: $newValues,
                actor: $actor,
            );

            return $newValues;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function updateAppearance(
        array $data,
        ?UploadedFile $backgroundFile = null,
        ?User $actor = null,
    ): array {
        $storedPath = null;
        $oldPathToDelete = null;

        try {
            if ($backgroundFile !== null) {
                $storedPath = $backgroundFile->store('appearance', 'public');
            }

            $result = DB::transaction(function () use ($data, $storedPath, $actor, &$oldPathToDelete): array {
                $company = Company::query()
                    ->where('id', $this->getCompany()->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $currentSettings = $this->getTypedSettingsMap();
                $currentBackground = is_string($currentSettings['background_path'] ?? null)
                    ? trim((string) $currentSettings['background_path'])
                    : '';

                $oldValues = [
                    'theme_color' => (string) ($currentSettings['theme_color'] ?? 'blue'),
                    'theme_mode' => (string) ($currentSettings['theme_mode'] ?? 'light'),
                    'background_path' => $currentBackground !== '' ? $currentBackground : null,
                ];

                $nextBackground = $currentBackground !== '' ? $currentBackground : null;
                $removeBackground = (bool) ($data['remove_background'] ?? false);

                if ($storedPath !== null) {
                    if ($currentBackground !== '') {
                        $oldPathToDelete = $currentBackground;
                    }
                    $nextBackground = $storedPath;
                } elseif ($removeBackground) {
                    if ($currentBackground !== '') {
                        $oldPathToDelete = $currentBackground;
                    }
                    $nextBackground = null;
                }

                $themeColor = (string) $data['theme_color'];
                $themeMode = (string) $data['theme_mode'];

                $this->upsertSetting('appearance', 'theme_color', $themeColor, 'string', 'Tema warna antarmuka', $actor?->id);
                $this->upsertSetting('appearance', 'theme_mode', $themeMode, 'string', 'Mode tampilan terang atau gelap', $actor?->id);
                $this->upsertSetting('appearance', 'background_path', $nextBackground ?? '', 'string', 'Gambar latar aplikasi utama dan login', $actor?->id);

                $newValues = [
                    'theme_color' => $themeColor,
                    'theme_mode' => $themeMode,
                    'background_path' => $nextBackground,
                ];

                $this->auditLogService->record(
                    action: 'settings.appearance.updated',
                    auditable: $company,
                    summary: "Memperbarui tampilan aplikasi ({$themeColor}, mode {$themeMode})",
                    oldValues: $oldValues,
                    newValues: $newValues,
                    actor: $actor,
                );

                return $newValues;
            });

            if ($oldPathToDelete !== null && $oldPathToDelete !== $storedPath) {
                Storage::disk('public')->delete($oldPathToDelete);
            }

            return $result;
        } catch (\Throwable $e) {
            if ($storedPath !== null) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function getTypedSettingsMap(): array
    {
        $rows = Setting::query()->get(['key', 'value', 'type']);
        $mapped = [];

        foreach ($rows as $row) {
            $mapped[$row->key] = match ($row->type) {
                'boolean' => in_array(strtolower((string) $row->value), ['1', 'true', 'yes', 'on'], true),
                'integer' => is_numeric($row->value) ? (int) $row->value : 0,
                'decimal' => (string) $row->value,
                'json' => json_decode((string) $row->value, true),
                default => $row->value,
            };
        }

        return $mapped;
    }

    private function resolveDefaultWarehouse(mixed $settingWarehouseId): ?Warehouse
    {
        if (is_numeric($settingWarehouseId) && (int) $settingWarehouseId > 0) {
            $warehouse = Warehouse::query()
                ->where('id', (int) $settingWarehouseId)
                ->where('is_active', true)
                ->first(['id', 'code', 'name', 'is_default']);

            if ($warehouse !== null) {
                return $warehouse;
            }
        }

        return Warehouse::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first(['id', 'code', 'name', 'is_default']);
    }

    private function upsertSetting(
        string $group,
        string $key,
        string $value,
        string $type,
        string $description,
        ?int $updatedBy,
    ): void {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => $value,
                'type' => $type,
                'description' => $description,
                'updated_by' => $updatedBy,
            ],
        );
    }

    private function publicFileUrl(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $trimmed = ltrim(trim($path), '/');
        if ($trimmed === '') {
            return null;
        }

        return '/storage/'.$trimmed;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
