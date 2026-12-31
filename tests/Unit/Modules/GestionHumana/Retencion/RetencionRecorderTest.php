<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Retencion;

use App\Audit\AuditContext;
use Modules\GestionHumana\Retencion\Deducciones;
use Modules\GestionHumana\Retencion\FilaRetencion;
use Modules\GestionHumana\Retencion\InvalidRetencion;
use Modules\GestionHumana\Retencion\OpcionesRetencion;
use Modules\GestionHumana\Retencion\RetencionRecorder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class RetencionRecorderTest extends TestCase
{
    use ThrowawayDatabase;

    protected function setUp(): void
    {
        RetencionTables::crear($this->throwawayDatabase(), "INSERT INTO hum_novedadespagos_cab VALUES (9,'5','2026','NOMINA DE MAYO','S',0), (8,'4','2026','ABRIL','S',77)");
    }

    public function test_guarda_lo_calculado_y_lo_digitado_con_su_auditoria(): void
    {
        $id = $this->guardar(retencion: 700);

        $fila = $this->throwawayConnection()->table('hum_retencionesfun')->first();
        $this->assertSame([(string) $id, 700.0, 500.0, '01', 2, 'S', '5', '2026'], [$fila->cc, (float) $fila->valorretencion, (float) $fila->valor_calculado, $fila->tipopago, $fila->procedimiento, $fila->dependiente, $fila->mes, $fila->vigencia]);
        $this->assertSame([['texto' => 'Base']], json_decode($fila->pasos, true));
        $this->assertStringContainsString('7|ANA|2|Sí|0.00|0.00|500.00|700.00|01', $this->auditoria());
    }

    public function test_editar_reemplaza_las_filas_y_audita_el_antes_y_el_despues(): void
    {
        $id = $this->guardar(retencion: 500);
        $this->assertSame($id, $this->guardar(retencion: 300, id: $id));

        $this->assertSame(1, $this->throwawayConnection()->table('hum_retencionesfun')->count());
        $this->assertStringContainsString('500.00 → 300.00', $this->auditoria());
        $this->assertStringContainsString('Agregada|7|ANA|2|Sí|0.00|0.00|500.00|300.00|01', $this->auditoria());
    }

    /** @param  array<string, mixed>  $cambio */
    #[DataProvider('rechazos')]
    public function test_no_guarda(array $cambio, string $mensaje): void
    {
        try {
            $this->guardar(...$cambio);
            $this->fail('Debía rechazarla.');
        } catch (InvalidRetencion $error) {
            $this->assertStringContainsString($mensaje, $error->getMessage());
        }
        $this->assertSame(0, $this->throwawayConnection()->table('hum_retencionesfun_cab')->count());
        $this->assertSame(0, $this->throwawayConnection()->table('auditoria')->count());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function rechazos(): array
    {
        return [
            'lo que vio ya no es lo que se calcula' => [['vista' => 499], 'cambió desde que la abrió'],
            'más de lo que recibe' => [['retencion' => 10_001], 'mayor que lo que recibe'],
            'negativa' => [['retencion' => -1], 'número de cero en adelante'],
            'un pago que no tiene' => [['tipo' => '40'], 'Escoja de qué pago'],
            'preliquidación liquidada' => [['novedad' => 8], 'ya se liquidó'],
            'sin fecha' => [['fecha' => ''], 'Escriba la fecha'],
        ];
    }

    public function test_una_preliquidacion_tiene_una_sola_retencion_activa(): void
    {
        $id = $this->guardar();
        $this->recorder()->cambiarEstado($id, false, $this->contexto());
        $this->guardar();

        $this->expectExceptionMessage('ya tiene la retención 2');
        $this->recorder()->cambiarEstado($id, true, $this->contexto());
    }

    public function test_una_liquidada_no_se_toca(): void
    {
        $id = $this->guardar();
        $this->throwawayConnection()->table('hum_retencionesfun_cab')->update(['id_nom' => 5]);

        $this->expectExceptionMessage('ya está en una liquidación');
        $this->recorder()->cambiarEstado($id, false, $this->contexto());
    }

    public function test_no_se_activa_la_de_una_preliquidacion_ya_liquidada(): void
    {
        $id = $this->guardar();
        $this->recorder()->cambiarEstado($id, false, $this->contexto());
        $this->assertStringContainsString('Activa → Anulada', $this->auditoria());
        $this->throwawayConnection()->table('hum_novedadespagos_cab')->where('id', 9)->update(['prenomina' => 5]);

        $this->expectExceptionMessage('La preliquidación 9 ya se liquidó');
        $this->recorder()->cambiarEstado($id, true, $this->contexto());
    }

    private function guardar(float $retencion = 500, int $id = 0, int $vista = 500, string $tipo = '01', int $novedad = 9, string $fecha = '2026-05-20'): int
    {
        $fila = new FilaRetencion('7', 'ANA', '3', 10_000, [['codigo' => '01', 'nombre' => 'SUELDO']], new OpcionesRetencion(2, new Deducciones(true)), 9_000, 500, [['texto' => 'Base']]);

        return $this->recorder()->guardar($id, $novedad, $fecha, '34', [$fila], [['documento' => '7', 'calculada' => $vista, 'retencion' => $retencion, 'tipo_pago' => $tipo]], $this->contexto());
    }

    private function recorder(): RetencionRecorder
    {
        return new RetencionRecorder($this->throwawayConnection());
    }

    private function contexto(): AuditContext
    {
        return new AuditContext(2, 1, 1, '127.0.0.1', '2026-05-20 10:00:00');
    }

    private function auditoria(): string
    {
        return (string) $this->throwawayConnection()->table('auditoria')->orderByDesc('id')->value('detalle');
    }
}
