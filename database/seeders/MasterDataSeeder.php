<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\PointRule;
use App\Models\Salesman;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['code' => 'PCS', 'name' => 'Pcs', 'description' => 'Satuan eceran per buah'],
            ['code' => 'BOX', 'name' => 'Box / Dus', 'description' => 'Satuan kotak atau dus'],
            ['code' => 'LSN', 'name' => 'Lusin', 'description' => '12 buah'],
            ['code' => 'KG', 'name' => 'Kilogram', 'description' => 'Satuan berat kilogram'],
            ['code' => 'SET', 'name' => 'Set', 'description' => 'Satuan paket atau set'],
            ['code' => 'JASA', 'name' => 'Jasa', 'description' => 'Satuan layanan / servis'],
        ];

        foreach ($units as $unit) {
            Unit::updateOrCreate(
                ['code' => $unit['code']],
                [
                    'name' => $unit['name'],
                    'description' => $unit['description'],
                    'is_active' => true,
                ]
            );
        }

        $categories = [
            ['code' => 'UMUM', 'name' => 'Barang Umum'],
            ['code' => 'ELEKTRONIK', 'name' => 'Elektronik & Aksesoris'],
            ['code' => 'ATK', 'name' => 'Alat Tulis Kantor'],
            ['code' => 'JASA', 'name' => 'Jasa & Servis'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['code' => $category['code']],
                [
                    'name' => $category['name'],
                    'is_active' => true,
                ]
            );
        }

        $mainWarehouse = Warehouse::updateOrCreate(
            ['code' => 'GD-UTAMA'],
            [
                'name' => 'Gudang Utama',
                'address' => 'Lokasi Toko Utama',
                'is_default' => true,
                'is_active' => true,
            ]
        );

        $adminUser = User::where('username', 'admin')->first();
        if ($adminUser !== null) {
            $adminUser->warehouses()->syncWithoutDetaching([
                $mainWarehouse->id => ['is_default' => true],
            ]);
        }

        $accountCash = Account::where('code', '1101')->value('id');
        $accountPos = Account::where('code', '1102')->value('id');
        $accountBank = Account::where('code', '1103')->value('id');
        $accountAp = Account::where('code', '2101')->value('id');
        $accountAr = Account::where('code', '1110')->value('id');

        $banks = [
            ['code' => 'KAS', 'name' => 'Kas Utama', 'type' => 'cash', 'account_id' => $accountCash, 'card_fee_percent' => '0.0000'],
            ['code' => 'KAS-POS', 'name' => 'Kas Laci Kasir', 'type' => 'cash', 'account_id' => $accountPos, 'card_fee_percent' => '0.0000'],
            ['code' => 'BCA', 'name' => 'Bank BCA', 'type' => 'bank', 'account_id' => $accountBank, 'card_fee_percent' => '0.0000'],
        ];

        foreach ($banks as $bank) {
            Bank::updateOrCreate(
                ['code' => $bank['code']],
                [
                    'name' => $bank['name'],
                    'type' => $bank['type'],
                    'account_id' => $bank['account_id'],
                    'card_fee_percent' => $bank['card_fee_percent'],
                    'is_active' => true,
                ]
            );
        }

        $groupUmum = CustomerGroup::updateOrCreate(
            ['code' => 'UMUM'],
            [
                'name' => 'Umum',
                'price_level' => 1,
                'discount_percent' => '0.0000',
                'description' => 'Pelanggan eceran / walk-in',
                'is_active' => true,
            ]
        );

        CustomerGroup::updateOrCreate(
            ['code' => 'GROSIR'],
            [
                'name' => 'Grosir',
                'price_level' => 2,
                'discount_percent' => '5.0000',
                'description' => 'Pelanggan grosir level 2',
                'is_active' => true,
            ]
        );

        $groupMember = CustomerGroup::updateOrCreate(
            ['code' => 'MEMBER'],
            [
                'name' => 'Member',
                'price_level' => 3,
                'discount_percent' => '2.0000',
                'description' => 'Pelanggan member tetap',
                'is_active' => true,
            ]
        );

        Customer::updateOrCreate(
            ['code' => 'UMUM'],
            [
                'customer_group_id' => $groupUmum->id,
                'name' => 'Pelanggan Umum (Tunai)',
                'term_days' => 0,
                'credit_limit' => '0.00',
                'point_balance' => '0.00',
                'receivable_account_id' => $accountAr,
                'is_active' => true,
            ]
        );

        Customer::updateOrCreate(
            ['code' => 'CUST-001'],
            [
                'customer_group_id' => $groupMember->id,
                'name' => 'Pelanggan Member Contoh',
                'phone' => '081200000001',
                'term_days' => 14,
                'credit_limit' => '10000000.00',
                'point_balance' => '0.00',
                'receivable_account_id' => $accountAr,
                'is_active' => true,
            ]
        );

        Supplier::updateOrCreate(
            ['code' => 'SUP-001'],
            [
                'name' => 'PT Pemasok Utama',
                'contact_person' => 'Bagian Penjualan',
                'phone' => '021-5550200',
                'term_days' => 30,
                'payable_account_id' => $accountAp,
                'is_active' => true,
            ]
        );

        Salesman::updateOrCreate(
            ['code' => 'SLS-001'],
            [
                'name' => 'Sales Umum',
                'commission_type' => 'none',
                'commission_rate' => '0.0000',
                'commission_amount' => '0.00',
                'is_active' => true,
            ]
        );

        PointRule::updateOrCreate(
            ['code' => 'PR-DEFAULT'],
            [
                'name' => 'Aturan Point Standar (Rp10.000 = 1 Point)',
                'customer_group_id' => null,
                'item_id' => null,
                'calc_mode' => 'per_amount',
                'min_transaction_amount' => '10000.00',
                'amount_per_point' => '10000.00',
                'points_earned' => '1.00',
                'point_redeem_value' => '100.00',
                'min_redeem_points' => '10.00',
                'valid_days' => 365,
                'priority' => 10,
                'is_active' => true,
            ]
        );
    }
}
