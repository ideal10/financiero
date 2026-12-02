<?php

declare(strict_types=1);

namespace Tests\Unit\Pdf;

use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class IssuerTest extends TestCase
{
    public function test_it_maps_a_configbasica_row(): void
    {
        $issuer = Issuer::fromRow([
            'razonsocial' => ' Municipio de Cubarral ',
            'nit' => '892000812',
            'direccion' => 'KRA 9 No. 8-12',
            'telefono' => '3103026889',
            'web' => 'WWW.CUBARRAL-META.GOV.CO',
            'email' => 'HACIENDA@CUBARRAL-META.GOV.CO',
        ]);

        $this->assertSame('Municipio de Cubarral', $issuer->name);
        $this->assertSame('892000812', $issuer->taxId);
        $this->assertSame([
            'Dirección: KRA 9 No. 8-12',
            'Teléfono: 3103026889',
            'Email: HACIENDA@CUBARRAL-META.GOV.CO',
            'Página web: WWW.CUBARRAL-META.GOV.CO',
        ], $issuer->contactLines());
    }

    public function test_contact_lines_skip_empty_details(): void
    {
        $issuer = Issuer::fromRow(['razonsocial' => 'Municipio', 'telefono' => '123', 'email' => null]);

        $this->assertSame('', $issuer->taxId);
        $this->assertSame(['Teléfono: 123'], $issuer->contactLines());
    }
}
