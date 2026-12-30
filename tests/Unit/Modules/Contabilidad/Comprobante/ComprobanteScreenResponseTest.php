<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\ConciliacionBancaria\CierreConciliacionRecord;
use Modules\Contabilidad\Comprobante\CabeceraComprobante;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteScreenResponse;
use App\Pagination;
use PHPUnit\Framework\TestCase;

/**
 * The JSON keeps the shape the voucher scripts read.
 */
final class ComprobanteScreenResponseTest extends TestCase
{
    public function test_a_voucher_has_the_legacy_keys_and_its_lines_show_names_after_codes(): void
    {
        $response = ComprobanteScreenResponse::voucher(
            new CabeceraComprobante('275', '5', '2021-12-31', 'SOPORTE', '1'),
            [
                new ComprobanteLine('135518001', '892000812', '02', 'RETENCION', '17366', '0', 'RETENCION ICA', 'MUNICIPIO', 'VENTAS'),
                new ComprobanteLine('9999', '5', '99', 'SIN NOMBRES', '0', '1234.5'),
            ],
            ['1', '275'],
            ['type' => '2005', 'number' => '275'],
            'N',
        );

        $this->assertSame([
            'status' => true,
            'arr_cabecera' => ['numerotipo' => '275', 'tipo_comp' => '5', 'fecha' => '2021-12-31', 'concepto' => 'SOPORTE', 'estado' => '1'],
            'arr_items' => [
                [
                    'numero_cuenta' => '135518001', 'documento' => '892000812', 'centro_costo' => '02', 'detalle' => 'RETENCION',
                    'valor_debito' => '17366', 'valor_credito' => '0',
                    'cuenta' => '135518001 - RETENCION ICA', 'tercero' => '892000812 - MUNICIPIO', 'nombre_centro_costo' => '02 - VENTAS',
                    'valor_debito_format' => '17,366.00', 'valor_credito_format' => '0.00',
                ],
                [
                    'numero_cuenta' => '9999', 'documento' => '5', 'centro_costo' => '99', 'detalle' => 'SIN NOMBRES',
                    'valor_debito' => '0', 'valor_credito' => '1234.5',
                    'cuenta' => '9999 - ', 'tercero' => '5 - ', 'nombre_centro_costo' => '99 - ',
                    'valor_debito_format' => '0.00', 'valor_credito_format' => '1,234.50',
                ],
            ],
            'consecutivos' => [['id' => '1'], ['id' => '275']],
            'rev_comprobante' => ['tipo_comp' => '2005', 'numerotipo' => '275'],
            'fijo' => 'N',
            'closed_reconciliation' => null,
        ], $response);
    }

    public function test_a_voucher_in_a_closed_reconciliation_tells_which_one(): void
    {
        $response = ComprobanteScreenResponse::voucher(
            new CabeceraComprobante('1', '5', '2026-10-05', '', '1'),
            [],
            [],
            null,
            'N',
            new CierreConciliacionRecord('111005001', '2026-10-01', '2026-10-31', 'ana', '2026-12-12 10:00:00'),
        );

        $this->assertSame(
            ['account' => '111005001', 'date_from' => '2026-10-01', 'date_to' => '2026-10-31', 'closed_by' => 'ana', 'closed_at' => '2026-12-12 10:00:00'],
            $response['closed_reconciliation'],
        );
    }

    public function test_a_voucher_with_no_reversal_answers_false_for_it(): void
    {
        $response = ComprobanteScreenResponse::voucher(new CabeceraComprobante('1', '16', '2024-01-01', '', '1'), [], [], null, null);

        $this->assertFalse($response['rev_comprobante']);
        $this->assertNull($response['fijo']);
    }

    public function test_a_typed_account_must_exist_and_be_auxiliary(): void
    {
        $this->assertSame(['status' => true, 'nombre' => 'CAJA'], ComprobanteScreenResponse::accountName(['name' => 'CAJA', 'type' => 'Auxiliar']));
        $this->assertSame(['status' => true, 'nombre' => 'CAJA'], ComprobanteScreenResponse::accountName(['name' => 'CAJA', 'type' => 'AUXILIAR']));
        $this->assertSame(['status' => false, 'msg' => 'Esta cuenta no es auxiliar'], ComprobanteScreenResponse::accountName(['name' => 'CAJA', 'type' => 'Mayor']));
        $this->assertSame(['status' => false, 'msg' => 'Esta cuenta no existe'], ComprobanteScreenResponse::accountName(null));
    }

