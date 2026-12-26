<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Identity\ActiveUsers;
use PHPUnit\Framework\TestCase;

final class ActiveUsersTest extends TestCase
{
    public function test_it_marks_each_row_with_whether_its_person_has_an_active_user(): void
    {
        $rows = ['1001' => ['document' => '1001', 'name' => 'A'], '1002' => ['document' => '1002', 'name' => 'B'], '77' => ['document' => '77', 'name' => 'C']];

        $this->assertSame([
            '1001' => ['document' => '1001', 'name' => 'A', 'user_active' => true],
            '1002' => ['document' => '1002', 'name' => 'B', 'user_active' => false],
            '77' => ['document' => '77', 'name' => 'C', 'user_active' => false],
        ], $this->activeUsers()->mark($rows));
    }

    public function test_it_keeps_only_the_rows_whose_person_has_an_active_user(): void
    {
        $rows = ['1002' => ['document' => '1002'], '1001' => ['document' => '1001'], '77' => ['document' => '77']];

        $this->assertSame([['document' => '1001']], $this->activeUsers()->only($rows));
    }

    public function test_it_looks_documents_up_in_one_batch(): void
    {
        $isActive = $this->activeUsers()->lookup(['1001', '1002', '77']);

        $this->assertTrue($isActive('1001'));
        $this->assertFalse($isActive('1002'), 'An inactive user is not active.');
        $this->assertFalse($isActive('77'), 'A document with no user has none.');
    }

    public function test_an_empty_list_stays_empty(): void
    {
        $this->assertSame([], $this->activeUsers()->mark([]));
        $this->assertSame([], $this->activeUsers()->only([]));
    }

    /**
     * Users 1 (document 1001, active) and 2 (document 1002, inactive); no
     * user has document 77.
     */
    private function activeUsers(): ActiveUsers
    {
        return new ActiveUsers(new InMemoryUserDirectory(
            InMemoryUserDirectory::user(1),
            InMemoryUserDirectory::user(2, active: false),
        ));
    }
}
