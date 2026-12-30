<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use App\Audit\AuditDetail;
use Modules\Administracion\Auditoria\ComparacionCambios;
use Modules\Administracion\Auditoria\DetalleAuditoria;
use Modules\Administracion\Auditoria\FuncionConFoto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ComparacionCambiosTest extends TestCase
{
    public function test_two_snapshots_show_what_changed_and_what_did_not(): void
    {
        $changes = self::between('Liquidación ingresos internos', ['Consecutivo' => '48', 'Concepto' => 'Papelería'], ['Consecutivo' => '48', 'Concepto' => 'Papelería y tóner']);

        $this->assertSame([
            ['campo' => 'Consecutivo', 'antes' => '48', 'despues' => '48', 'cambio' => false],
            ['campo' => 'Concepto', 'antes' => 'Papelería', 'despues' => 'Papelería y tóner', 'cambio' => true],
        ], $changes['campos']);
        $this->assertTrue($changes['hay_cambios']);
    }

    public function test_two_equal_snapshots_have_no_changes(): void
    {
        $this->assertFalse(self::between('Registros no contables', ['Consecutivo' => '29'], ['Consecutivo' => '29'], [['1', 'x']], [['1', 'x']])['hay_cambios']);
    }

    public function test_a_field_emptied_or_filled_says_it_was_empty(): void
    {
        $changes = self::between('Recaudo transferencias', ['Banco' => '', 'Concepto' => 'Uno'], ['Banco' => '123', 'Concepto' => '']);

        $this->assertSame([['(vacío)', '123'], ['Uno', '(vacío)']], self::values($changes));
    }

    public function test_lines_are_paired_by_their_key_and_the_changed_cells_are_told(): void
    {
        $changes = self::between(
            'Obligaciones nuevo',
            ['Vigencia' => '2026'],
            ['Vigencia' => '2026'],
            [['Retenciones', '16', '70'], ['Retenciones', '17', '70'], ['Retenciones', '18', '40']],
            [['Retenciones', '17', '70'], ['Retenciones', '16', '90'], ['Retenciones', '25', '70']],
        );

        $this->assertSame([
            ['tipo' => 'antes', 'celdas' => ['Retenciones', '16', '70'], 'cambian' => [2]],
            ['tipo' => 'despues', 'celdas' => ['Retenciones', '16', '90'], 'cambian' => [2]],
            ['tipo' => 'eliminada', 'celdas' => ['Retenciones', '18', '40'], 'cambian' => []],
            ['tipo' => 'agregada', 'celdas' => ['Retenciones', '25', '70'], 'cambian' => []],
            ['tipo' => 'igual', 'celdas' => ['Retenciones', '17', '70'], 'cambian' => []],
        ], $changes['lineas']);
    }

    /** El consecutivo de la captura inicial es el rubro, que se repite cada año. */
    public function test_snapshots_of_two_documents_with_the_same_number_are_not_compared(): void
    {
        $this->assertNull(ComparacionCambios::between(self::detail(['Vigencia' => '2026']), self::detail(['Vigencia' => '2027']), self::snapshots('Captura de presupuesto inicial')));
    }

    public function test_removing_a_withholding_does_not_change_the_others(): void
    {
        $header = ['Vigencia RP' => '2026', 'Registro Presupuestal (RP)' => '9'];
        $changes = self::between(
            'Radicar destino de compra',
            [...$header, 'Retención 1' => 'Cód: 16 [ID: 16] - 2%', 'Retención 2' => 'Cód: 17 [ID: 17] - 2%'],
            [...$header, 'Retención 1' => 'Cód: 17 [ID: 17] - 2%'],
        );

        $this->assertSame(['Retención (ID 16)'], array_column(array_filter($changes['campos'], static fn (array $field): bool => $field['cambio']), 'campo'));
    }

    /** Lo que la pantalla no guardó esa vez no se presenta como un cambio. */
    public function test_a_value_the_screen_did_not_record_is_not_a_change(): void
    {
        $changes = self::between('Reversión rubros', ['Total' => ''], ['Total' => '0']);

        $this->assertSame([['(no se guardó)', '0']], self::values($changes));
        $this->assertFalse($changes['hay_cambios']);
        $this->assertSame([], self::between('Captura de presupuesto inicial', ['Valor' => ''], ['Valor' => ''])['campos']);
    }

    public function test_a_third_party_recorded_without_its_name_is_the_same_one(): void
    {
        $changes = self::between('Liquidación recaudo transferencia', ['Tercero' => '899-'], ['Tercero' => '899-MINISTERIO']);
        $other = self::between('Liquidación recaudo transferencia', ['Tercero' => '8991-'], ['Tercero' => '899-MINISTERIO']);

        $this->assertSame([false, true], [$changes['hay_cambios'], $other['hay_cambios']]);
    }

    public function test_it_reads_the_changes_an_entry_already_recorded(): void
    {
        $detail = DetalleAuditoria::fromJson(AuditDetail::changes(['Cdp' => '5'], ['Objeto' => 'A', 'Valor' => ''], ['Objeto' => 'B', 'Valor' => '10'], ['Rubro', 'Valor'], [['1', '5']], [['1', '9']])->toJson());
        $changes = ComparacionCambios::recorded($detail)?->toArray();

        $this->assertTrue(ComparacionCambios::isRecordedIn($detail));
        $this->assertSame([['5', '5'], ['A', 'B'], ['(vacío)', '10']], self::values($changes));
        $this->assertSame(['Rubro', 'Valor'], $changes['columnas']);
        $this->assertSame(['antes', 'despues'], array_column($changes['lineas'], 'tipo'));
        $this->assertSame([['1', '5'], ['1', '9']], array_column($changes['lineas'], 'celdas'));
    }

    public function test_it_reads_an_edit_that_changed_nothing_and_a_status_in_two_fields(): void
    {
        $nothing = DetalleAuditoria::fromJson(AuditDetail::changes(['Cdp' => '5'], [], [])->toJson());
        $this->assertTrue(ComparacionCambios::isRecordedIn($nothing));
        $this->assertFalse(ComparacionCambios::recorded($nothing)->toArray()['hay_cambios']);

        $status = self::detail(['Consecutivo' => '9', 'Estado anterior' => 'Activo', 'Nuevo estado' => 'Anulado']);
        $this->assertTrue(ComparacionCambios::isRecordedIn($status));
        $this->assertSame(['campo' => 'Estado', 'antes' => 'Activo', 'despues' => 'Anulado', 'cambio' => true], ComparacionCambios::recorded($status)->toArray()['campos'][1]);
    }

    public function test_a_value_with_two_arrows_cannot_be_split(): void
    {
        $this->assertNull(ComparacionCambios::recorded(self::detail(['Objeto' => 'Vía A → B → Vía C'])));
    }

    #[DataProvider('functions')]
    public function test_only_the_reviewed_functions_are_compared(bool $expected, string $function): void
    {
        $this->assertSame($expected, FuncionConFoto::of($function) !== null);
    }

    /**
     * @return iterable<array{bool, string}>
     */
    public static function functions(): iterable
    {
        yield [true, 'Reversión rubros'];
        yield [true, 'RADICAR DESTINO DE COMPRA'];
        yield [false, 'Bloqueo vigencia usuarios'];
        yield [false, 'Pago terceros'];
    }

    /**
     * @param  array<string, string>  $before
     * @param  array<string, string>  $after
     * @param  list<list<string>>  $linesBefore
     * @param  list<list<string>>  $linesAfter
     * @return array<string, mixed>
     */
    private static function between(string $function, array $before, array $after, array $linesBefore = [], array $linesAfter = []): array
    {
        return ComparacionCambios::between(self::detail($before, $linesBefore), self::detail($after, $linesAfter), self::snapshots($function))->toArray();
    }

    private static function snapshots(string $function): FuncionConFoto
    {
        return FuncionConFoto::of($function) ?? self::fail("{$function} is not compared");
    }

    /**
     * @param  array<string, string>  $header
     * @param  list<list<string>>  $lines
     */
    private static function detail(array $header, array $lines = []): DetalleAuditoria
    {
        return DetalleAuditoria::fromJson((new AuditDetail($header, [], $lines))->toJson());
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return list<array{string, string}>
     */
    private static function values(array $changes): array
    {
        return array_map(static fn (array $field): array => [$field['antes'], $field['despues']], $changes['campos']);
    }
}
