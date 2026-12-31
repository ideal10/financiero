<?php

declare(strict_types=1);

namespace Tests\Unit\Search;

use App\Search\ResultPage;
use PHPUnit\Framework\TestCase;

final class ResultPageTest extends TestCase
{
    public function test_returns_the_rows_of_the_page_with_the_totals(): void
    {
        $this->assertSame(['rows' => ['c'], 'total' => 3, 'pages' => 2], ResultPage::of([1 => 'a', 5 => 'b', 9 => 'c'], 2, 2));
        $this->assertSame(['rows' => [], 'total' => 0, 'pages' => 1], ResultPage::of([], 1, 20));
    }

    public function test_without_a_size_returns_them_all(): void
    {
        $this->assertSame(['rows' => ['a', 'b'], 'total' => 2, 'pages' => 1], ResultPage::of([3 => 'a', 4 => 'b'], 7, null));
    }
}
