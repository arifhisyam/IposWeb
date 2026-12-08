<?php

namespace App\Support;

use App\Models\User;

class CostSanitizer
{
    /**
     * Sensitive HPP / cost fields that must be stripped from server payloads
     * when the authenticated user lacks the `special.view_cost` permission.
     *
     * @var list<string>
     */
    public const COST_KEYS = [
        'avg_cost',
        'last_purchase_cost',
        'unit_cost',
        'total_cost',
        'total_cogs',
        'landed_unit_cost',
        'diff_value',
        'cost_price',
        'hpp',
        'cogs',
        'gross_profit',
        'margin_percent',
    ];

    /**
     * Remove cost/HPP keys recursively from an array payload unless the user can view cost.
     *
     * @param  array<string|int, mixed>  $payload
     * @return array<string|int, mixed>
     */
    public static function sanitizeArray(array $payload, ?User $user): array
    {
        if ($user !== null && $user->canViewCost()) {
            return $payload;
        }

        return self::stripKeysRecursively($payload);
    }

    /**
     * @param  array<string|int, mixed>  $data
     * @return array<string|int, mixed>
     */
    private static function stripKeysRecursively(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($key, self::COST_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = self::stripKeysRecursively($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
