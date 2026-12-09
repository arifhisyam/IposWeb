<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\DisplayType;
use App\Models\LabelDesign;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class CompanySettingSeeder extends Seeder
{
    public function run(): void
    {
        Company::updateOrCreate(
            ['code' => 'MAIN'],
            [
                'name' => 'IPOS 4.0 Retail & Grosir',
                'legal_name' => 'PT Contoh Niaga Indonesia',
                'address' => 'Jl. Merdeka No. 1',
                'city' => 'Jakarta',
                'phone' => '021-5550100',
                'email' => 'info@iposweb.local',
                'receipt_header' => "TERIMA KASIH ATAS KUNJUNGAN ANDA\nHARGA SUDAH TERMASUK LAYANAN",
                'receipt_footer' => 'Barang yang sudah dibeli tidak dapat ditukar/dikembalikan tanpa struk.',
                'currency_code' => 'IDR',
                'timezone' => 'Asia/Jakarta',
            ]
        );

        $settings = [
            ['group' => 'general', 'key' => 'date_format', 'value' => 'd/m/Y', 'type' => 'string', 'description' => 'Format tanggal tampilan'],
            ['group' => 'general', 'key' => 'timezone', 'value' => 'Asia/Jakarta', 'type' => 'string', 'description' => 'Zona waktu aplikasi'],
            ['group' => 'general', 'key' => 'currency_symbol', 'value' => 'Rp', 'type' => 'string', 'description' => 'Simbol mata uang'],
            ['group' => 'inventory', 'key' => 'allow_negative_stock', 'value' => 'false', 'type' => 'boolean', 'description' => 'Izinkan stok minus secara global'],
            ['group' => 'pos', 'key' => 'pos_rounding_unit', 'value' => '0', 'type' => 'integer', 'description' => 'Satuan pembulatan total struk kasir'],
            ['group' => 'pos', 'key' => 'pos_rounding_mode', 'value' => 'nearest', 'type' => 'string', 'description' => 'Arah pembulatan total struk kasir'],
            ['group' => 'appearance', 'key' => 'theme_color', 'value' => 'blue', 'type' => 'string', 'description' => 'Tema warna antarmuka'],
            ['group' => 'appearance', 'key' => 'theme_mode', 'value' => 'light', 'type' => 'string', 'description' => 'Mode tampilan terang atau gelap'],
            ['group' => 'appearance', 'key' => 'background_path', 'value' => '', 'type' => 'string', 'description' => 'Gambar latar aplikasi utama dan login'],
            ['group' => 'sales', 'key' => 'max_sale_salesmen', 'value' => '4', 'type' => 'integer', 'description' => 'Maksimal sales dalam satu nota'],
            ['group' => 'loyalty', 'key' => 'point_enabled', 'value' => 'true', 'type' => 'boolean', 'description' => 'Aktifkan sistem point pelanggan'],
        ];

        foreach ($settings as $item) {
            Setting::updateOrCreate(
                ['key' => $item['key']],
                [
                    'group' => $item['group'],
                    'value' => $item['value'],
                    'type' => $item['type'],
                    'description' => $item['description'],
                ]
            );
        }

        LabelDesign::updateOrCreate(
            ['code' => 'BARCODE-33X15'],
            [
                'name' => 'Label Barcode 33x15mm (2 Kolom)',
                'target_type' => 'barcode',
                'paper_width_mm' => '70.00',
                'paper_height_mm' => '15.00',
                'columns_per_row' => 2,
                'config_json' => [
                    'gap_mm' => 2,
                    'show_price' => true,
                    'show_name' => true,
                    'barcode_type' => 'CODE128',
                ],
                'is_default' => true,
                'is_active' => true,
            ]
        );

        LabelDesign::updateOrCreate(
            ['code' => 'SHELF-60X30'],
            [
                'name' => 'Label Harga Rak 60x30mm',
                'target_type' => 'shelf',
                'paper_width_mm' => '60.00',
                'paper_height_mm' => '30.00',
                'columns_per_row' => 1,
                'config_json' => [
                    'show_code' => true,
                    'show_unit' => true,
                    'show_price' => true,
                ],
                'is_default' => false,
                'is_active' => true,
            ]
        );

        DisplayType::updateOrCreate(
            ['code' => 'BROWSER-DEFAULT'],
            [
                'name' => 'Layar Pelanggan Browser (Dual Screen)',
                'connection_type' => 'browser',
                'line_count' => 2,
                'chars_per_line' => 20,
                'welcome_line_1' => 'SELAMAT DATANG',
                'welcome_line_2' => 'IPOS 4.0',
                'commands_json' => [
                    'mode' => 'websocket',
                    'clear_on_idle' => true,
                ],
                'is_active' => true,
            ]
        );

        DisplayType::updateOrCreate(
            ['code' => 'VFD-SERIAL-2X20'],
            [
                'name' => 'Pole Display VFD Serial 2x20',
                'connection_type' => 'serial',
                'port_name' => 'COM1',
                'baud_rate' => 9600,
                'line_count' => 2,
                'chars_per_line' => 20,
                'welcome_line_1' => 'SELAMAT DATANG',
                'welcome_line_2' => 'SILAKAN BAYAR',
                'commands_json' => [
                    'init' => [27, 64],
                    'clear' => [12],
                    'cursor_line_1' => [27, 108, 1, 1],
                    'cursor_line_2' => [27, 108, 1, 2],
                ],
                'is_active' => true,
            ]
        );
    }
}
