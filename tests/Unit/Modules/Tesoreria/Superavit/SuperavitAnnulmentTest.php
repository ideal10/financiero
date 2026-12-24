<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use Modules\Tesoreria\Superavit\FechaSuperavit;
use Modules\Tesoreria\Superavit\InvalidSuperavit;
use Modules\Tesoreria\Superavit\SuperavitAnnulment;
use PHPUnit\Framework\TestCase;

final class SuperavitAnnulmentTest extends TestCase
{
    use SurplusTables;

    public function test_it_annuls_the_header_keeps_the_lines_and_writes_the_audit(): void
    {
        $con = $this->surplusDatabase();
        $number = $this->savedSurplus($con);

        (new SuperavitAnnulment($con, $this->dates($con)))->annul($number, $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesosuperavit'));
        $this->assertSame([['600']], $this->rows($con, 'SELECT valor FROM tesosuperavit_det'));
        $this->assertSame([['anular', 'Superavit', (string) $number]], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
        $this->assertStringContainsString('Estado|Activo → Anulado', implode("\n", json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true)['cabecera']));
    }

    public function test_annulling_leaves_its_incomes_pending_again(): void
    {
        $con = $this->surplusDatabase();
        $number = $this->savedSurplus($con);
        $this->assertSame(400.0, $this->catalog()->pendingAgreements()[0]->pending());

        (new SuperavitAnnulment($con, $this->dates($con)))->annul($number, $this->audit());

        $this->assertSame(1000.0, $this->catalog()->pendingAgreements()[0]->pending());
    }

    public function test_an_annulled_missing_or_closed_surplus_is_refused(): void
    {
        $con = $this->surplusDatabase();
        $annulled = $this->savedSurplus($con, status: 'N');
        $closed = $this->savedSurplus($con, date: '2025-12-31');

        foreach ([[$annulled, SuperavitAnnulment::NOT_ACTIVE], [$closed, FechaSuperavit::CLOSED], [99, 'El superávit 99 no existe.']] as [$number, $message]) {
            try {
                (new SuperavitAnnulment($con, $this->dates($con)))->annul($number, $this->audit());
                $this->fail('Se anuló un superávit que no se podía anular');
            } catch (InvalidSuperavit $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }
}
