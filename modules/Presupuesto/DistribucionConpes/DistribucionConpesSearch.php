<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

use DateTimeImmutable;

/**
 * Los filtros de Buscar: el número, el detalle, las fechas (las dos o
 * ninguna) y el estado; 25 por página por defecto, null para todos.
 */
final readonly class DistribucionConpesSearch
{
    public const int PER_PAGE = 25;

    public function __construct(
        public string $number = '',
        public string $text = '',
        public string $from = '',
        public string $to = '',
        public string $status = '',
        public int $page = 1,
        public ?int $perPage = self::PER_PAGE,
    ) {
    }

    /**
     * Lee numero, texto, fecha_inicial, fecha_final (Y-m-d), estado (S o N),
     * pagina y por_pagina (0 para todos).
     *
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = function (string $key) use ($text): string {
            $value = $text($key);
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

            return $parsed !== false && $parsed->format('Y-m-d') === $value ? $value : '';
        };
        $from = $date('fecha_inicial');
        $to = $date('fecha_final');
        if ($from === '' || $to === '') {
            $from = $to = '';
        }
        $perPage = (int) $text('por_pagina');

        return new self(
            preg_replace('/\D/', '', $text('numero')) ?? '',
            $text('texto'),
            $from,
            $to,
            in_array($text('estado'), ['S', 'N'], true) ? $text('estado') : '',
            max(1, (int) $text('pagina')),
            $text('por_pagina') === '' ? self::PER_PAGE : ($perPage > 0 ? $perPage : null),
        );
    }

    /**
     * Los mismos filtros, todas las filas.
     */
    public function all(): self
    {
        return new self($this->number, $this->text, $this->from, $this->to, $this->status, 1, null);
    }

    public function filtersByDate(): bool
    {
        return $this->from !== '';
    }
}
