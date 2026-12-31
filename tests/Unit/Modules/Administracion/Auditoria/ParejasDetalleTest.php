<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use App\Audit\AuditDetail;
use Modules\Administracion\Auditoria\ComparacionCambios;
use Modules\Administracion\Auditoria\DetalleAuditoria;
use Modules\Administracion\Auditoria\FuncionConFoto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Con los formatos que escriben las pantallas: AuditDetail::changes() deja una
 * línea que cambió como eliminada y agregada, sin su id.
 */
final class ParejasDetalleTest extends TestCase
{
    private const array CONSIGNACION = ['Tipo', 'Número o cuenta', 'Banco', 'Centro de costo', 'Valor'];

    private const array CDP = ['Mov.', 'Dependencia', 'Medio de pago', 'Vig. gasto', 'Proyecto', 'Programático', 'Cuenta', 'Fuente', 'CPC', 'Valor'];

    private const array ALMACEN = ['Código articulo', 'Bodega', 'Marca', 'Modelo', 'Serie', 'Cantidad entrada', 'Valor unitario', 'Valor total'];

    private const array REVERSION = ['Codigo', 'Fuente', 'Dependencia', 'Vigencia', 'Medio de Pago', 'Valor'];

    /**
     * @param  list<string>  $columns
     * @param  list<list<string>>  $before
     * @param  list<list<string>>  $after
     * @param  list<string>  $expected
     */
    #[DataProvider('edits')]
    public function test_it_pairs_only_the_lines_that_are_surely_the_same(array $columns, array $before, array $after, array $expected): void
    {
        $detail = DetalleAuditoria::fromJson(AuditDetail::changes([], [], [], $columns, $before, $after)->toJson());

        $this->assertSame($expected, self::shown(ComparacionCambios::recorded($detail)));
    }

