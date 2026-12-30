<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use App\Pdf\Issuer;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\CatalogoContrato;
use Modules\GestionHumana\Contrato\ContratoForm;
use Modules\GestionHumana\Contrato\ContratoPdf;
use Modules\GestionHumana\Contrato\ContratoReader;
use Modules\GestionHumana\Contrato\ContratoRecorder;
use PHPUnit\Framework\TestCase;

/** Lo que se lee para Ver, para escoger y para el PDF. */
final class ContratoReaderTest extends TestCase
{
    use TablasContrato;

    private Connection $db;

    private ContratoReader $contratos;

    protected function setUp(): void
    {
        $this->db = $this->contratoDatabase();
        $this->contratos = new ContratoReader($this->db);
    }

    public function test_lee_lo_guardado_como_lo_pide_el_formulario(): void
    {
        $id = $this->crear(['ptto_salario' => 'I', 'proyecto' => ['id' => 33, 'indicador' => '4501', 'meta' => '5'], 'fuente' => '1.2']);
        $contrato = $this->contratos->leer($id, 2026);

        $this->assertSame([false, false, 'Empleado público', 'Conductor', 1000000.0], [$contrato['renovado'], $contrato['imprimible'], $contrato['vinculacion'], $contrato['cargo']['name'], $contrato['cargo']['salario']]);
        $form = $contrato['form'];
        $this->assertSame([['code' => '10', 'name' => 'ANA RUIZ'], ['code' => '900', 'name' => 'EPS UNO'], null, ['code' => '1.2', 'name' => 'SGP']], [$form['tercero'], $form['eps'], $form['arl'], $form['fuente']]);
        $this->assertSame([33, '4501', 'Casos atendidos', '5'], [$form['proyecto']['id'], $form['proyecto']['indicador'], $form['proyecto']['nombre_indicador'], $form['proyecto']['meta']]);
        $this->assertSame(['2026-02-01', ''], [$form['fecha_eps'], $form['fecha_arl']]);
        $this->assertNull($this->contratos->leer(99, 2026));
    }

    public function test_dice_cual_sigue_y_cual_esta_antes(): void
    {
        $primero = $this->crear();
        $segundo = $this->crear(['cargo' => '2']);

        $this->assertSame(['anterior' => null, 'siguiente' => $segundo], $this->contratos->vecinos($primero));
        $this->assertSame(['anterior' => $primero, 'siguiente' => null], $this->contratos->vecinos($segundo));
    }

    public function test_imprime_el_contrato_de_trabajo_con_lo_guardado(): void
    {
        $this->assertNull($this->contratos->impreso($this->crear(), 2026));

        $impreso = $this->contratos->impreso($this->crear(['cargo' => '2', 'tipo_vinculacion' => 'trabajador_oficial', 'tipo' => 2, 'fecha_terminacion' => '2027-01-31', 'documento' => self::documento()]), 2026);
        $this->assertSame('CONTRATO DE TRABAJO ENTRE MUNICIPIO Y ANA RUIZ', $impreso?->titulo());
        $this->assertStringContainsString('identificado con Cédula de ciudadanía 10', $impreso->encabezado());
        $articulos = $impreso->articulos();
        $this->assertSame(['1. Del empleador:', 'a) Pagar.', '2. Del trabajador:', 'a) Cumplir.'], $articulos[1]['lista']);
        $this->assertStringContainsString('UN MILLÓN DE PESOS M/CTE ($1,000,000.00)', $articulos[4]['texto']);
        $this->assertStringEndsWith('manera mensual y transferida a la cuenta bancaria 111 de BANCO S.A.', $articulos[5]['texto']);
        $this->assertStringContainsString('por el término de 1 año, del 1 de febrero de 2026 al 31 de enero de 2027', $articulos[6]['texto']);
        $this->assertSame(['Primera.', ['Parágrafo. Uno.']], [$articulos[7]['texto'], $articulos[7]['lista']]);
        $this->assertStringStartsWith('%PDF-', (new ContratoPdf(new Issuer('MUNICIPIO', '800', '', '', '', ''), $impreso))->render()->Output('', 'S'));
    }

    public function test_lo_que_se_puede_escoger(): void
    {
        $catalogo = new CatalogoContrato($this->db);

        $this->assertSame(['salud' => 4.0, 'pension' => 4.5], $catalogo->aportes());
        $listas = $catalogo->listas();
        $this->assertSame([['codigo' => '02', 'nombre' => 'CONCEJO', 'seccion' => '02']], array_values(array_filter($listas['centros'], static fn (array $centro): bool => $centro['seccion'] === '02')));
        $this->assertSame([0, 1], array_column($listas['riesgos'], 'codigo'));
        $this->assertSame(['111', '222'], array_column($catalogo->cuentas('10'), 'cuenta'));
        $this->assertSame([33], array_column($catalogo->proyectos('apoyo 4501', 2026)['data'], 'id'));
        $this->assertSame(['1.3'], array_column($catalogo->fuentes('propios')['data'], 'code'));
    }

    public function test_el_cargo_propone_a_quien_lo_ocupa(): void
    {
        $catalogo = new CatalogoContrato($this->db);

        $this->assertSame([['code' => '10', 'name' => 'ANA RUIZ']], array_column($catalogo->cargos('ruiz conductor', 2026)['data'], 'persona'));
        $this->assertNull($catalogo->cargo(2, 2026)['persona'], 'Quien dejó el cargo no se propone.');
        $this->assertSame(0, $catalogo->cargos('100%', 2026)['total']);
    }

    /** @param  array<string, mixed>  $cambios */
    private function crear(array $cambios = []): int
    {
        return (new ContratoRecorder($this->db))->crear(ContratoForm::fromInput(self::entrada($cambios)), '', self::auditoria());
    }
}
