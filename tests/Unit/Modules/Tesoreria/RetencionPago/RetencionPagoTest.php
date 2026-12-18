<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\RetencionPago;
use Modules\Tesoreria\RetencionPago\RetencionPagoLinea;
use PHPUnit\Framework\TestCase;

final class RetencionPagoTest extends TestCase
{
    public function test_it_reads_the_form(): void
    {
        $withholding = RetencionPago::fromInput($this->input());

        $this->assertSame('RETEFUENTE SERVICIOS', $withholding->name);
        $this->assertSame(4.0, $withholding->value);
        $this->assertFalse($withholding->forThirdParties);
        $this->assertTrue($withholding->isVat);
        $this->assertFalse($withholding->isPayroll);
        $this->assertEquals([new RetencionPagoLinea('10', '20', '', 60.0, 'M', '1.1.01', 'C-1', '1.2.1', '16')], $withholding->lines);
    }

    public function test_the_name_is_cleaned_as_the_legacy_controller_did(): void
    {
        // strtoupper() leaves the accented ó lowercase, and replaceChar() strips its accent.
        $this->assertSame('RETENCIoN DE IVA 15', RetencionPago::storedName("  Retención  de 'IVA', 15# "));
        // The fragments are removed after the spaces are collapsed, so their spaces stay.
        $this->assertSame('RETE  ICA', RetencionPago::storedName('rete -- ica'));
    }

    public function test_an_empty_concept_is_stored_as_minus_one(): void
    {
        $this->assertSame('-1', RetencionPagoLinea::storedConcept(''));
        $this->assertSame('30', RetencionPagoLinea::storedConcept('30'));
    }

    public function test_it_refuses_what_the_legacy_screen_refused(): void
    {
        $this->assertRefused(['nombre' => ' '], RetencionPago::MISSING_DATA);
        $this->assertRefused(['detalles' => '[]'], RetencionPago::NO_LINES);
        $this->assertRefused(['detalles' => json_encode([$this->line(['cuenta' => ''])])], RetencionPago::NO_ACCOUNT);
        $this->assertRefused(['detalles' => json_encode([$this->line(), $this->line()])], RetencionPago::ABOVE_100);
        $this->assertRefused(['detalles' => json_encode([$this->line(['porcentaje' => '101'])])], 'La división de la retención no puede ser mayor a 100 ni menor a 0.');
    }

    public function test_lines_for_third_parties_need_no_account(): void
    {
        $withholding = RetencionPago::fromInput($this->input(['terceros' => '1', 'detalles' => json_encode([$this->line(['cuenta' => '', 'destino' => 'X'])])]));

        $this->assertTrue($withholding->forThirdParties);
        $this->assertSame('', $withholding->lines[0]->destination);
    }

    /**
     * @param  array<string, string>  $override
     */
    private function assertRefused(array $override, string $message): void
    {
        try {
            RetencionPago::fromInput($this->input($override));
            $this->fail('It was accepted.');
        } catch (InvalidRetencionPago $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    /**
     * @param  array<string, string>  $override
     * @return array<string, string>
     */
    private function input(array $override = []): array
    {
        return [...[
            'nombre' => 'Retefuente servicios',
            'retencion' => '4',
            'terceros' => '0',
            'iva' => '1',
            'nomina' => '0',
            'detalles' => (string) json_encode([$this->line()]),
        ], ...$override];
    }

    /**
     * @param  array<string, string>  $override
     * @return array<string, string>
     */
    private function line(array $override = []): array
    {
        return [...['causacion' => '10', 'ingreso' => '20', 'sgr' => '', 'porcentaje' => '60', 'destino' => 'M', 'cuenta' => '1.1.01', 'clasificadora' => 'C-1', 'fuente' => '1.2.1', 'seccion' => '16'], ...$override];
    }
}
