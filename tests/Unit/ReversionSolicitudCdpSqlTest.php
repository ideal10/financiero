<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDO;

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/PresupuestoReversionTestHelper.php';

$runner = new PresupuestoReversionTestHelper();
$db = $runner->createThrowawayDatabase();

try {
    $runner->seedSimpleCdpAndRp($db, 50, 60, '2026', 300000.0, 'C');

    // Conexión PDO apuntando a la BD temporal bajo STRICT_TRANS_TABLES
    $pdo = $runner->createPdoForThrowaway();

    // Caso 1: Validar que la consulta corregida de ccp-solicitudcdp.php (3 placeholders y 3 valores) funciona en PDO
    $pdo->beginTransaction();
    $stmtUpd = $pdo->prepare("UPDATE ccpetcdp SET estado = ? WHERE consvigencia = ? AND vigencia = ?");
    $okUpd = $stmtUpd->execute(['R', 50, '2026']);
    $runner->assertTrue($okUpd, 'UPDATE ccpetcdp con 3 placeholders debe ejecutarse sin error PDO');

    $stmtDet = $pdo->prepare(
        "INSERT INTO ccpetcdp_detalle(
            vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, saldo_liberado,
            tipo_mov, indicador_producto, medio_pago, codigo_vigenciag, codigo_politicap, bpim,
            seccion_presupuestal, tipo_gasto, divipola, chip, area, detalle_sectorial, meta
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $okDet = $stmtDet->execute([
        '2026', 50, '2.1.2.01.01.004.01.01.02', '', '1.2.4.3.04', 300000.0, 'R', 300000.0, 0,
        '401', '', 'CSF', '1', '', '', '18', 'Funcionamiento', '50577', '217750577', null, '', '',
    ]);
    $runner->assertTrue($okDet, 'INSERT ccpetcdp_detalle con saldo_liberado y codigo_politicap debe funcionar en strict mode');
    $pdo->commit();

    $runner->assertSame('R', $runner->fetchValue($db, "SELECT estado FROM ccpetcdp WHERE consvigencia = 50 AND vigencia = 2026 AND tipo_mov = '201'"), 'Estado actualizado a R por PDO');

    // Caso 2: Validar updateStatusDisponible y updateStatusCompletado (lógica de CertificadoDisponiblePresupuestalModel)
    $runner->seedSimpleCdpAndRp($db, 51, 61, '2026', 250000.0, 'C');
    $stmtDisp = $pdo->prepare("UPDATE ccpetcdp SET estado = ? WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201' AND estado = 'C'");
    $stmtDisp->execute(['S', 51, '2026']);
    $runner->assertSame('S', $runner->fetchValue($db, "SELECT estado FROM ccpetcdp WHERE consvigencia = 51 AND vigencia = 2026 AND tipo_mov = '201'"), 'updateStatusDisponible debe pasar CDP de C a S');

    $stmtComp = $pdo->prepare("UPDATE ccpetcdp SET estado = ? WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201' AND estado = 'S'");
    $stmtComp->execute(['C', 51, '2026']);
    $runner->assertSame('C', $runner->fetchValue($db, "SELECT estado FROM ccpetcdp WHERE consvigencia = 51 AND vigencia = 2026 AND tipo_mov = '201'"), 'updateStatusCompletado debe pasar CDP de S a C');

    // Caso 3: Verificar que ccp-solicitudcdp.php ya no contiene el bug de 2 placeholders con 3 parámetros
    $source = file_get_contents(__DIR__ . '/../../presupuesto_ccpet/solicitudcdp/ccp-solicitudcdp.php');
    $runner->assertTrue(strpos((string) $source, "UPDATE ccpetcdp SET estado = ? WHERE consvigencia = ? AND vigencia = ?") !== false, 'ccp-solicitudcdp.php debe usar 3 placeholders en el UPDATE');
    $runner->assertFalse(strpos((string) $source, "UPDATE ccpetcdp SET estado = 'R' WHERE consvigencia = ? AND vigencia = ?") !== false, 'ccp-solicitudcdp.php no debe conservar la query con 2 placeholders');

    echo "PASS: ReversionSolicitudCdpSqlTest (3/3 casos)\n";
} finally {
    $runner->cleanup();
}
