<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\Egreso\FormaPago;

/**
 * Las líneas del comprobante de un pago de recaudo a terceros (tipo 12). No
 * escribe nada. Por cada línea del detalle:
 *
 *     débito   cuenta por pagar del concepto
 *     crédito  cuenta del banco o de la caja
 *
 * y, si se ajusta a miles, la diferencia contra la cuenta del ajuste
 * (`dominios` CUENTA_MILES), en el centro de costo de la primera línea:
 *
 *     de más   débito ajuste, crédito banco
 *     de menos débito banco, crédito ajuste
 */
final readonly class PagoTercerosAsiento
{
    public const string NO_THOUSANDS_ACCOUNT = 'Falta la cuenta del ajuste a miles en los parámetros de Tesorería: configúrela o quite el ajuste.';

    /** El tamaño de `comprobante_det.detalle`. */
    private const int DETAIL_LENGTH = 400;

    public function __construct(private PagoTercerosCatalog $catalog)
    {
    }

    /**
     * @param  list<PagoLinea>  $lines
     * @param  float  $difference  lo que se paga de más (o de menos, negativo) por el ajuste a miles
     * @return list<ComprobanteLine>
     *
     * @throws InvalidPagoTerceros si hay ajuste y falta su cuenta
     */
    public function lines(string $thirdParty, FormaPago $payment, string $from, string $to, array $lines, float $difference): array
    {
        $line = static fn (string $account, string $costCenter, string $detail, float $debit, float $credit): ComprobanteLine
            => ComprobanteLine::of($account, $thirdParty, $costCenter, mb_substr($detail, 0, self::DETAIL_LENGTH), $debit, $credit, ['cheque' => $payment->document]);
        $title = "PAGO RECAUDO A TERCERO DESDE {$from} HASTA {$to}";

        $voucherLines = [];
        foreach ($lines as $paid) {
            if ($paid->value <= 0) {
                continue;
            }
            $detail = implode(' - ', array_filter([$title, $paid->concept->label(), $paid->sourceLabel()]));
            $voucherLines[] = $line($paid->account, $paid->costCenter, $detail, $paid->value, 0.0);
            $voucherLines[] = $line($payment->account, $paid->costCenter, $detail, 0.0, $paid->value);
        }

        $difference = round($difference, 2);
        if ($difference !== 0.0 && $lines !== []) {
            $thousands = $this->catalog->thousandsAccount() ?: throw new InvalidPagoTerceros(self::NO_THOUSANDS_ACCOUNT);
            $costCenter = $lines[0]->costCenter;
            [$debit, $credit] = $difference > 0 ? [$thousands, $payment->account] : [$payment->account, $thousands];
            $voucherLines[] = $line($debit, $costCenter, 'AJUSTE A MILES '.$title, abs($difference), 0.0);
            $voucherLines[] = $line($credit, $costCenter, 'AJUSTE A MILES '.$title, 0.0, abs($difference));
        }

        return $voucherLines;
    }
}
