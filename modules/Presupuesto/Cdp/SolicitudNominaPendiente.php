<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * Una solicitud de CDP de nómina (`ccpet_solicitudnomina_cdp_cab`) que
 * espera su CDP: `id` es la llave de la tabla y `number` lo que el usuario
 * lee, que es también lo que guarda `hum_nom_cdp_rp.solicitud`.
 */
final readonly class SolicitudNominaPendiente
{
    /**
     * @param  string  $requestDate  Y-m-d
     * @param  float  $total  el valor con que se hizo la solicitud
     */
    public function __construct(
        public int $id,
        public int $number,
        public string $fiscalYear,
        public string $requestDate,
        public int $payrollId,
        public string $purpose,
        public float $total,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  una fila de `ccpet_solicitudnomina_cdp_cab`
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            number: (int) $row['consecutivo'],
            fiscalYear: (string) $row['vigencia'],
            requestDate: (string) $row['fecha'],
            payrollId: (int) $row['id_nom'],
            purpose: (string) $row['descripcion'],
            total: (float) $row['total'],
        );
    }

    /**
     * @return array<string, int|float|string>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
