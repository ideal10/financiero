<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuentaTercero;

use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroRequest;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AuxiliarCuentaTerceroRequestTest extends TestCase
{
    public function test_it_reads_every_filter(): void
    {
        $criteria = AuxiliarCuentaTerceroRequest::criteria([
            'cuenta' => ' 1110 ', 'cuenta2' => '111099', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31',
            'tercero' => '800', 'cc' => '02', 'consolidado' => '1',
        ]);

        $this->assertSame(['1110', '111099', '2026-01-01', '2026-01-31', '800', '02', true], [
            $criteria->accountFrom, $criteria->accountTo, $criteria->dateFrom, $criteria->dateTo, $criteria->thirdParty, $criteria->costCenter, $criteria->consolidated,
        ]);
    }

    public function test_only_the_dates_are_required_as_on_the_legacy_screen(): void
    {
        $criteria = AuxiliarCuentaTerceroRequest::criteria(['fecha' => '2026-01-01', 'fecha2' => '2026-01-31']);

        $this->assertSame(['', '', '', '', false], [$criteria->accountFrom, $criteria->accountTo, $criteria->thirdParty, $criteria->costCenter, $criteria->consolidated]);
    }

    public function test_the_dates_must_be_real(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Falta información para poder generar el auxiliar: revise las fechas.');

        AuxiliarCuentaTerceroRequest::criteria(['cuenta' => '1', 'fecha' => '2026-02-30', 'fecha2' => '2026-03-31']);
    }

    public function test_the_accounts_take_only_digits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Las cuentas solo llevan números.');

        AuxiliarCuentaTerceroRequest::criteria(['cuenta' => "1' OR '1", 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31']);
    }

    public function test_the_legacy_link_puts_the_account_at_both_ends_of_the_range(): void
    {
        $this->assertSame(
            ['cuenta' => '111005001', 'cuenta2' => '111005001', 'fecha' => '2026-01-01', 'fecha2' => '2026-03-31'],
            AuxiliarCuentaTerceroRequest::fromLegacyLink(['cod' => '111005001', 'fec' => '2026-01-01', 'fec1' => '31/03/2026']),
        );
        $this->assertSame(['cuenta' => '1', 'cuenta2' => '1'], AuxiliarCuentaTerceroRequest::fromLegacyLink(['cod' => '1']));
        $this->assertSame([], AuxiliarCuentaTerceroRequest::fromLegacyLink(['fec' => '2026-01-01']));
    }
}