    public function test_a_typed_third_party_must_exist(): void
    {
        $this->assertSame(['status' => true, 'nombre' => 'ANA PEREZ'], ComprobanteScreenResponse::thirdPartyName('ANA PEREZ'));
        $this->assertSame(['status' => false, 'msg' => 'Este tercero no existe'], ComprobanteScreenResponse::thirdPartyName(null));
    }

    public function test_the_search_options_and_types_keep_the_legacy_keys(): void
    {
        $this->assertSame(
            ['categorias' => [['id' => '1', 'nombre' => 'TESORERIA']], 'centro_costos' => [['id_cc' => '01', 'nombre' => 'CENTRAL']]],
            ComprobanteScreenResponse::searchOptions([['id' => '1', 'name' => 'TESORERIA']], [['code' => '01', 'name' => 'CENTRAL']]),
        );
        $this->assertSame(
            ['tipo_comprobantes' => [['codigo' => '16', 'nombre' => 'NOTA', 'fijo' => 'N']]],
            ComprobanteScreenResponse::types([['code' => '16', 'name' => 'NOTA', 'fixed' => 'N']]),
        );
    }

    public function test_picker_pages_carry_the_page_buttons(): void
    {
        $this->assertSame(
            ['data' => [['cuenta' => '1105', 'nombre' => 'CAJA', 'naturaleza' => 'DEBITO', 'tipo' => 'Mayor']], 'start_page' => 2, 'limit_page' => 10, 'total_pages' => 9, 'total_records' => 225],
            ComprobanteScreenResponse::accounts(['rows' => [['code' => '1105', 'name' => 'CAJA', 'nature' => 'DEBITO', 'type' => 'Mayor']], 'pagination' => new Pagination(225, 6, 25)]),
        );
        $this->assertSame(
            ['data' => [['cedulanit' => '1001', 'nombre' => 'ANA']], 'start_page' => 1, 'limit_page' => 2, 'total_pages' => 1, 'total_records' => 1],
            ComprobanteScreenResponse::thirdParties(['rows' => [['document' => '1001', 'name' => 'ANA']], 'pagination' => new Pagination(1, 1, 25)]),
        );
    }

    public function test_the_crear_form_options_have_the_legacy_keys(): void
    {
        $this->assertSame(
            ['tipo_comprobantes' => [['codigo' => '16', 'nombre' => 'NOTA']], 'centro_costos' => [['id_cc' => '01', 'nombre' => 'CENTRAL']]],
            ComprobanteScreenResponse::createOptions([['code' => '16', 'name' => 'NOTA']], [['code' => '01', 'name' => 'CENTRAL']]),
        );
    }

    public function test_a_created_voucher_tells_the_screen_where_to_find_it(): void
    {
        $this->assertSame(
            ['status' => true, 'msg' => 'Comprobante contable guardado con exito!', 'categoria' => '5', 'consecutivo' => '11'],
            ComprobanteScreenResponse::created(new CabeceraComprobante('11', '16', '2024-05-05', 'NUEVO', '1'), '5'),
        );
    }

    public function test_template_lines_are_table_rows_or_the_refusal(): void
    {
        $loaded = ComprobanteScreenResponse::templateLines([new ComprobanteLine('110505001', '1001', '01', 'PAGO', '10', '0', 'CAJA', 'ANA', 'CENTRAL')]);

        $this->assertTrue($loaded['status']);
        $this->assertSame('110505001 - CAJA', $loaded['data'][0]['cuenta']);
        $this->assertSame('10.00', $loaded['data'][0]['valor_debito_format']);
        $this->assertSame(['status' => false, 'msg' => 'No existe'], ComprobanteScreenResponse::templateLines('No existe'));
    }
}
