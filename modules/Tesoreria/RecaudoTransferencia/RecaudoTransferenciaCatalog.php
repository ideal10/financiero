<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Where a settlement can be collected, as HelperPaginacion::cuentasBancarias()
 * and mediosDePago() (the pickers) and HelperVarios::getCuentaBanco() and
 * getMedioPago() (the account a stored collection was collected in) did.
 *
 * Kept on purpose, each with a test: the bank accounts offered are the
 * active ones whose holder and accounting account exist, found by any part
 * of the holder's name, the accounting account, the number or the holder's
 * document; the payment media are the active ones found by the start of
 * their name, accounting account or `tercero`; a stored collection is read
 * back by its account number (`ncuentaban`) in `tesobancosctas`, or, for a
 * settlement without financing (SSF), by the medium whose `tercero` is that
 * number.
 */
final class RecaudoTransferenciaCatalog
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The bank account picker.
     *
     * @return list<CuentaRecaudo>
     */
    public function bankAccounts(string $term = ''): array
    {
        $query = $this->bankQuery()->orderBy('b.cuenta')->orderBy('b.ncuentaban');
        if ($term !== '') {
            $query->where(fn (Builder $match): Builder => $match->where('t.razonsocial', 'like', '%'.$term.'%')->orWhere('b.cuenta', 'like', '%'.$term.'%')
                ->orWhere('b.ncuentaban', 'like', '%'.$term.'%')->orWhere('b.tercero', 'like', '%'.$term.'%'));
        }

        return array_map(CuentaRecaudo::fromBankRow(...), $query->get()->all());
    }

    /**
     * The payment medium picker (settlements without financing).
     *
     * @return list<CuentaRecaudo>
     */
    public function paymentMediums(string $term = ''): array
    {
        $query = $this->db->table('tesomediodepago')->select('id', 'nombre', 'cuentacontable', 'tercero')->where('estado', 'S')->orderBy('id');
        if ($term !== '') {
            $query->where(fn (Builder $match): Builder => $match->where('nombre', 'like', $term.'%')->orWhere('cuentacontable', 'like', $term.'%')->orWhere('tercero', 'like', $term.'%'));
        }

        return array_map(CuentaRecaudo::fromMediumRow(...), $query->get()->all());
    }

    /**
     * The picker's bank account with that accounting account (the primary
     * key of `tesobancosctas`).
     */
    public function bankAccount(string $account): ?CuentaRecaudo
    {
        $row = $this->bankQuery()->where('b.cuenta', $account)->first();

        return $row === null ? null : CuentaRecaudo::fromBankRow($row);
    }

    /**
     * The picker's active payment medium with that id.
     */
    public function paymentMedium(int $id): ?CuentaRecaudo
    {
        $row = $this->db->table('tesomediodepago')->select('id', 'nombre', 'cuentacontable', 'tercero')->where('estado', 'S')->where('id', $id)->first();

        return $row === null ? null : CuentaRecaudo::fromMediumRow($row);
    }

    /**
     * Where a stored collection was collected, from its account number: the
     * first active medium whose `tercero` is it (a settlement collected in a
     * medium) or the active bank account with that number; null when there is
     * none any more.
     */
    public function collectedIn(string $number, bool $inMedium): ?CuentaRecaudo
    {
        if ($inMedium) {
            $row = $this->db->table('tesomediodepago')->select('id', 'nombre', 'cuentacontable', 'tercero')->where('estado', 'S')->where('tercero', $number)->first();

            return $row === null ? null : CuentaRecaudo::fromMediumRow($row);
        }
        $row = $this->bankQuery()->where('b.ncuentaban', $number)->first();

        return $row === null ? null : CuentaRecaudo::fromBankRow($row);
    }

    private function bankQuery(): Builder
    {
        return $this->db->table('tesobancosctas as b')
            ->join('terceros as t', 'b.tercero', '=', 't.cedulanit')
            ->join('cuentasnicsp as n', 'b.cuenta', '=', 'n.cuenta')
            ->select('t.razonsocial', 'b.cuenta', 'b.ncuentaban', 'b.tipo', 'b.tercero')
            ->where('b.estado', 'S');
    }
}
