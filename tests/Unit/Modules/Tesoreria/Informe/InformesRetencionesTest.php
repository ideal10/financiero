<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Informe;

use App\Pdf\Issuer;
use Modules\Tesoreria\DeclaracionRetenciones\TipoInforme;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\InformeTesoreria;
use Modules\Tesoreria\Informe\InvalidInforme;
use Modules\Tesoreria\Informe\ResultadoInforme;
use Modules\Tesoreria\Informe\TablaInforme;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\DeclaracionRetenciones\DeclarationTables;

/**
 * Los informes de retenciones, sobre los datos de la declaración
 * (DeclarationTables): en marzo, 160 en obligaciones, 33 en la nómina y 8 en un egreso
 * no presupuestal.
 */
final class InformesRetencionesTest extends TestCase
{
    use DeclarationTables;

    public function test_the_general_report_adds_up_what_the_declaration_does(): void
    {
        $con = $this->retentions();
        $tables = $this->tables(InformeTesoreria::RetencionesGeneral, ['solo' => '1']);

        $this->assertEqualsCanonicalizing([['R-08', 3, 1700.0, 68.0], ['R-09', 1, 1000.0, 100.0], ['R-18', 1, 0.0, 33.0]], self::cells($tables['retenciones'], 0, 3, 4, 5));
        // La base no se suma: la obligación 10 es base de dos retenciones.
        foreach ($tables as $table) {
            $this->assertSame([201.0], $table->totals, $table->key);
        }
        $this->assertSame($this->report($con, TipoInforme::Documento, ['clase' => 'R'])->found->value(), $tables['meses']->totals[0]);
        $this->assertEquals([['2026-03', 5, 201]], self::cells($tables['meses'], 0, 1, 2));
    }

    public function test_the_ones_without_value_can_be_listed_too(): void
    {
        $this->retentions();

        $this->assertContains(['R-22', 0, 0.0], self::cells($this->tables(InformeTesoreria::RetencionesGeneral)['retenciones'], 0, 3, 5));
    }

    public function test_a_retention_of_the_general_report_opens_its_detail_with_the_same_filters(): void
    {
        $this->retentions();
        $row = $this->tables(InformeTesoreria::RetencionesGeneral, ['concepto' => 'R-08', 'estado' => 'pagadas'])['retenciones']->groups[0]['rows'][0];
        parse_str((string) parse_url($row['path'], PHP_URL_QUERY), $query);

        $this->assertSame(['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31', 'concepto' => 'R-08', 'estado' => 'pagadas'], $query);
        $this->assertSame([$row['cells'][5]], $this->tables(InformeTesoreria::RetencionesDetallado, $query)['detalle']->totals);
    }

    public function test_the_detail_shows_each_document_with_its_rp_and_account(): void
    {
        $this->retentions();
        $table = $this->tables(InformeTesoreria::RetencionesDetallado, ['concepto' => 'R-08'])['detalle'];

        $this->assertSame('R-08 - SERVICIOS 4%', $table->groups[0]['title']);
        $this->assertSame([
            ['Obligación', 10, '2026-77', 'ASEO <b>SAS</b>', '123-45 - BANCO UNO', 1000.0, 40.0],
            ['Obligación', 11, '2026-78', 'OTRO', 'Pendiente de pago', 500.0, 20.0],
            ['Egreso no presupuestal', 7, '', 'ASEO <b>SAS</b>', '678-90 - BANCO DOS', 200.0, 8.0],
        ], self::cells($table, 0, 1, 3, 5, 7, 8, 9));
        $this->assertSame([1700.0, 68.0], $table->groups[0]['totals']);
        $this->assertSame([68.0], $table->totals);
        $this->assertSame('/tesoreria/pagos/obligaciones/ver/10', $table->groups[0]['rows'][0]['path']);
        $this->assertStringStartsWith('%PDF-', $table->pdf(new Issuer('Municipio', '1'), $this->request(InformeTesoreria::RetencionesDetallado, [])->heading(InformeTesoreria::RetencionesDetallado), null, 'jdoe', '', '')->render()->Output('', 'S'));
    }

    public function test_when_they_are_accounted_on_the_payment_the_rp_is_that_of_its_obligation(): void
    {
        $this->retentions('2');

        $this->assertSame([['Egreso', 50, '2026-77']], self::cells($this->tables(InformeTesoreria::RetencionesDetallado, ['concepto' => 'R-09', 'fecha_final' => '2026-04-30'])['detalle'], 0, 1, 3));
    }

    public function test_the_retentions_can_be_filtered(): void
    {
        $this->retentions();
        $total = fn (array $filters): float => $this->tables(InformeTesoreria::RetencionesDetallado, $filters)['detalle']->totals[0];

        $this->assertSame(20.0, $total(['estado' => 'por-pagar']));
        $this->assertSame(181.0, $total(['estado' => 'pagadas']));
        $this->assertSame(148.0, $total(['tercero' => '900']));
        $this->assertSame(20.0, $total(['texto' => 'papelería']));
        // De la compuesta, solo la parte del destino.
        $this->assertSame(60.0, $total(['tipo' => 'D']));

        $this->expectException(InvalidInforme::class);
        $total(['tipo' => 'D', 'concepto' => 'R-08']);
    }

    public function test_the_list_of_retentions_has_no_incomes_nor_discounts(): void
    {
        $con = $this->retentions();
        $concepts = InformeTesoreria::RetencionesGeneral->concepts($this->throwawayConnection(), $con);

        $this->assertSame('R-08 - SERVICIOS 4%', $concepts['R-08']);
        $this->assertSame([], array_filter(array_keys($concepts), static fn (string $key): bool => ! str_starts_with($key, 'R-')));
    }

    private function retentions(string $accountedOn = '1'): mysqli
    {
        $con = $this->declarationDatabase($accountedOn);
        $con->query('ALTER TABLE tesoordenpago ADD COLUMN vigencia INT NOT NULL DEFAULT 2026, ADD COLUMN id_rp INT NOT NULL DEFAULT 0');
        $con->query('UPDATE tesoordenpago SET id_rp = id_orden + 67');

        return $con;
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function request(InformeTesoreria $report, array $filters): ConsultaInforme
    {
        return ConsultaInforme::fromInput($report, $filters + ['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31']);
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, TablaInforme>
     */
    private function tables(InformeTesoreria $report, array $filters = []): array
    {
        return array_column(ResultadoInforme::read($this->throwawayConnection(), $this->con, $report, $this->request($report, $filters))->tables, null, 'key');
    }

    /**
     * @return list<list<string|int|float>>
     */
    private static function cells(TablaInforme $table, int ...$columns): array
    {
        return array_map(static fn (array $row): array => array_map(static fn (int $i): string|int|float => $row['cells'][$i], $columns), $table->groups[0]['rows']);
    }
}
