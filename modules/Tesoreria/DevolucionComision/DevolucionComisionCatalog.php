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
 * - las obligaciones (movimiento 201) no reversadas (estado R); una anulada (N)
 *   se sigue ofreciendo. Desde diciembre de 2026 deben estar marcadas como
 *   comisión, igual que en la legalización, y tener algo sin legalizar ni
 *   devolver. Haberse devuelto en parte ya no las saca de la lista: una
 *   obligación puede tener varias devoluciones;
 * - the active bank accounts whose holder is a third party and whose
 *   accounting account is in the NICSP chart.
 */
final class DevolucionComisionCatalog
{
    /** El nombre de `terceros` (alias t): la razón social o los nombres y apellidos. */
    public const string THIRD_PARTY_NAME = "CASE WHEN t.razonsocial IS NULL OR t.razonsocial = '' THEN TRIM(CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''))) ELSE t.razonsocial END";

    /** Lo legalizado de la obligación (alias orden) que no está anulado. */
    private const string SETTLED = "(SELECT COALESCE(SUM(l.valor_legalizacion), 0) FROM teso_legalizacion l WHERE l.cod_obligacion = orden.id_orden AND l.estado <> 'N')";

    /** Lo devuelto de la obligación (alias orden) que no está anulado. */
    private const string REFUNDED = "(SELECT COALESCE(SUM(d.valor_devolucion), 0) FROM teso_devolucion_comision d WHERE d.cod_obligacion = orden.id_orden AND d.estado <> 'N')";

    /** Los números de esas devoluciones: '3, 8'. */
    private const string REFUNDS = "(SELECT GROUP_CONCAT(d.id ORDER BY d.id SEPARATOR ', ') FROM teso_devolucion_comision d WHERE d.cod_obligacion = orden.id_orden AND d.estado <> 'N')";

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
            ->selectRaw(self::SETTLED.' AS legalizado')
            ->selectRaw(self::REFUNDED.' AS devuelto')
            ->selectRaw(self::REFUNDS.' AS devoluciones')
            ->selectRaw(self::THIRD_PARTY_NAME.' AS nombre')
            ->join('terceros as t', 'orden.tercero', '=', 't.cedulanit')
            ->where('orden.tipo_mov', '201')
            ->where('orden.estado', '!=', 'R')
            ->whereRaw("EXISTS (SELECT 1 FROM tesoordenpago_comision c WHERE c.orden_id = orden.id_orden AND c.comision = 'S')")
            ->whereRaw('ROUND(orden.valorpagar - orden.valorretenciones, 2) > ROUND('.self::SETTLED.' + '.self::REFUNDED.', 2)');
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
