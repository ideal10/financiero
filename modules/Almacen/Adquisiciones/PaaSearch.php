<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

/**
 * What the plan's search screen filters by. A list is of active or of
 * annulled entries, never of both, so its totals always mean something.
 */
final readonly class PaaSearch
{
    private const int DEFAULT_PER_PAGE = 25;

    /**
     * @param  string  $text  in the number or the description
     * @param  ?int  $perPage  null for every row
     */
    public function __construct(
        public string $fiscalYear,
        public string $status = PaaStore::ACTIVE,
        public string $text = '',
        public string $method = '',
        public string $source = '',
        public string $responsible = '',
        public int $page = 1,
        public ?int $perPage = self::DEFAULT_PER_PAGE,
    ) {
    }

    /**
     * Reads vigencia, estado, texto, modalidad, fuente, responsable, pagina
     * and por_pagina (empty or "0" for every row).
     *
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $perPage = $text('por_pagina');

        return new self(
            $text('vigencia'),
            $text('estado') === PaaStore::ANNULLED ? PaaStore::ANNULLED : PaaStore::ACTIVE,
            $text('texto'),
            $text('modalidad'),
            $text('fuente'),
            $text('responsable'),
            max(1, (int) $text('pagina')),
            isset($input['por_pagina']) && (int) $perPage === 0 ? null : ((int) $perPage ?: self::DEFAULT_PER_PAGE),
        );
    }

    /**
     * The same filters, every row.
     */
    public function all(): self
    {
        return new self($this->fiscalYear, $this->status, $this->text, $this->method, $this->source, $this->responsible, 1, null);
    }

    public function isAnnulled(): bool
    {
        return $this->status === PaaStore::ANNULLED;
    }
}
