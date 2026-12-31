<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../Modelos/Tesoreria/Industria/ContabilidadIcaShared.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use App\Money\Cents;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\PagoElectronico\FechaPago;
use Modules\Tesoreria\PuenteAms\AsientoContable;
use Modules\Tesoreria\PuenteAms\DocumentoContable;
use Modules\Tesoreria\PuenteAms\RegistroContable;

/**
 * Records an electronic Industria y Comercio payment (eCollect) as an ICA cash
 * receipt ("recibo de caja" tipo 2) against an open liquidation, paying one
 * installment in full and dated `paid_on` (see FechaPago). AMS may send the same
 * payment more than once, so the call is idempotent on
 * (`electronic_payment_id`, `id_industria`, `installment`).
 * A booking reversed by api/electronic-payment-voucher-reversal.php is booked
 * again only for a higher `booking_cycle` (0 when AMS sends none; see
 * RegistroContable).
 *
 * The amount is never trusted: it must equal the installment recomputed here
 * from the liquidation, and the liquidation must still be open at exactly that
 * installment (checked under a row lock).
 *
 * It takes no dry run: the check and the write of the installment go together.
 */
AmsEndpoint::post('ica-electronic-payment-voucher', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;
    foreach (['id_industria', 'installment'] as $field) {
        if (! ctype_digit((string) ($input[$field] ?? '')) || (int) $input[$field] <= 0) {
            throw new InvalidPayloadException("{$field} debe ser un entero positivo.");
        }
    }

    $idIndustria = (int) $input['id_industria'];
    $cuota = (int) $input['installment'];
    $linkbd = $request->mysqli();
    $document = DocumentoContable::icaElectronicPayment($input['electronic_payment_id'] ?? null, $idIndustria, $cuota, DocumentoContable::cycle($input, 0));

    return (new RegistroContable($linkbd, $request))->book($document, static function () use ($linkbd, $request, $input, $idIndustria, $cuota): AsientoContable {
        $request->requireFields(['amount', 'debit_account']);

        $amount = $request->cents($input['amount'], 'amount');

        if ($amount <= 0) {
            throw new InvalidPayloadException('amount debe ser positivo.');
        }

        $cuentaDebito = (string) $input['debit_account'];
        $paid = FechaPago::of($linkbd, $request);
        $cargada = ica_cargar_liquidacion($linkbd, $idIndustria, true);

        if ($cargada === null) {
            throw new AmsFailure(AmsAnswer::INSTALLMENT_NOT_OPEN, "La liquidación de ICA {$idIndustria} no está abierta.");
        }

        ['liq' => $liq, 'det' => $det] = $cargada;

        if ((int) $liq['pagos'] + 1 !== $cuota) {
            throw new AmsFailure(AmsAnswer::INSTALLMENT_NOT_OPEN, "La liquidación de ICA {$idIndustria} va en la cuota " . ((int) $liq['pagos'] + 1) . ", no en la {$cuota}.");
        }

        if ($cuota > (int) $liq['ncuotas']) {
            throw new AmsFailure(AmsAnswer::INSTALLMENT_NOT_OPEN, "La liquidación de ICA {$idIndustria} no tiene la cuota {$cuota}.");
        }

        $esperado = Cents::nearest(ica_valor_cuota($liq));

        // An installment may have cents, and AMS charges whole pesos.
        if (abs($esperado - $amount) > Cents::nearest(ICA_TOLERANCIA_REDONDEO)) {
            throw new AmountMismatch('El valor pagado ' . Cents::toString($amount) . ' no es el de la cuota ' . Cents::toString($esperado) . '.');
        }

        $parametros = $linkbd->query('SELECT desindustria, desavisos, desbomberil FROM tesoparametros LIMIT 1')->fetch_assoc() ?: [];
        $vigenciaPago = (int) substr($paid->date, 0, 4);

        $valor = $amount / 100;
        $componentes = ica_calcular_componentes($liq, $det, $parametros);
        $asientos = ica_construir_asientos($linkbd, $liq, $componentes, $cuentaDebito, $valor, $paid->date, $vigenciaPago);
        ica_verificar_balance($asientos['lineas']);

        $concepto = sprintf(
            'Pago electronico %s Industria y Comercio %s cuota %d de %d',
            (string) ($input['payment_provider'] ?? 'AMS'),
            (string) $liq['ageliquidado'],
            $cuota,
            (int) $liq['ncuotas']
        );

        $lines = array_map(fn (array $linea): array => ['account' => (string) $linea['cuenta'], 'debit' => Cents::nearest($linea['debito']), 'credit' => Cents::nearest($linea['credito'])], $asientos['lineas']);

        return new AsientoContable($lines, $amount, $paid->date, fn (): array => [
            'id_recibos' => ica_registrar_recibo_caja($linkbd, $liq, $asientos, $cuota, $concepto, $valor, $cuentaDebito, $paid->date, $vigenciaPago, $paid->guard),
        ]);
    });
});
