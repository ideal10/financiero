<?php

declare(strict_types=1);

namespace Modules\Mipg\Tareas;

use DateTimeImmutable;
use Modules\Mipg\AtencionCiudadano\EstadoRadicado;
use Modules\Mipg\AtencionCiudadano\RadicacionRepository;

/**
 * What the inbox lists: whose tasks (the user's, or those they assigned),
 * pending or finished, and the filters: text, internal or external, and the
 * dates of the assignment (both or none). The pending ones come all
 * together; the finished ones by pages.
 */
final readonly class TareaSearch
{
    public const string MINE = 'mias';

    public const string ASSIGNED = 'asignadas';

    public const int PER_PAGE = 50;

    public const array KINDS = [RadicacionRepository::TASK => 'Internas', RadicacionRepository::FILING => 'Externas'];

    /**
     * @param  string  $kind  '' for both, or a key of KINDS
     * @param  bool  $paged  false brings every finished task, for the Excel and the PDF
     */
    public function __construct(
        public string $view = self::MINE,
        public bool $finished = false,
        public string $text = '',
        public string $kind = '',
        public string $from = '',
        public string $to = '',
        public int $page = 1,
        public bool $paged = true,
    ) {
    }

    /**
     * Reads vista, terminadas (1 or 0), texto, clase, fecha_inicial,
     * fecha_final (Y-m-d) and pagina.
     *
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = function (string $key) use ($text): string {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $text($key));

            return $parsed !== false && $parsed->format('Y-m-d') === $text($key) ? $text($key) : '';
        };
        $hasDates = $date('fecha_inicial') !== '' && $date('fecha_final') !== '';

        return new self(
            $text('vista') === self::ASSIGNED ? self::ASSIGNED : self::MINE,
            $text('terminadas') === '1',
            $text('texto'),
            isset(self::KINDS[$text('clase')]) ? $text('clase') : '',
            $hasDates ? $date('fecha_inicial') : '',
            $hasDates ? $date('fecha_final') : '',
            max(1, (int) $text('pagina')),
        );
    }

    /** The same filters, every row. */
    public function all(): self
    {
        return new self($this->view, $this->finished, $this->text, $this->kind, $this->from, $this->to, 1, false);
    }

    /**
     * The filters as the Excel and the PDF print them, label => value.
     *
     * @return array<string, string>
     */
    public function labels(): array
    {
        return array_filter([
            'Vista' => ($this->view === self::MINE ? 'Mis tareas' : 'Asignadas por mí').', '.($this->finished ? 'terminadas' : 'pendientes'),
            'Clase' => $this->view === self::MINE ? self::KINDS[$this->kind] ?? '' : '',
            'Asignadas' => $this->from === '' ? '' : 'Del '.EstadoRadicado::displayDate($this->from).' al '.EstadoRadicado::displayDate($this->to),
            'Texto' => $this->text,
        ], fn (string $value): bool => $value !== '');
    }
}
