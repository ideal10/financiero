<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use DateTimeImmutable;

/**
 * The filters of Buscar: the note's number, the concept, dates (both or
 * none, as teso-buscanotasbancarias_new.php) and the state; 25 a page by
 * default, null for all.
 */
final readonly class NotaBancariaSearch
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
     * Reads numero, texto, fecha_inicial, fecha_final (Y-m-d), estado (S, N
     * or R), pagina and por_pagina (0 for all).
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
            in_array($text('estado'), ['S', 'N', 'R'], true) ? $text('estado') : '',
            max(1, (int) $text('pagina')),
            $text('por_pagina') === '' ? self::PER_PAGE : ($perPage > 0 ? $perPage : null),
        );
    }

    /**
     * The same filters, every row.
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
