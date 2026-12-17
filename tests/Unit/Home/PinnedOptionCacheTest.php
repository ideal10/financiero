<?php

declare(strict_types=1);

namespace Tests\Unit\Home;

use App\Home\FavoriteOptionRepository;
use App\Home\PinnedOptionCache;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\ThrowawayDatabase;

final class PinnedOptionCacheTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_the_first_read_of_a_session_comes_from_the_database_and_is_kept(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE opciones_favoritas (id_usuario INT NOT NULL, id_opcion INT NOT NULL, creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id_usuario, id_opcion))');
        $con->query("INSERT INTO opciones_favoritas (id_usuario, id_opcion, creado) VALUES (7, 30, '2026-12-01 08:00:00'), (7, 10, '2026-12-02 08:00:00'), (8, 99, '2026-12-01 08:00:00')");
        $db = $this->throwawayConnection();
        $session = ['id' => '7'];

        $ids = PinnedOptionCache::ids($session, static fn (): FavoriteOptionRepository => new FavoriteOptionRepository($db));

        $this->assertSame([30, 10], $ids);
        $this->assertSame(['user' => 7, 'ids' => [30, 10]], $session[PinnedOptionCache::SESSION_KEY]);
    }

    public function test_the_ids_in_the_session_are_used_without_reading_the_database(): void
    {
        $session = ['id' => '7', PinnedOptionCache::SESSION_KEY => ['user' => 7, 'ids' => ['30', 10]]];

        $ids = PinnedOptionCache::ids($session, static fn (): FavoriteOptionRepository => throw new RuntimeException('not expected'));

        $this->assertSame([30, 10], $ids);
    }

    public function test_without_a_user_there_are_no_ids_and_nothing_is_read(): void
    {
        $session = [];

        $this->assertSame([], PinnedOptionCache::ids($session, static fn (): FavoriteOptionRepository => throw new RuntimeException('not expected')));
        $this->assertArrayNotHasKey(PinnedOptionCache::SESSION_KEY, $session);
    }

    public function test_an_unreadable_table_gives_no_ids_and_leaves_the_session_to_try_again(): void
    {
        $session = ['id' => '7'];

        $ids = PinnedOptionCache::ids($session, static fn (): FavoriteOptionRepository => throw new RuntimeException("Table 'opciones_favoritas' doesn't exist"));

        $this->assertSame([], $ids);
        $this->assertArrayNotHasKey(PinnedOptionCache::SESSION_KEY, $session);
    }

    public function test_ids_cached_for_another_user_are_read_again(): void
    {
        $session = ['id' => '8', PinnedOptionCache::SESSION_KEY => ['user' => 7, 'ids' => [30]]];

        $this->assertSame([], PinnedOptionCache::ids($session, static fn (): FavoriteOptionRepository => throw new RuntimeException('no table yet')));
        $this->assertSame(['user' => 7, 'ids' => [30]], $session[PinnedOptionCache::SESSION_KEY]);
    }

    public function test_replacing_the_ids_stores_them_for_the_next_page(): void
    {
        $session = ['id' => '7'];

        PinnedOptionCache::replace($session, [20, 30]);

        $this->assertSame([20, 30], PinnedOptionCache::ids($session, static fn (): FavoriteOptionRepository => throw new RuntimeException('not expected')));
    }
}
