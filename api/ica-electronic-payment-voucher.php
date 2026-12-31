<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../Modelos/Tesoreria/Industria/ContabilidadIcaShared.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\PagoElectronico\ContabilizacionRegistry;

/**
 * Records an electronic Industria y Comercio payment (eCollect) as an ICA cash
 * receipt ("recibo de caja" tipo 2) against an open liquidation, paying one
 * installment in full. AMS may send the same payment more than once, so the
 * call is idempotent on (`electronic_payment_id`, `id_industria`, `installment`).
 * A booking reversed by api/electronic-payment-voucher-reversal.php is booked
 * again only for a higher `booking_cycle` (0 when AMS sends none; see
 * ContabilizacionRegistry).
 *
 * The amount is never trusted: it must equal the installment recomputed here
 * from the liquidation, and the liquidation must still be open at exactly that
 * installment (checked under a row lock).
 */
AmsEndpoint::post('ica-electronic-payment-voucher', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;
    $request->requireFields(['electronic_payment_id', 'id_industria', 'installment', 'amount', 'debit_account']);

    if (! is_numeric($input['amount']) || (float) $input['amount'] <= 0) {
        throw new InvalidPayloadException('amount debe ser un número positivo.');
    }

    foreach (['id_industria', 'installment'] as $field) {
        if (! ctype_digit((string) $input[$field]) || (int) $input[$field] <= 0) {
            throw new InvalidPayloadException("{$field} debe ser un entero positivo.");
        }
    }

    $cycle = ContabilizacionRegistry::cycle($input, 0);
    $paymentId = (string) $input['electronic_payment_id'];
    $idIndustria = (int) $input['id_industria'];
    $cuota = (int) $input['installment'];
    $amount = round((float) $input['amount'], 2);
    $cuentaDebito = (string) $input['debit_account'];
    $linkbd = $request->mysqli();

    $write = function () use ($linkbd, $input, $idIndustria, $cuota, $amount, $cuentaDebito): int {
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

        $esperado = ica_valor_cuota($liq);

        if (abs($esperado - $amount) > ICA_TOLERANCIA_REDONDEO) {
            throw new AmountMismatch("El valor pagado {$amount} no es el de la cuota {$esperado}.");
        }

        $parametros = $linkbd->query('SELECT desindustria, desavisos, desbomberil FROM tesoparametros LIMIT 1')->fetch_assoc() ?: [];
        $vigenciaPago = (int) date('Y');
        $fecha = date('Y-m-d');

        $componentes = ica_calcular_componentes($liq, $det, $parametros);
        $asientos = ica_construir_asientos($linkbd, $liq, $componentes, $cuentaDebito, $amount, $fecha, $vigenciaPago);
        ica_verificar_balance($asientos['lineas']);

        $concepto = sprintf(
            'Pago electronico %s Industria y Comercio %s cuota %d de %d',
            (string) ($input['payment_provider'] ?? 'AMS'),
            (string) $liq['ageliquidado'],
            $cuota,
            (int) $liq['ncuotas']
        );

        // Nobody in AMS makes an electronic payment: the one write that skips the closed period.
        return ica_registrar_recibo_caja($linkbd, $liq, $asientos, $cuota, $concepto, $amount, $cuentaDebito, $fecha, $vigenciaPago, WriteGuard::amsElectronicPayment());
    };

    $document = ['id_industria' => $idIndustria, 'installment' => $cuota];

    try {
        return AmsAnswer::booked(ContabilizacionRegistry::industryAndCommerce($linkbd)->book($paymentId, $document, $cycle, $write));
    } catch (mysqli_sql_exception|MissingAccounts $e) {
        throw $e;
    } catch (RuntimeException $e) {
        // The liquidation cannot be posted automatically (its figures cannot be split into installments).
        throw new AmsFailure(AmsAnswer::PAYLOAD_INVALID, $e->getMessage(), previous: $e);
    }
});
