<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe;

use App\Search\SearchInput;

/**
 * Los filtros con que se pide un informe. Los que el informe no usa quedan
 * vacíos, aunque lleguen.
 */
final readonly class ConsultaInforme
{
    /**
     * @param  string  $from  Y-m-d; '' si el informe es a una fecha de corte
     * @param  string  $until  Y-m-d
     * @param  string  $type  una llave de FichaInforme::$types; '' todas
     * @param  string  $status  una llave de FichaInforme::$statuses
     * @param  string  $account  el número de la cuenta bancaria (CuentaOrigen::$account); '' todas
     * @param  string  $thirdParty  el documento; '' todos
     * @param  string  $concept  ver InformeTesoreria::concepts(); '' todos
     * @param  string  $text  parte de lo que diga la fila
     * @param  bool  $isOnly  si se marcó la casilla de FichaInforme::$only
     */
    public function __construct(
        public string $from,
        public string $until,
        public string $type = '',
        public string $status = '',
        public string $account = '',
        public string $thirdParty = '',
        public string $concept = '',
        public string $text = '',
        public bool $isOnly = false,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  fecha_inicial, fecha_final, tipo, estado, cuenta, tercero, concepto, texto y solo (1)
     *
     * @throws InvalidInforme
     */
    public static function fromInput(InformeTesoreria $report, array $input): self
    {
        $filters = new SearchInput($input);
        $sheet = $report->ficha();
        $from = $sheet->isAtDate ? '' : self::day($filters->date('fecha_inicial'), 'La fecha inicial');
        $until = self::day($filters->date('fecha_final'), $sheet->isAtDate ? 'La fecha de corte' : 'La fecha final');
        if ($from > $until) {
            throw new InvalidInforme('La fecha inicial no puede ser mayor que la final.');
        }

        return new self(
            $from,
            $until,
            $filters->choice('tipo', $sheet->types),
            $filters->choice('estado', $sheet->statuses) ?: (string) array_key_first($sheet->statuses),
            $sheet->hasAccount ? $filters->text('cuenta') : '',
            $sheet->hasThirdParty ? $filters->text('tercero') : '',
            $sheet->conceptLabel !== '' ? $filters->text('concepto') : '',
            $filters->text('texto'),
            $sheet->only !== '' && $filters->text('solo') === '1',
        );
    }

    public function isAnnulled(): bool
    {
        return $this->status === InformeTesoreria::ANNULLED;
    }

    /**
     * Si el texto buscado está en alguno de los datos, sin mirar tildes ni
     * mayúsculas.
     */
    public function hasText(string|int ...$values): bool
    {
        return $this->text === '' || str_contains(self::plain(implode(' ', $values)), self::plain($this->text));
    }

    public function heading(InformeTesoreria $report): EncabezadoInforme
    {
        return new EncabezadoInforme($report->ficha()->title, $this->from, $this->until, $this->filtersLabel($report));
    }

    private function filtersLabel(InformeTesoreria $report): string
    {
        $sheet = $report->ficha();
        $parts = array_filter([
            $sheet->types === [] ? '' : "{$sheet->typeLabel}: ".($sheet->types[$this->type] ?? 'Todos'),
            $sheet->statuses === [] ? '' : 'Estado: '.$sheet->statuses[$this->status],
            $this->account === '' ? '' : "Cuenta: {$this->account}",
            $this->thirdParty === '' ? '' : "Tercero: {$this->thirdParty}",
            $this->concept === '' ? '' : "{$sheet->conceptLabel}: {$this->concept}",
            $this->text === '' ? '' : "Texto: {$this->text}",
            $this->isOnly ? $sheet->only : '',
        ]);

        return $parts === [] ? 'Ninguno' : implode(' · ', $parts);
    }

    private static function plain(string $text): string
    {
        return strtr(mb_strtolower($text), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
    }

    private static function day(string $date, string $name): string
    {
        [$year, $month, $day] = array_map(intval(...), explode('-', $date === '' ? '0-0-0' : $date));

        return checkdate($month, $day, $year) ? $date : throw new InvalidInforme("{$name} no es válida.");
    }
}
