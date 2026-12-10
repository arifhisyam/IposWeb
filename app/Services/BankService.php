<?php

namespace App\Services;

use App\Models\Bank;
use App\Support\DecimalHelper;

class BankService extends MasterCrudService
{
    protected function modelClass(): string
    {
        return Bank::class;
    }

    protected function label(): string
    {
        return 'Bank';
    }

    protected function fields(): array
    {
        return ['name', 'type', 'account_number', 'account_holder', 'account_id', 'card_fee_percent'];
    }

    protected function prepare(array $attributes): array
    {
        if (array_key_exists('card_fee_percent', $attributes)) {
            $fee = $attributes['card_fee_percent'];
            $attributes['card_fee_percent'] = DecimalHelper::normalize($fee === null ? null : (string) $fee, 4);
        }

        return $attributes;
    }
}
