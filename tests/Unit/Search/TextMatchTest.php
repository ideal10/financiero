<?php

declare(strict_types=1);

namespace Tests\Unit\Search;

use App\Search\TextMatch;
use PHPUnit\Framework\TestCase;

final class TextMatchTest extends TestCase
{
    public function test_every_word_must_be_there_in_any_order(): void
    {
        $this->assertTrue(TextMatch::allWords(' segúra  VIA', 'Vías seguras'));
        $this->assertTrue(TextMatch::allWords('', 'Vías'));
        $this->assertFalse(TextMatch::allWords('vias rurales', 'Vías seguras'));
    }
}
