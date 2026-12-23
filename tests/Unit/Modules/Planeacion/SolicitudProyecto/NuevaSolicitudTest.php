<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\SolicitudProyecto;

use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;
use Modules\Planeacion\SolicitudProyecto\InvalidSolicitudProyecto;
use Modules\Planeacion\SolicitudProyecto\NuevaSolicitud;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NuevaSolicitudTest extends TestCase
{
    private const array RECURSO = ['proyecto' => 1, 'indicador' => '240900100', 'meta' => '24.1', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'valor' => '1,000.50'];

    private const array ACTIVIDAD = ['proyecto' => 1, 'indicador' => '240900100', 'descripcion' => 'Pintar'];

    private const array DATOS = ['fecha' => '2026-10-01', 'solicita' => '1', 'objeto' => 'Vías', 'renglones' => [self::RECURSO], 'actividades' => [self::ACTIVIDAD]];

    public function test_calcula_el_total_y_el_vencimiento(): void
    {
        $solicitud = NuevaSolicitud::fromInput(['total' => 5, 'fecha_vencimiento' => '2030-01-01', 'renglones' => [self::RECURSO, ['fuente' => '1.2', 'valor' => '0.1'] + self::RECURSO]] + self::DATOS);

        $this->assertSame(1000.6, $solicitud->total());
        $this->assertSame('2027-01-29', $solicitud->vencimiento());
        $this->assertSame('2026', $solicitud->vigencia());
    }

    /** @param  array<string, mixed>  $cambios */
    #[DataProvider('noValidas')]
    public function test_rechaza_lo_que_no_se_puede_guardar(array $cambios, string $campo): void
    {
        try {
            NuevaSolicitud::fromInput($cambios + self::DATOS);
            $this->fail('Se esperaba un error.');
        } catch (InvalidSolicitudProyecto $error) {
            $this->assertSame($campo, $error->campo, $error->getMessage());
        }
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function noValidas(): iterable
    {
        yield 'sin fecha' => [['fecha' => '2026-02-30'], 'fecha'];
        yield 'sin área' => [['solicita' => ''], 'solicita'];
        yield 'sin objeto' => [['objeto' => ' '], 'objeto'];
        yield 'sin recursos' => [['renglones' => []], 'renglones'];
        yield 'recurso sin meta' => [['renglones' => [['meta' => ''] + self::RECURSO]], 'renglones'];
        yield 'valor cero' => [['renglones' => [['valor' => '0'] + self::RECURSO]], 'renglones'];
        yield 'valor negativo' => [['renglones' => [['valor' => '-5'] + self::RECURSO]], 'renglones'];
        yield 'recurso repetido' => [['renglones' => [self::RECURSO, self::RECURSO]], 'renglones'];
        yield 'indicador sin actividades' => [['actividades' => []], 'actividades'];
        yield 'actividad vacía' => [['actividades' => [self::ACTIVIDAD, ['descripcion' => ''] + self::ACTIVIDAD]], 'actividades'];
        yield 'actividad de otro indicador' => [['actividades' => [self::ACTIVIDAD, ['indicador' => '1'] + self::ACTIVIDAD]], 'actividades'];
        yield 'futura del mismo año' => [['acuerdo' => '8', 'futuras' => [['vigencia' => '2026', 'valor' => '1']]], 'futuras'];
        yield 'futura sin valor' => [['acuerdo' => '8', 'futuras' => [['vigencia' => '2027', 'valor' => '']]], 'futuras'];
        yield 'futura sin acuerdo' => [['futuras' => [['vigencia' => '2027', 'valor' => '1']]], 'acuerdo'];
    }

    public function test_una_pendiente_vence_al_pasar_su_plazo(): void
    {
        $this->assertSame(EstadoSolicitud::Pendiente, EstadoSolicitud::de('S', '2026-12-23', '2026-12-23'));
        $this->assertSame(EstadoSolicitud::Vencida, EstadoSolicitud::de('S', '2026-12-22', '2026-12-23'));
        $this->assertSame(EstadoSolicitud::Certificada, EstadoSolicitud::de('A', '2026-12-22', '2026-12-23'));
    }
}
