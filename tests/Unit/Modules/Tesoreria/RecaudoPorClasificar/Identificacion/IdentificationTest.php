<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\Identification;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\InvalidIdentification;
use PHPUnit\Framework\TestCase;

final class IdentificationTest extends TestCase
{
    public function test_it_reads_the_collection_the_date_and_the_concept(): void
    {
        $identification = Identification::fromInput(['recaudo' => ' 6 ', 'fecha' => '2026-04-01', 'concepto' => ' identificado ']);

        // The concept is saved as typed: only the check trims it.
        $this->assertSame([6, '2026-04-01', ' identificado '], [$identification->collectionNumber, $identification->date, $identification->concept]);
    }

    public function test_it_refuses_what_the_screen_asked_for(): void
    {
        foreach ([
            ['recaudo' => '', 'fecha' => '2026-04-01', 'concepto' => 'x'],
            ['recaudo' => '0', 'fecha' => '2026-04-01', 'concepto' => 'x'],
            ['recaudo' => '6a', 'fecha' => '2026-04-01', 'concepto' => 'x'],
            ['recaudo' => '6', 'fecha' => '', 'concepto' => 'x'],
            ['recaudo' => '6', 'fecha' => '2026-02-30', 'concepto' => 'x'],
            ['recaudo' => '6', 'fecha' => '01/04/2026', 'concepto' => 'x'],
            ['recaudo' => '6', 'fecha' => '2026-04-01', 'concepto' => ''],
            ['recaudo' => '6', 'fecha' => '2026-04-01', 'concepto' => "  \t"],
            ['recaudo' => '6', 'fecha' => '2026-04-01'],
            ['recaudo' => ['6'], 'fecha' => '2026-04-01', 'concepto' => 'x'],
        ] as $input) {
            try {
                Identification::fromInput($input);
                $this->fail('It accepted '.json_encode($input));
            } catch (InvalidIdentification $e) {
                $this->assertSame(Identification::MISSING_DATA, $e->getMessage());
            }
        }
    }
}