    /**
     * @return iterable<string, array{list<string>, list<list<string>>, list<list<string>>, list<string>}>
     */
    public static function edits(): iterable
    {
        $deposit = static fn (string $number, string $account, string $value, string $center = '01'): array => [
            ['Consignación', $number, "B{$account}", $center, $value], ['Débito', $account, '', $center, $value], ['Crédito', '1105', '', $center, $value],
        ];
        $cdp = static fn (string $source, string $medium, string $value): array => ['201', '01', $medium, '1', '', '', '2.1.1', $source, '', $value];

        yield 'one value' => [self::CONSIGNACION, [...$deposit('1', '10', '100.00'), ...$deposit('2', '20', '50.00')], [...$deposit('1', '10', '100.00'), ...$deposit('2', '20', '70.00')], [
            'antes Consignación|2|B20|01|50.00', 'despues Consignación|2|B20|01|70.00 [4]',
            'antes Débito|20||01|50.00', 'despues Débito|20||01|70.00 [4]',
            'antes Crédito|1105||01|50.00', 'despues Crédito|1105||01|70.00 [4]',
        ]];
        yield 'one value and a new line: the repeated cash account follows its line' => [self::CONSIGNACION, $deposit('2', '20', '50.00'), [...$deposit('2', '20', '70.00'), ...$deposit('3', '30', '9.00')], [
            'antes Consignación|2|B20|01|50.00', 'despues Consignación|2|B20|01|70.00 [4]',
            'antes Débito|20||01|50.00', 'despues Débito|20||01|70.00 [4]',
            'antes Crédito|1105||01|50.00', 'despues Crédito|1105||01|70.00 [4]',
            'agregada Consignación|3|B30|01|9.00', 'agregada Débito|30||01|9.00', 'agregada Crédito|1105||01|9.00',
        ]];
        yield 'a deposit replaced by another: its voucher lines are not a change' => [self::CONSIGNACION, $deposit('1', '10', '100.00'), $deposit('2', '10', '80.00'), [
            'eliminada Consignación|1|B10|01|100.00', 'eliminada Débito|10||01|100.00', 'eliminada Crédito|1105||01|100.00',
            'agregada Consignación|2|B10|01|80.00', 'agregada Débito|10||01|80.00', 'agregada Crédito|1105||01|80.00',
        ]];
        yield 'two deposits of one account that exchange a value: its voucher lines cannot be told apart' => [self::CONSIGNACION, [...$deposit('1', '10', '1.00'), ...$deposit('2', '10', '2.00')], [...$deposit('1', '10', '5.00'), ...$deposit('2', '10', '1.00')], [
            'antes Consignación|1|B10|01|1.00', 'despues Consignación|1|B10|01|5.00 [4]',
            'antes Consignación|2|B10|01|2.00', 'despues Consignación|2|B10|01|1.00 [4]',
            'eliminada Débito|10||01|2.00', 'eliminada Crédito|1105||01|2.00', 'agregada Débito|10||01|5.00', 'agregada Crédito|1105||01|5.00',
        ]];
        yield 'only the cost center' => [self::CONSIGNACION, [$deposit('1', '10', '100.00')[0]], [$deposit('1', '10', '100.00', '02')[0]], [
            'antes Consignación|1|B10|01|100.00', 'despues Consignación|1|B10|02|100.00 [3]',
        ]];
        yield 'the cost center and the value: it may be another line' => [self::CONSIGNACION, [$deposit('1', '10', '100.00')[0]], [$deposit('1', '10', '80.00', '02')[0]], [
            'eliminada Consignación|1|B10|01|100.00', 'agregada Consignación|1|B10|02|80.00',
        ]];
        yield 'an added line' => [self::CDP, [$cdp('1.2', 'CSF', '5.00')], [$cdp('1.2', 'CSF', '5.00'), $cdp('1.3', 'CSF', '6.00')], ['agregada 201|01|CSF|1|||2.1.1|1.3||6.00']];
        yield 'a removed line' => [self::CDP, [$cdp('1.2', 'CSF', '5.00'), $cdp('1.3', 'CSF', '6.00')], [$cdp('1.2', 'CSF', '5.00')], ['eliminada 201|01|CSF|1|||2.1.1|1.3||6.00']];
        yield 'the same account with two payment media' => [self::CDP, [$cdp('1.2', 'CSF', '5.00'), $cdp('1.2', 'SSF', '6.00')], [$cdp('1.2', 'SSF', '8.00'), $cdp('1.2', 'CSF', '7.00')], [
            'antes 201|01|CSF|1|||2.1.1|1.2||5.00', 'despues 201|01|CSF|1|||2.1.1|1.2||7.00 [9]',
            'antes 201|01|SSF|1|||2.1.1|1.2||6.00', 'despues 201|01|SSF|1|||2.1.1|1.2||8.00 [9]',
        ]];
        yield 'another source is another line' => [self::CDP, [$cdp('1.2', 'CSF', '5.00')], [$cdp('1.3', 'CSF', '5.00')], ['eliminada 201|01|CSF|1|||2.1.1|1.2||5.00', 'agregada 201|01|CSF|1|||2.1.1|1.3||5.00']];
        yield 'a repeated line is not guessed' => [self::CDP, [$cdp('1.2', 'CSF', '5.00'), $cdp('1.2', 'CSF', '6.00')], [$cdp('1.2', 'CSF', '7.00'), $cdp('1.2', 'CSF', '8.00')], [
            'eliminada 201|01|CSF|1|||2.1.1|1.2||5.00', 'eliminada 201|01|CSF|1|||2.1.1|1.2||6.00',
            'agregada 201|01|CSF|1|||2.1.1|1.2||7.00', 'agregada 201|01|CSF|1|||2.1.1|1.2||8.00',
        ]];
        yield 'the quantity and what depends on it' => [self::ALMACEN, [['9', '01', '', '', '', '1', '5.00', '5.00']], [['9', '01', '', '', '', '3', '5.00', '15.00']], [
            'antes 9|01||||1|5.00|5.00', 'despues 9|01||||3|5.00|15.00 [5,7]',
        ]];
        yield 'no column says what it is' => [['Tipo', 'Centro de costo', 'Valor'], [['Gasto', '01', '5.00']], [['Gasto', '01', '6.00']], ['eliminada Gasto|01|5.00', 'agregada Gasto|01|6.00']];
        yield 'a list has no values to change' => [['Rubro', 'Nombre'], [['2.1', 'Sueldo']], [['2.2', 'Prima']], ['eliminada 2.1|Sueldo', 'agregada 2.2|Prima']];
        yield 'the dates of a signer are values' => [['Firmante', 'Identificación', 'Firma desde', 'Firma hasta'], [['Ana', '200', '2026-01-01', '2026-06-30']], [['Ana', '200', '2026-01-01', '2026-12-31']], ['antes Ana|200|2026-01-01|2026-06-30', 'despues Ana|200|2026-01-01|2026-12-31 [3]']];
        yield 'an unknown column identifies' => [['Código', 'Color', 'Valor'], [['1', 'rojo', '5.00']], [['1', 'azul', '5.00']], ['eliminada 1|rojo|5.00', 'agregada 1|azul|5.00']];
    }

