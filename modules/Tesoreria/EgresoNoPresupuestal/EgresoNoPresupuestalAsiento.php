<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\Egreso\FormaPago;
use Modules\Tesoreria\RetencionPago\CuentasConcepto;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\Reparto;
use Modules\Tesoreria\RetencionPago\RetencionDefinicionLinea;

/**
 * Las líneas del comprobante de un egreso no presupuestal (tipo 15), con el
 * tercero y el centro de costo de cada concepto. No escribe nada.
 *
 *     débito   cuenta del concepto que se paga, sin lo que se le retiene
 *     crédito  cuenta del banco, de la caja o del medio de pago, por lo mismo
 *
 * y por cada retención que se practica:
 *
 *     crédito  cuenta del concepto de ingreso de la retención
 *     débito   cuenta del concepto que se paga
 *
 * así que cada concepto queda descargado por todo su valor.
 *
 * Cambia a propósito (docs/es/tesoreria/egreso-no-presupuestal.md): el débito de
 * las retenciones se reparte entre los conceptos según su valor, y se
 * retiene al centavo. Antes iba todo a la cuenta del último concepto y en pesos,
 * de modo que con varios conceptos las cuentas quedaban cruzadas.
 */
final readonly class EgresoNoPresupuestalAsiento
{
    /** El tamaño de `comprobante_det.detalle`. */
    private const int DETAIL_LENGTH = 400;

    public function __construct(private EgresoNoPresupuestalCatalog $catalog)
    {
    }

    /**
     * La cuenta de cada concepto que se paga, en el mismo orden.
     *
     * @return list<string>
     *
     * @throws InvalidEgresoNoPresupuestal si uno no tiene cuenta
     */
    public function accounts(EgresoNoPresupuestal $egreso): array
    {
        return array_map(function (EgresoLinea $line) use ($egreso): string {
            $account = $this->catalog->conceptAccount($line->kind, $line->code, $line->costCenter, $egreso->date);

            return $account !== '' ? $account : throw new InvalidEgresoNoPresupuestal(sprintf(
                '%s no tiene cuenta contable vigente al %s en el centro de costo %s: revise su concepto contable.',
                $line->label(),
                implode('/', array_reverse(explode('-', $egreso->date))),
                $line->costCenter,
            ));
        }, $egreso->lines);
    }

    /**
     * @param  list<string>  $accounts  las de accounts()
     * @return list<ComprobanteLine>
     *
     * @throws InvalidEgresoNoPresupuestal si una retención no se puede contabilizar
     */
    public function lines(EgresoNoPresupuestal $egreso, FormaPago $payment, array $accounts): array
    {
        $values = array_map(static fn (EgresoLinea $line): float => $line->value, $egreso->lines);
        $shares = array_map(static fn (EgresoRetencion $withholding): array => self::inCents($withholding->value, $values), $egreso->withholdings);

        $voucherLines = [];
        foreach ($egreso->lines as $index => $line) {
            $net = max(0.0, round($line->value - array_sum(array_column($shares, $index)), 2));
            if ($net === 0.0) {
                continue;
            }
            $detail = $egreso->concept.' - '.$line->label();
            $voucherLines[] = $this->line($egreso, $accounts[$index], $line->costCenter, $detail, $net, 0.0, $payment->document);
            $voucherLines[] = $this->line($egreso, $payment->account, $line->costCenter, $detail, 0.0, $net, $payment->document);
        }
        foreach ($egreso->withholdings as $index => $withholding) {
            array_push($voucherLines, ...$this->withholdingLines($egreso, $withholding, $shares[$index], $accounts));
        }

        return $voucherLines;
    }

    /**
     * @param  list<float>  $shares  cuánto le toca a cada concepto
     * @param  list<string>  $accounts
     * @return list<ComprobanteLine>
     */
    private function withholdingLines(EgresoNoPresupuestal $egreso, EgresoRetencion $withholding, array $shares, array $accounts): array
    {
        $definition = $this->catalog->withholding($withholding->id);
        $parts = array_values(array_filter($definition->lines ?? [], static fn (RetencionDefinicionLinea $line): bool => $line->percentage > 0));
        if ($definition === null || $parts === []) {
            throw new InvalidEgresoNoPresupuestal("La retención {$withholding->label()} no tiene parametrización: revísela en Tesorería › Recursos › Retenciones Pagos.");
        }
        $detail = 'Descuento '.$withholding->label();
        $byCostCenter = [];
        foreach ($egreso->lines as $index => $line) {
            $byCostCenter[$line->costCenter][$index] = $shares[$index];
        }

        $voucherLines = [];
        foreach ($byCostCenter as $costCenter => $amounts) {
            $costCenter = (string) $costCenter;
            foreach (self::inCents(round(array_sum($amounts), 2), array_map(static fn (RetencionDefinicionLinea $line): float => $line->percentage, $parts)) as $index => $amount) {
                if ($amount <= 0) {
                    continue;
                }
                try {
                    $account = $this->catalog->accounts()->require($definition, CuentasConcepto::INCOME, $parts[$index]->incomeConcept, $costCenter, $egreso->date, debit: false);
                } catch (InvalidRetencionPago $e) {
                    throw new InvalidEgresoNoPresupuestal($e->getMessage());
                }
                $voucherLines[] = $this->line($egreso, $account, $costCenter, $detail, 0.0, $amount);
            }
            foreach ($amounts as $index => $amount) {
                if ($amount > 0) {
                    $voucherLines[] = $this->line($egreso, $accounts[$index], $costCenter, $detail, $amount, 0.0);
                }
            }
        }

        return $voucherLines;
    }

    private function line(EgresoNoPresupuestal $egreso, string $account, string $costCenter, string $detail, float $debit, float $credit, string $document = ''): ComprobanteLine
    {
        return ComprobanteLine::of($account, $egreso->thirdParty, $costCenter, mb_substr($detail, 0, self::DETAIL_LENGTH), $debit, $credit, ['cheque' => $document]);
    }

    /**
     * Reparto trabaja en pesos; aquí, en centavos, para que lo retenido sea
     * exactamente lo que no sale del banco.
     *
     * @param  list<float>  $weights
     * @return list<float>
     */
    private static function inCents(float $value, array $weights): array
    {
        return array_map(static fn (float $cents): float => round($cents / 100, 2), Reparto::of(round($value * 100), $weights));
    }
}
