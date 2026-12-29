<?php

declare(strict_types=1);

namespace App\Pdf;

use App\Query;
use mysqli;

/**
 * The entity that issues a document: the name, NIT and contact details that
 * PDF headers and footers print, from the active `configbasica` row.
 */
final readonly class Issuer
{
    public function __construct(
        public string $name,
        public string $taxId,
        public string $address = '',
        public string $phone = '',
        public string $website = '',
        public string $email = '',
    ) {
    }

    public static function current(mysqli $connection): self
    {
        $row = Query::select(
            $connection,
            "SELECT razonsocial, nit, direccion, telefono, web, email FROM configbasica WHERE estado = 'S' LIMIT 1",
        )[0] ?? [];

        return self::fromRow($row);
    }

    /**
     * @param  array<string, mixed>  $row  a `configbasica` row
     */
    public static function fromRow(array $row): self
    {
        $text = fn (string $column): string => trim((string) ($row[$column] ?? ''));

        return new self(
            $text('razonsocial'),
            $text('nit'),
            $text('direccion'),
            $text('telefono'),
            $text('web'),
            $text('email'),
        );
    }

    /**
     * The name split at the space that leaves its two lines most even, for a
     * heading where it does not fit on one. A single word stays whole.
     *
     * @return non-empty-list<string>
     */
    public function nameInTwoLines(): array
    {
        $words = preg_split('/\s+/u', trim($this->name)) ?: [''];
        $best = [implode(' ', $words)];
        $shortest = PHP_INT_MAX;
        for ($cut = 1; $cut < count($words); $cut++) {
            $lines = [implode(' ', array_slice($words, 0, $cut)), implode(' ', array_slice($words, $cut))];
            $longest = max(array_map(mb_strlen(...), $lines));
            if ($longest < $shortest) {
                [$best, $shortest] = [$lines, $longest];
            }
        }

        return $best;
    }

    /**
     * The same issuer with another email, e.g. a module's own address; an
     * empty one keeps the current email.
     */
    public function withEmail(string $email): self
    {
        $email = trim($email);

        return $email === '' ? $this : new self($this->name, $this->taxId, $this->address, $this->phone, $this->website, $email);
    }

    /**
     * The non-empty contact details, labelled for a footer.
     *
     * @return list<string>
     */
    public function contactLines(): array
    {
        $labelled = [
            'Dirección' => $this->address,
            'Teléfono' => $this->phone,
            'Email' => $this->email,
            'Página web' => $this->website,
        ];

        $lines = [];
        foreach ($labelled as $label => $value) {
            if ($value !== '') {
                $lines[] = "{$label}: {$value}";
            }
        }

        return $lines;
    }
}
