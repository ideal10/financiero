<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Identity\SubjectLinkedUserDirectory;
use PHPUnit\Framework\TestCase;

final class SubjectLinkedUserDirectoryTest extends TestCase
{
    public function test_a_linked_subject_resolves_to_its_user_with_the_sub_filled_in(): void
    {
        $users = new SubjectLinkedUserDirectory(
            new InMemoryUserDirectory(InMemoryUserDirectory::user(7, 'ana@acme.test')),
            new InMemorySubjectLinks(['01JACCOUNT0000000000000000' => 7]),
        );

        $user = $users->bySub('01JACCOUNT0000000000000000');

        $this->assertSame(7, $user?->localId);
        $this->assertSame('01JACCOUNT0000000000000000', $user?->sub);
        $this->assertNull($users->bySub('01JUNKNOWN0000000000000000'));
    }

    public function test_a_link_to_a_missing_user_resolves_to_nobody(): void
    {
        $users = new SubjectLinkedUserDirectory(new InMemoryUserDirectory(), new InMemorySubjectLinks(['01JACCOUNT0000000000000000' => 404]));

        $this->assertNull($users->bySub('01JACCOUNT0000000000000000'));
    }

    public function test_other_lookups_go_to_the_wrapped_directory(): void
    {
        $users = new SubjectLinkedUserDirectory(new InMemoryUserDirectory(InMemoryUserDirectory::user(7, 'ana@acme.test', username: 'ana')), new InMemorySubjectLinks());

        $this->assertSame(7, $users->byLocalId(7)?->localId);
        $this->assertSame(7, $users->byUsername('ana')?->localId);
        $this->assertSame(7, $users->byEmail('ANA@acme.test')?->localId);
        $this->assertSame([7], array_keys($users->manyByLocalIds([7, 8])));
    }
}
