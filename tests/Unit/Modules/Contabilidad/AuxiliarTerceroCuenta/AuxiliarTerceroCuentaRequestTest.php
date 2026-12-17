<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarTerceroCuenta;

use Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaRequest;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AuxiliarTerceroCuentaRequestTest extends TestCase
{
    public function test_it_reads_every_filter(): void
    {
        $criteria = AuxiliarTerceroCuentaRequest::criteria([
            'cuenta' => ' 1110 ', 'cuenta2' => '111099', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'tercero' => '800', 'cc' => '02',
        ]);

        $this->assertSame(['1110', '111099', '2026-01-01', '2026-01-31', '800', '02'], [
            $criteria->accountFrom, $criteria->accountTo, $criteria->dateFrom, $criteria->dateTo, $criteria->thirdParty, $criteria->costCenter,
        ]);
    }

    public function test_only_the_dates_are_required_as_after_the_legacy_third_party_lookup(): void
    {
        $criteria = AuxiliarTerceroCuentaRequest::criteria(['fecha' => '2026-01-01', 'fecha2' => '2026-01-31']);

        $this->assertSame(['', '', '', ''], [$criteria->accountFrom, $criteria->accountTo, $criteria->thirdParty, $criteria->costCenter]);
    }

    public function test_the_dates_must_be_real(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Falta información para poder generar el auxiliar: revise las fechas.');

        AuxiliarTerceroCuentaRequest::criteria(['cuenta' => '1', 'fecha' => '2026-02-30', 'fecha2' => '2026-03-31']);
    }

    public function test_the_accounts_take_only_digits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Las cuentas solo llevan números.');

        AuxiliarTerceroCuentaRequest::criteria(['cuenta2' => "1' OR '1", 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31']);
    }

    public function test_the_legacy_link_needs_the_account_and_the_third_party(): void
    {
        $this->assertSame(
            ['tercero' => '1001', 'cuenta' => '111005001', 'cuenta2' => '111005001', 'fecha' => '2026-01-01', 'fecha2' => '2026-03-31'],
            AuxiliarTerceroCuentaRequest::fromLegacyLink(['cuenta' => '111005001', 'tercero' => '1001', 'fini' => '2026-01-01', 'ffin' => '31/03/2026']),
        );
        $this->assertSame([], AuxiliarTerceroCuentaRequest::fromLegacyLink(['cuenta' => '111005001', 'fini' => '2026-01-01']));
        $this->assertSame([], AuxiliarTerceroCuentaRequest::fromLegacyLink(['tercero' => '1001']));
    }
}
