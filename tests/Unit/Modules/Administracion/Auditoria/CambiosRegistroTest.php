<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use App\Audit\AuditDetail;
use Modules\Administracion\Auditoria\CambiosRegistro;
use Modules\Administracion\Auditoria\DetalleAuditoria;
use Modules\Administracion\Auditoria\OperacionRegistro;
use Modules\Administracion\Auditoria\RegistroAuditoria;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CambiosRegistroTest extends TestCase
{
    private const string FUNCTION = 'Registros no contables';

    #[DataProvider('actionsWithoutBefore')]
    public function test_an_action_that_changes_no_earlier_record_offers_nothing(string $action): void
    {
        $this->assertSame(['comparacion' => null, 'anterior' => null, 'motivo' => ''], self::changes($action, ['Saldo' => '10 → 5'], self::operation('crear'))->toArray());
    }

    /**
     * @return iterable<array{string}>
     */
    public static function actionsWithoutBefore(): iterable
    {
        yield ['crear'];
        yield ['exportar'];
        yield [''];
    }

    #[DataProvider('snapshotActions')]
    public function test_an_edit_is_compared_with_the_create_or_edit_before_it(string $previous, string $label): void
    {
        $changes = self::changes('editar', ['Valor total' => '15'], self::operation($previous))->toArray();

        $this->assertSame([['campo' => 'Valor total', 'antes' => '12', 'despues' => '15', 'cambio' => true]], $changes['comparacion']['campos']);
        $this->assertSame([['accion' => $label, 'fecha' => '18/11/2026 03:37PM'], ''], [$changes['anterior'], $changes['motivo']]);
    }

    /**
     * @return iterable<array{string, string}>
     */
    public static function snapshotActions(): iterable
    {
        yield ['crear', 'Crear'];
        yield ['editar', 'Editar'];
    }

    public function test_an_edit_without_a_usable_operation_before_it_says_why(): void
    {
        $edit = static fn (?OperacionRegistro $previous): string => self::changes('editar', ['Valor total' => '15'], $previous)->reason;

        $this->assertStringContainsString('no hay una operación anterior', $edit(null));
        $this->assertStringContainsString('no guardó cómo quedaron', $edit(self::operation('crear', [])));
        $this->assertStringContainsString('no guardó cómo quedaron', $edit(self::operation('anular')));
        $this->assertStringContainsString('no guardó cómo quedaron', $edit(self::operation('editar', ['Valor total' => '10 → 12'])));
    }

    public function test_a_function_nobody_reviewed_is_not_compared(): void
    {
        $changes = self::changes('editar', ['Valor' => '15'], self::operation('crear'), 'Bloqueo vigencia usuarios');

        $this->assertNull($changes->comparison);
        $this->assertStringContainsString('esta función no guarda', $changes->reason);
    }

    #[DataProvider('otherActions')]
    public function test_other_actions_are_compared_only_with_what_they_recorded(string $action): void
    {
        $snapshot = self::changes($action, ['Valor total' => '15'], self::operation('crear'));
        $this->assertNull($snapshot->comparison);
        $this->assertNotSame('', $snapshot->reason);

        $recorded = self::changes($action, ['Estado' => 'Activo → Anulado'], null)->toArray();
        $this->assertSame([['campo' => 'Estado', 'antes' => 'Activo', 'despues' => 'Anulado', 'cambio' => true]], $recorded['comparacion']['campos']);
        $this->assertNull($recorded['anterior']);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function otherActions(): iterable
    {
        yield ['anular'];
        yield ['reversar'];
        yield ['reflejar'];
        yield ['eliminar'];
    }

    /**
     * @param  array<string, string>  $header
     */
    private static function changes(string $action, array $header, ?OperacionRegistro $previous, string $function = self::FUNCTION): CambiosRegistro
    {
        return CambiosRegistro::of(self::operation($action, $header, $function), $previous);
    }

    /**
     * @param  array<string, string>  $header
     */
    private static function operation(string $action, array $header = ['Valor total' => '12'], string $function = self::FUNCTION): OperacionRegistro
    {
        $record = new RegistroAuditoria(1, 'Almacén', 'Registros', $function, $action, 'Ana', 'Almacenista', '32', '2026-11-18 15:37:00', '1.1.1.1', true);

        return new OperacionRegistro($record, self::detail($header), 5, 50);
    }

    /**
     * @param  array<string, string>  $header
     */
    private static function detail(array $header): DetalleAuditoria
    {
        return DetalleAuditoria::fromJson((new AuditDetail($header))->toJson());
    }
}
