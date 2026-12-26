<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Identity\SubjectLinks;

final class InMemorySubjectLinks implements SubjectLinks
{
    /**
     * @param  array<string, int>  $links  sub => local id
     */
    public function __construct(public array $links = [])
    {
    }

    public function localIdFor(string $sub): ?int
    {
        return $this->links[$sub] ?? null;
    }

    public function link(string $sub, int $localId): void
    {
        $this->links = array_filter($this->links, static fn (int $id): bool => $id !== $localId);
        $this->links[$sub] = $localId;
    }
}
