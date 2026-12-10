<?php

namespace App\Support;

/**
 * Hasil PriceService::quote(). Semua angka berupa string desimal.
 */
final readonly class PriceQuote
{
    public const SOURCE_NONE = 'none';

    public function __construct(
        public int $itemId,
        public int $itemUnitId,
        public string $qty,
        public int $priceLevel,
        public string $price,
        public ?string $discountChain,
        public string $discountPercent,
        public string $discountAmount,
        public string $netPrice,
        public string $subtotal,
        public string $source,
    ) {}

    public function hasPrice(): bool
    {
        return $this->source !== self::SOURCE_NONE;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'item_id' => $this->itemId,
            'item_unit_id' => $this->itemUnitId,
            'qty' => $this->qty,
            'price_level' => $this->priceLevel,
            'price' => $this->price,
            'discount_chain' => $this->discountChain,
            'discount_percent' => $this->discountPercent,
            'discount_amount' => $this->discountAmount,
            'net_price' => $this->netPrice,
            'subtotal' => $this->subtotal,
            'source' => $this->source,
            'has_price' => $this->hasPrice(),
        ];
    }
}
