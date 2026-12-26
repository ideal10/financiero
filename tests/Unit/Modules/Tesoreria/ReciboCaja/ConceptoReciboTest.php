<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\ReciboCaja\ConceptoRecibo;
use PHPUnit\Framework\TestCase;

final class ConceptoReciboTest extends TestCase
{
    public function test_the_receipts_concept_is_the_saved_one_and_the_settlements_when_empty(): void
    {
        $this->assertSame('Arriendo', ConceptoRecibo::of('Arriendo', 'Arriendo de marzo', 'Arriendo local'));
        $this->assertSame('Arriendo local', ConceptoRecibo::of('', '', 'Arriendo local'));
    }

    public function test_one_cut_at_100_characters_is_completed(): void
    {
        $cut = str_repeat('ó', 100);

        $this->assertSame($cut.' 2026', ConceptoRecibo::of($cut, $cut.' 2026', 'Otro'));
        $this->assertSame($cut.' de la liquidación', ConceptoRecibo::of($cut, 'Otro', $cut.' de la liquidación'));
        $this->assertSame($cut, ConceptoRecibo::of($cut, 'Otro', 'Otro'));
    }
}
