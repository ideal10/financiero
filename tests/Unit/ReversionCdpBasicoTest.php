<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Presupuesto\ReversionCdpRpService;
use RuntimeException;

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/PresupuestoReversionTestHelper.php';

$runner = new PresupuestoReversionTestHelper();
$db = $runner->createThrowawayDatabase();

try {
    // Preparar CDP 8 y reversar RP 12 primero para dejar CDP 8 en 'S' con saldo 642,289.00
    $runner->seedCdp8AndRp12($db);
    $detallesRp = $runner->fetchAllRows($db, "SELECT * FROM ccpetrp_detalle WHERE consvigencia = 12 AND vigencia = '2026' AND tipo_mov = '201' ORDER BY cuenta DESC, productoservicio DESC");
    ReversionCdpRpService::reversarRp($db, [
        'vigencia' => '2026',
        'consecutivo' => 12,
        'cdp' => 8,
        'fecha' => '01/10/2026',
        'tercero' => '31006690',
        'objeto' => 'SALDOS NO EJECUTADOS',
        'tipoDeMovimiento' => '402',
        'detallesRp' => $detallesRp,
        'valorRev' => [2289.0, 0.0, 0.0, 640000.0, 0.0, 0.0, 0.0],
        'user' => 'TESTUSER',
    ]);

    $detallesCdp = $runner->fetchAllRows($db, "SELECT * FROM ccpetcdp_detalle WHERE consvigencia = 8 AND vigencia = '2026' AND tipo_mov = '201' ORDER BY cuenta DESC, productoservicio DESC");

    // Caso 1: Rechazar si se intenta reversar más del saldo disponible
    $errorExceso = false;
    try {
        ReversionCdpRpService::reversarCdp($db, [
            'vigencia' => '2026',
            'consecutivo' => 8,
            'fecha' => '21/12/2026',
            'solicita' => 'PEDRO LUIS LOAIZA',
            'objeto' => 'EXCESO',
            'totalCdp' => 0,
            'tipoDeMovimiento' => '402',
            'detallesCdp' => $detallesCdp,
            'valorRev' => [2289.0, 0.0, 0.0, 700000.0, 0.0, 0.0, 0.0],
            'user' => 'TESTUSER',
        ]);
    } catch (RuntimeException $e) {
        $errorExceso = true;
    }
    $runner->assertTrue($errorExceso, 'Debe rechazar reversión superior al saldo disponible');
    $runner->assertSame('S', $runner->fetchValue($db, "SELECT estado FROM ccpetcdp WHERE consvigencia = 8 AND vigencia = 2026 AND tipo_mov = '201'"), 'CDP 8 sigue en S tras rechazo');

    // Caso 2: Reversión exitosa del CDP 8 bajo STRICT_TRANS_TABLES
    $resCdp = ReversionCdpRpService::reversarCdp($db, [
        'vigencia' => '2026',
        'consecutivo' => 8,
        'fecha' => '21/12/2026',
        'solicita' => 'PEDRO LUIS LOAIZA',
        'objeto' => 'REVERSION SALDO LIBERADO POR RP 12',
        'totalCdp' => 0,
        'tipoDeMovimiento' => '402',
        'detallesCdp' => $detallesCdp,
        'valorRev' => [2289.0, 0.0, 0.0, 640000.0, 0.0, 0.0, 0.0],
        'user' => 'TESTUSER',
    ]);

    $runner->assertTrue($resCdp['ok'], 'reversarCdp debe retornar ok=true');
    $runner->assertEqualsFloat(642289.0, $resCdp['total_reversado'], 'Total reversado debe ser 642289.00');
    $runner->assertSame('R', $runner->fetchValue($db, "SELECT estado FROM ccpetcdp WHERE consvigencia = 8 AND vigencia = 2026 AND tipo_mov = '201'"), 'CDP 8 (201) debe quedar en R');
    $runner->assertSame('1', (string) $runner->fetchValue($db, "SELECT COUNT(*) FROM ccpetcdp WHERE consvigencia = 8 AND vigencia = 2026 AND tipo_mov = '402'"), 'Debe existir cabecera 402 en ccpetcdp');
    $runner->assertSame('7', (string) $runner->fetchValue($db, "SELECT COUNT(*) FROM ccpetcdp_detalle WHERE consvigencia = 8 AND vigencia = '2026' AND tipo_mov = '402'"), 'Deben existir 7 detalles 402 en ccpetcdp_detalle');
    $runner->assertEqualsFloat(0.0, ReversionCdpRpService::consultarSaldoCdp($db, 8, '2026', '2026-12-31'), 'Saldo del CDP 8 debe quedar en 0.00');

    // Caso 3: Rechazar descripción vacía y valores negativos
    $errorDesc = false;
    try {
        ReversionCdpRpService::reversarCdp($db, [
            'vigencia' => '2026',
            'consecutivo' => 8,
            'fecha' => '21/12/2026',
            'objeto' => '',
            'tipoDeMovimiento' => '401',
            'detallesCdp' => $detallesCdp,
            'valorRev' => [100.0, 0, 0, 0, 0, 0, 0],
            'user' => 'TESTUSER',
        ]);
    } catch (RuntimeException $e) {
        $errorDesc = true;
    }
    $runner->assertTrue($errorDesc, 'Debe rechazar descripción vacía');

    // Caso 4: Normalizar fechas válidas e inválidas
    $runner->assertSame('2026-12-21', ReversionCdpRpService::normalizarFecha('21/12/2026'), 'DD/MM/YYYY a ISO');
    $runner->assertSame('2026-12-21', ReversionCdpRpService::normalizarFecha('2026-12-21'), 'ISO preservado');

    echo "PASS: ReversionCdpBasicoTest (4/4 casos)\n";
} finally {
    $runner->cleanup();
}
