<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use App\Pdf\Issuer;
use Modules\Tesoreria\CambioBanco\CambioBancoSpreadsheet;
use Modules\Tesoreria\CambioBanco\CambioRegistrado;
use Modules\Tesoreria\CambioBanco\CuentaDestino;
use Modules\Tesoreria\CambioBanco\DocumentoBancoSearch;
use Modules\Tesoreria\CambioBanco\HistorialSearch;
use Modules\Tesoreria\CambioBanco\InvalidCambioBanco;
use Modules\Tesoreria\CambioBanco\SolicitudCambio;
use Modules\Tesoreria\CambioBanco\TipoDocumento;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CambioBancoValuesTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, string>, bool, string}>
     */
    public static function refusedInputs(): iterable
    {
        yield 'sin forma' => [['forma' => 'caja'], true, 'Seleccione la forma de pago.'];
        yield 'sin cuenta' => [['cuenta' => ''], false, 'Seleccione la cuenta bancaria.'];
        yield 'cheque sin número' => [['forma' => 'cheque', 'referencia' => ' '], true, 'Escriba el número del cheque.'];
        yield 'número largo' => [['referencia' => str_repeat('9', 31)], true, 'El número del cheque o de la transferencia es demasiado largo.'];
        yield 'sin causa' => [['causa' => '  '], false, 'Escriba la causa del cambio.'];
        yield 'causa larga' => [['causa' => str_repeat('ñ', 401)], false, 'La causa del cambio es demasiado larga.'];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('refusedInputs')]
    public function test_what_is_missing_is_refused(array $input, bool $isPayment, string $message): void
    {
        $this->expectExceptionObject(new InvalidCambioBanco($message));

        SolicitudCambio::fromInput([...self::input(), ...$input], $isPayment);
    }

    public function test_a_collection_ignores_the_payment_fields(): void
    {
        $request = SolicitudCambio::fromInput(self::input(), false);

        $this->assertSame([5, '111017', '', ''], [$request->number, $request->account, $request->method, $request->reference]);
    }

    public function test_every_type_has_its_own_name_and_audit_and_writes_the_account(): void
    {
        $request = SolicitudCambio::fromInput(self::input(), true);
        $account = new CuentaDestino('800', 'BANCO', '111017', '999');
        foreach (TipoDocumento::cases() as $type) {
            $this->assertNotSame([], array_intersect(['111017', '999'], $type->columns($request, $account)), $type->value);
        }
        $names = array_map(static fn (TipoDocumento $type): string => $type->ficha()->auditFunction, TipoDocumento::cases());
        $this->assertSame($names, array_unique($names));
    }

    public function test_the_spreadsheets(): void
    {
        $issuer = new Issuer('MUNICIPIO', '800');
        $row = ['number' => 1, 'date' => '2026-03-10', 'related' => '50', 'third_party' => '900', 'third_party_name' => 'ANA', 'concept' => 'PAGO', 'account_number' => '678', 'bank_name' => 'AGRARIO', 'value' => 100.0, 'changes' => 1, 'status' => 'cambiado', 'status_label' => '1 de 3 cambios'];
        $documents = CambioBancoSpreadsheet::documents($issuer, TipoDocumento::Egreso, DocumentoBancoSearch::fromInput(['texto' => 'ana']), [$row, ['status' => 'inactivo', 'value' => 900.0] + $row], '27/12/2026 10:30');
        $text = json_encode($documents->getActiveSheet()->toArray(), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Buscar: ana', $text);
        $this->assertStringContainsString('TOTAL ACTIVOS: 1', $text);
        $this->assertStringContainsString('Obligación', $text);

        $change = new CambioRegistrado(TipoDocumento::Egreso, 1, 2, '2026-03-12 08:05:00', 'ANA', 'ERROR', '111006', '111017', '678', '999', 'cheque', 'transferencia', '9', '80');
        $text = json_encode(CambioBancoSpreadsheet::history($issuer, new HistorialSearch(type: TipoDocumento::Egreso), [$change], '27/12/2026 10:30')->getActiveSheet()->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        foreach (['12/03/2026 08:05', 'Cheque 9', 'Transferencia 80', 'Tipo: Egresos', '1 cambio de banco'] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
    }

    /**
     * @return array<string, string>
     */
    private static function input(): array
    {
        return ['documento' => '5', 'cuenta' => '111017', 'forma' => 'transferencia', 'referencia' => '77', 'causa' => 'ERROR'];
    }
}
