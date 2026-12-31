<?php

declare(strict_types=1);

namespace Tests\Unit\Pdf;

use App\Pdf\LineList;
use PHPUnit\Framework\TestCase;

final class LineListTest extends TestCase
{
    public function test_it_takes_off_the_blank_lines_and_the_numbering(): void
    {
        $this->assertSame(['Atender', 'Archivar', 'Informar', '2024 es el año base'], LineList::from("1. Atender\r\n\r\n- Archivar\n • Informar \n2024 es el año base"));
        $this->assertSame([], LineList::from(" \n "));
    }
}
