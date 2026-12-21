<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos;

use Modules\Tesoreria\OtrosTributos\IngresoForm;
use Modules\Tesoreria\OtrosTributos\IngresoLinea;
use Modules\Tesoreria\OtrosTributos\InvalidIngreso;
use PHPUnit\Framework\TestCase;

final class IngresoCatalogTest extends TestCase
{
    use OtrosTributosTables;

    public function test_the_concepts_are_the_c_concepts_of_treasury(): void
    {
        $this->incomeDatabase();

        $this->assertSame([['code' => '13', 'name' => 'DONACIONES'], ['code' => '14', 'name' => 'CONVENIOS']], $this->incomeCatalog()->concepts());
        $this->assertNull($this->incomeCatalog()->conceptName('15'));
    }

    public function test_quirk_the_account_picker_matches_the_start_of_the_code_or_name_and_only_detail_accounts_can_be_chosen(): void
    {
        $con = $this->incomeDatabase();
        $con->query("INSERT INTO cuentasingresosccpetseleccionadas (codigo, nombre, tipo) VALUES ('1.1', 'TITULO IMPUESTOS', 'A')");
        $catalog = $this->incomeCatalog();

        $this->assertSame([
            ['code' => '1.1', 'name' => 'TITULO IMPUESTOS', 'selectable' => false],
            ['code' => '1.1.01', 'name' => '', 'selectable' => true],
            ['code' => '1.1.02', 'name' => '', 'selectable' => true],
        ], $catalog->incomeAccounts('1.1'));
        $this->assertSame([['code' => '1.1', 'name' => 'TITULO IMPUESTOS', 'selectable' => false]], $catalog->incomeAccounts('titulo'));
        $this->assertSame([], $catalog->incomeAccounts('impuestos'));
    }

    public function test_the_enabled_accounts_are_the_selected_ones(): void
    {
        $this->incomeDatabase();

        $this->assertSame(['1.1.01' => true], $this->incomeCatalog()->enabledAccounts(['1.1.01', '7.7', '']));
    }

    public function test_a_form_whose_lines_and_sources_match_the_catalogs_passes(): void
    {
        $this->incomeDatabase();

        $this->incomeCatalog()->validate(self::form([
            new IngresoLinea('13', '50', '1.1.01', 'C-1', '1.2.1', '16'),
            new IngresoLinea('14', '30', '1.1.02', '1234567', '', '16'),
            new IngresoLinea('14', '20', '1.9', '', '', ''),
        ], ['1.2.1']));
        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{0: IngresoLinea, 1: list<string>, 2: string}>
     */
    public static function invalidLines(): iterable
    {
        yield 'concept of another type' => [new IngresoLinea('15', '100'), [], 'Línea 1: el concepto 15 no es un concepto contable de ingresos de tesorería.'];
        yield 'inactive section' => [new IngresoLinea('13', '100', section: '17'), [], 'Línea 1: la sección presupuestal 17 no existe o no está activa.'];
        yield 'account not selected' => [new IngresoLinea('13', '100', '7.7'), [], 'Línea 1: la cuenta presupuestal 7.7 no es una cuenta de ingresos seleccionada de detalle.'];
        yield 'classifier account missing' => [new IngresoLinea('13', '100', '1.1.01'), [], 'Línea 1: seleccione la cuenta de CUIN de la cuenta presupuestal.'];
        yield 'classifier account of another classifier' => [new IngresoLinea('13', '100', '1.1.01', '1234567'), [], 'Línea 1: la cuenta clasificadora 1234567 no corresponde al clasificador de la cuenta presupuestal.'];
        yield 'unknown line source' => [new IngresoLinea('13', '100', '1.9', '', '9.9'), [], 'Línea 1: la fuente 9.9 no existe.'];
        yield 'unknown source' => [new IngresoLinea('13', '100'), ['9.9'], 'La fuente 9.9 no existe.'];
    }

    /**
     * @param  list<string>  $sources
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidLines')]
    public function test_a_line_or_source_that_does_not_match_the_catalogs_is_refused(IngresoLinea $line, array $sources, string $message): void
    {
        $this->incomeDatabase();

        $this->expectExceptionObject(new InvalidIngreso($message));

        $this->incomeCatalog()->validate(self::form([$line], $sources));
    }

    /**
     * @param  list<IngresoLinea>  $lines
     * @param  list<string>  $sources
     */
    private static function form(array $lines, array $sources = []): IngresoForm
    {
        return new IngresoForm('X', 'C', false, 'M', 'normal', 'S', true, '0', $lines, $sources);
    }
}
