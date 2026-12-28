<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CertificadoRetencion;

use Modules\Tesoreria\CertificadoRetencion\ConsultaRetenciones;
use Modules\Tesoreria\CertificadoRetencion\InvalidCertificadoRetencion;
use Modules\Tesoreria\CertificadoRetencion\RetencionDocumento;
use Modules\Tesoreria\CertificadoRetencion\RetencionesReader;
use mysqli;
use PHPUnit\Framework\TestCase;

final class RetencionesReaderTest extends TestCase
{
    use CertificateTables;

    public function test_it_adds_the_obligations_paid_or_not_and_the_non_budget_payments(): void
    {
        $withheld = (new RetencionesReader($this->certificateDatabase()))->read($this->request());

        $this->assertSame([
            ['code' => '08', 'name' => 'SERVICIOS 4%', 'base' => 1700.0, 'value' => 68.0, 'count' => 3],
            ['code' => '14', 'name' => 'RETENCION IVA', 'base' => 190.0, 'value' => 28.5, 'count' => 1],
        ], $withheld->byRetention());
        $this->assertSame(96.5, $withheld->total());
        $this->assertSame(['O 10 08', 'O 10 14', 'O 11 08', 'N 7 08'], $this->documents($withheld->documents));
    }

    public function test_the_base_is_the_one_saved_with_the_withholding(): void
    {
        $con = $this->certificateDatabase();

        $this->assertSame([400.0], $this->bases($con, ['tipo' => 'M']));
        // Sin base guardada, la de la obligación: su IVA o su valor sin IVA.
        $con->query('UPDATE tesoordenpago_retenciones SET base = 0');
        $this->assertSame([1000.0, 190.0, 500.0, 200.0], $this->bases($con, []));
    }

    public function test_the_dates_and_the_single_retention_narrow_it(): void
    {
        $reader = new RetencionesReader($this->certificateDatabase());

        $this->assertSame(['O 11 08'], $this->documents($reader->read($this->request(['fecha_inicial' => '2026-04-01', 'fecha_final' => '2026-05-31']))->documents));
        $this->assertSame(['O 10 14'], $this->documents($reader->read($this->request(['retencion' => '28']))->documents));
        // Una retención de otro tipo no se mezcla.
        $this->assertSame([], $reader->read($this->request(['retencion' => '17']))->documents);
    }

    public function test_where_they_are_accounted_on_the_payment_it_goes_by_the_payment(): void
    {
        $con = $this->certificateDatabase('2');
        $reader = new RetencionesReader($con);

        $this->assertSame(['E 50 08', 'E 50 14', 'N 7 08'], $this->documents($reader->read($this->request())->documents));
        $this->assertSame([], $reader->read($this->request(['fecha_final' => '2026-03-31']))->documents);

        // Pagada por partes: lo retenido no se repite por cada egreso.
        $con->query("INSERT INTO tesoegresos VALUES (51, 10, '2026-05-05', '900', 'PAGO 2', 'S', '201')");
        $con->query('INSERT INTO tesoegresos_det VALUES (50, 1, 10, 500), (51, 1, 10, 690)');
        $this->assertSame(76.5, $reader->read($this->request())->total());
    }

    public function test_the_values_travel_apart_from_the_query(): void
    {
        $withheld = (new RetencionesReader($this->certificateDatabase()))->read($this->request(['tercero' => "900' OR '1'='1"]));

        $this->assertSame([], $withheld->documents);
    }

    public function test_the_third_party_the_city_and_the_retentions(): void
    {
        $reader = new RetencionesReader($this->certificateDatabase());

        $this->assertSame('ASEO PEÑA S.A.S.', $reader->thirdParty('900')->name);
        $this->assertSame('CUBARRAL', $reader->city());
        $this->assertSame(['05', '08', '14'], array_column($reader->retentions(), 'code'));
        $this->expectException(InvalidCertificadoRetencion::class);
        $reader->thirdParty('999');
    }

    public function test_an_incomplete_request_says_what_is_wrong(): void
    {
        foreach ([
            'Elija el tercero' => ['tercero' => ' '],
            'Elija el tipo' => ['tipo' => 'X'],
            'inicial no es válida' => ['fecha_inicial' => '2026-02-30'],
            'final no es válida' => ['fecha_final' => ''],
            'mayor que la final' => ['fecha_inicial' => '2026-12-01', 'fecha_final' => '2026-11-01'],
            'mayor que hoy' => ['fecha_final' => '2026-12-31'],
        ] as $message => $input) {
            try {
                $this->request($input);
                $this->fail("No se rechazó: {$message}");
            } catch (InvalidCertificadoRetencion $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
        $this->assertInstanceOf(ConsultaRetenciones::class, $this->request());
    }

    /**
     * @param  list<RetencionDocumento>  $documents
     * @return list<string>
     */
    private function documents(array $documents): array
    {
        return array_map(static fn (RetencionDocumento $document): string => "{$document->source} {$document->number} {$document->code}", $documents);
    }

    /**
     * @param  array<string, string>  $input
     * @return list<float>
     */
    private function bases(mysqli $con, array $input): array
    {
        return array_map(static fn (RetencionDocumento $document): float => $document->base, (new RetencionesReader($con))->read($this->request($input))->documents);
    }
}
