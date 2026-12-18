<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CdpDesdeSolicitud;
use Modules\Presupuesto\Cdp\InvalidCdpDesdeSolicitud;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CdpDesdeSolicitudTest extends TestCase
{
    public function test_it_reads_the_posted_form(): void
    {
        $cdp = CdpDesdeSolicitud::fromInput(['request_id' => '367', 'date' => '10/12/2026', 'requested_by' => 'Gobierno', 'purpose' => 'Apertura "navideña"']);

        $this->assertSame([367, '2026-12-10', 'Gobierno', 'Apertura "navideña"', '2026'], [$cdp->requestId, $cdp->date, $cdp->requestedBy, $cdp->purpose, $cdp->fiscalYear()]);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function incompleteForms(): array
    {
        $form = ['request_id' => '367', 'date' => '10/12/2026', 'requested_by' => '', 'purpose' => 'Compra'];

        return [
            'no request' => [[...$form, 'request_id' => '']],
            'request not a number' => [[...$form, 'request_id' => '3a']],
            'request zero' => [[...$form, 'request_id' => '0']],
            'no date' => [[...$form, 'date' => '']],
            'impossible date' => [[...$form, 'date' => '31/02/2026']],
            'blank purpose' => [[...$form, 'purpose' => '  ']],
        ];
    }

    /**
     * @param  array<string, string>  $form
     */
    #[DataProvider('incompleteForms')]
    public function test_an_incomplete_form_is_refused(array $form): void
    {
        $this->expectException(InvalidCdpDesdeSolicitud::class);
        $this->expectExceptionMessage(CdpDesdeSolicitud::MISSING_DATA);

        CdpDesdeSolicitud::fromInput($form);
    }
}
