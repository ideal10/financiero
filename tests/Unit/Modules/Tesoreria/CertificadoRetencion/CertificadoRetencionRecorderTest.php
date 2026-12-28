<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CertificadoRetencion;

use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionRecorder;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionSearch;
use Modules\Tesoreria\CertificadoRetencion\InvalidCertificadoRetencion;
use Modules\Tesoreria\CertificadoRetencion\RetencionesReader;
use mysqli;
use PHPUnit\Framework\TestCase;

final class CertificadoRetencionRecorderTest extends TestCase
{
    use CertificateTables;

    public function test_it_keeps_what_was_certified_even_if_the_obligations_change(): void
    {
        $con = $this->certificateDatabase();
        $number = $this->recorder($con)->create($this->request(), 96.5, '123', $this->context());
        $con->query("UPDATE tesoordenpago SET estado = 'N'");
        $con->query("UPDATE terceros SET razonsocial = 'OTRO NOMBRE'");

        $certificate = $this->repository($con)->find($number);
        $this->assertNotNull($certificate);
        $this->assertSame(['ASEO PEÑA S.A.S.', '900-3', 'CUBARRAL', '2026-12-27', 'Vigente', '2026'], [
            $certificate->thirdPartyName, $certificate->identification(), $certificate->city, $certificate->date, $certificate->statusLabel(), $certificate->fiscalYear(),
        ]);
        $this->assertStringContainsString('ANA', $certificate->user);
        $this->assertSame(96.5, $certificate->withheld->total());
        $this->assertSame([1700.0, 190.0], array_column($certificate->withheld->byRetention(), 'base'));
        $this->assertFalse((new RetencionesReader($con))->read($certificate->request)->matches($certificate->withheld));
    }

    public function test_a_certificate_just_made_matches_the_withholdings(): void
    {
        $con = $this->certificateDatabase();
        $certificate = $this->repository($con)->find($this->recorder($con)->create($this->request(), 96.5, '123', $this->context()));

        $this->assertTrue((new RetencionesReader($con))->read($certificate->request)->matches($certificate->withheld));
    }

    public function test_the_audit_says_what_was_certified_and_annulled(): void
    {
        $con = $this->certificateDatabase();
        $number = $this->recorder($con)->create($this->request(), 96.5, '123', $this->context());
        $this->recorder($con)->annul($number, $this->context());
        [[$create, $document, $detail], [$annul, , $annulment]] = $this->rows($con, 'SELECT accion, consecutivo, detalle FROM auditoria ORDER BY id');

        $this->assertSame(['crear', (string) $number, 'anular'], [$create, $document, $annul]);
        foreach (['900 - ASEO', '2026-01-01 a 2026-12-27', 'SERVICIOS 4%', '1,700.00', '96.50'] as $text) {
            $this->assertStringContainsString($text, $detail);
        }
        $this->assertStringContainsString('Vigente → Anulado', $annulment);
    }

    public function test_the_same_is_not_certified_twice_until_it_is_annulled(): void
    {
        $con = $this->certificateDatabase();
        for ($i = 0; $i < 2; $i++) {
            $number = $this->recorder($con)->create($this->request(), 96.5, '123', $this->context());
            $this->assertRejected($con, [], 96.5, "El certificado {$number} ya certifica lo mismo");
            $this->recorder($con)->annul($number, $this->context());
            $this->assertNull($this->recorder($con)->activeFor($this->request()));
        }
        $this->assertSame([['N'], ['N']], $this->rows($con, 'SELECT estado FROM tesocertificados_retencion'));
    }

    public function test_the_database_itself_refuses_two_active_ones(): void
    {
        $con = $this->certificateDatabase();
        $this->recorder($con)->create($this->request(), 96.5, '123', $this->context());

        $this->expectException(\mysqli_sql_exception::class);
        $con->query('INSERT INTO tesocertificados_retencion (fecha, tipo, tercero, nombre_tercero, fecha_inicial, fecha_final, id_retencion, valor, estado) SELECT fecha, tipo, tercero, nombre_tercero, fecha_inicial, fecha_final, id_retencion, valor, estado FROM tesocertificados_retencion');
    }

