<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\PlantillaPaaSpreadsheet;
use PHPUnit\Framework\TestCase;

final class PlantillaPaaSpreadsheetTest extends TestCase
{
    public function test_both_templates_have_the_official_columns_in_the_official_order(): void
    {
        $system = $this->template()->system()->getSheet(0)->rangeToArray('A4:K4')[0];
        $official = $this->template()->official()->getSheet(0)->rangeToArray('B21:L21')[0];

        $this->assertSame($official, $system);
        $this->assertSame(['Códigos UNSPSC (separados por un espacio)', 'Descripción', 'Fecha estimada de inicio de proceso de selección (mes)'], array_slice($system, 0, 3));
        $this->assertSame('Datos de contacto del responsable', $system[10]);
    }

    public function test_the_lists_offer_the_catalogs(): void
    {
        $book = $this->template()->system();

        $this->assertSame('=Listas!$C$2:$C$3', $book->getSheet(0)->getDataValidation('F5:F304')->getFormula1());
        $this->assertSame(['Recursos propios', 'Otros recursos'], array_column($book->getSheetByName('Listas')?->rangeToArray('C2:C3') ?? [], 0));
    }

    private function template(): PlantillaPaaSpreadsheet
    {
        return new PlantillaPaaSpreadsheet([['code' => '12', 'name' => 'CONTRATACION_DIRECTA']], [['code' => '1', 'name' => 'Recursos propios'], ['code' => '11', 'name' => 'Otros recursos']]);
    }
}
