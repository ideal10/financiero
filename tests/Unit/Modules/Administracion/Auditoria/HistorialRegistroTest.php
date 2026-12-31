<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use App\Audit\AuditDetail;
use Modules\Administracion\Auditoria\DetalleAuditoria;
use Modules\Administracion\Auditoria\FuncionRelacionada;
use Modules\Administracion\Auditoria\HistorialRegistro;
use Modules\Administracion\Auditoria\OperacionRegistro;
use Modules\Administracion\Auditoria\RegistroAuditoria;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HistorialRegistroTest extends TestCase
{
    public function test_it_goes_from_the_creation_to_the_annulment_whichever_operation_is_consulted(): void
    {
        $operations = [
            self::operation(1, 'crear', detail: ['Valor total' => '12']),
            self::operation(2, 'editar', detail: ['Valor total' => '15']),
            self::operation(3, 'exportar'),
            self::operation(4, 'anular'),
        ];

        foreach ($operations as $consulted) {
            $history = HistorialRegistro::of($consulted, $operations);
            $this->assertSame([1, 2, 3, 4], self::ids($history->operations));
            $this->assertSame([[], []], [$history->unconfirmed, $history->notices]);
        }
    }

    public function test_each_edit_is_compared_with_the_operation_right_before_it(): void
    {
        $operations = [
            self::operation(1, 'crear', detail: ['Valor total' => '12']),
            self::operation(2, 'editar', detail: ['Valor total' => '15']),
            self::operation(3, 'editar', detail: ['Valor total' => '20']),
        ];

        $events = HistorialRegistro::of($operations[0], $operations)->toArray()['eventos'];

        $this->assertNull($events[0]['cambios']['comparacion']);
        $this->assertSame(['12', '15'], self::totals($events[1]));
        $this->assertSame(['15', '20'], self::totals($events[2]));
        $this->assertSame('Crear', $events[1]['cambios']['anterior']['accion']);
    }

    public function test_a_reused_number_starts_another_history(): void
    {
        $operations = [
            self::operation(1, 'crear', detail: ['Valor total' => '12']),
            self::operation(2, 'anular'),
            self::operation(3, 'crear', detail: ['Valor total' => '90']),
            self::operation(4, 'editar', detail: ['Valor total' => '95']),
        ];

        $first = HistorialRegistro::of($operations[1], $operations);
        $this->assertSame([1, 2], self::ids($first->operations));
        $this->assertStringContainsString('se volvió a usar en otra creación, el 03/11/2026', $first->notices[0]);

        $second = HistorialRegistro::of($operations[3], $operations);
        $this->assertSame([3, 4], self::ids($second->operations));
        $this->assertStringContainsString('ya se había usado en otra creación, el 01/11/2026', $second->notices[0]);
        $this->assertSame(['90', '95'], self::totals($second->toArray()['eventos'][1]));
    }

    public function test_without_its_creation_the_history_says_it_may_be_incomplete(): void
    {
        $operations = [self::operation(1, 'editar'), self::operation(2, 'anular')];

        $history = HistorialRegistro::of($operations[1], $operations);

        $this->assertSame([1, 2], self::ids($history->operations));
        $this->assertStringContainsString('puede estar incompleto', $history->notices[0]);
    }

    #[DataProvider('referencesOfNoRecord')]
    public function test_without_a_number_only_that_operation_is_shown(string $reference): void
    {
        $operation = self::operation(1, 'editar', reference: $reference);

        $history = HistorialRegistro::of($operation, [$operation]);

        $this->assertFalse(HistorialRegistro::identifies($reference));
        $this->assertSame([1], self::ids($history->operations));
        $this->assertStringContainsString('no guardó el consecutivo', $history->notices[0]);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function referencesOfNoRecord(): iterable
    {
        yield [''];
        yield ['0'];
        yield ['Reflejar masivo'];
        yield ['INSERT INTO hum_nom_cdp_rp(cdp2) VALUES(?)'];
    }

    public function test_letters_and_budget_items_are_numbers_too(): void
    {
        $this->assertTrue(HistorialRegistro::identifies('P04'));
        $this->assertTrue(HistorialRegistro::identifies('GENERAL'), 'Los valores generales de Vigencias usuarios.');
        $this->assertTrue(HistorialRegistro::identifies('1.1.01.02.216-1.2.2.0.00-01-CSF-1'));
    }

    public function test_a_reflection_made_from_accounting_is_part_of_its_document(): void
    {
        $operations = [
            self::operation(1, 'crear', 'Liquidación recaudo transferencia'),
            self::operation(2, 'reflejar', 'Liquidacion transferencia', module: 1, option: 795),
            self::operation(3, 'anular', 'Liquidación recaudo transferencia'),
        ];

        foreach ($operations as $consulted) {
            $this->assertSame([1, 2, 3], self::ids(HistorialRegistro::of($consulted, $operations)->operations));
        }
    }

    public function test_a_reflection_does_not_come_between_an_edit_and_what_it_changed(): void
    {
        $function = 'Liquidación recaudo transferencia';
        $operations = [
            self::operation(1, 'crear', $function, detail: ['Valor total' => '12']),
            self::operation(2, 'reflejar', 'Liquidacion transferencia', module: 1, option: 795, detail: ['Valor total' => '1']),
            self::operation(3, 'editar', $function, detail: ['Valor total' => '15']),
        ];

        $this->assertSame(['12', '15'], self::totals(HistorialRegistro::of($operations[2], $operations)->toArray()['eventos'][2]));
    }

    public function test_a_reversal_is_related_only_when_its_detail_names_the_settlement(): void
    {
        $settlement = self::operation(1, 'crear', 'Liquidación otros tributos', reference: '473');
        $reversal = static fn (array $detail): OperacionRegistro => self::operation(2, 'reversar', 'Reversión liquidación otros tributos', option: 7592, reference: '473', detail: $detail);

        $this->assertSame([1, 2], self::ids(HistorialRegistro::of($settlement, [$settlement, $reversal(['Liquidación' => '473'])])->operations));

        $old = HistorialRegistro::of($settlement, [$settlement, $reversal([])]);
        $this->assertSame([[1], [2]], [self::ids($old->operations), self::ids($old->unconfirmed)]);
    }

    public function test_an_annulment_under_another_name_is_named_apart(): void
    {
        $operations = [
            self::operation(1, 'crear', 'Obligaciones'),
            self::operation(2, 'anular', 'Pago terceros'),
        ];

        $history = HistorialRegistro::of($operations[0], $operations);

        $this->assertSame([[1], [2]], [self::ids($history->operations), self::ids($history->unconfirmed)]);
    }

    public function test_the_document_of_another_function_is_left_out(): void
    {
        $operations = [
            self::operation(1, 'crear', 'Preliquidaciones de nomina'),
            self::operation(2, 'crear', 'Aprobar nomina'),
            self::operation(3, 'editar', 'Aprobar nomina'),
            self::operation(4, 'anular', 'Aprobar nomina'),
        ];

        $history = HistorialRegistro::of($operations[0], $operations);

        $this->assertSame([[1], []], [self::ids($history->operations), $history->unconfirmed]);
    }

    public function test_what_was_done_before_the_creation_is_of_another_record(): void
    {
        $operations = [self::operation(1, 'anular', 'Pago terceros'), self::operation(2, 'crear', 'Obligaciones')];

        $this->assertSame([], HistorialRegistro::of($operations[1], $operations)->unconfirmed);
    }

    public function test_the_same_function_from_another_module_is_not_mixed(): void
    {
        $operations = [self::operation(1, 'crear', 'Articulos', module: 11), self::operation(2, 'editar', 'Articulos', module: 5)];

        $history = HistorialRegistro::of($operations[1], $operations);

        $this->assertSame([[2], [1]], [self::ids($history->operations), self::ids($history->unconfirmed)]);
    }

    public function test_the_family_of_a_function_is_found_from_any_of_them(): void
    {
        $settlement = FuncionRelacionada::familyOf('Liquidación otros tributos');

        $this->assertSame(['liquidacion otros tributos', 'reflejar liquidacion otros tributos', 'reversion liquidacion otros tributos'], $settlement);
        $this->assertEqualsCanonicalizing($settlement, FuncionRelacionada::familyOf('Reflejar liquidación otros tributos'));
        $this->assertSame(['obligaciones'], FuncionRelacionada::familyOf('Obligaciones'));
    }

    /**
     * @param  array<string, string>  $detail
     */
    private static function operation(int $id, string $action, string $function = 'Registros no contables', int $module = 4, int $option = 50, string $reference = '32', array $detail = []): OperacionRegistro
    {
        return new OperacionRegistro(
            new RegistroAuditoria($id, 'Módulo', 'Opción', $function, $action, 'Ana', 'Almacenista', $reference, "2026-11-0{$id} 10:00:00", '1.1.1.1', $detail !== []),
            DetalleAuditoria::fromJson($detail === [] ? '' : (new AuditDetail($detail))->toJson()),
            $module,
            $option,
        );
    }

    /**
     * @param  list<OperacionRegistro>  $operations
     * @return list<int>
     */
    private static function ids(array $operations): array
    {
        return array_map(static fn (OperacionRegistro $operation): int => $operation->record->id, $operations);
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{string, string}
     */
    private static function totals(array $event): array
    {
        $field = $event['cambios']['comparacion']['campos'][0];

        return [$field['antes'], $field['despues']];
    }
}
