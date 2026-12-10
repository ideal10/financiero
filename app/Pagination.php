<?php

declare(strict_types=1);

namespace App;

/**
 * One page of a search: which rows to read (offset and limit) and the
 * window of page buttons the shared Vue pagination component
 * (Vistas/Templates/Components/paginacion.php) draws.
 */
final readonly class Pagination
{
    /** How many page buttons the component shows, as CANT_BTNS. */
    public const int BUTTONS = 8;

    public int $page;

    /**
     * @param  int|null  $perPage  rows per page; null shows every row on one page
     */
    public function __construct(public int $total, int $page, public ?int $perPage)
    {
        $this->page = min(max(1, $page), $this->totalPages());
    }

    public function totalPages(): int
    {
        if ($this->perPage === null || $this->total === 0) {
            return 1;
        }

        return (int) ceil($this->total / $this->perPage);
    }

    /**
     * The first row of the page, for LIMIT.
     */
    public function offset(): int
    {
        return $this->perPage === null ? 0 : ($this->page - 1) * $this->perPage;
    }

    /**
     * The first page button: the current page sits in the middle of the
     * window unless the window would run past the last page.
     */
    public function startPage(): int
    {
        $start = max(1, $this->page - intdiv(self::BUTTONS, 2));
        if ($start + self::BUTTONS - 1 > $this->totalPages()) {
            $start = max(1, $this->totalPages() - self::BUTTONS + 1);
        }

        return $start;
    }

    /**
     * One past the last page button.
     */
    public function limitPage(): int
    {
        return min($this->startPage() + self::BUTTONS, $this->totalPages() + 1);
    }

    /**
     * The keys the Vue search pages read.
     *
     * @return array{start_page: int, limit_page: int, total_pages: int, total_records: int, page: int}
     */
    public function toArray(): array
    {
        return [
            'start_page' => $this->startPage(),
            'limit_page' => $this->limitPage(),
            'total_pages' => $this->totalPages(),
            'total_records' => $this->total,
            'page' => $this->page,
        ];
    }
}
