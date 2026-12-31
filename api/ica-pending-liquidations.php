<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../Modelos/Tesoreria/Industria/ContabilidadIcaShared.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * Read-only: the Industria y Comercio liquidations a taxpayer can still pay,
 * for AMS's eCollect ERP Agent lookup. Filter by `tercero` (taxpayer document),
 * `id_industria` (liquidation number) or both. Only open (estado S, tipo_mov 201)
 * liquidations are returned, each as the next installment due.
 *
 * A liquidation whose figures cannot be reconciled for an online payment (see
 * ica_calcular_componentes) is left out: the cash desk must handle it.
 */
AmsEndpoint::get('ica-pending-liquidations', static function (AmsRequest $request): AmsAnswer {
    $tercero = trim((string) ($request->input['tercero'] ?? ''));
    $idIndustria = trim((string) ($request->input['id_industria'] ?? ''));

    if ($tercero === '' && $idIndustria === '') {
        throw new InvalidPayloadException('Envíe tercero, id_industria o ambos.');
    }

    if ($idIndustria !== '' && ! ctype_digit($idIndustria)) {
        throw new InvalidPayloadException('id_industria debe ser un entero positivo.');
    }

    $linkbd = $request->mysqli();

    $sql = "SELECT id_industria FROM tesoindustria WHERE tipo_mov = '201' AND estado = 'S'";
    $types = '';
    $params = [];

    if ($tercero !== '') {
        $sql .= ' AND tercero = ?';
        $types .= 's';
        $params[] = $tercero;
    }

    if ($idIndustria !== '') {
        $sql .= ' AND id_industria = ?';
        $types .= 'i';
        $params[] = (int) $idIndustria;
    }

    $sql .= ' ORDER BY ageliquidado, id_industria LIMIT 50';

    $stmt = $linkbd->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $ids = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id_industria');

    $parametros = $linkbd->query('SELECT desindustria, desavisos, desbomberil FROM tesoparametros LIMIT 1')->fetch_assoc() ?: [];

    $liquidations = [];

    foreach ($ids as $id) {
        $cargada = ica_cargar_liquidacion($linkbd, (int) $id);

        if ($cargada === null) {
            continue;
        }

        ['liq' => $liq, 'det' => $det] = $cargada;

        try {
            $componentes = ica_calcular_componentes($liq, $det, $parametros);
        } catch (InvalidPayloadException) {
            continue;
        }

        $cuota = (int) $liq['pagos'] + 1;

        if ($cuota > (int) $liq['ncuotas']) {
            continue;
        }

        $liquidations[] = [
            'id_industria' => (int) $liq['id_industria'],
            'tercero' => (string) $liq['tercero'],
            'fiscal_year' => (string) $liq['ageliquidado'],
            'issued_at' => (string) $liq['fecha'],
            'installment' => $cuota,
            'installments' => (int) $liq['ncuotas'],
            'amount' => ica_valor_cuota($liq),
            'total' => round((float) $liq['valortotal'], 2),
            'components' => $componentes,
        ];
    }

    return AmsAnswer::plain(['liquidations' => $liquidations]);
});
