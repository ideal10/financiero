<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CuentaBancaria;

use App\Audit\AuditDetail;
use App\Query;
use Illuminate\Database\Connection;
use Modules\Contabilidad\BalancePrueba\BalancePruebaCalculator;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use mysqli;

/**
 * El saldo contable de las cuentas bancarias y la regla de que ningún
 * comprobante saque de una más de lo que tiene.
 *
 * El saldo es el del Balance de prueba: el comprobante inicial más los
 * movimientos activos desde BalancePruebaCalculator::LEDGER_START, sin los
 * centros de costo de otras entidades (concejo, personería…). Para pagar se
 * toma el menor entre el saldo a la fecha del pago y el de todo lo registrado:
 * no sirve un ingreso posterior al pago, ni lo que otro pago ya se llevó.
 *
 * Solo mira las cuentas de `tesobancosctas`: la caja y los medios de pago sin
 * situación de fondos no son plata en un banco.
 */
final class SaldoContable
{
    public const string INSUFFICIENT = 'La cuenta bancaria %s (%s) no tiene saldo contable para este comprobante: %s $%s y se necesitan $%s. Registre primero los ingresos que falten o elija otra cuenta.';

    /** Lee por su propia conexión: después del bloqueo ya ve lo que confirmó quien pagó antes. */
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Lo que forma el saldo de una cuenta, por año, el más nuevo primero: la
     * suma de lo que entró menos lo que salió es of().
     *
     * @return list<array{year: string, debit: float, credit: float, vouchers: int}>
     */
    public function byYear(string $account): array
    {
        return array_map(static fn (object $row): array => [
            'year' => (string) $row->anio,
            'debit' => round((float) $row->debito, 2),
            'credit' => round((float) $row->credito, 2),
            'vouchers' => (int) $row->comprobantes,
        ], $this->db->select(
            "SELECT YEAR(comprobante_cab.fecha) AS anio, SUM(comprobante_det.valdebito) AS debito, SUM(comprobante_det.valcredito) AS credito,
                    COUNT(DISTINCT comprobante_det.tipo_comp, comprobante_det.numerotipo) AS comprobantes
             {$this->ledgerRows(1)}
              GROUP BY YEAR(comprobante_cab.fecha)
              ORDER BY anio DESC",
            [$account, BalancePruebaCalculator::LEDGER_START],
        ));
    }

    /**
     * El saldo de cada cuenta contable con todo lo registrado.
     *
     * @param  list<string>  $accounts
     * @return array<string, float> por cuenta; las que no tienen movimientos no vienen
     */
    public function of(array $accounts): array
    {
        return array_map(static fn (array $balance): float => $balance['total'], $this->balances($accounts, '9999-12-31', null));
    }

    /**
     * El saldo de cada cuenta contable al final de un día.
     *
     * @param  list<string>  $accounts
     * @param  string  $date  Y-m-d
     * @return array<string, float> por cuenta; las que no tienen movimientos no vienen
     */
    public function at(array $accounts, string $date): array
    {
        return array_map(static fn (array $balance): float => $balance['at_date'], $this->balances($accounts, $date, null));
    }

    /**
     * Las cuentas de un catálogo, con su saldo en `balance`.
     *
     * @template T of array{account: string}
     *
     * @param  list<T>  $bankAccounts
     * @return list<T&array{balance: float}>
     */
    public function withBalances(array $bankAccounts): array
    {
        $balances = $this->of(array_column($bankAccounts, 'account'));

        return array_map(static fn (array $row): array => $row + ['balance' => $balances[$row['account']] ?? 0.0], $bankAccounts);
    }

    /**
     * Lo que un comprobante saca de cada cuenta: sus créditos menos sus débitos.
     *
     * @param  list<ComprobanteLine>  $lines
     * @return array<string, float>
     */
    public static function outgoing(array $lines): array
    {
        $outgoing = [];
        foreach ($lines as $line) {
            $outgoing[$line->account] = ($outgoing[$line->account] ?? 0.0) + (float) $line->credit - (float) $line->debit;
        }

        return $outgoing;
    }

    /**
     * Por qué no alcanza el saldo, o vacío si alcanza.
     *
     * Al editar no se cuenta lo que ya sacaba el mismo comprobante, y no se
     * revisa la cuenta de la que no saca más ni antes: uno viejo, guardado sin
     * saldo, se puede corregir.
     *
     * @param  array<string, float>  $outgoing  ver outgoing()
     * @param  string  $date  Y-m-d, la del comprobante
     * @param  ComprobanteKey|null  $own  el comprobante que se edita
     */
    public function refusal(array $outgoing, string $date, ?ComprobanteKey $own = null): string
    {
        $outgoing = array_filter($outgoing, static fn (float $value): bool => round($value, 2) > 0);
        if ($own !== null) {
            $outgoing = $this->withoutUnchanged($outgoing, $date, $own);
        }
        if ($outgoing === []) {
            return '';
        }
        // Las cuentas son números: como llaves del arreglo, PHP las vuelve enteros.
        $accounts = array_map(strval(...), array_keys($outgoing));
        $banks = $this->db->table('tesobancosctas')->whereIn('cuenta', $accounts)->orderBy('cuenta')->pluck('ncuentaban', 'cuenta')->all();
        if ($banks === []) {
            return '';
        }

        $balances = $this->balances(array_map(strval(...), array_keys($banks)), $date, $own);
        $refusals = [];
        foreach ($banks as $account => $number) {
            ['total' => $total, 'at_date' => $atDate] = $balances[$account] ?? ['total' => 0.0, 'at_date' => 0.0];
            if (round(min($total, $atDate) - $outgoing[$account], 2) < 0) {
                $refusals[] = sprintf(
                    self::INSUFFICIENT,
                    $number,
                    $account,
                    $atDate < $total ? 'al '.implode('/', array_reverse(explode('-', $date))).' tenía en libros' : 'tiene en libros',
                    AuditDetail::amount(min($total, $atDate)),
                    AuditDetail::amount($outgoing[$account]),
                );
            }
        }

        return implode(' ', $refusals);
    }

