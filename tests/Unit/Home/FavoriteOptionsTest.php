<?php

declare(strict_types=1);

namespace Tests\Unit\Home;

use App\Home\FavoriteOptions;
use PHPUnit\Framework\TestCase;

final class FavoriteOptionsTest extends TestCase
{
    public function test_it_shows_the_pinned_options_the_user_may_still_open_in_pinned_order(): void
    {
        $visible = [$this->option(10), $this->option(20), $this->option(30)];

        $shown = FavoriteOptions::shown([30, 99, 10, 30], $visible);

        $this->assertSame([30, 10], array_column($shown, 'id'));
        $this->assertSame('Opción 30', $shown[0]['name']);
    }

    public function test_it_shows_at_most_the_limit(): void
    {
        $ids = range(1, FavoriteOptions::LIMIT + 3);
        $visible = array_map($this->option(...), $ids);

        $this->assertSame(range(1, FavoriteOptions::LIMIT), array_column(FavoriteOptions::shown($ids, $visible), 'id'));
        $this->assertFalse(FavoriteOptions::hasRoomFor($ids, $visible));
    }

    public function test_favourites_the_user_lost_access_to_do_not_use_up_room(): void
    {
        $ids = range(1, FavoriteOptions::LIMIT);
        $visible = array_map($this->option(...), range(2, FavoriteOptions::LIMIT));

        $this->assertTrue(FavoriteOptions::hasRoomFor($ids, $visible));
    }

    /**
     * @return array{id: int, name: string, url: string, module: string}
     */
    private function option(int $id): array
    {
        return ['id' => $id, 'name' => "Opción {$id}", 'url' => "http://app/{$id}.php", 'module' => 'Tesorería'];
    }
}
