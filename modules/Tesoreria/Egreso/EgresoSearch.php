<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use DateTimeImmutable;

/**
 * The filters of Buscar, as teso-girarcheques-buscar.php had them: dates
 * (both or none), the number or concept, the beneficiary (document or
 * name), the payment order and the state; 25 a page by default, null for
 * all.
 */
final readonly class EgresoSearch
{
    public const int PER_PAGE = 25;

    public function __construct(
        public string $from = '',
        public string $to = '',
        public string $text = '',
        public string $thirdParty = '',
        public string $order = '',
        public string $status = '',
        public int $page = 1,
        public ?int $perPage = self::PER_PAGE,
    ) {
    }

    /**
     * Reads fecha_inicial, fecha_final (Y-m-d), texto, tercero, orden,
     * estado (S, N or R), pagina and por_pagina (0 for all).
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
            $from,
            $to,
            $text('texto'),
            $text('tercero'),
            str_replace('.', '', $text('orden')),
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
        return new self($this->from, $this->to, $this->text, $this->thirdParty, $this->order, $this->status, 1, null);
    }
}
