<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CatalogoCuentas;

/**
 * A level of the NICSP chart (`nivelesctasing`): how many digits it adds and
 * how long its codes are. Level 1 is "1", level 2 "11", level 3 "1105"…
 */
final readonly class AccountLevel
{
    public function __construct(
        public int $level,
        public int $digits,
        public int $positions,
        public bool $isActive = true,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a `nivelesctasing` row
     */
    public static function fromRow(array $row): self
    {
        return new self((int) $row['id_nivel'], (int) $row['digitos'], (int) $row['posiciones'], (string) $row['estado'] === 'S');
    }
}
