<?php

declare(strict_types=1);

namespace App\Accounting\PurchaseDestination;

/**
 * The filters of Radicar destino de compra › Buscar over the filed purchase
 * destinations (`ccpetdc`, alias `dc`, with `terceros` as `t`): codigo, rp,
 * objeto, tercero, fecha_inicial, fecha_final, estado, pagina_actual and
 * limite_pagina, as the screen sends them. An empty filter does not restrict
 * the search.
 *
 * As on the legacy screen, the code and the RP are LIKE patterns without
 * wildcards (a % typed in them still works as one), the purpose and the third
 * party are matched anywhere in the text, and either date filters on its own.
 *
 *     $search = PurchaseDestinationSearch::fromInput($request);
 */
final readonly class PurchaseDestinationSearch
{
    /** The page size the screen opens with. */
    public const int DEFAULT_PAGE_SIZE = 25;

    /**
     * @param  int|null  $perPage  rows per page; null lists every filing
     */
    public function __construct(
        public string $code = '',
        public string $budgetCommitment = '',
        public string $purpose = '',
        public string $thirdParty = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public string $status = '',
        public int $page = 1,
        public ?int $perPage = self::DEFAULT_PAGE_SIZE,
    ) {
    }

    /**
     * Reads the fields the screen sends. Runs of spaces count as one, as
     * strClean() left them; a missing page size is the default one, and an
     * empty or non-positive one ("Todo") lists every filing.
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null)
            ? trim((string) preg_replace('/\s+/', ' ', (string) $input[$key]))
            : '';
        $perPage = array_key_exists('limite_pagina', $input) && is_scalar($input['limite_pagina'])
            ? (int) $input['limite_pagina']
            : self::DEFAULT_PAGE_SIZE;

        return new self(
            code: $text('codigo'),
            budgetCommitment: $text('rp'),
            purpose: $text('objeto'),
            thirdParty: $text('tercero'),
            dateFrom: $text('fecha_inicial'),
            dateTo: $text('fecha_final'),
            status: $text('estado'),
            page: max(1, (int) ($input['pagina_actual'] ?? 1)),
            perPage: $perPage > 0 ? $perPage : null,
        );
    }

    /**
     * The SQL conditions the filings must meet, each starting with AND, and
     * their parameters in order.
     *
     * @return array{sql: string, parameters: list<string>}
     */
    public function conditions(): array
    {
        $sql = '';
        $parameters = [];
        if ($this->code !== '') {
            $sql .= ' AND dc.id LIKE ?';
            $parameters[] = $this->code;
        }
        if ($this->budgetCommitment !== '') {
            $sql .= ' AND dc.consvigencia LIKE ?';
            $parameters[] = $this->budgetCommitment;
        }
        if ($this->purpose !== '') {
            $sql .= ' AND dc.detalle LIKE ?';
            $parameters[] = '%'.$this->purpose.'%';
        }
        if ($this->thirdParty !== '') {
            $sql .= " AND (dc.tercero LIKE ? OR t.cedulanit LIKE ? OR t.razonsocial LIKE ?
                       OR CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2) LIKE ?)";
            array_push($parameters, ...array_fill(0, 4, '%'.$this->thirdParty.'%'));
        }
        if ($this->dateFrom !== '') {
            $sql .= ' AND dc.fecha >= ?';
            $parameters[] = $this->dateFrom;
        }
        if ($this->dateTo !== '') {
            $sql .= ' AND dc.fecha <= ?';
            $parameters[] = $this->dateTo;
        }
        if ($this->status !== '') {
            $sql .= ' AND dc.estado = ?';
            $parameters[] = $this->status;
        }

        return ['sql' => $sql, 'parameters' => $parameters];
    }

    /**
     * Whether the conditions read `terceros`, so the count has to join it.
     */
    public function filtersByThirdParty(): bool
    {
        return $this->thirdParty !== '';
    }

    /**
     * What the filings were searched by, for the Excel heading.
     */
    public function filterLabel(): string
    {
        $parts = [];
        if ($this->code !== '') {
            $parts[] = "Código: {$this->code}";
        }
        if ($this->budgetCommitment !== '') {
            $parts[] = "RP: {$this->budgetCommitment}";
        }
        if ($this->purpose !== '') {
            $parts[] = "Objeto: {$this->purpose}";
        }
        if ($this->thirdParty !== '') {
            $parts[] = "Tercero: {$this->thirdParty}";
        }
        if ($this->dateFrom !== '' && $this->dateTo !== '') {
            $parts[] = 'Del '.self::displayDate($this->dateFrom).' al '.self::displayDate($this->dateTo);
        } elseif ($this->dateFrom !== '') {
            $parts[] = 'Desde el '.self::displayDate($this->dateFrom);
        } elseif ($this->dateTo !== '') {
            $parts[] = 'Hasta el '.self::displayDate($this->dateTo);
        }
        if ($this->status !== '') {
            $parts[] = 'Estado: '.self::statusLabel($this->status);
        }

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }

    /**
     * The same search with every filing on one page, for the Excel file.
     */
    public function allRows(): self
    {
        return new self(
            $this->code,
            $this->budgetCommitment,
            $this->purpose,
            $this->thirdParty,
            $this->dateFrom,
            $this->dateTo,
            $this->status,
            1,
            null,
        );
    }

    /**
     * The label of a filing status, as the legacy Excel wrote it: S is
     * active, N annulled and anything else reversed.
     */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'S' => 'Activo',
            'N' => 'Anulado',
            default => 'Reversado',
        };
    }

    /**
     * A Y-m-d date as d/m/Y, or as it is when it is not one.
     */
    public static function displayDate(string $date): string
    {
        $parts = explode('-', $date);

        return count($parts) === 3 ? "{$parts[2]}/{$parts[1]}/{$parts[0]}" : $date;
    }
}
