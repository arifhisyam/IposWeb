<?php

namespace Database\Seeders;

use App\Models\Period;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class PeriodSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now('Asia/Jakarta');
        $start = $now->copy()->startOfMonth();
        $end = $now->copy()->endOfMonth();

        Period::updateOrCreate(
            [
                'year' => (int) $now->format('Y'),
                'month' => (int) $now->format('n'),
            ],
            [
                'name' => $now->locale('id')->translatedFormat('F Y'),
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'status' => 'open',
            ]
        );
    }
}
