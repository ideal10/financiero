<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

use Illuminate\Database\Connection;

/**
 * The accounts of an accounting concept (`conceptoscontables_det`) in force on
 * a date.
 *
 * getConceptoDet() is meant to do this but its date filter
 * (`fechainicial = fechainicial <= '$fecha'`) is always true, so it takes the
 * newest version whatever the date. The legacy transfer collection took, for
 * each side (debit and credit), the version with the latest `fechainicial`
 * on or before the document date; so does this.
 */
final class ConceptoCuentaQuery
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The debit row and the credit row (in that order, each only if there is
     * one) of the module's concept for the cost centre, as getConceptoDet()
     * returns them.
     *
     * @return list<array<string, mixed>>
     */
    public function inForceOn(string $concept, int $module, string $type, string $costCenter, string $date): array
    {
        $rows = [];
        foreach (['debito', 'credito'] as $side) {
            $row = $this->db->table('conceptoscontables_det')
                ->where('estado', 'S')
                ->where('modulo', (string) $module)
                ->where('codigo', $concept)
                ->where('tipo', strtoupper($type))
                ->where('cc', $costCenter)
                ->where($side, 'S')
                ->where('fechainicial', '<=', $date)
                ->orderByDesc('fechainicial')
                ->orderByDesc('id_det')
                ->first();

            if ($row !== null) {
                $rows[] = (array) $row;
            }
        }

        return $rows;
    }
}
