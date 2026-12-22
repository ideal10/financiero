<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

use DateTimeImmutable;

/**
 * The filters of Buscar, those of plan-acradicacionbuscar.php: number or
 * document, sender, type, dependency, process class and dates (both or
 * none); 25 a page by default, null for all.
 */
final readonly class RadicacionSearch
{
    public const int PER_PAGE = 25;

    /** The process classes, value => label. */
    public const array PROCESSES = [
        'AN' => 'Pendientes',
        'AC' => 'Contestados',
        'AV' => 'Vencidos',
        'LN' => 'Solo lectura',
        'DL' => 'Anulados',
    ];

    public function __construct(
        public string $number = '',
        public string $sender = '',
        public string $type = '',
        public string $dependency = '',
        public string $process = '',
        public string $from = '',
        public string $to = '',
        public int $page = 1,
        public ?int $perPage = self::PER_PAGE,
    ) {
    }

    /**
     * Reads numero, tercero, tipo, dependencia, proceso, fecha_inicial,
     * fecha_final (Y-m-d), pagina and por_pagina (0 for all).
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
            $text('numero'),
            $text('tercero'),
            ctype_digit($text('tipo')) ? $text('tipo') : '',
            ctype_digit($text('dependencia')) ? $text('dependencia') : '',
            isset(self::PROCESSES[$text('proceso')]) ? $text('proceso') : '',
            $from,
            $to,
            max(1, (int) $text('pagina')),
            $text('por_pagina') === '' ? self::PER_PAGE : ($perPage > 0 ? $perPage : null),
        );
    }

    /**
     * The same filters, every row.
     */
    public function all(): self
    {
        return new self($this->number, $this->sender, $this->type, $this->dependency, $this->process, $this->from, $this->to, 1, null);
    }

    public function filtersByDate(): bool
    {
        return $this->from !== '';
    }

    /**
     * The filters in use as the Excel and the PDF print them, label => value.
     *
     * @param  string  $typeName  the name of the type filtered by
     * @param  string  $dependencyName  the name of the dependency filtered by
     * @return array<string, string>
     */
    public function labels(string $typeName = '', string $dependencyName = ''): array
    {
        return array_filter([
            'Fechas' => $this->filtersByDate() ? 'Del '.EstadoRadicado::displayDate($this->from).' al '.EstadoRadicado::displayDate($this->to) : '',
            'Clase de proceso' => self::PROCESSES[$this->process] ?? '',
            'Dependencia' => $this->dependency === '' ? '' : ($dependencyName !== '' ? $dependencyName : $this->dependency),
            'Tipo de radicación' => $this->type === '' ? '' : ($typeName !== '' ? $typeName : $this->type),
            'Número o documento' => $this->number,
            'Tercero' => $this->sender,
        ], fn (string $value): bool => $value !== '');
    }
}