    public function test_nothing_is_saved_when_it_is_rejected(): void
    {
        $con = $this->certificateDatabase();

        $this->assertRejected($con, ['tipo' => 'D'], 0.0, CertificadoRetencionRecorder::NOTHING_WITHHELD);
        $this->assertRejected($con, [], 90.0, 'ahora suman $96.50');
        $this->assertRejected($con, ['tercero' => '999'], 0.0, 'no existe');
        $this->assertSame([['0', '0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesocertificados_retencion), (SELECT COUNT(*) FROM tesocertificados_retencion_det), (SELECT COUNT(*) FROM auditoria)'));
    }

    public function test_only_an_active_one_is_annulled(): void
    {
        $con = $this->certificateDatabase();
        $number = $this->recorder($con)->create($this->request(), 96.5, '123', $this->context());
        $this->recorder($con)->annul($number, $this->context());

        foreach ([$number => CertificadoRetencionRecorder::NOT_ACTIVE, 99 => 'no existe'] as $document => $message) {
            try {
                $this->recorder($con)->annul($document, $this->context());
                $this->fail('No se rechazó.');
            } catch (InvalidCertificadoRetencion $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function test_the_history_is_searched_by_its_filters(): void
    {
        $con = $this->certificateDatabase();
        $national = $this->recorder($con)->create($this->request(), 96.5, '123', $this->context('2026-02-01'));
        $municipal = $this->recorder($con)->create($this->request(['tipo' => 'M']), 5.0, '123', $this->context());
        $other = $this->recorder($con)->create($this->request(['tercero' => '901']), 4.0, '', $this->context());
        $this->recorder($con)->annul($other, $this->context());

        foreach ([
            [[$other, $municipal, $national], []],
            [[$other, $municipal], ['fecha_inicial' => '2026-12-01']],
            [[$national], ['numero' => (string) $national, 'fecha_inicial' => '2026-12-01', 'tipo' => 'M']],
            [[$municipal, $national], ['obligacion' => '10', 'fecha_inicial' => '2026-12-01']],
            [[$municipal, $national], ['texto' => 'aseo', 'fecha_inicial' => '2026-12-01']],
            [[$municipal], ['texto' => 'deporte']],
            [[$municipal, $national], ['texto' => 'ana']],
            [[$national], ['valor' => '96.50']],
            [[$municipal], ['tipo' => 'M']],
            [[$other], ['estado' => 'N']],
            [[], ['texto' => '_']],
        ] as [$expected, $input]) {
            $this->assertSame($expected, array_column($this->repository($con)->search(CertificadoRetencionSearch::fromInput($input))['rows'], 'number'), json_encode($input));
        }

        $this->assertSame(['S' => ['count' => 2, 'amount' => 101.5], 'N' => ['count' => 1, 'amount' => 4.0]], $this->repository($con)->statusTotals(new CertificadoRetencionSearch()));
        $this->assertSame(['previous' => $national, 'next' => $other], $this->repository($con)->neighbors($municipal));
        $this->assertNull($this->repository($con)->find(99));
    }

    public function test_it_warns_of_the_active_ones_that_share_days(): void
    {
        $con = $this->certificateDatabase();
        $number = $this->recorder($con)->create($this->request(['fecha_final' => '2026-03-31']), 68.5, '123', $this->context());
        $overlapping = fn (array $input): array => array_column($this->repository($con)->overlapping($this->request($input)), 'number');

        $this->assertSame([$number], $overlapping([]));
        $this->assertSame([], $overlapping(['fecha_inicial' => '2026-04-01']));
        $this->assertSame([], $overlapping(['tipo' => 'M']));
        $this->recorder($con)->annul($number, $this->context());
        $this->assertSame([], $overlapping([]));
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function assertRejected(mysqli $con, array $input, float $seen, string $message): void
    {
        try {
            $this->recorder($con)->create($this->request($input), $seen, '123', $this->context());
            $this->fail('No se rechazó.');
        } catch (InvalidCertificadoRetencion $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }
}
