<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\CambioBanco\CuentaBancaria;

/**
 * The lookups of the Crear screen, with the conditions of the legacy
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
    /** El nombre de `terceros` (alias t): la razón social o los nombres y apellidos. */
    public const string THIRD_PARTY_NAME = "CASE WHEN t.razonsocial IS NULL OR t.razonsocial = '' THEN TRIM(CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''))) ELSE t.razonsocial END";

    /** Cuántas obligaciones trae la ventana de búsqueda como máximo. */
    public const int SEARCH_LIMIT = 200;

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Las más nuevas primero y hasta SEARCH_LIMIT: antes se enviaban todas al
     * abrir la pantalla (más de 13.000 en algunas entidades).
     *
     * @param  string  $term  el número, o parte del objeto o del beneficiario (documento o nombre)
     * @return list<ObligacionDisponible>
     */
    public function obligations(string $term = ''): array
    {
        $query = $this->obligationsQuery();
        if ($term !== '') {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $query->where(fn (Builder $match): Builder => $match
                ->where('orden.id_orden', 'like', addcslashes($term, '%_\\').'%')
                ->orWhere('orden.conceptorden', 'like', $like)
                ->orWhere('orden.tercero', 'like', $like)
                ->orWhereRaw(self::THIRD_PARTY_NAME.' LIKE ?', [$like]));
        }

        return array_map(
            fn (object $row): ObligacionDisponible => ObligacionDisponible::fromRow((array) $row),
            $query->orderByDesc('orden.id_orden')->limit(self::SEARCH_LIMIT)->get()->all(),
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
            ->selectRaw(self::THIRD_PARTY_NAME.' AS nombre')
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
