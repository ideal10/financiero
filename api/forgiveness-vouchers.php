<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

const TIPO_COMP_PRESCRIPCION = 18;
const CONCEPTO_PREDIAL = '01';

function getCuentaConceptoForgiveness(mysqli $linkbd, string $tipoCuenta): ?string
{
    $columna = $tipoCuenta === 'credito' ? 'credito' : 'debito';
    $concepto = CONCEPTO_PREDIAL;

    $stmt = $linkbd->prepare(
        "SELECT cuenta FROM conceptoscontables_det
         WHERE tipo = 'PR' AND codigo = ? AND {$columna} = 'S' AND estado = 'S' AND modulo = '4'
         LIMIT 1"
    );
    $stmt->bind_param('s', $concepto);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc()['cuenta'] ?? null;
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

foreach (['codigo_catastro', 'resolution_number', 'amount'] as $field) {
    if (! array_key_exists($field, $input)) {
        http_response_code(422);
        echo json_encode(['error' => "Missing field: {$field}"]);
        exit;
    }
}

if (! is_numeric($input['amount']) || (float) $input['amount'] <= 0) {
    http_response_code(422);
    echo json_encode(['error' => 'amount must be a positive number']);
    exit;
}

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$codigoCatastro = $input['codigo_catastro'];
$resolutionNumber = $input['resolution_number'];
$amount = (float) $input['amount'];
$vigencia = (new DateTime('now'))->format('Y');
$centroCosto = '01';
$tipoComp = TIPO_COMP_PRESCRIPCION;

$tercero = $linkbd->query("SELECT nit FROM configbasica WHERE estado = 'S' LIMIT 1")->fetch_assoc()['nit'] ?? null;

$linkbd->begin_transaction();

try {
    $result = $linkbd->query('SELECT MAX(numerotipo) AS max_numerotipo FROM comprobante_cab WHERE tipo_comp = ' . TIPO_COMP_PRESCRIPCION . ' FOR UPDATE');
    $numerotipo = ((int) ($result->fetch_assoc()['max_numerotipo'] ?? 0)) + 1;

    $concepto = "Condonacion predial {$codigoCatastro} resolucion {$resolutionNumber}";
    $stmt = $linkbd->prepare(
        'INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, estado)
         VALUES (?, ?, CURDATE(), ?, ?, ?, ?, 1)'
    );
    if (! $stmt) {
        throw new \RuntimeException('Failed to prepare comprobante_cab insert: ' . $linkbd->error);
    }
    $stmt->bind_param('iisddd', $numerotipo, $tipoComp, $concepto, $amount, $amount, $amount);
    if (! $stmt->execute()) {
        throw new \RuntimeException('Failed to insert comprobante_cab: ' . $stmt->error);
    }

    $cuentaDebito = getCuentaConceptoForgiveness($linkbd, 'debito');
    $cuentaCredito = getCuentaConceptoForgiveness($linkbd, 'credito');

    if ($cuentaDebito === null || $cuentaCredito === null) {
        throw new \RuntimeException('No se encontraron cuentas contables configuradas para la condonación predial.');
    }

    $idComp = TIPO_COMP_PRESCRIPCION . ' ' . $numerotipo;
    $detalle = "Condonacion predial vigencia {$vigencia}";
    $zero = 0;

    $stmt = $linkbd->prepare(
        'INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado,
            vigencia, tipo_comp, numerotipo, cedula_catastral)
         VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)'
    );
    if (! $stmt) {
        throw new \RuntimeException('Failed to prepare comprobante_det (debito) insert: ' . $linkbd->error);
    }
    $stmt->bind_param('sssssddsiis', $idComp, $cuentaDebito, $tercero, $centroCosto, $detalle, $amount, $zero, $vigencia, $tipoComp, $numerotipo, $codigoCatastro);
    if (! $stmt->execute()) {
        throw new \RuntimeException('Failed to insert comprobante_det (debito): ' . $stmt->error);
    }

    $stmt = $linkbd->prepare(
        'INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado,
            vigencia, tipo_comp, numerotipo, cedula_catastral)
         VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)'
    );
    if (! $stmt) {
        throw new \RuntimeException('Failed to prepare comprobante_det (credito) insert: ' . $linkbd->error);
    }
    $stmt->bind_param('sssssddsiis', $idComp, $cuentaCredito, $tercero, $centroCosto, $detalle, $zero, $amount, $vigencia, $tipoComp, $numerotipo, $codigoCatastro);
    if (! $stmt->execute()) {
        throw new \RuntimeException('Failed to insert comprobante_det (credito): ' . $stmt->error);
    }

    $linkbd->commit();
} catch (\RuntimeException $e) {
    $linkbd->rollback();
    $linkbd->close();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}

$linkbd->close();

echo json_encode(['ok' => true, 'numerotipo' => $numerotipo]);
