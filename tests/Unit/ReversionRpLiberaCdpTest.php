<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Presupuesto\ReversionCdpRpService;
use mysqli;
use RuntimeException;

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/PresupuestoReversionTestHelper.php';

$runner = new PresupuestoReversionTestHelper();
$db = $runner->createThrowawayDatabase();

try {
    // Caso 1: RP 12 reversado parcialmente (402) por $642,289 libera CDP 8 de 'C' a 'S' y aparece en cargarCdps
    $runner->seedCdp8AndRp12($db);
    $runner->assertSame('C', $runner->fetchValue($db, "SELECT estado FROM ccpetcdp WHERE consvigencia = 8 AND vigencia = 2026 AND tipo_mov = '201'"), 'CDP 8 debe iniciar en estado C');

    $detallesRp = $runner->fetchAllRows($db, "SELECT * FROM ccpetrp_detalle WHERE consvigencia = 12 AND vigencia = '2026' AND tipo_mov = '201' ORDER BY cuenta DESC, productoservicio DESC");
    $valorRev = [2289.0, 0.0, 0.0, 640000.0, 0.0, 0.0, 0.0];

    $res = ReversionCdpRpService::reversarRp($db, [
        'vigencia' => '2026',
        'consecutivo' => 12,
        'cdp' => 8,
        'fecha' => '01/10/2026',
        'tercero' => '31006690',
        'contrato' => '',
        'objeto' => 'SALDOS NO EJECUTADOS EN EL CONTRATO',
        'banco' => '',
        'totalRp' => 0,
        'tipoDeMovimiento' => '402',
        'cdpNomina' => '',
        'detallesRp' => $detallesRp,
        'valorRev' => $valorRev,
        'user' => 'TESTUSER',
    ]);

    $runner->assertTrue($res['ok'], 'reversarRp debe retornar ok=true');
    $runner->assertTrue($res['cdp_liberado'], 'CDP 8 debe quedar liberado tras reversar RP 12');
    $runner->assertSame('S', $runner->fetchValue($db, "SELECT estado FROM ccpetcdp WHERE consvigencia = 8 AND vigencia = 2026 AND tipo_mov = '201'"), 'CDP 8 debe cambiar a estado S');
    $runner->assertSame('R', $runner->fetchValue($db, "SELECT estado FROM ccpetrp WHERE consvigencia = 12 AND vigencia = '2026' AND tipo_mov = '201'"), 'RP 12 debe quedar en estado R');
    $runner->assertEqualsFloat(642289.0, ReversionCdpRpService::consultarSaldoCdp($db, 8, '2026', '2026-12-31'), 'Saldo del CDP 8 debe ser 642289.00');

    // Simula la consulta del modal cargarCdps (estado != 'C' AND estado != 'N')
    $enModal = $runner->fetchValue($db, "SELECT COUNT(*) FROM ccpetcdp WHERE vigencia = '2026' AND tipo_mov = '201' AND estado != 'C' AND estado != 'N' AND consvigencia = 8");
    $runner->assertSame('1', (string) $enModal, 'CDP 8 debe aparecer ahora en la consulta del modal cargarCdps');

    // Caso 2: Reversión total (401) sin enviar campo cdp en payload (debe resolver idcdp desde ccpetrp)
    $runner->seedSimpleCdpAndRp($db, 20, 30, '2026', 500000.0, 'C');
    $detSimple = $runner->fetchAllRows($db, "SELECT * FROM ccpetrp_detalle WHERE consvigencia = 30 AND vigencia = '2026' AND tipo_mov = '201'");
    $res2 = ReversionCdpRpService::reversarRp($db, [
        'vigencia' => '2026',
        'consecutivo' => 30,
        'cdp' => 0,
        'fecha' => '15/11/2026',
        'tercero' => '900123456',
        'contrato' => '',
        'objeto' => 'REVERSION TOTAL RP 30',
        'banco' => '',
        'totalRp' => 0,
        'tipoDeMovimiento' => '401',
        'cdpNomina' => '',
        'detallesRp' => $detSimple,
        'valorRev' => [500000.0],
        'user' => 'TESTUSER',
    ]);
    $runner->assertTrue($res2['cdp_liberado'], 'CDP 20 debe liberarse aunque no se envíe cdp en payload');
    $runner->assertSame(20, $res2['idcdp'], 'Debe resolver idcdp=20 desde ccpetrp');
    $runner->assertSame('S', $runner->fetchValue($db, "SELECT estado FROM ccpetcdp WHERE consvigencia = 20 AND vigencia = 2026 AND tipo_mov = '201'"), 'CDP 20 debe pasar a estado S');

    // Caso 3: Nunca reabrir un CDP anulado (estado = 'N')
    $runner->seedSimpleCdpAndRp($db, 21, 31, '2026', 100000.0, 'N');
    $liberadoAnulado = ReversionCdpRpService::liberarCdpSiTieneSaldo($db, 21, '2026', '2026-12-31');
    $runner->assertFalse($liberadoAnulado, 'No debe liberar un CDP en estado N');
    $runner->assertSame('N', $runner->fetchValue($db, "SELECT estado FROM ccpetcdp WHERE consvigencia = 21 AND vigencia = 2026 AND tipo_mov = '201'"), 'CDP 21 debe permanecer en estado N');

    // Caso 4: Rollback si valor a reversar es 0
    $runner->seedSimpleCdpAndRp($db, 22, 32, '2026', 100000.0, 'C');
    $detZero = $runner->fetchAllRows($db, "SELECT * FROM ccpetrp_detalle WHERE consvigencia = 32 AND vigencia = '2026' AND tipo_mov = '201'");
    $lanzoError = false;
    try {
        ReversionCdpRpService::reversarRp($db, [
            'vigencia' => '2026',
            'consecutivo' => 32,
            'cdp' => 22,
            'fecha' => '15/11/2026',
            'tercero' => '900123456',
            'objeto' => 'SIN VALOR',
            'tipoDeMovimiento' => '402',
            'detallesRp' => $detZero,
            'valorRev' => [0.0],
            'user' => 'TESTUSER',
        ]);
    } catch (RuntimeException $e) {
        $lanzoError = true;
    }
    $runner->assertTrue($lanzoError, 'Debe lanzar RuntimeException si total a reversar es 0');
    $runner->assertSame('C', $runner->fetchValue($db, "SELECT estado FROM ccpetcdp WHERE consvigencia = 22 AND vigencia = 2026 AND tipo_mov = '201'"), 'CDP 22 debe permanecer en C tras error');

    echo "PASS: ReversionRpLiberaCdpTest (4/4 casos)\n";
} finally {
    $runner->cleanup();
}
