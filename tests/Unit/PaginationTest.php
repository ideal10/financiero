<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Pagination;
use PHPUnit\Framework\TestCase;

final class PaginationTest extends TestCase
{
    public function test_it_reads_the_rows_of_the_requested_page(): void
    {
        $pagination = new Pagination(95, 3, 10);

        $this->assertSame(10, $pagination->totalPages());
        $this->assertSame(20, $pagination->offset());
    }

    public function test_a_page_past_the_end_is_the_last_page_and_a_page_before_the_start_the_first(): void
    {
        $this->assertSame(10, (new Pagination(95, 40, 10))->page);
        $this->assertSame(1, (new Pagination(95, 0, 10))->page);
    }

    public function test_no_rows_still_make_one_page(): void
    {
        $pagination = new Pagination(0, 1, 10);

        $this->assertSame(['start_page' => 1, 'limit_page' => 2, 'total_pages' => 1, 'total_records' => 0, 'page' => 1], $pagination->toArray());
    }

    public function test_showing_every_row_reads_from_the_start_on_one_page(): void
    {
        $pagination = new Pagination(95, 4, null);

        $this->assertSame(1, $pagination->totalPages());
        $this->assertSame(0, $pagination->offset());
    }

    public function test_the_buttons_center_on_the_current_page(): void
    {
        $pagination = new Pagination(300, 10, 10);

        $this->assertSame([6, 14], [$pagination->startPage(), $pagination->limitPage()]);
    }

    public function test_the_buttons_stop_at_the_last_page(): void
    {
        $pagination = new Pagination(300, 29, 10);

        $this->assertSame([23, 31], [$pagination->startPage(), $pagination->limitPage()]);
    }

    public function test_fewer_pages_than_buttons_show_them_all(): void
    {
        $pagination = new Pagination(35, 2, 10);

        $this->assertSame([1, 5], [$pagination->startPage(), $pagination->limitPage()]);
    }
}
