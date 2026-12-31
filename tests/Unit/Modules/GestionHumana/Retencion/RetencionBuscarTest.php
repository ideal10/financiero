<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Retencion;

use App\Pdf\Issuer;
use Modules\GestionHumana\Retencion\Deducciones;
use Modules\GestionHumana\Retencion\FilaRetencion;
use Modules\GestionHumana\Retencion\InvalidRetencion;
use Modules\GestionHumana\Retencion\OpcionesRetencion;
use Modules\GestionHumana\Retencion\RetencionesSpreadsheet;
use Modules\GestionHumana\Retencion\RetencionFinder;
use Modules\GestionHumana\Retencion\RetencionReader;
use Modules\GestionHumana\Retencion\RetencionSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/** Buscar y leer lo guardado. */
final class RetencionBuscarTest extends TestCase
{
    use ThrowawayDatabase;

    protected function setUp(): void
    {
        RetencionTables::crear($this->throwawayDatabase(), "INSERT INTO hum_novedadespagos_cab VALUES (7,'4','2026','NÓMINA DE ABRIL','S',77), (8,'5','2026','NOMINA DE MAYO','S',0), (9,'5','2026','PRIMA','S',0), (10,'5','2026','ANULADA','N',0), (11,'6','2026','NOMINA DE JUNIO','S',0);
            INSERT INTO hum_retencionesfun_cab (id, novedad_id, total, estado, id_nom, tipo_retencion, fecha) VALUES (1,7,900,'S',77,'34','2026-04-20'), (2,8,300,'S',0,'34','2026-05-20'), (3,9,500,'N',0,'34','2026-05-21');
            INSERT INTO hum_retencionesfun (cc, docfuncionario, nomfuncionario, cod_funcionario, valorretencion, tipopago, vigencia, dependiente, procedimiento, vivienda, valor_calculado, base, pasos) VALUES
                ('1','7','ANA RUIZ','3',900,'01','2026','S',2,50,900,8000,'[]'), ('1','8','LUIS PAZ','4',0,'01','2026','N',1,0,0,0,'[]'), ('2','7','ANA RUIZ','3',300,'01','2026','N',NULL,0,NULL,NULL,NULL), ('3','8','LUIS PAZ','4',500,'01','2026','S',1,0,500,900,'[]');
            CREATE TABLE ccpethumvariables (codigo VARCHAR(2), nombre VARCHAR(100)); INSERT INTO ccpethumvariables VALUES ('01','SUELDO');");
    }

    /**
     * @param  array<string, string>  $filtros
     * @param  list<int>  $esperadas
     */
    #[DataProvider('filtros')]
    public function test_encuentra_con_los_filtros(array $filtros, array $esperadas): void
    {
        $this->assertSame($esperadas, array_column((new RetencionFinder($this->throwawayConnection()))->buscar(RetencionSearch::fromInput($filtros))['retenciones'], 'id'));
    }

    /** @return iterable<string, array{array<string, string>, list<int>}> */
    public static function filtros(): iterable
    {
        yield 'todas, la más reciente primero' => [[], [3, 2, 1]];
        yield 'el número no mira lo demás' => [['numero' => '1', 'estado' => 'anulada', 'fecha_inicial' => '2027-01-01'], [1]];
        yield 'una persona, sin mirar fechas' => [['texto' => 'ruiz ana', 'fecha_inicial' => '2027-01-01'], [2, 1]];
        yield 'la descripción, sin tildes' => [['texto' => 'nomina'], [2, 1]];
        yield 'la preliquidación' => [['preliquidacion' => '9', 'fecha_inicial' => '2027-01-01'], [3]];
        yield 'la liquidación' => [['liquidacion' => '77'], [1]];
        yield 'el mes que se paga' => [['mes' => '2026-05'], [3, 2]];
        yield 'el valor' => [['valor' => '300'], [2]];
        yield 'las fechas' => [['fecha_inicial' => '2026-05-01', 'fecha_final' => '2026-05-20'], [2]];
        yield 'el estado' => [['estado' => 'pendiente'], [2]];
    }

    public function test_la_fila_los_estados_y_el_excel(): void
    {
        $search = RetencionSearch::fromInput(['preliquidacion' => '7', 'por_pagina' => '']);
        $busqueda = (new RetencionFinder($this->throwawayConnection()))->buscar($search);

        $this->assertSame(['liquidada' => ['count' => 1, 'amount' => 900.0]], $busqueda['estados']);
        $this->assertSame(['id' => 1, 'fecha' => '2026-04-20', 'preliquidacion' => 7, 'mes' => '2026-04', 'descripcion' => 'NÓMINA DE ABRIL', 'liquidacion' => 77, 'personas' => 1, 'total' => 900.0, 'estado' => 'liquidada'], $busqueda['retenciones'][0]->fila());
        $this->assertSame('Preliquidación: 7', $search->label());

        $libro = (new RetencionesSpreadsheet(new Issuer('ALCALDIA', '800'), $search, $busqueda['retenciones'], '31/12/2026 10:00'))->build();
        $texto = (string) json_encode($libro->getActiveSheet()->toArray(), JSON_UNESCAPED_UNICODE);
        $libro->disconnectWorksheets();
        $this->assertStringContainsString('NÓMINA DE ABRIL', $texto);
        $this->assertStringContainsString('En liquidación', $texto);
    }

    public function test_faltan_las_activas_sin_pago_y_sin_retencion_activa(): void
    {
        $this->assertSame([['id' => 11, 'mes' => '2026-06', 'descripcion' => 'NOMINA DE JUNIO'], ['id' => 9, 'mes' => '2026-05', 'descripcion' => 'PRIMA']], (new RetencionReader($this->throwawayConnection()))->pendientes());
    }

    public function test_propone_lo_que_se_escogio_la_ultima_vez_en_el_anio(): void
    {
        $reader = new RetencionReader($this->throwawayConnection());

        // La 2 de Ana es anterior al cálculo, la 3 de Luis está anulada y en la 1 no tenía nada.
        $this->assertEquals(['d7' => ['retencion' => 1, 'opciones' => new OpcionesRetencion(2, new Deducciones(true, 50))]], $reader->ultimasOpciones(2026));
        $this->assertSame([], $reader->ultimasOpciones(2027));
    }

    public function test_lee_lo_guardado_y_lo_de_hoy(): void
    {
        $reader = new RetencionReader($this->throwawayConnection());
        $calcular = static fn (int $preliquidacion, array $filas): array => [new FilaRetencion('8', 'LUIS PAZ', '4', 100, [], new OpcionesRetencion(), 0, 0, [])];

        $leida = $reader->leer(2, $calcular);
        $this->assertSame([8, '2026-05', null, 300.0, null, 'SUELDO'], [$leida['preliquidacion'], $leida['mes'], $leida['liquidacion'], $leida['filas'][0]['retencion'], $leida['filas'][0]['calculada'], $leida['filas'][0]['variables'][0]['nombre']]);
        $this->assertSame(['LUIS PAZ no estaba y ahora tiene pagos.', 'ANA RUIZ ya no tiene pagos en la preliquidación.'], $leida['cambios']);

        $this->assertSame([null, [], 77], [$reader->leer(1, $calcular)['actual'], $reader->leer(1, $calcular)['cambios'], $reader->leer(1, $calcular)['liquidacion']]);
        $this->assertSame('No tiene pagos.', $reader->leer(2, static fn (): never => throw new InvalidRetencion('No tiene pagos.'))['sinCalcular']);
        $this->assertNull($reader->leer(99, $calcular));
        $this->assertSame(['anterior' => 1, 'siguiente' => 3], $reader->vecinos(2));
    }
}
