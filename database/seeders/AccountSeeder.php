<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountSetting;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['code' => '1000', 'name' => 'Aset', 'parent' => null, 'type' => 'asset', 'normal' => 'debit', 'level' => 1, 'header' => true, 'cash' => false],
            ['code' => '1100', 'name' => 'Aset Lancar', 'parent' => '1000', 'type' => 'asset', 'normal' => 'debit', 'level' => 2, 'header' => true, 'cash' => false],
            ['code' => '1101', 'name' => 'Kas Utama', 'parent' => '1100', 'type' => 'asset', 'normal' => 'debit', 'level' => 3, 'header' => false, 'cash' => true],
            ['code' => '1102', 'name' => 'Kas Laci Kasir', 'parent' => '1100', 'type' => 'asset', 'normal' => 'debit', 'level' => 3, 'header' => false, 'cash' => true],
            ['code' => '1103', 'name' => 'Bank BCA', 'parent' => '1100', 'type' => 'asset', 'normal' => 'debit', 'level' => 3, 'header' => false, 'cash' => true],
            ['code' => '1110', 'name' => 'Piutang Usaha', 'parent' => '1100', 'type' => 'asset', 'normal' => 'debit', 'level' => 3, 'header' => false, 'cash' => false],
            ['code' => '1120', 'name' => 'Uang Muka Pembelian', 'parent' => '1100', 'type' => 'asset', 'normal' => 'debit', 'level' => 3, 'header' => false, 'cash' => false],
            ['code' => '1130', 'name' => 'Persediaan Barang Dagang', 'parent' => '1100', 'type' => 'asset', 'normal' => 'debit', 'level' => 3, 'header' => false, 'cash' => false],

            ['code' => '2000', 'name' => 'Kewajiban', 'parent' => null, 'type' => 'liability', 'normal' => 'credit', 'level' => 1, 'header' => true, 'cash' => false],
            ['code' => '2100', 'name' => 'Kewajiban Lancar', 'parent' => '2000', 'type' => 'liability', 'normal' => 'credit', 'level' => 2, 'header' => true, 'cash' => false],
            ['code' => '2101', 'name' => 'Hutang Usaha', 'parent' => '2100', 'type' => 'liability', 'normal' => 'credit', 'level' => 3, 'header' => false, 'cash' => false],
            ['code' => '2102', 'name' => 'Uang Muka Penjualan', 'parent' => '2100', 'type' => 'liability', 'normal' => 'credit', 'level' => 3, 'header' => false, 'cash' => false],
            ['code' => '2103', 'name' => 'Hutang Komisi Sales', 'parent' => '2100', 'type' => 'liability', 'normal' => 'credit', 'level' => 3, 'header' => false, 'cash' => false],

            ['code' => '3000', 'name' => 'Ekuitas', 'parent' => null, 'type' => 'equity', 'normal' => 'credit', 'level' => 1, 'header' => true, 'cash' => false],
            ['code' => '3101', 'name' => 'Modal Disetor', 'parent' => '3000', 'type' => 'equity', 'normal' => 'credit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '3102', 'name' => 'Saldo Awal Ekuitas', 'parent' => '3000', 'type' => 'equity', 'normal' => 'credit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '3201', 'name' => 'Laba Ditahan', 'parent' => '3000', 'type' => 'equity', 'normal' => 'credit', 'level' => 2, 'header' => false, 'cash' => false],

            ['code' => '4000', 'name' => 'Pendapatan', 'parent' => null, 'type' => 'revenue', 'normal' => 'credit', 'level' => 1, 'header' => true, 'cash' => false],
            ['code' => '4101', 'name' => 'Penjualan Barang', 'parent' => '4000', 'type' => 'revenue', 'normal' => 'credit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '4102', 'name' => 'Pendapatan Jasa', 'parent' => '4000', 'type' => 'revenue', 'normal' => 'credit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '4103', 'name' => 'Diskon Penjualan', 'parent' => '4000', 'type' => 'revenue', 'normal' => 'debit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '4104', 'name' => 'Retur Penjualan', 'parent' => '4000', 'type' => 'revenue', 'normal' => 'debit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '4201', 'name' => 'Pendapatan Penyesuaian Stok', 'parent' => '4000', 'type' => 'revenue', 'normal' => 'credit', 'level' => 2, 'header' => false, 'cash' => false],

            ['code' => '5000', 'name' => 'Harga Pokok Penjualan', 'parent' => null, 'type' => 'cogs', 'normal' => 'debit', 'level' => 1, 'header' => true, 'cash' => false],
            ['code' => '5101', 'name' => 'Harga Pokok Penjualan (HPP)', 'parent' => '5000', 'type' => 'cogs', 'normal' => 'debit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '5102', 'name' => 'Diskon Pembelian', 'parent' => '5000', 'type' => 'cogs', 'normal' => 'credit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '5103', 'name' => 'Biaya Pembelian Lainnya', 'parent' => '5000', 'type' => 'cogs', 'normal' => 'debit', 'level' => 2, 'header' => false, 'cash' => false],

            ['code' => '6000', 'name' => 'Beban Operasional', 'parent' => null, 'type' => 'expense', 'normal' => 'debit', 'level' => 1, 'header' => true, 'cash' => false],
            ['code' => '6101', 'name' => 'Beban Komisi Sales', 'parent' => '6000', 'type' => 'expense', 'normal' => 'debit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '6102', 'name' => 'Beban Biaya Kartu / EDC', 'parent' => '6000', 'type' => 'expense', 'normal' => 'debit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '6103', 'name' => 'Beban Program Point Pelanggan', 'parent' => '6000', 'type' => 'expense', 'normal' => 'debit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '6104', 'name' => 'Beban Selisih / Penyusutan Stok', 'parent' => '6000', 'type' => 'expense', 'normal' => 'debit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '6105', 'name' => 'Beban Administrasi Bank', 'parent' => '6000', 'type' => 'expense', 'normal' => 'debit', 'level' => 2, 'header' => false, 'cash' => false],
            ['code' => '6106', 'name' => 'Beban Pembulatan Kasir', 'parent' => '6000', 'type' => 'expense', 'normal' => 'debit', 'level' => 2, 'header' => false, 'cash' => false],
        ];

        $accountIdsByCode = [];
        foreach ($accounts as $row) {
            $parentId = $row['parent'] ? ($accountIdsByCode[$row['parent']] ?? null) : null;

            $account = Account::updateOrCreate(
                ['code' => $row['code']],
                [
                    'parent_id' => $parentId,
                    'name' => $row['name'],
                    'account_type' => $row['type'],
                    'normal_balance' => $row['normal'],
                    'level' => $row['level'],
                    'is_header' => $row['header'],
                    'is_cash_bank' => $row['cash'],
                    'is_system' => true,
                    'is_active' => true,
                ]
            );

            $accountIdsByCode[$row['code']] = $account->id;
        }

        $settings = [
            ['key' => 'cash_default', 'label' => 'Akun Kas Utama', 'code' => '1101'],
            ['key' => 'pos_cash_default', 'label' => 'Akun Kas Laci Kasir', 'code' => '1102'],
            ['key' => 'bank_default', 'label' => 'Akun Bank Utama', 'code' => '1103'],
            ['key' => 'accounts_receivable', 'label' => 'Akun Piutang Usaha', 'code' => '1110'],
            ['key' => 'supplier_dp', 'label' => 'Akun Uang Muka Pembelian', 'code' => '1120'],
            ['key' => 'inventory_default', 'label' => 'Akun Persediaan Default', 'code' => '1130'],
            ['key' => 'accounts_payable', 'label' => 'Akun Hutang Usaha', 'code' => '2101'],
            ['key' => 'customer_dp', 'label' => 'Akun Uang Muka Penjualan', 'code' => '2102'],
            ['key' => 'commission_payable', 'label' => 'Akun Hutang Komisi Sales', 'code' => '2103'],
            ['key' => 'opening_equity', 'label' => 'Akun Saldo Awal Ekuitas', 'code' => '3102'],
            ['key' => 'retained_earnings', 'label' => 'Akun Laba Ditahan', 'code' => '3201'],
            ['key' => 'sales_revenue', 'label' => 'Akun Penjualan Barang', 'code' => '4101'],
            ['key' => 'service_revenue', 'label' => 'Akun Pendapatan Jasa', 'code' => '4102'],
            ['key' => 'sales_discount', 'label' => 'Akun Diskon Penjualan', 'code' => '4103'],
            ['key' => 'sales_return', 'label' => 'Akun Retur Penjualan', 'code' => '4104'],
            ['key' => 'inventory_adjustment_in', 'label' => 'Akun Selisih Lebih / Masuk Stok', 'code' => '4201'],
            ['key' => 'cogs_default', 'label' => 'Akun Harga Pokok Penjualan (HPP)', 'code' => '5101'],
            ['key' => 'purchase_discount', 'label' => 'Akun Diskon Pembelian', 'code' => '5102'],
            ['key' => 'purchase_other_cost', 'label' => 'Akun Biaya Pembelian Lainnya', 'code' => '5103'],
            ['key' => 'commission_expense', 'label' => 'Akun Beban Komisi Sales', 'code' => '6101'],
            ['key' => 'card_fee_expense', 'label' => 'Akun Beban Biaya Kartu / EDC', 'code' => '6102'],
            ['key' => 'point_expense', 'label' => 'Akun Beban Program Point', 'code' => '6103'],
            ['key' => 'inventory_adjustment_out', 'label' => 'Akun Selisih Kurang / Keluar Stok', 'code' => '6104'],
            ['key' => 'stock_opname_diff', 'label' => 'Akun Selisih Stock Opname', 'code' => '6104'],
            ['key' => 'bank_admin_expense', 'label' => 'Akun Beban Administrasi Bank', 'code' => '6105'],
            ['key' => 'rounding_expense', 'label' => 'Akun Beban Pembulatan Kasir', 'code' => '6106'],
        ];

        foreach ($settings as $item) {
            AccountSetting::updateOrCreate(
                ['setting_key' => $item['key']],
                [
                    'label' => $item['label'],
                    'account_id' => $accountIdsByCode[$item['code']] ?? null,
                ]
            );
        }
    }
}
