<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

use DateTimeImmutable;

/**
 * Los filtros de Presupuesto > Actos administrativos > Buscar.
 *
 * Se conserva de la pantalla legacy: el rango de fechas siempre se aplica
 * (por defecto del 1 de enero a hoy) y el texto busca por el inicio de la
 * descripción. Nuevo: el texto también encuentra el acto de ese número, y
 * hay filtro por estado.
 */
final readonly class BusquedaActoAdministrativoFilters
{
    /** Los tamaños de página que ofrece la pantalla; 0 es todos los actos. */
    public const array PAGE_SIZES = [25, 50, 100, 250, 500, 1000];

    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public string $text = '',
        public string $status = '',
        public int $perPage = 25,
        public int $page = 1,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  date_from, date_to, text, status, per_page ('' for all), page
     */
    public static function fromInput(array $input, string $today): self
    {
        $date = fn (string $key, string $default): string => self::isDate($value = trim((string) ($input[$key] ?? ''))) ? $value : $default;
        $perPage = trim((string) ($input['per_page'] ?? '25'));
        $status = trim((string) ($input['status'] ?? ''));

        return new self(
            $date('date_from', substr($today, 0, 4).'-01-01'),
            $date('date_to', $today),
            mb_substr(trim((string) ($input['text'] ?? '')), 0, 200),
            array_key_exists($status, ActoAdministrativo::STATUS_NAMES) ? $status : '',
            $perPage === '' ? 0 : (in_array((int) $perPage, self::PAGE_SIZES, true) ? (int) $perPage : 25),
            max(1, (int) ($input['page'] ?? 1)),
        );
    }

    private static function isDate(string $value): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $parsed !== false && $parsed->format('Y-m-d') === $value;
    }
}
