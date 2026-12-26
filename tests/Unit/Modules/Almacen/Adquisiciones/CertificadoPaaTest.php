<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\CertificadoPaa;
use PHPUnit\Framework\TestCase;

final class CertificadoPaaTest extends TestCase
{
    public function test_it_states_what_it_certifies(): void
    {
        $this->assertSame(
            'Que en el plan anual de adquisiciones municipal con código 4, cuya descripción es "ASESORÍA PRESUPUESTAL", se encuentran incluidos los servicios y/o elementos que se detallan a continuación.',
            self::certificate()->statement(),
        );
    }

    public function test_it_is_voided_only_with_status_n(): void
    {
        $this->assertFalse(self::certificate('S')->isVoided());
        $this->assertTrue(self::certificate('N')->isVoided());
    }

    /**
     * @param  list<array{code: string, name: string, entersWarehouse: bool}>  $products
     */
    public static function certificate(string $status = 'S', array $products = []): CertificadoPaa
    {
        return new CertificadoPaa(
            number: '12',
            fiscalYear: '2026',
            date: '14/01/2026',
            issuedOn: '2026-01-14',
            status: $status,
            planCode: '4',
            planDescription: 'ASESORÍA PRESUPUESTAL',
            planValue: 32469333.0,
            requestedValue: 1500000.5,
            procurementMethod: 'Contratación directa',
            fundingSource: 'Recursos propios',
            contractingMonth: 'MARZO',
            duration: '3 meses y 15 días',
            responsible: 'SECRETARÍA DE HACIENDA',
            products: $products,
            complement: 'Certificado inicial',
            planRegisteredOn: '08/01/2026',
            planStart: '01/03/2026',
            planTotal: 40000000.0,
            futureYears: 'No',
            futureStatus: 'NA',
            planCodes: ['80111600', '44121700'],
        );
    }
}
