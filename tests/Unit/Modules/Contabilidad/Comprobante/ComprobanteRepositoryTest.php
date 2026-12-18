<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\CabeceraComprobante;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteNames;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteRepository;
use PHPUnit\Framework\TestCase;

/**
 * The repository reads vouchers as the legacy ComprobanteModel read them.
 */
final class ComprobanteRepositoryTest extends TestCase
{
    use VoucherDatabase;

    public function test_it_lists_the_active_categories(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO categoria_compro (id, nombre, estado) VALUES (1, 'TESORERIA', 'S'), (2, 'NOMINA', 'N'), (5, 'CONTABILIDAD', 'S')");

        $this->assertSame(
            [['id' => '1', 'name' => 'TESORERIA'], ['id' => '5', 'name' => 'CONTABILIDAD']],
            (new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con)))->categories(),
        );
    }

    public function test_it_lists_the_active_types_of_a_category_in_numeric_code_order(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES
            ('NOTA 10', 'S', '10', 'N', '5', 1), ('NOTA 9', 'S', '9', 'N', '5', 1), ('INACTIVA', 'N', '8', 'N', '5', 1), ('EGRESO', 'S', '6', 'S', '1', 1)");
        $repository = new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con));

        $this->assertSame(
            [['code' => '9', 'name' => 'NOTA 9', 'fixed' => 'N'], ['code' => '10', 'name' => 'NOTA 10', 'fixed' => 'N']],
            $repository->types('5'),
        );
        $this->assertSame(['6', '9', '10'], array_column($repository->types(''), 'code'));
    }

    public function test_the_crear_screen_lists_the_active_types_made_by_hand(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES
            ('NOTA 10', 'S', '10', 'N', '5', 1), ('NOTA 9', 'S', '9', 'N', '5', 1), ('INACTIVA', 'N', '8', 'N', '5', 1), ('EGRESO', 'S', '6', 'S', '1', 1)");

        $this->assertSame([['code' => '9', 'name' => 'NOTA 9'], ['code' => '10', 'name' => 'NOTA 10']], (new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con)))->creatableTypes());
    }

    public function test_it_reads_the_category_of_a_type(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES ('NOTA', 'S', '16', 'N', '5', 1)");
        $repository = new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con));

        $this->assertSame('5', $repository->category('16'));
        $this->assertNull($repository->category('17'));
    }

    public function test_the_next_number_follows_the_highest_of_the_type(): void
    {
        $con = $this->voucherDatabase();
        foreach ([9, 100, 10] as $number) {
            $this->seedVoucher($con, 16, $number);
        }
        $repository = new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con));

        $this->assertSame('101', $repository->nextNumber('16'));
        $this->assertSame('1', $repository->nextNumber('17'));
    }

    public function test_the_fixed_flag_compares_the_code_as_a_number(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES ('EGRESO', 'S', '06', 'S', '1', 1)");
        $repository = new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con));

        $this->assertSame('S', $repository->fixedFlag('6'));
        $this->assertNull($repository->fixedFlag('7'));
    }

    public function test_it_reads_a_voucher_by_number_or_the_last_one_of_its_type(): void
    {
        $con = $this->voucherDatabase();
        $this->seedVoucher($con, 16, 9, '2024-01-05', 'NUEVE');
        $this->seedVoucher($con, 16, 10, '2024-01-06', 'DIEZ', '0');
        $this->seedVoucher($con, 17, 50);
        $repository = new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con));

        $this->assertEquals(new CabeceraComprobante('9', '16', '2024-01-05', 'NUEVE', '1'), $repository->header('16', '9'));
        $this->assertEquals(new CabeceraComprobante('10', '16', '2024-01-06', 'DIEZ', '0'), $repository->header('16'));
        $this->assertNull($repository->header('16', '11'));
        $this->assertNull($repository->header('18'));
    }

    public function test_the_reversal_has_the_type_plus_2000_and_the_same_number(): void
    {
        $con = $this->voucherDatabase();
        $this->seedVoucher($con, 2016, 9);
        $repository = new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con));

        $this->assertSame(['type' => '2016', 'number' => '9'], $repository->reversal('16', '9'));
        $this->assertNull($repository->reversal('16', '10'));
    }

    public function test_lines_keep_every_digit_of_their_amounts_and_carry_their_names(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO cuentasnicsp VALUES ('110505001', 'CAJA PRINCIPAL', 'DEBITO', 'N', 'N', 'Auxiliar', 'N')");
        $con->query("INSERT INTO terceros (nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit) VALUES ('ANA', '', 'PEREZ', '', '', '1001')");
        $con->query("INSERT INTO centrocosto VALUES ('01', 'CENTRAL', 'N')");
        $this->seedLine($con, 16, 9, '110505001', '1001', '01', '123456789012.34567', '0');
        $this->seedLine($con, 16, 9, '2405', '999', '99', '0', '17366');
        $this->seedLine($con, 16, 10, '110505001', '1001', '01', '1', '0');

        $this->assertEquals([
            new ComprobanteLine('110505001', '1001', '01', 'DETALLE', '123456789012.34567', '0', 'CAJA PRINCIPAL', 'ANA PEREZ', 'CENTRAL'),
            new ComprobanteLine('2405', '999', '99', 'DETALLE', '0', '17366'),
        ], (new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con)))->lines('16', '9', new ComprobanteNames($this->throwawayConnection())));
    }

    public function test_numbers_are_in_numeric_order(): void
    {
        $con = $this->voucherDatabase();
        foreach ([10, 9, 100, 1] as $number) {
            $this->seedVoucher($con, 16, $number);
        }
        $this->seedVoucher($con, 17, 5);

        $this->assertSame(['1', '9', '10', '100'], (new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con)))->numbers('16'));
    }
}
