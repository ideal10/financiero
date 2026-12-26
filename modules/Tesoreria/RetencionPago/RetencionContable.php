<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use mysqli;

/**
 * Contabiliza las retenciones de una orden de pago según su parametrización
 * (`tesoparametros.conta_pago` 1: se causan en la obligación).
 *
 * El valor de cada retención se reparte entre los rubros de la orden según lo
 * que vale cada uno, y lo de cada centro de costo entre las líneas de la
 * retención según su porcentaje (Reparto). Con situación de fondos:
 *
 *     crédito  cuenta del concepto de ingreso (RI), una por línea
 *     débito   cuenta por pagar de los rubros, que baja por lo retenido
 *     crédito y débito  cuenta del concepto de causación (RE), que reconoce el ingreso propio
 *
 * Sin situación de fondos la causación va al débito y el concepto SGR al
 * crédito. Cada cuenta es la vigente en la fecha de la orden.
 *
 * @phpstan-type Rubro array{account: string, name: string, value: float, cost_center: string}
 */
final readonly class RetencionContable
{
    public const string ABOVE_ORDER = 'Las retenciones no pueden superar el valor de la orden de pago.';

    public const string SGR_INCOMPLETE = 'La retención %s no se puede contabilizar sin situación de fondos: necesita el concepto de causación y el SGR, o ninguno de los dos.';

    public function __construct(
        private RetencionDefiniciones $definitions,
        private RetencionParametrizacionCheck $check,
        private CuentasConcepto $accounts,
    ) {
    }

    public static function forMysqli(mysqli $connection): self
    {
        return new self(
            RetencionDefiniciones::forMysqli($connection),
            RetencionParametrizacionCheck::forMysqli($connection),
            CuentasConcepto::forMysqli($connection),
        );
    }

    /**
     * Las líneas del comprobante por las retenciones de la orden.
     *
     * @param  list<Rubro>  $rubros  la cuenta por pagar, el nombre y el valor de cada rubro de la orden
     * @param  list<array{id: string, name: string, value: float}>  $withholdings  las aplicadas, con el nombre que muestra la pantalla
     * @param  string  $date  Y-m-d de la orden
     * @return list<array{account: string, cost_center: string, detail: string, debit: float, credit: float}>
     *
     * @throws InvalidRetencionPago si una no existe, está mal parametrizada o no tiene cuenta vigente, o si suman más que la orden
     */
    public function orderLines(array $rubros, array $withholdings, string $date, bool $withFunds): array
    {
        $withholdings = array_values(array_filter($withholdings, static fn (array $withholding): bool => $withholding['value'] > 0));
        if ($withholdings === []) {
            return [];
        }
        $rubros = array_values(array_filter($rubros, static fn (array $rubro): bool => $rubro['value'] > 0));
        if (round(array_sum(array_column($withholdings, 'value')) - array_sum(array_column($rubros, 'value')), 2) > 0) {
            throw new InvalidRetencionPago(self::ABOVE_ORDER);
        }

        $definitions = array_map(fn (array $withholding): RetencionDefinicion => $this->definitions->byId($withholding['id'])
            ?? throw new InvalidRetencionPago("La retención {$withholding['name']} no existe."), $withholdings);
        $this->check->assertUsable($definitions);

        $lines = [];
        foreach ($withholdings as $index => $withholding) {
            array_push($lines, ...$this->withholdingLines($definitions[$index], $withholding, $rubros, $date, $withFunds));
        }

        return $lines;
    }

    /**
     * Cuánto de una retención ya aplicada quedó en cada cuenta de ingreso, con
     * el mismo reparto de orderLines(): lo que se debe pagar al tercero. Una
     * línea sin cuenta se omite, salvo que se exijan.
     *
     * @param  list<array{value: float, cost_center: string}>  $rubros
     * @param  string|null  $destination  solo las líneas de ese destino; null, todas
     * @return list<array{account: string, cost_center: string, value: float}>
     *
     * @throws InvalidRetencionPago si se exigen las cuentas y falta una
     */
    public function incomeShares(RetencionDefinicion $withholding, float $value, array $rubros, string $date, ?string $destination = null, bool $requireAccounts = false): array
    {
        $shares = [];
        foreach (self::byCostCenter($value, $rubros) as $costCenter => $amount) {
            foreach (Reparto::of($amount, $withholding->percentages(), 100.0) as $index => $share) {
                $line = $withholding->lines[$index];
                if ($share <= 0 || $destination !== null && $line->destination !== $destination) {
                    continue;
                }
                $account = $requireAccounts
                    ? $this->accounts->require($withholding, CuentasConcepto::INCOME, $line->incomeConcept, (string) $costCenter, $date, debit: false)
                    : $this->accounts->find(CuentasConcepto::INCOME, $line->incomeConcept, (string) $costCenter, $date, debit: false);
                if ($account !== '') {
                    $shares[] = ['account' => $account, 'cost_center' => (string) $costCenter, 'value' => $share];
                }
            }
        }

        return $shares;
    }

    /**
     * @param  array{id: string, name: string, value: float}  $withholding
     * @param  list<Rubro>  $rubros
     * @return list<array{account: string, cost_center: string, detail: string, debit: float, credit: float}>
     */
    private function withholdingLines(RetencionDefinicion $definition, array $withholding, array $rubros, string $date, bool $withFunds): array
    {
        $detail = 'Descuento '.$withholding['name'];
        $payables = self::payables($withholding['value'], $rubros);
        $lines = [];
        foreach (self::byCostCenter($withholding['value'], $rubros) as $costCenter => $amount) {
            $costCenter = (string) $costCenter;
            $line = static fn (string $account, string $detail, float $debit, float $credit): array => ['account' => $account, 'cost_center' => $costCenter, 'detail' => $detail, 'debit' => $debit, 'credit' => $credit];
            $after = [];
            foreach (Reparto::of($amount, $definition->percentages(), 100.0) as $index => $share) {
                if ($share <= 0) {
                    continue;
                }
                $concepts = $definition->lines[$index];
                $income = $this->accounts->require($definition, CuentasConcepto::INCOME, $concepts->incomeConcept, $costCenter, $date, debit: false);
                if (! $withFunds) {
                    if (($concepts->causationConcept === '') !== ($concepts->sgrConcept === '')) {
                        throw new InvalidRetencionPago(sprintf(self::SGR_INCOMPLETE, $definition->label()));
                    }
                    if ($concepts->causationConcept !== '') {
                        $lines[] = $line($this->accounts->require($definition, CuentasConcepto::CAUSATION, $concepts->causationConcept, $costCenter, $date, debit: true), $detail, $share, 0.0);
                        $after[] = $line($this->accounts->require($definition, CuentasConcepto::SGR, $concepts->sgrConcept, $costCenter, $date, debit: false), $detail, 0.0, $share);
                    }
                } elseif ($definition->recognizesIncome($concepts)) {
                    $causation = $this->accounts->require($definition, CuentasConcepto::CAUSATION, $concepts->causationConcept, $costCenter, $date, debit: true);
                    array_push($after, $line($causation, $detail, 0.0, $share), $line($causation, $detail, $share, 0.0));
                }
                $lines[] = $line($income, $detail, 0.0, $share);
            }
            foreach ($payables[$costCenter] ?? [] as $account => $payable) {
                if ($payable['value'] > 0) {
                    $lines[] = $line((string) $account, $payable['detail'], $payable['value'], 0.0);
                }
            }
            array_push($lines, ...$after);
        }

        return $lines;
    }

    /**
     * Lo que baja cada cuenta por pagar, por centro de costo.
     *
     * @param  list<Rubro>  $rubros
     * @return array<array-key, array<array-key, array{value: float, detail: string}>>
     */
    private static function payables(float $value, array $rubros): array
    {
        $payables = [];
        foreach (Reparto::of($value, array_column($rubros, 'value')) as $index => $share) {
            $rubro = $rubros[$index];
            $payables[$rubro['cost_center']][$rubro['account']] ??= ['value' => 0.0, 'detail' => 'Causacion '.$rubro['name']];
            $payable = &$payables[$rubro['cost_center']][$rubro['account']];
            $payable['value'] = round($payable['value'] + $share, 2);
            unset($payable);
        }

        return $payables;
    }

    /**
     * @param  list<array{value: float, cost_center: string}>  $rubros
     * @return array<array-key, float>
     */
    private static function byCostCenter(float $value, array $rubros): array
    {
        $amounts = [];
        foreach (Reparto::of($value, array_column($rubros, 'value')) as $index => $share) {
            $costCenter = $rubros[$index]['cost_center'];
            $amounts[$costCenter] = round(($amounts[$costCenter] ?? 0.0) + $share, 2);
        }

        return $amounts;
    }
}
