<?php

declare(strict_types=1);

namespace App\Search;

/** One page of a search whose rows are filtered in PHP. */
final class ResultPage
{
    /**
     * @template T
     *
     * @param  array<array-key, T>  $rows  every row found
     * @param  int|null  $perPage  null returns them all, for the Excel
     * @return array{rows: list<T>, total: int, pages: int}
     */
    public static function of(array $rows, int $page, ?int $perPage): array
    {
        $rows = array_values($rows);
        $total = count($rows);

        return [
            'rows' => $perPage === null ? $rows : array_slice($rows, ($page - 1) * $perPage, $perPage),
            'total' => $total,
            'pages' => $perPage === null ? 1 : max(1, (int) ceil($total / $perPage)),
        ];
    }
}
