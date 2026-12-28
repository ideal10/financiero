<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lo que leen las pantallas de notas bancarias: cuentas, centros de costo y
 * gastos o ingresos bancarios con su cuenta contable y su rubro.
 *
 * El concepto contable y el rubro de un gasto son los de la vigencia más
 * reciente de `tesogastosbancarios_det` que no pase del año de la nota (si
 * todas son posteriores, la más reciente): así una nota de 2025 no toma la
 * fuente configurada para 2026. La cuenta es la del concepto para el centro de
 * costo, con la última fecha inicial que no pase de la fecha de la nota; entre
 * varias, la primera por `credito`.
 */
final class NotaBancariaCatalog
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Los centros de costo activos de la entidad.
     *
     * @return list<array{code: string, name: string}>
     */
    public function costCenters(): array
    {
        return array_map(fn (object $row): array => ['code' => (string) $row->id_cc, 'name' => (string) $row->nombre], $this->db->table('centrocosto')
            ->select('id_cc', 'nombre')->where('estado', 'S')->where('entidad', 'S')->orderBy('id_cc')->get()->all());
    }

    /**
     * Las cuentas bancarias activas, por cuenta contable y banco.
     *
     * @return list<CuentaBancaria>
     */
    public function bankAccounts(): array
    {
        return array_map(static fn (object $row): CuentaBancaria => self::bankAccountFrom($row), $this->bankAccountQuery()
            ->where('b.estado', 'S')->orderBy('b.cuenta')->orderBy('b.tercero')->get()->all());
    }

    /**
     * La cuenta con ese número en el banco.
     *
     * @param  string  $account  su cuenta contable, para distinguir las que comparten número; vacía si no se sabe
     * @param  bool  $withInactive  si sirve una inactiva, cuando no hay activa
     */
    public function bankAccount(string $number, string $account = '', bool $withInactive = false): ?CuentaBancaria
    {
        $query = $this->bankAccountQuery()->where('b.ncuentaban', $number);
        if ($account !== '') {
            $query->where('b.cuenta', $account);
        }
        if (! $withInactive) {
            $query->where('b.estado', 'S');
        }
        $row = $query->orderByRaw("b.estado = 'S' DESC")->orderBy('b.cuenta')->first();

        return $row === null ? null : self::bankAccountFrom($row);
    }

    /**
     * Los gastos e ingresos activos, por código, con su cuenta para el centro
     * de costo y la fecha (vacía si no tienen: la pantalla no deja escogerlos).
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
     * @param  bool  $withInactive  si sirve uno inactivo
     */
    public function bankCharge(string $code, string $date, string $costCenter, bool $withInactive = false): ?GastoBancario
    {
        $row = $this->db->table('tesogastosbancarios')->select('codigo', 'nombre', 'tipo')->where('codigo', $code)
            ->when(! $withInactive, static fn (Builder $query): Builder => $query->where('estado', 'S'))->first();

        return $row === null ? null : $this->charge($row, $date, $costCenter);
    }

    /**
     * El rubro del gasto o ingreso en el año de la nota, si tiene cuenta y fuente.
     *
     * @return array{account: string, source: string, classifier: string}|null
     */
    public function budgetLine(string $code, string $year): ?array
    {
        $row = $this->settings($code, $year);
        if ($row === null || trim((string) $row->cuentapres) === '' || in_array(trim((string) $row->fuente), ['', '0'], true)) {
            return null;
        }

        return ['account' => trim((string) $row->cuentapres), 'source' => trim((string) $row->fuente), 'classifier' => (string) $row->cuenta_clasificadora];
    }

    /**
     * Las notas activas de la misma fecha con un movimiento igual (cuenta,
     * documento, gasto o ingreso, y valor) a uno de $note: puede ser la misma
     * nota digitada dos veces.
     *
     * @param  int|null  $except  la nota que se edita
     * @return list<int>
     */
    public function repeatedIn(NuevaNotaBancaria $note, ?int $except = null): array
    {
        $rows = $this->db->table('tesonotasbancarias_cab as c')
            ->join('tesonotasbancarias_det as d', 'd.id_notabancab', '=', 'c.id_comp')
            ->where('c.fecha', $note->date)->where('c.estado', 'S')
            ->when($except !== null, static fn (Builder $query): Builder => $query->where('c.id_comp', '<>', $except))
            ->orderBy('c.id_comp')->get(['c.id_comp', 'd.ncuentaban', 'd.docban', 'd.gastoban', 'd.valor']);
        $key = static fn (string $account, string $document, string $charge, float $value): string => implode('|', [$account, mb_strtolower($document), $charge, number_format($value, 2, '.', '')]);
        $typed = array_map(static fn (array $line): string => $key($line['bank_account'], $line['document'], $line['charge'], $line['value']), $note->lines);

        return $rows->filter(static fn (object $row): bool => in_array($key((string) $row->ncuentaban, (string) $row->docban, (string) $row->gastoban, (float) $row->valor), $typed, true))
            ->map(static fn (object $row): int => (int) $row->id_comp)->unique()->values()->all();
    }

    private function charge(object $row, string $date, string $costCenter): GastoBancario
    {
        $code = (string) $row->codigo;
        $concept = (string) ($this->settings($code, substr($date, 0, 4))->concepto ?? '');

        return new GastoBancario($code, (string) $row->nombre, (string) $row->tipo, $concept, $concept === '' ? '' : $this->conceptAccount($concept, $date, $costCenter));
    }

    /**
     * La configuración (concepto, rubro y fuente) del gasto en ese año; su
     * `vigencia` dice desde cuándo rige. La usa también la pantalla donde se
     * parametriza (Modules\Tesoreria\CodigoNotaBancaria).
     */
    public function settings(string $code, string $year): ?object
    {
        return $this->db->table('tesogastosbancarios_det')->select('vigencia', 'concepto', 'cuentapres', 'fuente', 'cuenta_clasificadora')
            ->where('codigo', $code)->where('tipoconce', 'GB')->where('modulo', '4')->where('estado', 'S')
            ->orderByRaw('vigencia <= ? DESC', [$year])->orderByDesc('vigencia')->orderBy('id_det')->first();
    }

    /**
     * La cuenta contable de un concepto en un centro de costo y una fecha, vacía si no tiene.
     */
    public function conceptAccount(string $concept, string $date, string $costCenter): string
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
            ->selectRaw(TerceroRecord::nameSql('t').' AS nombre_banco');
    }

    private static function bankAccountFrom(object $row): CuentaBancaria
    {
        return new CuentaBancaria((string) $row->ncuentaban, (string) $row->cuenta, (string) $row->nombre_cuenta, (string) $row->tercero, (string) $row->nombre_banco, (string) $row->tipo);
    }
}
