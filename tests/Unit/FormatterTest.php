<?php

namespace Tests\Unit;

use App\Support\Formatter;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class FormatterTest extends TestCase
{
    public function test_currency_formatting_matches_indonesian_rupiah_convention(): void
    {
        $this->assertSame('Rp1.250.000', Formatter::currency('1250000.00'));
        $this->assertSame('Rp0', Formatter::currency(0));
        $this->assertSame('– Rp5.510', Formatter::currency('-5510'));
        $this->assertSame('Rp19.500,5', Formatter::currency('19500.50', true));
    }

    public function test_date_formatting_uses_dd_mm_yyyy_and_asia_jakarta_timezone(): void
    {
        $utcMidnight = Carbon::create(2026, 12, 8, 20, 0, 0, 'UTC');

        // 20:00 UTC on 08/12/2026 is 03:00 WIB on 09/12/2026
        $this->assertSame('09/12/2026', Formatter::date($utcMidnight));
        $this->assertSame('09/12/2026 03:00', Formatter::dateTime($utcMidnight));
    }
}
