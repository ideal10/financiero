<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\RetencionPago\Reparto;

/**
 * Las líneas del comprobante tipo 11 de una obligación, todas con su tercero:
 *
 * - por rubro, débito a su cuenta débito y crédito a la cuenta por pagar,
 *   "Causacion {cuenta presupuestal}";
 * - si el IVA es descontable, su parte de cada rubro va a la cuenta del IVA y no
 *   a la del gasto, "Iva descontable {…}"; la cuenta por pagar no cambia;
 * - las retenciones, ya repartidas por RetencionContable;
 * - por cada pago anterior que se amortiza, débito al gasto del primer rubro y
 *   crédito a la cuenta con que se causó, "Amortizacion {…}".
 *
 * Un rubro marcado para no contabilizarse no escribe líneas.
 */
final class ObligacionAsiento
{
    /**
     * @param  list<RubroObligado>  $rubros
     * @param  string  $vatAccount  vacía si el IVA no es descontable
     * @param  list<array{account: string, cost_center: string, detail: string, debit: float, credit: float}>  $withholdings  las de RetencionContable::orderLines()
     * @param  list<array{value: float, account: string}>  $amortizations
     * @return list<ComprobanteLine>
     */
    public static function lines(string $thirdParty, array $rubros, float $vat, string $vatAccount, array $withholdings, array $amortizations): array
    {
        $rubros = self::posted($rubros);
        $lines = [];
        $entry = static function (string $debit, string $credit, string $costCenter, string $detail, float $value) use (&$lines, $thirdParty): void {
            if ($value > 0) {
                $lines[] = ComprobanteLine::of($debit, $thirdParty, $costCenter, $detail, $value, 0.0);
                $lines[] = ComprobanteLine::of($credit, $thirdParty, $costCenter, $detail, 0.0, $value);
            }
        };

        $vatShares = Reparto::inCents($vatAccount === '' ? 0.0 : $vat, array_map(static fn (RubroObligado $rubro): float => $rubro->value, $rubros));
        foreach ($rubros as $index => $rubro) {
            $name = $rubro->rubro->accountName;
            $entry($rubro->debit, $rubro->credit, $rubro->rubro->costCenter, 'Causacion '.$name, round($rubro->value - $vatShares[$index], 2));
            $entry($vatAccount, $rubro->credit, $rubro->rubro->costCenter, 'Iva descontable '.$name, $vatShares[$index]);
        }
        foreach ($withholdings as $line) {
            $lines[] = ComprobanteLine::of($line['account'], $thirdParty, $line['cost_center'], $line['detail'], $line['debit'], $line['credit']);
        }
        if ($rubros !== []) {
            foreach ($amortizations as $amortization) {
                $entry($rubros[0]->debit, $amortization['account'], $rubros[0]->rubro->costCenter, 'Amortizacion '.$rubros[0]->rubro->accountName, $amortization['value']);
            }
        }

        return $lines;
    }

    /**
     * @param  list<RubroObligado>  $rubros
     * @return list<RubroObligado> los que se contabilizan
     */
    public static function posted(array $rubros): array
    {
        return array_values(array_filter($rubros, static fn (RubroObligado $rubro): bool => $rubro->rubro->isPosted));
    }
}
