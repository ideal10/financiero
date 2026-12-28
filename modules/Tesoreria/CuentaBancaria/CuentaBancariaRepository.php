<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CuentaBancaria;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Las cuentas bancarias de la entidad (`tesobancosctas`), para administrarlas:
 * todas, con lo que está mal en cada una, su saldo contable y dónde se usan.
 */
final readonly class CuentaBancariaRepository
{
    /** Las cuentas contables que pueden ser de un banco: depósitos, efectivo de uso restringido e inversiones de liquidez. */
    public const array PREFIXES = ['1110', '1132', '1223'];

    /** Los filtros propios de Buscar (FiltroListado). */
    public const array FILTERS = ['bank', 'type'];

    /** Los documentos que guardan el número, y no la cuenta contable: con otro número ya no la encontrarían. */
    private const array NUMBER_COLUMNS = [
        ['tesoegresos', 'cuentabanco'],
        ['tesoegresosnomina', 'cuentabanco'],
        ['tesoconsignaciones', 'ncuentaban'],
        ['tesonotasbancarias_det', 'ncuentaban'],
        ['tesotraslados', 'ncuentaban1'],
        ['tesotraslados', 'ncuentaban2'],
        ['tesosinidentificar', 'ncuentaban'],
        ['tesoidentificar', 'ncuentaban'],
        ['tesorecaudotransferencia', 'ncuentaban'],
        ['tesorecaudotransferencialiquidar', 'ncuentaban'],
        ['tesorecaudotransferenciasgr', 'ncuentaban'],
    ];

    public function __construct(private Connection $db, private SaldoContable $ledger)
    {
    }

    /**
     * Por cuenta contable. `search` es donde se busca el texto.
     *
     * @return list<array{code: string, name: string, search: string, bank: string, bank_name: string, number: string, type: string, active: bool, balance: float, sources: int, anomalies: list<array{type: string, message: string, error: bool}>}>
     */
    public function search(FiltroListado $filter = new FiltroListado()): array
    {
        $accounts = array_map(CuentaBancaria::fromRow(...), $this->db->table('tesobancosctas')->orderBy('cuenta')->get()->all());
        $codes = array_column($accounts, 'account');
        $charts = $this->db->table('cuentasnicsp')->whereIn('cuenta', $codes)->get(['cuenta', 'nombre', 'tipo', 'estado'])->keyBy('cuenta');
        $banks = $this->bankRows(array_column($accounts, 'bank'));
        $balances = $this->ledger->of($codes);
        $sources = $this->db->table('teso_banco_fuente')->groupBy('banco')->selectRaw('banco, COUNT(DISTINCT fuente) AS fuentes')->pluck('fuentes', 'banco');
        $byNumber = [];
        foreach ($accounts as $account) {
            $byNumber['_'.$account->number][] = $account->account;
        }

        $found = [];
        foreach ($accounts as $account) {
            $chart = $charts[$account->account] ?? null;
            $bank = $banks[$account->bank] ?? null;
            $anomalias = CuentaBancariaParametrizacion::diagnose(
                $account,
                $chart,
                $bank['active'] ?? null,
                array_values(array_diff($byNumber['_'.$account->number], [$account->account])),
            );
            $name = trim((string) ($chart->nombre ?? ''));
            $row = [
                'code' => $account->account,
                'name' => $name,
                'search' => implode(' ', [$name, $account->number, $account->bank, $bank['name'] ?? '']),
                'bank' => $account->bank,
                'bank_name' => $bank['name'] ?? '',
                'number' => $account->number,
                'type' => $account->type,
                'active' => $account->isActive,
                'balance' => $balances[$account->account] ?? 0.0,
                'sources' => (int) ($sources[$account->account] ?? 0),
                'anomalies' => array_map(static fn (Anomalia $anomalia): array => $anomalia->toArray(), $anomalias),
            ];
            if ($filter->matches($account->account, $row['search'], $account->isActive, $anomalias, $row)) {
                $found[] = $row;
            }
        }

        return $found;
    }

    public function find(string $account): ?CuentaBancaria
    {
        $row = $account === '' ? null : $this->db->table('tesobancosctas')->where('cuenta', $account)->first();

        return $row === null ? null : CuentaBancaria::fromRow($row);
    }

    /**
     * @return list<Anomalia>
     */
    public function diagnose(CuentaBancaria $account): array
    {
        return CuentaBancariaParametrizacion::diagnose(
            $account,
            $this->chart($account->account),
            $this->bankRows([$account->bank])[$account->bank]['active'] ?? null,
            $this->accountsNumbered($account->number, $account->account),
        );
    }

    /**
     * Las cuentas contables que puede tomar una cuenta bancaria: auxiliares
     * activas de bancos que no tiene otra.
     *
     * @return list<array{code: string, name: string}>
     */
    public function freeAccounts(string $term = ''): array
    {
        $term = addcslashes(trim($term), '%_\\');

        return $this->freeQuery()
            ->where(fn (Builder $match): Builder => $match->where('n.cuenta', 'like', $term.'%')->orWhere('n.nombre', 'like', '%'.$term.'%'))
            ->orderBy('n.cuenta')->get(['n.cuenta', 'n.nombre'])
            ->map(static fn (object $row): array => ['code' => (string) $row->cuenta, 'name' => trim((string) $row->nombre)])->all();
    }

    public function isFree(string $account): bool
    {
        return $this->freeQuery()->where('n.cuenta', $account)->exists();
    }

    public function accountName(string $account): string
    {
        return trim((string) ($this->chart($account)->nombre ?? ''));
    }

    /** El nombre del banco, o null si no es un tercero activo. */
    public function activeBank(string $document): ?string
    {
        $bank = $this->bankRows([$document])[$document] ?? null;

        return $bank !== null && $bank['active'] ? $bank['name'] : null;
    }

    public function bankName(string $document): string
    {
        return $this->bankRows([$document])[$document]['name'] ?? '';
    }

    /**
     * Las otras cuentas contables que tienen ese número.
     *
     * @return list<string>
     */
    public function accountsNumbered(string $number, string $except = ''): array
    {
        return $number === '' ? [] : $this->db->table('tesobancosctas')->where('ncuentaban', $number)->where('cuenta', '<>', $except)
            ->orderBy('cuenta')->pluck('cuenta')->map(strval(...))->all();
    }

    /** Si tiene movimientos contables, aun de comprobantes anulados: entonces su cuenta contable no cambia. */
    public function hasMovements(string $account): bool
    {
        return $this->db->table('comprobante_det')->where('cuenta', $account)->exists();
    }

    /** Si algún documento guarda ese número: entonces no cambia. */
    public function numberIsUsed(string $number): bool
    {
        return $number !== '' && array_any(self::NUMBER_COLUMNS, fn (array $column): bool => $this->db->table($column[0])->where($column[1], $number)->exists());
    }

    public function balance(string $account): float
    {
        return $this->ledger->of([$account])[$account] ?? 0.0;
    }

    /**
     * Lo que ha entrado y salido cada año.
     *
     * @return list<array{year: string, debit: float, credit: float, vouchers: int}>
     */
    public function movements(string $account): array
    {
        return $this->ledger->byYear($account);
    }

    /**
     * Las fuentes que solo se giran desde ella y otras (Relación fuente banco).
     *
     * @return list<array{code: string, name: string}>
     */
    public function sources(string $account): array
    {
        $codes = $this->db->table('teso_banco_fuente')->where('banco', $account)->distinct()->pluck('fuente')->map(strval(...))->all();
        usort($codes, strnatcmp(...));
        $names = $this->db->table('ccpet_fuentes_cuipo')->whereIn('codigo_fuente', $codes)
            ->where('version', $this->db->table('ccpet_fuentes_cuipo')->max('version'))->pluck('nombre', 'codigo_fuente');

        return array_map(static fn (string $code): array => ['code' => $code, 'name' => trim((string) ($names[$code] ?? ''))], $codes);
    }

    /** Cuántas chequeras tiene; se buscan por banco y número. */
    public function checkbooks(CuentaBancaria $account): int
    {
        return $this->db->table('tesochequeras')->where('banco', $account->bank)->where('cuentabancaria', $account->number)->count();
    }

    /**
     * Las cuentas anterior y siguiente, para las flechas de Ver.
     *
     * @return array{previous: string|null, next: string|null}
     */
    public function neighbors(string $account): array
    {
        $previous = $this->db->table('tesobancosctas')->where('cuenta', '<', $account)->max('cuenta');
        $next = $this->db->table('tesobancosctas')->where('cuenta', '>', $account)->min('cuenta');

        return ['previous' => $previous === null ? null : (string) $previous, 'next' => $next === null ? null : (string) $next];
    }

    private function freeQuery(): Builder
    {
        return $this->db->table('cuentasnicsp as n')->where('n.tipo', 'Auxiliar')->where('n.estado', 'S')
            ->where(function (Builder $prefixes): void {
                foreach (self::PREFIXES as $prefix) {
                    $prefixes->orWhere('n.cuenta', 'like', $prefix.'%');
                }
            })
            ->whereNotExists(fn (Builder $taken): Builder => $taken->from('tesobancosctas as b')->whereColumn('b.cuenta', 'n.cuenta'));
    }

    private function chart(string $account): ?object
    {
        return $this->db->table('cuentasnicsp')->where('cuenta', $account)->first(['nombre', 'tipo', 'estado']);
    }

    /**
     * @param  list<string>  $documents
     * @return array<string, array{name: string, active: bool}>  por documento; los que no son terceros no vienen
     */
    private function bankRows(array $documents): array
    {
        return $this->db->table('terceros')->whereIn('cedulanit', array_unique($documents))->get(['cedulanit', 'estado', ...TerceroRecord::NAME_COLUMNS])
            ->mapWithKeys(static fn (object $row): array => [(string) $row->cedulanit => ['name' => TerceroRecord::name($row), 'active' => (string) $row->estado === 'S']])->all();
    }
}
