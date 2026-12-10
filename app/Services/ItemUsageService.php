<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Support\Facades\DB;

/**
 * Menentukan apakah sebuah item sudah dipakai data lain (stok, mutasi, baris transaksi, komponen rakitan, poin).
 * Item terpakai tidak boleh dihapus dan tipenya tidak boleh diubah.
 *
 * REFERENCES = tabel yang menandakan item terpakai.
 * OWNED = tabel anak milik item sendiri (ikut terhapus bersama item), tidak dihitung sebagai "terpakai".
 * CONFIG_ONLY = bagian dari REFERENCES yang hanya pengaturan (bukan mutasi), tidak mengunci konversi satuan.
 * Tes ItemServiceTest memastikan REFERENCES + OWNED sama dengan foreign key ke tabel items di skema.
 */
class ItemUsageService
{
    /**
     * @var list<array{0: string, 1: string}>
     */
    public const REFERENCES = [
        ['stock_balances', 'item_id'],
        ['stock_movements', 'item_id'],
        ['serial_numbers', 'item_id'],
        ['stock_opening_balance_lines', 'item_id'],
        ['stock_adjustment_lines', 'item_id'],
        ['stock_opname_lines', 'item_id'],
        ['stock_transfer_lines', 'item_id'],
        ['stock_assemblies', 'assembly_item_id'],
        ['stock_assembly_lines', 'component_item_id'],
        ['assembly_components', 'component_item_id'],
        ['purchase_order_lines', 'item_id'],
        ['sales_order_lines', 'item_id'],
        ['purchase_lines', 'item_id'],
        ['purchase_return_lines', 'item_id'],
        ['sale_lines', 'item_id'],
        ['sale_return_lines', 'item_id'],
        ['point_rules', 'item_id'],
        ['point_rewards', 'item_id'],
        ['point_redemption_lines', 'item_id'],
    ];

    /**
     * @var list<array{0: string, 1: string}>
     */
    public const OWNED = [
        ['item_units', 'item_id'],
        ['item_prices', 'item_id'],
        ['item_discounts', 'item_id'],
        ['item_images', 'item_id'],
        ['assembly_components', 'assembly_item_id'],
    ];

    /**
     * @var list<array{0: string, 1: string}>
     */
    public const CONFIG_ONLY = [
        ['point_rules', 'item_id'],
        ['point_rewards', 'item_id'],
    ];

    public function isUsed(Item $item): bool
    {
        foreach (self::REFERENCES as [$table, $column]) {
            if (DB::table($table)->where($column, $item->getKey())->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Item punya mutasi bila dipakai data selain pengaturan. Setelah itu konversi satuannya terkunci.
     */
    public function hasMutation(Item $item): bool
    {
        foreach (self::REFERENCES as [$table, $column]) {
            if (in_array([$table, $column], self::CONFIG_ONLY, true)) {
                continue;
            }

            if (DB::table($table)->where($column, $item->getKey())->exists()) {
                return true;
            }
        }

        return false;
    }
}