    /** Un "|" que escribió el usuario corre las celdas: no se sabe cuál es el valor. */
    public function test_a_line_with_other_cells_than_columns_is_not_paired(): void
    {
        $changes = ComparacionCambios::recorded(self::raw(['Cambio', 'Código', 'Valor'], ['Eliminada|1|a|5', 'Agregada|1|a|6']));

        $this->assertSame(['eliminada 1|a|5', 'agregada 1|a|6'], self::shown($changes));
    }

    /** El comprobante contable guarda todas sus líneas, las de antes y las de después. */
    public function test_a_voucher_saved_in_two_versions_is_compared(): void
    {
        $detail = self::raw(['Versión', 'Cuenta', 'Tercero', 'Débito', 'Crédito'], ['Anterior|11|9|$5.00|$0.00', 'Anterior|22|9|$0.00|$5.00', 'Nueva|11|9|$7.00|$0.00', 'Nueva|22|9|$0.00|$5.00']);

        $this->assertTrue(ComparacionCambios::isRecordedIn($detail));
        $this->assertSame(['antes 11|9|$5.00|$0.00', 'despues 11|9|$7.00|$0.00 [2]', 'igual 22|9|$0.00|$5.00'], self::shown(ComparacionCambios::recorded($detail)));
    }

    public function test_a_snapshot_keeps_the_key_of_its_function_unless_it_is_repeated(): void
    {
        $changes = static fn (array $before, array $after): array => self::shown(ComparacionCambios::between(
            self::raw(self::REVERSION, $before),
            self::raw(self::REVERSION, $after),
            FuncionConFoto::of('Reversión rubros') ?? self::fail(),
        ));

        $this->assertSame(['antes A|F|D|1|CSF|1', 'despues A|F|D|1|CSF|3 [5]'], $changes(['A|F|D|1|CSF|1'], ['A|F|D|1|CSF|3']));
        $this->assertSame(['antes A|F|D|1|CSF|1', 'despues A|F|D|1|SSF|1 [4]'], $changes(['A|F|D|1|CSF|1'], ['A|F|D|1|SSF|1']));
        $this->assertSame(['eliminada A|F|D|1|CSF|1', 'antes A|F|D|1|SSF|2', 'despues A|F|D|1|SSF|3 [5]'], $changes(['A|F|D|1|CSF|1', 'A|F|D|1|SSF|2'], ['A|F|D|1|SSF|3']));
    }

    /**
     * @param  list<string>  $columns
     * @param  list<string>  $rows
     */
    private static function raw(array $columns, array $rows): DetalleAuditoria
    {
        return DetalleAuditoria::fromJson(json_encode(['cabecera' => [], 'detalle' => ['columnas' => $columns, 'contenido' => $rows]], JSON_THROW_ON_ERROR));
    }

    /**
     * @return list<string> tipo, celdas y, en un "despues", las que cambiaron
     */
    private static function shown(?ComparacionCambios $changes): array
    {
        return array_map(
            static fn (array $line): string => $line['tipo'].' '.implode('|', $line['celdas']).($line['tipo'] === 'despues' ? ' ['.implode(',', $line['cambian']).']' : ''),
            $changes->lines ?? [],
        );
    }
}
