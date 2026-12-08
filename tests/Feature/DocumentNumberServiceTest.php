<?php

namespace Tests\Feature;

use App\Models\NumberFormat;
use App\Services\DocumentNumberService;
use Database\Seeders\NumberFormatSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class DocumentNumberServiceTest extends TestCase
{
    use RefreshDatabase;

    private DocumentNumberService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(NumberFormatSeeder::class);
        $this->service = app(DocumentNumberService::class);
    }

    public function test_it_generates_sequential_numbers_and_preview_does_not_increment(): void
    {
        $date = Carbon::create(2026, 12, 8, 10, 0, 0, 'Asia/Jakarta');

        $this->assertSame('PB/202612/0001', $this->service->preview('purchase', $date));
        $this->assertSame('PB/202612/0001', $this->service->generate('purchase', $date));
        $this->assertSame('PB/202612/0002', $this->service->preview('purchase', $date));
        $this->assertSame('PB/202612/0002', $this->service->generate('purchase', $date));
    }

    public function test_it_resets_sequence_across_monthly_and_daily_periods_in_jakarta_timezone(): void
    {
        $dec = Carbon::create(2026, 12, 8, 23, 30, 0, 'Asia/Jakarta');
        $jan = Carbon::create(2027, 1, 1, 8, 0, 0, 'Asia/Jakarta');

        $this->assertSame('PB/202612/0001', $this->service->generate('purchase', $dec));
        $this->assertSame('PB/202701/0001', $this->service->generate('purchase', $jan));

        // 2026-12-08 17:30 UTC == 2026-12-09 00:30 Asia/Jakarta
        $utcLate = Carbon::create(2026, 12, 8, 17, 30, 0, 'UTC');
        $this->assertSame('POS/20261208/0001', $this->service->generate('pos_sale', $dec));
        $this->assertSame('POS/20261209/0001', $this->service->generate('pos_sale', $utcLate));
    }

    public function test_it_supports_none_and_yearly_reset_periods_and_custom_padding(): void
    {
        NumberFormat::create([
            'doc_type' => 'custom_yearly',
            'name' => 'Custom Yearly',
            'prefix' => 'CY',
            'pattern' => '{PREFIX}-{YY}-{SEQ:5}',
            'seq_padding' => 4,
            'reset_period' => 'yearly',
            'is_active' => true,
        ]);

        NumberFormat::create([
            'doc_type' => 'custom_global',
            'name' => 'Custom Global',
            'prefix' => 'GLB',
            'pattern' => '{PREFIX}/{SEQ}',
            'seq_padding' => 3,
            'reset_period' => 'none',
            'is_active' => true,
        ]);

        $y2026 = Carbon::create(2026, 5, 1, 9, 0, 0, 'Asia/Jakarta');
        $y2027 = Carbon::create(2027, 2, 1, 9, 0, 0, 'Asia/Jakarta');

        $this->assertSame('CY-26-00001', $this->service->generate('custom_yearly', $y2026));
        $this->assertSame('CY-27-00001', $this->service->generate('custom_yearly', $y2027));

        $this->assertSame('GLB/001', $this->service->generate('custom_global', $y2026));
        $this->assertSame('GLB/002', $this->service->generate('custom_global', $y2027));
    }

    public function test_it_throws_exception_for_missing_or_inactive_doc_type(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->generate('non_existent_doc_type');
    }

    public function test_it_generates_unique_numbers_over_many_iterations(): void
    {
        $date = Carbon::create(2026, 12, 8, 12, 0, 0, 'Asia/Jakarta');
        $generated = [];

        for ($i = 0; $i < 25; $i++) {
            $generated[] = $this->service->generate('sale', $date);
        }

        $this->assertCount(25, array_unique($generated));
        $this->assertSame('PJ/202612/0001', $generated[0]);
        $this->assertSame('PJ/202612/0025', $generated[24]);
    }
}
