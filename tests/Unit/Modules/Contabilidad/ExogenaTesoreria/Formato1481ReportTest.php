<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ExogenaTesoreria;

use Modules\Contabilidad\ExogenaTesoreria\ContribuyenteReader;
use Modules\Contabilidad\ExogenaTesoreria\Formato1481\Formato1481Report;
use PHPUnit\Framework\TestCase;

final class Formato1481ReportTest extends TestCase
{
    use ContribuyenteTables;

    public function test_it_reports_the_paid_declarations_of_the_year_before_one_row_per_taxpayer(): void
    {
        $db = $this->db();
        $db->insert("INSERT INTO terceros (cedulanit, tipodoc, apellido1, telefono, celular, email) VALUES ('1', '13', 'Muñoz', '555', '300', 'a@b.co'), ('2', '31', 'Roa', '444', '301', '')");
        // Taxpayer 1 has two declarations: the first one is reported, with its two activities.
        $db->insert("INSERT INTO tesoindustria VALUES (1, '1', 'P', '2025', '2026-02-01'), (2, '1', 'P', '2025', '2026-03-01'),
            (3, '2', 'P', '2025', '2026-01-01'), (4, '3', 'N', '2025', '2026-01-01'), (5, '4', 'P', '2024', '2026-01-01')");
        $db->insert("INSERT INTO tesoindustria_ciiu VALUES (1, '4711', 1000), (1, '5611', 1500), (2, '4711', 9000), (3, '8299', 3000.5), (4, '1', 1), (5, '1', 1)");
        $db->insert('INSERT INTO tesoindustria_det VALUES (1, 10, 1, 2), (2, 20, 3, 4), (3, 30, 5, 6), (4, 1, 1, 1), (5, 1, 1, 1)');

        $records = (new Formato1481Report($db, new ContribuyenteReader($db)))->records(2026);
        $rows = Formato1481Report::rows($records);

        $this->assertSame(['1', '2'], array_column($rows, 1));
        $this->assertSame(['5611', '2500', '10'], [$rows[0][10], $rows[0][12], $rows[0][16]]);
        $this->assertCount(count(Formato1481Report::COLUMNS), $rows[1]);
        $this->assertSame(
            ['31', '2', 'Roa', '', '', '', '', '', '50', '223', '8299', '1', '3000.5', '0', '0', '3000.5', '30', '30', '5', '6', '444', ''],
            $rows[1],
        );
        // With an email the phone is the mobile.
        $this->assertSame('300', $rows[0][20]);
    }

    public function test_the_excel_keeps_the_accents(): void
    {
        $db = $this->db();
        $db->insert("INSERT INTO terceros (cedulanit, apellido1) VALUES ('1', 'Muñoz')");
        $db->insert("INSERT INTO tesoindustria VALUES (1, '1', 'P', '2025', '2026-02-01')");
        $db->insert("INSERT INTO tesoindustria_ciiu VALUES (1, '4711', 1000)");
        $db->insert('INSERT INTO tesoindustria_det VALUES (1, 10, 1, 2)');

        $row = Formato1481Report::spreadsheetRows((new Formato1481Report($db, new ContribuyenteReader($db)))->records(2026))[0];

        $this->assertCount(24, $row);
        $this->assertSame('Muñoz', $row[2]);
        $this->assertSame(['1', '1000', '0', '1000', '10', '10', '1', '1', '2', '2'], array_slice($row, 14));
    }
}
