<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\DistribucionConpes;

use Modules\Presupuesto\DistribucionConpes\InvalidDistribucionConpes;
use Modules\Presupuesto\DistribucionConpes\NuevaDistribucionConpes;
use PHPUnit\Framework\TestCase;

final class NuevaDistribucionConpesTest extends TestCase
{
    private const array LINE = ['tipo' => 'A', 'ingreso' => '50', 'tercero' => '899999001', 'centro_costo' => '01', 'valor' => '1000.456'];

    public function test_it_reads_the_date_concept_and_lines(): void
    {
        $document = NuevaDistribucionConpes::fromInput([
            'fecha' => '2026-03-10',
            'concepto' => '  CONPES MARZO ',
            'lineas' => json_encode([self::LINE, [...self::LINE, 'tipo' => 'D', 'valor' => '20']]),
        ]);

        $this->assertSame('2026-03-10', $document->date);
        $this->assertSame('CONPES MARZO', $document->concept);
        $this->assertSame('2026', $document->year());
        $this->assertSame([
            ['movement' => 'A', 'income' => '50', 'third_party' => '899999001', 'cost_center' => '01', 'value' => 1000.46],
            ['movement' => 'D', 'income' => '50', 'third_party' => '899999001', 'cost_center' => '01', 'value' => 20.0],
        ], $document->lines);
        $this->assertSame(1020.46, $document->total());
    }

    public function test_it_refuses_what_cannot_be_saved(): void
    {
        $lines = json_encode([self::LINE]);

        $this->assertRefused(['fecha' => '10/03/2026', 'concepto' => 'X', 'lineas' => $lines], NuevaDistribucionConpes::MISSING_DATA);
        $this->assertRefused(['fecha' => '2026-03-10', 'concepto' => ' ', 'lineas' => $lines], NuevaDistribucionConpes::MISSING_DATA);
        $this->assertRefused(['fecha' => '2026-03-10', 'concepto' => str_repeat('A', 101), 'lineas' => $lines], NuevaDistribucionConpes::CONCEPT_TOO_LONG);
        $this->assertRefused(['fecha' => '2026-03-10', 'concepto' => 'X', 'lineas' => '[]'], NuevaDistribucionConpes::NO_LINES);
        $this->assertRefused(['fecha' => '2026-03-10', 'concepto' => 'X', 'lineas' => json_encode([[...self::LINE, 'tercero' => '']])], NuevaDistribucionConpes::MISSING_DATA);
        $this->assertRefused(['fecha' => '2026-03-10', 'concepto' => 'X', 'lineas' => json_encode([[...self::LINE, 'tipo' => 'X']])], NuevaDistribucionConpes::INVALID_MOVEMENT);
        $this->assertRefused(['fecha' => '2026-03-10', 'concepto' => 'X', 'lineas' => json_encode([[...self::LINE, 'valor' => '0']])], NuevaDistribucionConpes::INVALID_VALUE);
        $this->assertRefused(['fecha' => '2026-03-10', 'concepto' => 'X', 'lineas' => json_encode([[...self::LINE, 'valor' => 'abc']])], NuevaDistribucionConpes::INVALID_VALUE);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function assertRefused(array $input, string $message): void
    {
        try {
            NuevaDistribucionConpes::fromInput($input);
            $this->fail('Se esperaba el rechazo: '.$message);
        } catch (InvalidDistribucionConpes $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
