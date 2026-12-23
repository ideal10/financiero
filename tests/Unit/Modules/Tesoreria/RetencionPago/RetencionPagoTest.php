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
        $this->assertEquals([new RetencionPagoLinea('10', '20', '', 100.0, 'M', '1.1.01', 'C-1', '1.2.1', '16')], $withholding->lines);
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

    public function test_it_refuses_an_incomplete_form(): void
    {
        $this->assertRefused(['nombre' => ' '], RetencionPago::MISSING_DATA);
        $this->assertRefused(['detalles' => '[]'], RetencionPago::NO_LINES);
        $this->assertRefused(['terceros' => ''], RetencionPago::NO_THIRD_PARTIES);
        foreach (['', '-1', '100.5', 'x'] as $value) {
            $this->assertRefused(['retencion' => $value], RetencionPago::BAD_VALUE);
        }
        $this->assertRefused(['detalles' => json_encode([$this->line(), $this->line()])], 'Los porcentajes del detalle suman 200 y deben sumar 100.');
        $this->assertRefused(['detalles' => json_encode([$this->line(['porcentaje' => '33.33'])])], 'Los porcentajes del detalle suman 33.33 y deben sumar 100.');
        foreach (['0', '101', ''] as $percentage) {
            $this->assertRefused(['detalles' => json_encode([$this->line(['porcentaje' => $percentage])])], 'Detalle 1: el porcentaje debe ser mayor que 0 y hasta 100.');
        }
    }

    public function test_an_own_withholding_needs_both_concepts_the_account_and_the_source(): void
    {
        foreach (['ingreso' => 'el concepto de ingreso', 'causacion' => 'el concepto de causación', 'cuenta' => 'la cuenta presupuestal', 'fuente' => 'la fuente'] as $key => $label) {
            $this->assertRefused(['detalles' => json_encode([$this->line(['porcentaje' => '60']), $this->line(['porcentaje' => '40', $key => ''])])], "Detalle 2: falta {$label}.");
        }
    }

    public function test_a_third_party_withholding_needs_only_the_income_concept_and_stores_no_budget_data(): void
    {
        $withholding = RetencionPago::fromInput($this->input(['terceros' => '1', 'detalles' => json_encode([$this->line(['sgr' => '30', 'destino' => 'X'])])]));

        $this->assertTrue($withholding->forThirdParties);
        $this->assertEquals([new RetencionPagoLinea('', '20', '', 100.0)], $withholding->lines);
        $this->assertRefused(['terceros' => '1', 'detalles' => json_encode([$this->line(['ingreso' => ''])])], 'Detalle 1: falta el concepto de ingreso.');
    }

    public function test_el_concepto_sgr_solo_se_guarda_en_una_entidad_de_regalias(): void
    {
        $input = $this->input(['detalles' => json_encode([$this->line(['sgr' => '30'])])]);

        $this->assertSame('30', RetencionPago::fromInput($input, usesSgr: true)->lines[0]->sgrConcept);
        $this->assertSame('', RetencionPago::fromInput($input, usesSgr: false)->lines[0]->sgrConcept);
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
        return [...['causacion' => '10', 'ingreso' => '20', 'sgr' => '', 'porcentaje' => '100', 'destino' => 'M', 'cuenta' => '1.1.01', 'clasificadora' => 'C-1', 'fuente' => '1.2.1', 'seccion' => '16'], ...$override];
    }
}
