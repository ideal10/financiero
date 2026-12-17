<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\VariacionesRelativas;

use Modules\Contabilidad\VariacionesRelativas\NotaCuentaRepository;
use DateTimeImmutable;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The notes are read and written as notascontabilidad.php did.
 */
final class NotaCuentaRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    private const string ACCOUNT = '111005001';

    public function test_a_new_note_is_a_conta_one_with_the_legacy_hour_and_quotes_are_kept(): void
    {
        $con = $this->database();
        $notes = new NotaCuentaRepository($this->throwawayConnection());

        $notes->save(2026, '10406', self::ACCOUNT, "Pago d'Or", 12.5, 'admin', new DateTimeImmutable('2026-07-03 09:05'));

        $this->assertSame([['9:5', '2026-07-03', 'admin', 'conta', '2026', '10406', self::ACCOUNT, "Pago d'Or", '12.5']], $this->notes($con));
        $this->assertSame("Pago d'Or", $notes->find(2026, '10406', self::ACCOUNT));
        $this->assertSame([self::ACCOUNT => true], $notes->accountsWithNotes(2026, '10406'));
        $this->assertSame([], $notes->accountsWithNotes(2025, '10406'));
    }

    public function test_an_empty_text_adds_nothing_but_empties_an_existing_note(): void
    {
        $con = $this->database();
        $notes = new NotaCuentaRepository($this->throwawayConnection());

        $notes->save(2026, '10406', self::ACCOUNT, '', 1, 'admin', new DateTimeImmutable());
        $this->assertNull($notes->find(2026, '10406', self::ACCOUNT));

        $notes->save(2026, '10406', self::ACCOUNT, 'Texto', 1, 'admin', new DateTimeImmutable());
        $notes->save(2026, '10406', self::ACCOUNT, '', 2, 'otro', new DateTimeImmutable());
        $this->assertSame('', $notes->find(2026, '10406', self::ACCOUNT));
    }

    public function test_the_update_reaches_the_notes_of_every_module_and_clearing_only_the_conta_one(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO conta_notas VALUES ('8:0', '2026-01-01', 'u', 'teso', 2026, '10406', ".self::ACCOUNT.", 'Tesoreria', 0)");
        $notes = new NotaCuentaRepository($this->throwawayConnection());

        $notes->save(2026, '10406', self::ACCOUNT, 'Nueva', 3, 'admin', new DateTimeImmutable());
        $this->assertSame([['teso', 'Nueva', '3']], array_map(fn (array $row): array => [$row[3], $row[7], $row[8]], $this->notes($con)));

        $notes->clear(2026, '10406', self::ACCOUNT);
        $this->assertSame('Nueva', $notes->find(2026, '10406', self::ACCOUNT));
    }

    /**
     * @return list<list<string>>
     */
    private function notes(mysqli $con): array
    {
        return array_map(fn (array $row): array => array_map('strval', $row), $con->query('SELECT * FROM conta_notas')->fetch_all());
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE conta_notas (hora VARCHAR(5) NOT NULL, fecha DATE NOT NULL, usuario VARCHAR(10) NOT NULL, modulo VARCHAR(10) NOT NULL, vigencia INT NOT NULL, periodo VARCHAR(10) NOT NULL, cuenta INT NOT NULL, notas VARCHAR(900) NOT NULL, saldofinal DOUBLE NOT NULL, PRIMARY KEY (modulo, vigencia, periodo, cuenta))');

        return $con;
    }
}
