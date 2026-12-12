<?php

declare(strict_types=1);

namespace Tests\Unit\Home;

use App\Home\HomeFeedRepository;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class HomeFeedRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_lists_the_users_pending_tasks_of_the_fiscal_year_in_assignment_order(): void
    {
        $con = $this->throwawayDatabase();
        $this->createTaskTables($con);
        $con->query("INSERT INTO planacradicacion (numeror, usuarior, descripcionr) VALUES
            (100, '123', ' Responder derecho de petición '), (101, '123', 'Revisar contrato'), (102, '999', 'De otro usuario')");
        $con->query("INSERT INTO planacresponsables (codigo, codradicacion, fechasig, usuariocon, estado, tipot) VALUES
            (5, '101', '2026-03-02', '123', 'AN', 'TR'),
            (3, '100', '2026-02-01', '123', 'AN', 'RA'),
            (4, '100', '2026-02-05', '123', 'AC', 'RA'),
            (6, '100', '2025-12-30', '123', 'AN', 'RA'),
            (7, '102', '2026-04-01', '123', 'AN', 'RA'),
            (8, '100', '2026-04-01', '456', 'AN', 'RA')");

        $tasks = (new HomeFeedRepository($con))->pendingTasks('123', 2026);

        $this->assertSame([
            ['date' => '2026-02-01', 'description' => 'Responder derecho de petición', 'url' => 'plan-actareasresponder.php?idradicado=100&idresponsable=3&tipoe=AN&tiporad=RA'],
            ['date' => '2026-03-02', 'description' => 'Revisar contrato', 'url' => 'plan-actareasresponder.php?idradicado=101&idresponsable=5&tipoe=AN&tiporad=TR'],
        ], $tasks);
    }

    public function test_it_lists_the_publications_newest_first_in_sentence_case(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE infor_interes (
            indices BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            titulos VARCHAR(200) DEFAULT NULL,
            imgnombre VARCHAR(100) DEFAULT NULL,
            fecha_inicio DATE NOT NULL
        )');
        $con->query("INSERT INTO infor_interes (indices, titulos, imgnombre, fecha_inicio) VALUES
            (1, 'JORNADA DE VACUNACIÓN', 'img/jornada.webp', '2026-11-01'),
            (2, 'cierre fiscal', NULL, '2026-12-01'),
            (3, 'Nueva versión', '', '2026-12-01')");

        $this->assertSame([
            ['id' => 3, 'date' => '2026-12-01', 'title' => 'Nueva versión', 'imageFile' => null],
            ['id' => 2, 'date' => '2026-12-01', 'title' => 'Cierre fiscal', 'imageFile' => null],
            ['id' => 1, 'date' => '2026-11-01', 'title' => 'Jornada de vacunación', 'imageFile' => 'jornada.webp'],
        ], (new HomeFeedRepository($con))->publications());
    }

    private function createTaskTables(mysqli $con): void
    {
        $con->query("CREATE TABLE planacradicacion (
            id DOUBLE NOT NULL AUTO_INCREMENT PRIMARY KEY,
            numeror INT NOT NULL,
            usuarior VARCHAR(30) NOT NULL,
            descripcionr VARCHAR(200) NOT NULL
        )");
        $con->query("CREATE TABLE planacresponsables (
            codigo DOUBLE NOT NULL AUTO_INCREMENT PRIMARY KEY,
            codradicacion VARCHAR(20) NOT NULL,
            fechasig DATE NOT NULL,
            usuariocon VARCHAR(20) NOT NULL,
            estado VARCHAR(2) NOT NULL,
            tipot ENUM('RA','TR') NOT NULL
        )");
    }
}
