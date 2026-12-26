<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Legacy;

use App\Identity\Legacy\LegacyUserDirectory;
use App\Identity\User;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * LegacyUserDirectory against a uniquely named database, created on the
 * MariaDB/MySQL server of TEST_DB_HOST (_PORT, _USER, _PASSWORD) and dropped
 * after each test. Skipped when TEST_DB_HOST is not set.
 */
final class LegacyUserDirectoryDatabaseTest extends TestCase
{
    private ?mysqli $connection = null;

    private ?string $database = null;

    protected function setUp(): void
    {
        $host = getenv('TEST_DB_HOST');
        if ($host === false || $host === '') {
            $this->markTestSkipped('TEST_DB_HOST is not set.');
        }

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($host, (string) getenv('TEST_DB_USER'), (string) getenv('TEST_DB_PASSWORD'), '', (int) (getenv('TEST_DB_PORT') ?: 3306));
        $this->connection->set_charset('utf8');
        $this->database = 'identity_test_'.bin2hex(random_bytes(6));
        $this->connection->query("CREATE DATABASE `{$this->database}`");
        $this->connection->select_db($this->database);

        // The production tables, latin1 and case-insensitive as they are.
        $this->connection->query(
            'CREATE TABLE usuarios (
                id_usu INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nom_usu VARCHAR(100) NOT NULL, cc_usu VARCHAR(20) NOT NULL,
                usu_usu VARCHAR(50) NOT NULL, pass_usu VARCHAR(200) NOT NULL, id_rol INT NOT NULL, est_usu VARCHAR(1) NOT NULL,
                foto_usu VARCHAR(100) NOT NULL, correo VARCHAR(200) NOT NULL, UNIQUE KEY usu_usu (usu_usu)
            ) DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci'
        );
        $this->connection->query(
            'CREATE TABLE roles (
                id_rol INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nom_rol VARCHAR(100) NOT NULL, est_rol VARCHAR(1) NOT NULL, desc_rol VARCHAR(100) NOT NULL
            ) DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci'
        );
        $this->connection->query("INSERT INTO roles VALUES (1, 'ADMINISTRADOR', 'S', ''), (3, 'CONTADOR', 'S', '')");
        $this->connection->query(
            "INSERT INTO usuarios VALUES
                (1, 'IDEAL 10', '900633164', 'ideal', 'x', 1, '1', '', ''),
                (5, 'ANA ANTIGUA', '52000', 'ana.vieja', 'x', 3, '0', '', ''),
                (7, 'JUAN PEREZ', '1057000111', 'jperez', 'x', 3, '1', 'jperez.png', 'jperez@example.org'),
                (9, 'ANA NUEVA', '52000', 'ana', 'x', 3, '1', '', ''),
                (12, 'SIN ROL', '77', 'sinrol', 'x', 40, '2', '', '')"
        );
    }

    protected function tearDown(): void
    {
        if ($this->connection !== null && $this->database !== null) {
            $this->connection->query("DROP DATABASE `{$this->database}`");
            $this->connection->close();
        }

        $this->connection = null;
        $this->database = null;
    }

    public function test_it_finds_a_user_by_each_key(): void
    {
        $users = new LegacyUserDirectory($this->connection);
        $juan = new User(7, '1057000111', 'jperez', 'JUAN PEREZ', 'jperez@example.org', 'jperez.png', 3, 'CONTADOR', true);

        $this->assertEquals($juan, $users->byLocalId(7));
        $this->assertEquals($juan, $users->byDocument('1057000111'));
        $this->assertEquals($juan, $users->byUsername('jperez'));
        $this->assertNull($users->byLocalId(404));
        $this->assertNull($users->byDocument('404'));
        $this->assertNull($users->byUsername('nadie'));
    }

    public function test_the_legacy_table_has_no_ams_subject(): void
    {
        $this->assertNull((new LegacyUserDirectory($this->connection))->bySub('01JABCDEFGHJKMNPQRSTVWXYZ0'));
    }

    public function test_an_email_finds_the_one_active_user_with_it(): void
    {
        $users = new LegacyUserDirectory($this->connection);

        $this->assertSame(7, $users->byEmail('JPerez@Example.org ')?->localId);
        $this->assertNull($users->byEmail(''));
        $this->assertNull($users->byEmail('nadie@example.org'));

        $this->connection->query("UPDATE usuarios SET correo = 'jperez@example.org' WHERE id_usu = 5");
        $this->assertSame(7, $users->byEmail('jperez@example.org')?->localId, 'an inactive user with the same email does not count');

        $this->connection->query("UPDATE usuarios SET correo = 'jperez@example.org' WHERE id_usu = 9");
        $this->assertNull($users->byEmail('jperez@example.org'), 'two active users share it');
    }

    public function test_a_shared_document_resolves_to_the_active_user_first(): void
    {
        $this->assertSame(9, (new LegacyUserDirectory($this->connection))->byDocument('52000')?->localId);

        $this->connection->query("UPDATE usuarios SET est_usu = '0' WHERE id_usu = 9");

        $this->assertSame(5, (new LegacyUserDirectory($this->connection))->byDocument('52000')?->localId);
    }

    public function test_inactive_users_and_users_whose_role_is_gone_are_still_found(): void
    {
        $users = new LegacyUserDirectory($this->connection);

        $this->assertFalse($users->byLocalId(5)?->active);
        $orphan = $users->byLocalId(12);
        $this->assertNotNull($orphan);
        $this->assertNull($orphan->roleName);
        $this->assertFalse($orphan->active);
    }

    public function test_usernames_and_documents_match_as_the_collation_compares(): void
    {
        $users = new LegacyUserDirectory($this->connection);

        $this->assertSame(7, $users->byUsername('JPerez')?->localId);
        $this->assertSame(7, $users->byUsername('jperez ')?->localId);
        $this->assertSame(['JPEREZ', 'ana'], array_keys($users->manyByUsernames(['JPEREZ', 'ana', 'nadie'])));
    }

    public function test_batches_are_keyed_by_the_requested_value_and_skip_unknown_ones(): void
    {
        $users = new LegacyUserDirectory($this->connection);

        $byId = $users->manyByLocalIds([7, 1, 7, 404]);
        $this->assertEqualsCanonicalizing([1, 7], array_keys($byId));

        $byDocument = $users->manyByDocuments(['52000', '1057000111', '404']);
        $this->assertSame(['52000', '1057000111'], array_map(strval(...), array_keys($byDocument)));
        $this->assertSame(9, $byDocument['52000']->localId);
        $this->assertSame(7, $byDocument['1057000111']->localId);

        $this->assertSame([], $users->manyByLocalIds([]));
        $this->assertSame([], $users->manyByDocuments([]));
    }
}
