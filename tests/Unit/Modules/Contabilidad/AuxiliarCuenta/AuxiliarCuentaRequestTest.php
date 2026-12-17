<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuenta;

use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaRequest;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AuxiliarCuentaRequestTest extends TestCase
{
    public function test_resumido_and_sin_reversion_default_to_on_as_the_legacy_screen_opened(): void
    {
        $criteria = AuxiliarCuentaRequest::criteria(['cuenta' => '111005001', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31']);

        $this->assertSame(['111005001', '', false, false, true, true], [
            $criteria->account, $criteria->costCenter, $criteria->consolidated, $criteria->includeClosing, $criteria->summarized, $criteria->withoutReversals,
        ]);
    }

    public function test_it_reads_every_filter(): void
    {
        $criteria = AuxiliarCuentaRequest::criteria([
            'cuenta' => '111005001', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'cc' => '02',
            'consolidado' => '1', 'cierre' => '1', 'resumido' => '0', 'sin_reversion' => '0',
        ]);

        $this->assertSame(['02', true, true, false, false], [$criteria->costCenter, $criteria->consolidated, $criteria->includeClosing, $criteria->summarized, $criteria->withoutReversals]);
    }

    public function test_it_needs_an_account_and_valid_dates(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Digite una cuenta.');

        AuxiliarCuentaRequest::criteria(['cuenta' => '', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31']);
    }

    public function test_dates_must_be_real(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Las fechas no son válidas.');

        AuxiliarCuentaRequest::criteria(['cuenta' => '1', 'fecha' => '2026-02-30', 'fecha2' => '2026-03-31']);
    }

    public function test_the_legacy_link_contract_becomes_the_screens_query(): void
    {
        $this->assertSame(
            ['cuenta' => '111005001', 'fecha' => '2026-01-01', 'fecha2' => '2026-03-31'],
            AuxiliarCuentaRequest::fromLegacyLink(['cod' => '111005001', 'fec' => '01/01/2026', 'fec1' => '31/03/2026']),
        );
        $this->assertSame(
            ['cuenta' => '1', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'cc' => '02', 'sin_reversion' => '0'],
            AuxiliarCuentaRequest::fromLegacyLink(['cod' => '1', 'fec' => '2026-01-01', 'fec1' => '2026-01-31', 'cc' => '02', 'sin_reversion' => '0', 'otro' => 'x']),
        );
        $this->assertSame([], AuxiliarCuentaRequest::fromLegacyLink([]));
    }
}
