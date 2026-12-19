<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

/**
 * A line of the contract's scope (`ccp_registro_contrato_det`): a free item
 * when the contract does not go to the warehouse, or a warehouse article
 * (`cod_articulo`, the article's group and code joined) when it does. Its
 * total is the quantity times the unit value, to two decimals.
 */
final readonly class ItemContrato
{
    public function __construct(
        public string $description,
        public string $unit,
        public float $quantity,
        public float $unitValue,
        public ?string $articleCode = null,
        private ?float $storedTotal = null,
    ) {
    }

    /**
     * A line as the screen posts it: description, unit, quantity,
     * unit_value, for an article article_code, and for a line already saved
     * its total. A free item's unit is stored in capitals, as the legacy
     * screen did when it was added. A posted total is kept only when the
     * unit value's cut cents explain its difference from the product.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidRegistroContrato
     */
    public static function fromInput(array $input, bool $isArticle): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $number = static fn (string $key): ?float => is_numeric($text($key)) ? (float) $text($key) : null;

        $articleCode = $isArticle ? $text('article_code') : null;
        $quantity = $number('quantity');
        $unitValue = $number('unit_value');
        $posted = $number('total');
        $product = round(($quantity ?? 0.0) * ($unitValue ?? 0.0), 2);
        $keepsTotal = $posted !== null && $posted >= $product && $posted - $product < max($quantity ?? 0.0, 0.01);
        $raw = static fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
        $item = new self(
            /* Stored as typed, as the legacy screen did; only a blank one is refused. */
            $raw('description'),
            $isArticle ? $raw('unit') : mb_strtoupper($raw('unit')),
            $quantity ?? 0.0,
            $unitValue ?? 0.0,
            $articleCode,
            $keepsTotal ? round($posted, 2) : null,
        );

        if (trim($item->description) === '' || trim($item->unit) === '' || $quantity === null || $unitValue === null || ($isArticle && preg_match('/^\d+$/', (string) $articleCode) !== 1)) {
            throw new InvalidRegistroContrato('Todos los campos de los items son obligatorios.');
        }
        if ($item->total() <= 0) {
            throw new InvalidRegistroContrato("El subtotal del item \"{$item->description}\" debe ser mayor a 0.");
        }

        return $item;
    }

    public function total(): float
    {
        return $this->storedTotal ?? round($this->quantity * $this->unitValue, 2);
    }

    public function isArticle(): bool
    {
        return $this->articleCode !== null;
    }

    /**
     * @return array{description: string, unit: string, quantity: float, unit_value: float, total: float, article_code: string|null}
     */
    public function toArray(): array
    {
        return [
            'description' => $this->description,
            'unit' => $this->unit,
            'quantity' => $this->quantity,
            'unit_value' => $this->unitValue,
            'total' => $this->total(),
            'article_code' => $this->articleCode,
        ];
    }
}
