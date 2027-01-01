<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\PuenteAms\CopiaEnviada;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;

/**
 * TRANSITIONAL MIRROR. Writes an AMS property-tax invoice into the legacy
 * `tesoliquidapredial` / `_det` / `_desc` tables (CopiaLiquidacion), keyed by the
 * invoice's `consecutive` (financiero's `idpredial` is defined to always match it).
 *
 * It exists only because the cash desk, the recibo-de-caja reflejar pages and
 * ReconocimientoLiquidacionModel still read those tables. AMS is the
 * system of record for invoices; delete this endpoint (and the AMS service
 * FinancieroPropertyTaxLiquidation) once those readers fetch the invoice from
 * AMS instead. See docs/gaps.md, "Retire the tesoliquidapredial mirror".
 *
 * AMS sends each change of the invoice, its state included, with its
 * `revision` (CopiaEnviada). An AMS older than that sends none, and tells the
 * state apart (property-tax-liquidation-state.php): a replay of a still-open
 * ('S') liquidation rewrites its rows, and one that is already paid or annulled
 * is left alone.
 */
AmsEndpoint::post('property-tax-liquidations', static function (AmsRequest $request): AmsAnswer {
    if (CopiaEnviada::isIn($request)) {
        return CopiaEnviada::fromRequest($request)->save();
    }

    $document = DocumentoPredial::fromSync($request);

    $con = $request->mysqli();
    $copy = new CopiaLiquidacion($con);
    $copy->ensureColumns();
    $con->begin_transaction();
    $state = $copy->lock($document->consecutive);

    if ($state !== null && $state !== 'S') {
        $con->rollback();

        return AmsAnswer::done('synced', 'La copia ya está pagada o anulada; no se cambió.', [
            'consecutive' => $document->consecutive, 'skipped' => true, 'state' => $state, 'replayed' => false,
        ]);
    }

    $copy->write($document);
    $con->commit();

    return AmsAnswer::done('synced', 'Copia actualizada.', [
        'consecutive' => $document->consecutive, 'skipped' => false, 'state' => 'S', 'replayed' => false,
    ]);
});
