<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Ingresos;

use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialCatalog;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialForm;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialLinea;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\InvalidIngresoPredial;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\RetencionPago\WithholdingTables;

/**
 * The catalogs are the withholding screens' (WithholdingTables): accounts
 * 1.1.01 (CUIN), 1.1.02 (goods), 1.1 (title), 1.9 (old version); source
 * 1.2.1 (version 1); CUIN C-1; goods 1234567. Plus PR concepts 20 and 34.
 */
final class IngresoPredialCatalogTest extends TestCase
{
    use WithholdingTables;

    public function test_the_concepts_are_the_pr_concepts_of_treasury(): void
    {
        $this->database();

        $this->assertSame([['code' => '20', 'name' => 'IMPUESTO PREDIAL'], ['code' => '34', 'name' => 'ALUMBRADO']], $this->incomeCatalog()->concepts());
    }

    public function test_the_account_picker_lists_selected_accounts_containing_the_text_and_only_detail_ones_can_be_chosen(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO cuentasingresosccpetseleccionadas (codigo, nombre, tipo) VALUES ('1.1', 'TITULO IMPUESTOS', 'A')");

        $this->assertSame([
            ['code' => '1.1.01', 'name' => '', 'selectable' => true],
            ['code' => '1.1.02', 'name' => '', 'selectable' => true],
            ['code' => '1.1', 'name' => 'TITULO IMPUESTOS', 'selectable' => false],
        ], $this->incomeCatalog()->incomeAccounts('1.1'));
        $this->assertSame([['code' => '1.1', 'name' => 'TITULO IMPUESTOS', 'selectable' => false]], $this->incomeCatalog()->incomeAccounts('impuestos'));
    }

    public function test_an_account_name_comes_from_the_latest_version(): void
    {
        $this->database();
        $catalog = $this->incomeCatalog();

        $this->assertSame('IMPUESTO A', $catalog->accountName('1.1.01'));
        $this->assertNull($catalog->accountName('1.9'));
        $this->assertNull($catalog->accountName(''));
    }

    public function test_a_form_whose_lines_match_the_catalogs_passes(): void
    {
        $this->database();

        $this->incomeCatalog()->validate(new IngresoPredialForm('X', [
            new IngresoPredialLinea('20', '1.1.01', 'C-1', '1.2.1', '100'),
            new IngresoPredialLinea('34', '1.1.02', '1234567', '', '100'),
            new IngresoPredialLinea('34', '', '', '', '100'),
        ]));

        $this->addToAssertionCount(1);
    }

    /**
     * @return array<string, array{0: IngresoPredialLinea, 1: string}>
     */
    public static function invalidLines(): array
    {
        return [
            'not a PR concept' => [new IngresoPredialLinea('10', '', '', '', '100'), 'Línea 2: el concepto 10 no es un concepto contable de predial (PR).'],
            'unknown account' => [new IngresoPredialLinea('20', '1.9', '', '', '100'), 'Línea 2: la cuenta presupuestal 1.9 no existe.'],
            'classifier of another kind' => [new IngresoPredialLinea('20', '1.1.01', '1234567', '', '100'), 'Línea 2: la cuenta clasificadora 1234567 no corresponde al clasificador de la cuenta presupuestal.'],
            'classifier without account' => [new IngresoPredialLinea('20', '', 'C-1', '', '100'), 'Línea 2: la cuenta clasificadora C-1 no corresponde al clasificador de la cuenta presupuestal.'],
            'unknown source' => [new IngresoPredialLinea('20', '1.1.01', '', '9.9', '100'), 'Línea 2: la fuente 9.9 no existe.'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidLines')]
    public function test_a_line_that_does_not_match_the_catalogs_is_refused_naming_it(IngresoPredialLinea $line, string $message): void
    {
        $this->database();

        $this->expectExceptionObject(new InvalidIngresoPredial($message));

        $this->incomeCatalog()->validate(new IngresoPredialForm('X', [new IngresoPredialLinea('20', '', '', '', '100'), $line]));
    }

    private function database(): \mysqli
    {
        $con = $this->withholdingDatabase();
        $con->query("INSERT INTO conceptoscontables (codigo, nombre, modulo, tipo) VALUES ('34', 'ALUMBRADO', '4', 'PR'), ('20', 'IMPUESTO PREDIAL', '4', 'PR'), ('21', 'OTRO MODULO', '3', 'PR')");

        return $con;
    }

    private function incomeCatalog(): IngresoPredialCatalog
    {
        return new IngresoPredialCatalog($this->throwawayConnection());
    }
}
