<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

/**
 * One line of a generated format: what is saved in the detail table, plus what
 * the legacy screen showed and exported when it differed from it.
 */
final readonly class FilaExogena
{
    /**
     * @param  string  $concepto  the concept code proposed (or saved)
     * @param  int  $egreso  `id_egre`
     * @param  int  $orden  `id_cxp`
     * @param  string  $detalle  `detalle`, as saved
     * @param  string  $fuente  `tipoegre`: EG or EN
     * @param  string  $tipo  payroll type (2276 only)
     * @param  list<string>  $csv  the cells of the legacy CSV line
     */
    public function __construct(
        public string $concepto,
        public int $egreso,
        public int $orden,
        public string $fecha,
        public string $tercero,
        public string $detalle,
        public float $valor,
        public float $retefte,
        public float $reteiva,
        public string $fuente,
        public string $tipo = '',
        public ?int $egresoMostrado = null,
        public ?string $descripcionMostrada = null,
        public ?string $estadoMostrado = null,
        public ?float $retefteMostrada = null,
        public array $csv = [],
        public ?int $id = null,
    ) {
    }

    /**
     * A saved line of the format's detail table.
     */
    public static function fromRow(FormatoExogena $format, object $row): self
    {
        return new self(
            concepto: (string) $row->concepto,
            egreso: (int) $row->id_egre,
            orden: (int) $row->id_cxp,
            fecha: (string) $row->fecha,
            tercero: (string) $row->tercero,
            detalle: (string) $row->detalle,
            valor: (float) $row->valor,
            retefte: (float) $row->retefte,
            reteiva: (float) $row->reteiva,
            fuente: (string) $row->{$format->sourceColumn()},
            tipo: $format->hasPayrollType() ? (string) $row->tipo : '',
            id: isset($row->id) ? (int) $row->id : null,
        );
    }

    /**
     * Tells whether the lines on the screen are still the ones the server has.
     *
     * @param  list<self>  $rows
     */
    public static function fingerprint(array $rows): string
    {
        return md5(serialize(array_map(static fn (self $row): array => [$row->concepto, $row->egreso, $row->orden, $row->fecha, $row->tercero, $row->detalle, $row->valor, $row->retefte, $row->reteiva, $row->fuente, $row->tipo], $rows)));
    }

    /**
     * What the screen's table shows.
     *
     * @return array<string, string|int|float>
     */
    public function toArray(string $nombre): array
    {
        return [
            'concepto' => $this->concepto,
            'egreso' => $this->egresoMostrado ?? $this->egreso,
            'tipo' => $this->tipo,
            'orden' => $this->orden,
            'tercero' => $this->tercero,
            'nombre' => $nombre,
            'fecha' => $this->fecha,
            'valor' => $this->valor,
            'retefte' => $this->retefteMostrada ?? $this->retefte,
            'reteiva' => $this->reteiva,
            // The legacy screens upper-cased only the unaccented letters.
            'descripcion' => strtoupper($this->descripcionMostrada ?? $this->detalle),
            'estado' => strtoupper($this->estadoMostrado ?? $this->fuente),
        ];
    }
}
