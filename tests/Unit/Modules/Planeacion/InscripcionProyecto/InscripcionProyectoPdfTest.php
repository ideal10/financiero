<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\InscripcionProyecto;

use App\Pdf\Issuer;
use DateTimeImmutable;
use Modules\Planeacion\InscripcionProyecto\InscripcionProyecto;
use Modules\Planeacion\InscripcionProyecto\InscripcionProyectoPdf;
use PHPUnit\Framework\TestCase;

final class InscripcionProyectoPdfTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $cambios
     */
    private static function inscripcion(array $cambios = [], int $rubros = 1): InscripcionProyecto
    {
        return InscripcionProyecto::fromRow($cambios + [
            'id_certificado' => 39, 'fecha' => '2026-05-11', 'estado_inscripcion' => 'S', 'bpin' => '2024506830033', 'objeto' => 'Desempeño ambiental',
            'nombre_plan' => 'PLAN UNO', 'lineas_nombre' => 'AMBIENTE', 'sector' => '32', 'nombre_sector' => 'AMBIENTE', 'programa' => '3201', 'nombre_programa' => 'Desempeño',
            'seccion' => '16', 'nombre_seccion' => 'CENTRAL', 'dependencia' => '01', 'nombre_dependencia' => '', 'responsable' => 'DESPACHO DEL ALCALDE',
            'valor_proyecto' => 69350000, 'inscrito' => 1, 'estado_proyecto' => 'viabilizado', 'fecha_registro' => '11/05/2026', 'fecha_actualizacion' => '12/05/2026',
            'rubros' => array_fill(0, $rubros, [
                'codigo_producto' => '3201003', 'nombre_producto' => 'Negocios verdes', 'codigo_indicador' => '320100300', 'nombre_indicador' => 'Consolidados',
                'codigo_meta' => '32.1', 'nombre_meta' => 'Promover dos negocios', 'codigo' => '1.3.3', 'nombre' => 'Recursos del balance', 'medio_pago' => 'CSF', 'actividades' => 'Visitas', 'valor' => 31850000,
            ]),
        ]);
    }

    private static function pdf(InscripcionProyecto $inscripcion): InscripcionProyectoPdf
    {
        $pdf = new InscripcionProyectoPdf(new Issuer('Municipio', '1'), $inscripcion, new DateTimeImmutable('2026-12-23'), hechoPor: 'Ana', selloAnulado: dirname(__DIR__, 5).'/assets/img/anulado.png');
        $pdf->setCompression(false);

        return $pdf->render();
    }

    public function test_lo_presenta_el_responsable_si_la_dependencia_no_tiene_nombre(): void
    {
        $this->assertSame('DESPACHO DEL ALCALDE', self::inscripcion()->presentadoPor);
        $this->assertSame('PLANEACIÓN', self::inscripcion(['nombre_dependencia' => 'PLANEACIÓN'])->presentadoPor);
    }

    public function test_marca_si_esta_inscrito_y_el_estado_del_proyecto(): void
    {
        $this->assertSame(
            ['inscrito' => true, 'viabilizado' => true, 'priorizado' => false, 'desactualizado' => false, 'actualizado' => false, 'no viabilizado' => false],
            self::inscripcion()->estados(),
        );
        $this->assertTrue(self::inscripcion(['estado_proyecto' => 'suspendido'])->estados()['suspendido']);
    }

    public function test_la_firma_queda_en_blanco_y_lleva_la_fecha_en_que_se_imprime(): void
    {
        $pdf = self::pdf(self::inscripcion());
        $this->assertSame(1, $pdf->getNumPages());
        $texto = $pdf->Output('', 'S');
        foreach (['Se firma a los 23 d', 'diciembre del 2026', 'Nombre', 'Cargo', '11/05/2026', '$69,350,000.00', '$31,850,000.00'] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
    }

    public function test_reparte_muchos_recursos_en_varias_paginas_y_admite_la_anulada(): void
    {
        $this->assertGreaterThan(1, self::pdf(self::inscripcion(['estado_inscripcion' => 'N'], 60))->getNumPages());
    }
}
