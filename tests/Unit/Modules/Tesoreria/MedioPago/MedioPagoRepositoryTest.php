<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\MedioPago;

use App\Pdf\Issuer;
use Modules\Tesoreria\MedioPago\MedioPagoRepository;
use Modules\Tesoreria\MedioPago\MedioPagoSpreadsheet;
use Modules\Tesoreria\MedioPago\UsoMedio;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use PHPUnit\Framework\TestCase;

final class MedioPagoRepositoryTest extends TestCase
{
    use MediosTables;

    public function test_la_lista_junta_los_dos_usos_con_sus_documentos_activos(): void
    {
        $this->mediosDatabase();

        $rows = $this->medioRepository()->search();

        $this->assertSame(['T1', 'T2', 'T5', 'N1'], array_column($rows, 'code'));
        $this->assertSame('MINHACIENDA', $rows[0]['third_party_name']);
        $this->assertSame([1, 2, 1, 1], array_column($rows, 'uses'));
        $this->assertSame([], array_merge($rows[0]['anomalies'], $rows[1]['anomalies'], $rows[3]['anomalies']));
        $this->assertSame(['T2'], $this->codes(['texto' => 'salud']));
        $this->assertSame(['N1'], $this->codes(['use' => 'N']));
    }

    public function test_en_que_documentos_esta(): void
    {
        $this->mediosDatabase();
        $repository = $this->medioRepository();

        $this->assertSame([
            ['label' => 'Egresos', 'documents' => 1, 'last' => '2026-03-01', 'value' => 50.0],
            ['label' => 'Recaudos del SGR', 'documents' => 1, 'last' => '2026-06-01', 'value' => 10.0],
        ], $repository->uses($repository->find('T2')));
        $this->assertSame([['label' => 'Descuentos de nómina', 'documents' => 1, 'last' => '2026-05-26', 'value' => 100.0]], $repository->uses($repository->find('N1')));
    }

    public function test_lo_que_esta_mal(): void
    {
        $con = $this->mediosDatabase();
        $types = fn (string $code): array => array_map(static fn ($anomalia): string => $anomalia->tipo, $this->medioRepository()->diagnose($this->medioRepository()->find($code)));

        $con->query("INSERT INTO tesomediodepago VALUES (6, 'OTRO', '1110', '899', 'S', 'O'), (7, 'MAL', '19', '903', 'S', 'O'), (8, 'PEOR', '77', '1', 'S', 'O'), (9, 'NADA', '', '', 'S', 'O')");
        $this->assertSame(['Tercero repetido', 'Es una cuenta bancaria'], $types('T6'));
        $this->assertSame(['Cuenta contable no disponible', 'Tercero inactivo'], $types('T7'));
        $this->assertSame(['Cuenta contable que no existe', 'Tercero que no existe'], $types('T8'));
        $this->assertSame(['Sin cuenta contable', 'Sin tercero'], $types('T9'));

        $con->query("INSERT INTO tesomediodepagossf VALUES (1, 'REPETIDO', '2424', '', 'S', 'N')");
        $this->assertSame(['Número repetido'], $types('N1'));
    }

    public function test_el_numero_siguiente_en_nomina_salta_los_de_las_variables_de_descuento(): void
    {
        $con = $this->mediosDatabase();

        $this->assertSame(6, $this->medioRepository()->nextNumber(UsoMedio::Tesoreria));
        $this->assertSame(3, $this->medioRepository()->nextNumber(UsoMedio::Nomina));

        $con->query("INSERT INTO tesomediodepago VALUES (999, 'ULTIMO', '1904', '902', 'S', 'O')");
        $this->expectExceptionMessage('No quedan números disponibles');
        $this->medioRepository()->nextNumber(UsoMedio::Tesoreria);
    }

    public function test_los_vecinos_pasan_de_un_uso_al_otro(): void
    {
        $this->mediosDatabase();
        $repository = $this->medioRepository();

        $this->assertSame(['previous' => null, 'next' => 'T2'], $repository->neighbors($repository->find('T1')));
        $this->assertSame(['previous' => 'T2', 'next' => 'N1'], $repository->neighbors($repository->find('T5')));
        $this->assertNull($repository->find('T77'));
        $this->assertNull($repository->find('1'));
    }

    public function test_el_excel_dice_el_uso_filtrado(): void
    {
        $this->mediosDatabase();
        $filter = new FiltroListado(propios: ['use' => 'N']);

        $cells = (new MedioPagoSpreadsheet(new Issuer('Municipio', '1'), $filter, $this->medioRepository()->search($filter), '27/12/2026 10:30'))->build()->getActiveSheet()->toArray(null, false, false);

        $this->assertStringContainsString('Uso: Nómina', (string) json_encode($cells, JSON_UNESCAPED_UNICODE));
        $this->assertContains(['Nómina', '1', 'FECEDA', '2424', 'LIBRANZAS'], array_map(static fn (array $row): array => array_slice($row, 0, 5), $cells));
    }

    /**
     * @param  array<string, string>  $input
     * @return list<string>
     */
    private function codes(array $input): array
    {
        return array_column($this->medioRepository()->search(FiltroListado::fromInput($input, MedioPagoRepository::FILTERS)), 'code');
    }
}
