<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Ingresos;

use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredial;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialSearch;
use PHPUnit\Framework\TestCase;

final class IngresoPredialTest extends TestCase
{
    public function test_the_legacy_locked_codes_are_locked_and_04_is_not(): void
    {
        foreach (['01', '02', '03', 'P07', 'P64'] as $code) {
            $this->assertTrue(IngresoPredial::isLockedCode($code), $code);
        }
        foreach (['04', '10', 'P08', ''] as $code) {
            $this->assertFalse(IngresoPredial::isLockedCode($code), $code);
        }
    }

    public function test_quirk_a_numeric_code_equal_to_a_locked_one_is_locked_too(): void
    {
        // Legacy: $row[0] == '01', loose, so "1" == "01" for numeric strings; "p07" == "P07" is false.
        $this->assertTrue(IngresoPredial::isLockedCode('1'));
        $this->assertTrue(IngresoPredial::isLockedCode('003'));
        $this->assertFalse(IngresoPredial::isLockedCode('p07'));
    }

    public function test_quirk_the_income_type_label_is_case_sensitive_and_normal_otherwise(): void
    {
        $this->assertSame('SALUD', IngresoPredial::incomeTypeLabel('salud'));
        $this->assertSame('SGR', IngresoPredial::incomeTypeLabel('sgr'));
        $this->assertSame('SGP', IngresoPredial::incomeTypeLabel('sgp'));
        $this->assertSame('EDUCACION', IngresoPredial::incomeTypeLabel('educacion'));
        $this->assertSame('NORMAL', IngresoPredial::incomeTypeLabel('Salud'));
        $this->assertSame('NORMAL', IngresoPredial::incomeTypeLabel(''));
    }

    public function test_a_row_without_lines_has_no_budget_account_or_concept(): void
    {
        $row = IngresoPredial::fromRow((object) ['codigo' => '10', 'nombre' => 'SOBRETASA', 'estado' => 'N', 'tipoIngreso' => 'sgp'], null);

        $this->assertSame(
            ['code' => '10', 'name' => 'SOBRETASA', 'budget_account' => '', 'concept' => '', 'income_type' => 'SGP', 'status' => 'N', 'locked' => false],
            $row->toArray(),
        );
        $this->assertFalse($row->isActive());
    }

    public function test_the_search_keeps_the_text_as_typed_and_labels_it(): void
    {
        $this->assertSame(' 01 ', IngresoPredialSearch::fromInput(['texto' => ' 01 '])->text);
        $this->assertSame('', IngresoPredialSearch::fromInput(['texto' => ['x']])->text);
        $this->assertSame('Sin filtros', (new IngresoPredialSearch())->label());
        $this->assertSame('Código o nombre: urbano', (new IngresoPredialSearch('urbano'))->label());
    }
}
