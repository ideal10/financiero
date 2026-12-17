<?php

declare(strict_types=1);

namespace Tests\Unit\Home;

use App\Home\FavoriteOptionRepository;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class FavoriteOptionRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_a_user_without_favourites_gets_an_empty_list(): void
    {
        $this->databaseWithFavourites();
        $repository = new FavoriteOptionRepository($this->throwawayConnection());

        $this->assertSame([], $repository->forUser(7));
    }

    public function test_it_lists_the_pinned_options_oldest_first(): void
    {
        $con = $this->databaseWithFavourites();
        $con->query("INSERT INTO opciones_favoritas (id_usuario, id_opcion, creado) VALUES (7, 30, '2026-12-01 08:00:00'), (7, 10, '2026-12-02 08:00:00')");
        $repository = new FavoriteOptionRepository($this->throwawayConnection());

        $repository->add(7, 20);

        $this->assertSame([30, 10, 20], $repository->forUser(7));
    }

    public function test_pinning_an_option_again_keeps_one_row_in_its_place(): void
    {
        $con = $this->databaseWithFavourites();
        $con->query("INSERT INTO opciones_favoritas (id_usuario, id_opcion, creado) VALUES (7, 30, '2026-12-01 08:00:00'), (7, 10, '2026-12-02 08:00:00')");
        $repository = new FavoriteOptionRepository($this->throwawayConnection());

        $repository->add(7, 30);

        $this->assertSame([30, 10], $repository->forUser(7));
    }

    public function test_it_unpins_only_that_users_option(): void
    {
        $con = $this->databaseWithFavourites();
        $repository = new FavoriteOptionRepository($this->throwawayConnection());
        $repository->add(7, 10);
        $repository->add(8, 10);

        $repository->remove(7, 10);
        $repository->remove(7, 99);

        $this->assertSame([], $repository->forUser(7));
        $this->assertSame([10], $repository->forUser(8));
    }

    /**
     * A throwaway database with `opciones_favoritas` created by its migration.
     */
    private function databaseWithFavourites(): mysqli
    {
        $con = $this->throwawayDatabase();
        $migration = (string) file_get_contents(dirname(__DIR__, 3).'/Database/Migraciones/2026_12_12_000070_create_opciones_favoritas.php');
        preg_match('/"(CREATE TABLE.+?)",/s', $migration, $match);
        $con->query($match[1]);

        return $con;
    }
}
