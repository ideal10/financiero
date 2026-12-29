<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ExogenaTesoreria;

use Modules\Contabilidad\ExogenaTesoreria\ContribuyenteReader;
use Modules\Contabilidad\ExogenaTesoreria\Formato1476\Formato1476Report;
use PHPUnit\Framework\TestCase;

final class Formato1476ReportTest extends TestCase
{
    use ContribuyenteTables;

    public function test_it_completes_the_ams_rows_with_the_owner_and_keeps_the_legacy_cells(): void
    {
        $db = $this->db();
        $db->insert("INSERT INTO terceros (cedulanit, tipodoc, apellido1, nombre1) VALUES ('123', '13', 'Roa', 'Ana')");

        $rows = (new Formato1476Report(new ContribuyenteReader($db)))->rows([$this->property([])]);

        $this->assertCount(count(Formato1476Report::COLUMNS), $rows[0]);
        $this->assertSame(
            ['1', '13', '123', 'Roa', '', 'Ana', '', '', 'CRA 1', '50', '223', '', '50', '223', '2469147', '0', '12345.735', '50223000000000000001', '000000000000001', '230-1', '0', '2', 'A', '3', '33.33'],
            $rows[0],
        );
    }

    public function test_an_unknown_destination_is_k_and_a_missing_appraisal_charges_nothing(): void
    {
        $rows = (new Formato1476Report(new ContribuyenteReader($this->db())))->rows([
            $this->property(['economic_destination_code' => 'Z', 'appraisal_value' => null, 'rate_per_mille' => null, 'owner_identification_number' => null]),
        ]);

        $this->assertSame(['', '', ''], [$rows[0][1], $rows[0][2], $rows[0][14]]);
        $this->assertSame('0', $rows[0][16]);
        $this->assertSame('K', $rows[0][22]);
    }

    public function test_the_excel_leaves_out_the_property_address_and_rounds_the_charge(): void
    {
        $report = new Formato1476Report(new ContribuyenteReader($this->db()));

        $row = Formato1476Report::spreadsheetRows($report->rows([$this->property([])]))[0];

        $this->assertCount(22, $row);
        $this->assertSame(['223', '2469147', '0', '12346'], array_slice($row, 10, 4));
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function property(array $changes): array
    {
        return $changes + [
            'owner_identification_number' => '123', 'address' => 'CRA 1', 'appraisal_value' => '2469147', 'rate_per_mille' => '5.0000',
            'property_type_id' => 2, 'stratum' => null, 'cadastral_code' => '000000000000001', 'owner_count' => 3,
            'registration_number' => '230-1', 'economic_destination_code' => 'A',
        ];
    }
}
