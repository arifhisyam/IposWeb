<?php

namespace Database\Seeders;

use App\Models\NumberFormat;
use Illuminate\Database\Seeder;

class NumberFormatSeeder extends Seeder
{
    public function run(): void
    {
        $formats = [
            ['doc_type' => 'purchase_order', 'name' => 'Pesanan Pembelian', 'prefix' => 'PO', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'purchase', 'name' => 'Faktur Pembelian', 'prefix' => 'PB', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'purchase_return', 'name' => 'Retur Pembelian', 'prefix' => 'RB', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'sales_order', 'name' => 'Pesanan Penjualan', 'prefix' => 'SO', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'sale', 'name' => 'Faktur Penjualan', 'prefix' => 'PJ', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'pos_sale', 'name' => 'Penjualan Kasir POS', 'prefix' => 'POS', 'pattern' => '{PREFIX}/{YYYY}{MM}{DD}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'daily'],
            ['doc_type' => 'sale_return', 'name' => 'Retur Penjualan', 'prefix' => 'RJ', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'stock_opening_balance', 'name' => 'Saldo Awal Stok', 'prefix' => 'SA', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'stock_adjustment_in', 'name' => 'Item Masuk', 'prefix' => 'IM', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'stock_adjustment_out', 'name' => 'Item Keluar', 'prefix' => 'IK', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'stock_opname', 'name' => 'Stock Opname', 'prefix' => 'OP', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'stock_transfer', 'name' => 'Transfer Gudang', 'prefix' => 'TR', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'stock_assembly', 'name' => 'Perakitan Item', 'prefix' => 'AS', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'down_payment', 'name' => 'Uang Muka (DP)', 'prefix' => 'DP', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'payment_payable', 'name' => 'Pembayaran Hutang', 'prefix' => 'BH', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'payment_receivable', 'name' => 'Pembayaran Piutang', 'prefix' => 'BP', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'cash_in', 'name' => 'Kas Masuk', 'prefix' => 'KM', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'cash_out', 'name' => 'Kas Keluar', 'prefix' => 'KK', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'cash_transfer', 'name' => 'Transfer Kas', 'prefix' => 'TK', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'journal', 'name' => 'Jurnal Umum', 'prefix' => 'JU', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'point_redemption', 'name' => 'Penukaran Point', 'prefix' => 'PT', 'pattern' => '{PREFIX}/{YYYY}{MM}/{SEQ}', 'seq_padding' => 4, 'reset_period' => 'monthly'],
            ['doc_type' => 'cashier_shift', 'name' => 'Shift Kasir', 'prefix' => 'SH', 'pattern' => '{PREFIX}/{YYYY}{MM}{DD}/{SEQ}', 'seq_padding' => 3, 'reset_period' => 'daily'],
        ];

        foreach ($formats as $format) {
            NumberFormat::updateOrCreate(
                ['doc_type' => $format['doc_type']],
                [
                    'name' => $format['name'],
                    'prefix' => $format['prefix'],
                    'pattern' => $format['pattern'],
                    'seq_padding' => $format['seq_padding'],
                    'reset_period' => $format['reset_period'],
                    'is_active' => true,
                ]
            );
        }
    }
}
