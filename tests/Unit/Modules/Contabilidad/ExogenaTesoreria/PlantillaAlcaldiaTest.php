<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ExogenaTesoreria;

use Modules\Contabilidad\ExogenaTesoreria\PlantillaAlcaldia;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

final class PlantillaAlcaldiaTest extends TestCase
{
    public function test_it_writes_text_from_the_third_row_of_the_given_sheet(): void
    {
        $template = new Spreadsheet();
        $template->createSheet();

        $book = PlantillaAlcaldia::fill($template, 1, [['13', '001'], ['31', '002']]);
        $sheet = $book->getSheet(1);

        $this->assertSame('001', $sheet->getCell('B3')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B3')->getDataType());
        $this->assertSame('31', $sheet->getCell('A4')->getValue());
        $this->assertSame(1, $book->getActiveSheetIndex());
        // Legacy styles the first row on the sheet the template opens on.
        $this->assertSame('Arial', $book->getSheet(0)->getStyle('A3')->getFont()->getName());
        $this->assertSame('Arial', $sheet->getStyle('A4')->getFont()->getName());
        $this->assertNotSame('Arial', $sheet->getStyle('A3')->getFont()->getName());
    }
}
