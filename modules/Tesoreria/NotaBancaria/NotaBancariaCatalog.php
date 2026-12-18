<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * What the bank note screens read, as vue/tesoreria/teso-notasbancarias_new.php
 * read it (buscaTM, buscaCC, buscaCU, vCuenta, buscaGB and the budget lookup
 * of guardar).
 *
 * Kept on purpose, each with a test: a charge's accounting concept and its
 * budget line come from its latest year in `tesogastosbancarios_det`, not
 * from the note's; the account is the concept's for the cost center at the
 * latest start date on or before the note's date (first by `credito`); a
 * bank account typed by its number is found even when inactive, while the
 * picker lists only active ones.
 */
final class NotaBancariaCatalog
{
    private const string THIRD_PARTY_NAME = "COALESCE(NULLIF(t.razonsocial, ''), CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, '')), '')";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The movement types (`tipo_movdocumentos` code 01 of module 3): the value
     * is the id followed by the code ("101"), the first is the default.
     *
     * @return list<array{value: string, name: string}>
     */
    public function movementTypes(): array
    {
        return array_map(fn (object $row): array => [
            'value' => $row->id.$row->codigo,
            'name' => (string) $row->descripcion,
        ], $this->db->table('tipo_movdocumentos')->select('id', 'codigo', 'descripcion')->where('codigo', '01')->where('modulo', '3')->orderBy('id')->get()->all());
    }

    /**
     * Active cost centers of the entity.
     *
     * @return list<array{code: string, name: string}>
     */
    public function costCenters(): array
    {
        return array_map(fn (object $row): array => ['code' => (string) $row->id_cc, 'name' => (string) $row->nombre], $this->db->table('centrocosto')
            ->select('id_cc', 'nombre')->where('estado', 'S')->where('entidad', 'S')->orderBy('id_cc')->get()->all());
    }

    /**
     * The picker's accounts: every active bank account with its bank and
     * accounting account, by accounting account and bank.
     *
     * @return list<CuentaBancaria>
     */
    public function bankAccounts(): array
    {
        return array_map(fn (object $row): CuentaBancaria => self::bankAccountFrom($row), $this->bankAccountQuery()
            ->where('b.estado', 'S')->orderBy('b.cuenta')->orderBy('b.tercero')->get()->all());
    }

    /**
     * The account with that number at the bank, preferring an active one.
     */
    public function bankAccount(string $number): ?CuentaBancaria
    {
        $row = $this->bankAccountQuery()->where('b.ncuentaban', $number)->orderByRaw("b.estado = 'S' DESC")->orderBy('b.cuenta')->first();

        return $row === null ? null : self::bankAccountFrom($row);
    }

    /**
     * The active charges, by code, with their account for the cost center
     * and date ('' when the concept has none: the screen does not offer it).
     *
     * @return list<GastoBancario>
     */
    public function bankCharges(string $date, string $costCenter): array
    {
        return array_map(
            fn (object $row): GastoBancario => $this->charge($row, $date, $costCenter),
            $this->db->table('tesogastosbancarios')->select('codigo', 'nombre', 'tipo')->where('estado', 'S')->orderBy('codigo')->get()->all(),
        );
    }

    /**
     * One charge, active or not (an edited note may carry a retired one).
     */
    public function bankCharge(string $code, string $date, string $costCenter): ?GastoBancario
    {
        $row = $this->db->table('tesogastosbancarios')->select('codigo', 'nombre', 'tipo')->where('codigo', $code)->first();

        return $row === null ? null : $this->charge($row, $date, $costCenter);
    }

    /**
     * The charge's budget line, from its latest row whatever its year,
     * module or state, when it has a budget account and a source.
     *
     * @return array{account: string, source: string, classifier: string}|null
     */
    public function budgetLine(string $code): ?array
    {
        $row = $this->db->table('tesogastosbancarios_det')->select('cuentapres', 'fuente', 'cuenta_clasificadora')
            ->where('codigo', $code)->orderByDesc('vigencia')->orderBy('id_det')->first();
        if ($row === null || (string) $row->cuentapres === '' || in_array((string) $row->fuente, ['', '0'], true)) {
            return null;
        }

        return ['account' => (string) $row->cuentapres, 'source' => (string) $row->fuente, 'classifier' => (string) $row->cuenta_clasificadora];
    }

    private function charge(object $row, string $date, string $costCenter): GastoBancario
    {
        $code = (string) $row->codigo;
        $details = fn (): Builder => $this->db->table('tesogastosbancarios_det')
            ->where('codigo', $code)->where('tipoconce', 'GB')->where('modulo', '4')->where('estado', 'S');
        $latestYear = $details()->max('vigencia');
        $concept = $latestYear === null ? '' : (string) $details()->where('vigencia', $latestYear)->orderBy('id_det')->value('concepto');

        return new GastoBancario($code, (string) $row->nombre, (string) $row->tipo, $concept, $concept === '' ? '' : $this->conceptAccount($concept, $date, $costCenter));
    }

    private function conceptAccount(string $concept, string $date, string $costCenter): string
    {
        $accounts = fn (): Builder => $this->db->table('conceptoscontables_det')
            ->where('modulo', '4')->where('tipo', 'GB')->where('cc', $costCenter)->where('tipocuenta', 'N')->where('codigo', $concept);
        $startsOn = $accounts()->where('fechainicial', '<=', $date)->max('fechainicial');
        if ($startsOn === null) {
            return '';
        }

        return (string) $accounts()->where('fechainicial', $startsOn)->orderBy('credito')->orderBy('id_det')->value('cuenta');
    }

    private function bankAccountQuery(): Builder
    {
        return $this->db->table('tesobancosctas as b')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'b.tercero')
            ->leftJoin('cuentasnicsp as n', 'n.cuenta', '=', 'b.cuenta')
            ->select('b.ncuentaban', 'b.cuenta', 'b.tercero', 'b.tipo')
            ->selectRaw("COALESCE(n.nombre, '') AS nombre_cuenta")
            ->selectRaw(self::THIRD_PARTY_NAME.' AS nombre_banco');
    }

    private static function bankAccountFrom(object $row): CuentaBancaria
    {
        return new CuentaBancaria((string) $row->ncuentaban, (string) $row->cuenta, (string) $row->nombre_cuenta, (string) $row->tercero, (string) $row->nombre_banco, (string) $row->tipo);
    }
}
