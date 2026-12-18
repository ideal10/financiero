<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\CambioBanco\CuentaBancaria;

/**
 * The lookups of the Crear screen, with the queries of the legacy
 * DevolucionComisionModel::getAllObligaciones() and getCuentasBancos()
 * (Librerias/core/Helpers.php):
 * - the payment orders (movement 201) that are not reversed (estado R) and
 *   have no active refund (estado other than N); an annulled order (N) is
 *   still offered, as the legacy list did, and so is one without a
 *   commission;
 * - the active bank accounts whose holder is a third party and whose
 *   accounting account is in the NICSP chart.
 */
final class DevolucionComisionCatalog
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return list<ObligacionDisponible> in the database's order, as the legacy list
     */
    public function obligations(): array
    {
        return array_map(
            fn (object $row): ObligacionDisponible => ObligacionDisponible::fromRow((array) $row),
            $this->obligationsQuery()->orderBy('orden.id_orden')->get()->all(),
        );
    }

    /**
     * The obligation if a refund may still be made against it, otherwise null.
     */
    public function obligation(string $number): ?ObligacionDisponible
    {
        $row = $this->obligationsQuery()->where('orden.id_orden', $number)->first();

        return $row === null ? null : ObligacionDisponible::fromRow((array) $row);
    }

    /**
     * @return list<CuentaBancaria>
     */
    public function bankAccounts(): array
    {
        return array_map(
            fn (object $row): CuentaBancaria => CuentaBancaria::fromRow((array) $row),
            $this->bankAccountsQuery()->orderBy('b.ncuentaban')->get()->all(),
        );
    }

    /**
     * The active bank account with this number, or null.
     */
    public function bankAccount(string $number): ?CuentaBancaria
    {
        $row = $this->bankAccountsQuery()->where('b.ncuentaban', $number)->first();

        return $row === null ? null : CuentaBancaria::fromRow((array) $row);
    }

    private function obligationsQuery(): Builder
    {
        return $this->db->table('tesoordenpago as orden')
            ->select('orden.id_orden', 'orden.tercero', 'orden.conceptorden')
            ->selectRaw('orden.valorpagar - orden.valorretenciones AS valor')
            ->selectRaw("CASE WHEN t.razonsocial IS NULL OR t.razonsocial = '' THEN CONCAT(t.nombre1, ' ', t.nombre2, ' ', t.apellido1, ' ', t.apellido2) ELSE t.razonsocial END AS nombre")
            ->join('terceros as t', 'orden.tercero', '=', 't.cedulanit')
            ->leftJoin('teso_devolucion_comision as d', function ($join): void {
                $join->on('orden.id_orden', '=', 'd.cod_obligacion')->where('d.estado', '!=', 'N');
            })
            ->where('orden.tipo_mov', '201')
            ->where('orden.estado', '!=', 'R')
            ->whereNull('d.cod_obligacion');
    }

    private function bankAccountsQuery(): Builder
    {
        return $this->db->table('tesobancosctas as b')
            ->select('b.cuenta', 'b.ncuentaban', 'b.tipo', 'b.tercero', 't.razonsocial')
            ->join('terceros as t', 'b.tercero', '=', 't.cedulanit')
            ->join('cuentasnicsp as c', 'b.cuenta', '=', 'c.cuenta')
            ->where('b.estado', 'S');
    }
}
