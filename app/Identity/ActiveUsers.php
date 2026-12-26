<?php

declare(strict_types=1);

namespace App\Identity;

use Closure;

/**
 * Whether the people of a list (rows with their `document`) have an active
 * staff user, the check made before letting someone be assigned work. Reads
 * all the documents in one batch; a document with no user, or only an
 * inactive one, has no active user.
 */
final readonly class ActiveUsers
{
    public function __construct(private UserDirectory $users)
    {
    }

    /**
     * Each row with `user_active` added.
     *
     * @template TRow of array{document: string}
     *
     * @param  array<array-key, TRow>  $rows
     * @return array<array-key, TRow&array{user_active: bool}> keys kept
     */
    public function mark(array $rows): array
    {
        $isActive = $this->isActive($rows);

        return array_map(static fn (array $row): array => [...$row, 'user_active' => $isActive((string) $row['document'])], $rows);
    }

    /**
     * The rows whose person has an active user, as a list.
     *
     * @template TRow of array{document: string}
     *
     * @param  array<array-key, TRow>  $rows
     * @return list<TRow>
     */
    public function only(array $rows): array
    {
        $isActive = $this->isActive($rows);

        return array_values(array_filter($rows, static fn (array $row): bool => $isActive((string) $row['document'])));
    }

    /**
     * Whether each of these documents has an active user, as a check to
     * call per document, for lists whose rows are not shaped for mark()
     * or only(). Reads them all in one batch; a document left out of the
     * list has no active user.
     *
     * @param  list<string>  $documents
     * @return Closure(string): bool
     */
    public function lookup(array $documents): Closure
    {
        $users = $this->users->manyByDocuments($documents);

        return static fn (string $document): bool => ($users[$document] ?? null)?->active ?? false;
    }

    /**
     * @param  array<array-key, array{document: string}>  $rows
     * @return Closure(string): bool
     */
    private function isActive(array $rows): Closure
    {
        return $this->lookup(array_map(strval(...), array_values(array_column($rows, 'document'))));
    }
}
