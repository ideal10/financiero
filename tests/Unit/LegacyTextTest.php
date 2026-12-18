<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\LegacyText;
use PHPUnit\Framework\TestCase;

final class LegacyTextTest extends TestCase
{
    public function test_clean_collapses_whitespace_and_removes_sql_fragments_and_quotes(): void
    {
        $this->assertSame('a b c', LegacyText::clean("  a \t b\n c  "));
        $this->assertSame('x  y', LegacyText::clean("x drop table y"));
        $this->assertSame('OBrien 5', LegacyText::clean("O'Brien #5°"));
        $this->assertSame('ab', LegacyText::clean('a\\b'));
    }

    public function test_without_accents_strips_marks_commas_and_semicolons(): void
    {
        $this->assertSame('Nino aereo CU', LegacyText::withoutAccents('Niño aéreo, ÇÚ;'));
    }
}
