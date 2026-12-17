<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\AcknowledgedPublicationRepository;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class AcknowledgedPublicationRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_a_user_who_acknowledged_nothing_gets_an_empty_list(): void
    {
        $this->databaseWithAcknowledgements();
        $repository = new AcknowledgedPublicationRepository($this->throwawayConnection());

        $this->assertSame([], $repository->keysFor(7));
    }

    public function test_it_keeps_each_users_acknowledged_publications_of_both_sources(): void
    {
        $this->databaseWithAcknowledgements();
        $repository = new AcknowledgedPublicationRepository($this->throwawayConnection());

        $repository->acknowledge(7, ['general:12', 'entidad:3']);
        $repository->acknowledge(8, ['entidad:4']);

        $keys = $repository->keysFor(7);
        sort($keys);
        $this->assertSame(['entidad:3', 'general:12'], $keys);
        $this->assertSame(['entidad:4'], $repository->keysFor(8));
    }

    public function test_acknowledging_one_again_keeps_one_row(): void
    {
        $this->databaseWithAcknowledgements();
        $repository = new AcknowledgedPublicationRepository($this->throwawayConnection());

        $repository->acknowledge(7, ['general:12']);
        $repository->acknowledge(7, ['general:12', 'general:12']);

        $this->assertSame(['general:12'], $repository->keysFor(7));
    }

    public function test_keys_that_do_not_name_a_publication_are_skipped(): void
    {
        $this->databaseWithAcknowledgements();
        $repository = new AcknowledgedPublicationRepository($this->throwawayConnection());

        $repository->acknowledge(7, ['otra:1', 'general:0', 'general:-1', 'general:abc', 'general:99999999999', 'entidad:5 ', '', 'entidad:5']);

        $this->assertSame(['entidad:5'], $repository->keysFor(7));
    }

    /**
     * A throwaway database with `publicaciones_entendidas` created by its migration.
     */
    private function databaseWithAcknowledgements(): mysqli
    {
        $con = $this->throwawayDatabase();
        $migration = (string) file_get_contents(dirname(__DIR__, 4).'/Database/Migraciones/2026_12_14_000077_create_publicaciones_entendidas.php');
        preg_match('/"(CREATE TABLE.+?)",/s', $migration, $match);
        $con->query($match[1]);

        return $con;
    }
}
