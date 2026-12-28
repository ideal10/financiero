<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe;

/**
 * Lo que va encima de la tabla de un informe en su PDF y en su Excel.
 */
final readonly class EncabezadoInforme
{
    /**
     * @param  string  $from  Y-m-d; '' si el informe es a una fecha de corte
     * @param  string  $until  Y-m-d
     * @param  string  $filters  los demás filtros, en palabras
     * @param  string  $words  el total en letras; '' para no ponerlo
     */
    public function __construct(public string $title, public string $from, public string $until, public string $filters, public string $words = '')
    {
    }

    /** "Del 01/03/2026 al 31/03/2026" o "A 31/03/2026". */
    public function period(): string
    {
        return $this->from === '' ? 'A '.self::date($this->until) : 'Del '.self::date($this->from).' al '.self::date($this->until);
    }

    /**
     * @return array<string, string>  los campos del encabezado del PDF
     */
    public function fields(): array
    {
        return $this->from === ''
            ? ['Fecha de corte' => self::date($this->until)]
            : ['Desde' => self::date($this->from), 'Hasta' => self::date($this->until)];
    }

    /** dd/mm/aaaa. */
    public static function date(string $value): string
    {
        return implode('/', array_reverse(explode('-', $value)));
    }
}
