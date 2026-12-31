<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * Read-only: the otros recaudos (tesorecaudos) a taxpayer can still pay, for
 * AMS's eCollect ERP Agent lookup (service code 03, the code printed in
 * modules/Tesoreria/OtrosTributos/Liquidacion/CodigoBarras.php,
 * whose consecutive is id_recaudo). Filter by `tercero` (taxpayer document),
 * `id_recaudo` (collection number) or both.
 *
 * A collection is pending while estado = 'S'; paying it at the cash desk
 * (teso-recibocaja.php) sets it to 'P'. Nothing is written here: AMS only
 * records the electronic payment and staff book the cash receipt in
 * Financiero.
 */
AmsEndpoint::get('other-collections-pending', static function (AmsRequest $request): AmsAnswer {
    $tercero = trim((string) ($request->input['tercero'] ?? ''));
    $idRecaudo = trim((string) ($request->input['id_recaudo'] ?? ''));

    if ($tercero === '' && $idRecaudo === '') {
        throw new InvalidPayloadException('Envíe tercero, id_recaudo o ambos.');
    }

    if ($idRecaudo !== '' && ! ctype_digit($idRecaudo)) {
        throw new InvalidPayloadException('id_recaudo debe ser un entero positivo.');
    }

    $linkbd = $request->mysqli();

    $sql = "SELECT id_recaudo, fecha, vigencia, tercero, valortotal, concepto FROM tesorecaudos WHERE estado = 'S'";
    $types = '';
    $params = [];

    if ($tercero !== '') {
        $sql .= ' AND tercero = ?';
        $types .= 's';
        $params[] = $tercero;
    }

    if ($idRecaudo !== '') {
        $sql .= ' AND id_recaudo = ?';
        $types .= 'i';
        $params[] = (int) $idRecaudo;
    }

    $sql .= ' ORDER BY id_recaudo LIMIT 50';

    $stmt = $linkbd->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $collections = array_map(fn (array $row) => [
        'id_recaudo' => (int) $row['id_recaudo'],
        'tercero' => (string) $row['tercero'],
        'date' => (string) $row['fecha'],
        'year' => (int) $row['vigencia'],
        'concept' => (string) $row['concepto'],
        'total' => round((float) $row['valortotal'], 2),
    ], $rows);

    return AmsAnswer::plain(['collections' => $collections]);
});
