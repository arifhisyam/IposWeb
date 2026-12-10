<?php

namespace Tests\Unit;

use App\Support\DecimalHelper;
use App\Support\DiscountChain;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DiscountChainTest extends TestCase
{
    public function test_chain_is_applied_sequentially(): void
    {
        $net = DiscountChain::apply('100000', '10+5+2');

        $this->assertSame(0, bccomp($net, '83790', 10));
        $this->assertSame('83790', DecimalHelper::round($net, 0));
        $this->assertSame('0.8379000000', DiscountChain::factor('10+5+2'));
        $this->assertSame('16.21', DiscountChain::effectivePercent('10+5+2'));
    }

    public function test_empty_chain_means_no_discount(): void
    {
        $this->assertSame([], DiscountChain::parse(null));
        $this->assertSame([], DiscountChain::parse('  '));
        $this->assertNull(DiscountChain::normalize(''));
        $this->assertSame('1.0000000000', DiscountChain::factor(null));
        $this->assertSame('0.00', DiscountChain::effectivePercent(null));
    }

    public function test_chain_is_normalized(): void
    {
        $this->assertSame('10+5.5+2', DiscountChain::normalize(' 10 + 5,50 + 2.00 '));
        $this->assertSame('100', DiscountChain::normalize('100'));
        $this->assertSame(['12.50'], DiscountChain::parse('12.5'));
    }

    public function test_full_discount_gives_zero(): void
    {
        $this->assertSame('0', DecimalHelper::round(DiscountChain::apply('50000', '100'), 0));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidChains(): array
    {
        return [
            'huruf' => ['abc'],
            'plus ganda' => ['10++5'],
            'diakhiri plus' => ['10+5+'],
            'diawali plus' => ['+10'],
            'minus' => ['10+-5'],
            'persen' => ['10%+5'],
            'nol' => ['0'],
            'tingkat nol' => ['10+0+2'],
            'lebih dari 100' => ['101'],
            'tiga desimal' => ['10.125'],
            'pemisah koma' => ['10,5,2'],
            'enam tingkat' => ['1+1+1+1+1+1'],
        ];
    }

    #[DataProvider('invalidChains')]
    public function test_invalid_format_is_rejected(string $chain): void
    {
        $this->assertFalse(DiscountChain::isValid($chain));

        $this->expectException(InvalidArgumentException::class);
        DiscountChain::parse($chain);
    }

    public function test_round_half_up_without_float(): void
    {
        $this->assertSame('10344', DecimalHelper::round('10343.8755', 0));
        $this->assertSame('10343', DecimalHelper::round('10343.4999', 0));
        $this->assertSame('1.01', DecimalHelper::round('1.005', 2));
        $this->assertSame('-2', DecimalHelper::round('-1.5', 0));
        $this->assertSame('0.00', DecimalHelper::round('-0.001', 2));
    }
}