    /**
     * Lo mismo que refusal(), para guardar: antes bloquea las cuentas hasta que
     * termine la transacción de $writer, para que dos pagos a la vez no gasten
     * el mismo saldo.
     *
     * @param  array<string, float>  $outgoing
     */
    public function refusalToSave(mysqli $writer, array $outgoing, string $date, ?ComprobanteKey $own = null): string
    {
        if ($outgoing !== []) {
            $marks = implode(', ', array_fill(0, count($outgoing), '?'));
            Query::select($writer, "SELECT cuenta FROM tesobancosctas WHERE cuenta IN ({$marks}) ORDER BY cuenta FOR UPDATE", array_map(strval(...), array_keys($outgoing)));
        }

        return $this->refusal($outgoing, $date, $own);
    }

    /**
     * @param  array<string, float>  $outgoing
     * @return array<string, float>
     */
    private function withoutUnchanged(array $outgoing, string $date, ComprobanteKey $own): array
    {
        $rows = $this->db->select(
            'SELECT comprobante_det.cuenta, MAX(comprobante_cab.fecha) AS fecha, SUM(comprobante_det.valcredito) - SUM(comprobante_det.valdebito) AS sale
               FROM comprobante_det
              INNER JOIN comprobante_cab ON comprobante_cab.tipo_comp = comprobante_det.tipo_comp AND comprobante_cab.numerotipo = comprobante_det.numerotipo
              WHERE comprobante_cab.estado = 1 AND comprobante_det.tipo_comp = ? AND comprobante_det.numerotipo = ?
              GROUP BY comprobante_det.cuenta',
            [$own->type, $own->number],
        );
        foreach ($rows as $row) {
            if ($date >= (string) $row->fecha && round(($outgoing[$row->cuenta] ?? 0.0) - (float) $row->sale, 2) <= 0) {
                unset($outgoing[$row->cuenta]);
            }
        }

        return $outgoing;
    }

    /**
     * @param  list<string>  $accounts
     * @return array<string, array{total: float, at_date: float}>
     */
    private function balances(array $accounts, string $date, ?ComprobanteKey $except): array
    {
        if ($accounts === []) {
            return [];
        }
        $accounts = array_values(array_unique($accounts));
        $value = 'comprobante_det.valdebito - comprobante_det.valcredito';
        $rows = $this->db->select(
            "SELECT comprobante_det.cuenta, SUM({$value}) AS total, SUM(IF(comprobante_cab.fecha <= ?, {$value}, 0)) AS a_la_fecha
             {$this->ledgerRows(count($accounts))}
                AND NOT (comprobante_det.tipo_comp = ? AND comprobante_det.numerotipo = ?)
              GROUP BY comprobante_det.cuenta",
            [$date, ...$accounts, BalancePruebaCalculator::LEDGER_START, $except->type ?? 0, $except->number ?? 0],
        );

        $balances = [];
        foreach ($rows as $row) {
            $balances[(string) $row->cuenta] = ['total' => round((float) $row->total, 2), 'at_date' => round((float) $row->a_la_fecha, 2)];
        }

        return $balances;
    }

    /**
     * Los renglones que cuentan para el saldo, los mismos del Balance de prueba.
     * Lleva las cuentas y LEDGER_START, en ese orden.
     */
    private function ledgerRows(int $accounts): string
    {
        $marks = implode(', ', array_fill(0, $accounts, '?'));

        return "FROM comprobante_det
              INNER JOIN comprobante_cab ON comprobante_cab.tipo_comp = comprobante_det.tipo_comp AND comprobante_cab.numerotipo = comprobante_det.numerotipo
              WHERE comprobante_cab.estado = 1
                AND comprobante_det.cuenta IN ({$marks})
                AND comprobante_det.centrocosto NOT IN (SELECT id_cc FROM centrocosto WHERE entidad = 'N')
                AND (comprobante_det.tipo_comp = (SELECT IF(COUNT(*) = 0, 7, 102) FROM tipo_comprobante WHERE codigo = 102)
                     OR (".BalancePruebaCalculator::EXCLUDED_TYPES.' AND comprobante_det.tipo_comp <> 19 AND comprobante_cab.fecha >= ?))';
    }
}
