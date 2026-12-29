<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Contraloria;

use App\Audit\AuditContext;
use Modules\Contabilidad\BalancePrueba\BalancePruebaLine;
use Modules\Contabilidad\BalancePrueba\BalancePruebaResult;
use Modules\Contabilidad\Contraloria\Entidad;
use Modules\Contabilidad\Contraloria\FormatoF01\ClasificacionRecorder;
use Modules\Contabilidad\Contraloria\FormatoF01\ClasificacionRepository;
use Modules\Contabilidad\Contraloria\FormatoF01\FilaClasificacion;
use Modules\Contabilidad\Contraloria\FormatoF01\FiltrosF01;
use Modules\Contabilidad\Contraloria\FormatoF01\RedF01;
use Modules\Contabilidad\Contraloria\FormatoF01\TxtF01;
use Modules\Contabilidad\Contraloria\InvalidContraloria;
use PHPUnit\Framework\TestCase;

final class ClasificacionF01Test extends TestCase
{
    use ContraloriaTables;

    public function test_the_period_repeats_the_first_month_whatever_the_last_date_is(): void
    {
        $filters = FiltrosF01::fromInput(['fecha' => '2026-01-01', 'fecha2' => '2026-06-30', 'reglas' => '0']);

        $this->assertSame(['2026', '10101', false], [$filters->year(), $filters->period(), $filters->chipSigns]);
        $this->assertSame('FORMATO_2026_F01_AGR.csv', TxtF01::fileName($filters));
    }

    public function test_dates_must_be_real(): void
    {
        $this->expectException(InvalidContraloria::class);

        FiltrosF01::fromInput(['fecha' => '2026-02-31', 'fecha2' => '2026-06-30']);
    }

    public function test_only_central_administration_and_royalties_are_added_up(): void
    {
        $members = array_map(static fn (string $name): array => ['base' => $name, 'usuario' => '', 'nombre' => $name], ['Administración Central ', 'CONCEJO', 'Regalias']);

        $this->assertSame(['Administración Central ', 'Regalias'], array_column(RedF01::members($members), 'nombre'));
    }

    /** The two lines are the file cont-formatof01-agr-reg.php wrote for these amounts. */
    public function test_the_txt_is_the_legacy_file_byte_for_byte(): void
    {
        $rows = [
            new FilaClasificacion('1', 'ACTIVOS', '5', '1.5', '0', '6.5'),
            new FilaClasificacion('110501', 'CAJA PRINCIPAL', '5', '1.5', '0', '6.5'),
            new FilaClasificacion('240101', 'BIENES Y SERVICIOS', '0', '0', '0', '0'),
        ];

        $this->assertSame("110501;CAJA PRINCIPAL;5;2;0;7;0\r\n240101;BIENES Y SERVICIOS;0;0;0;0;0\r\n", TxtF01::build($rows, true));
    }

    public function test_chip_signs_change_the_balances_of_classes_2_to_4_and_non_current_ones_move_column(): void
    {
        $rows = [new FilaClasificacion('270101', 'PROVISIONES, LITIGIOS', '-100.4', '10', '0', '-90.4'), new FilaClasificacion('510101', 'SUELDOS', '3', '0', '0', '3')];

        $this->assertSame("270101;PROVISIONES, LITIGIOS;100;10;0;0;90;\r\n510101;SUELDOS;3;0;0;0;3;\r\n", TxtF01::build($rows, true));
        $this->assertSame("270101;PROVISIONES, LITIGIOS;-100;10;0;0;-90;\r\n510101;SUELDOS;3;0;0;0;3;\r\n", TxtF01::build($rows, false));
    }

    public function test_saving_replaces_the_year_and_period_and_audits_it(): void
    {
        $con = $this->contraloriaDatabase();
        $con->query("INSERT INTO chipcarga_det (entidad, vigencia, periodo, cuenta, saldoinicial, debitos, creditos, saldofinal, id_entidad) VALUES ('900', '2026', '10101', '130505', 1, 2, 3, 0, ''), ('900', '2026', '10103', '130505', 9, 9, 9, 9, '')");
        $con->query("INSERT INTO cuentasnicsp (cuenta, nombre) VALUES ('110501', 'CAJA, PRINCIPAL')");
        $filters = new FiltrosF01('2026-01-01', '2026-06-30');
        $recorder = new ClasificacionRecorder($this->throwawayConnection());
        $balance = new BalancePruebaResult([new BalancePruebaLine('110501', 'CAJA PRINCIPAL', 100.005, 20.0, 0.0, 120.005)], 6, 100.005, 20.0, 0.0, 120.005);

        $this->assertSame(1, $recorder->saved($filters));
        $recorder->save($filters, $balance, new Entidad('900', 'MUNICIPIO'), '2026-07-01', new AuditContext(1, 2, 3, '127.0.0.1', '2026-07-01 10:00:00'));

        $rows = (new ClasificacionRepository($con))->rows('2026', '10101');
        $this->assertSame(['110501', 'CAJA, PRINCIPAL', '100.01', '20'], [$rows[0]->code, $rows[0]->name, $rows[0]->opening, $rows[0]->debits]);
        $this->assertCount(1, $rows);
        $this->assertCount(1, (new ClasificacionRepository($con))->rows('2026', '10103'));
        $audit = $con->query('SELECT accion, consecutivo, detalle FROM auditoria')->fetch_assoc();
        $this->assertSame(['editar', '2026-10101'], [$audit['accion'], $audit['consecutivo']]);
        $this->assertStringContainsString('Eliminada|130505', $audit['detalle']);
        $this->assertStringContainsString('Agregada|110501|100.01', $audit['detalle']);
    }

    public function test_the_file_is_of_the_balance_asked_for_and_not_of_the_last_one_saved(): void
    {
        $con = $this->contraloriaDatabase();
        $con->query("INSERT INTO cuentasnicsp (cuenta, nombre) VALUES ('110501', 'CAJA, PRINCIPAL')");
        $con->query("INSERT INTO chipcarga_det (entidad, vigencia, periodo, cuenta, saldoinicial, debitos, creditos, saldofinal, id_entidad) VALUES ('900', '2026', '10101', '110501', 9, 9, 9, 9, '')");
        $repository = new ClasificacionRepository($con);
        $balance = new BalancePruebaResult([new BalancePruebaLine('110501', 'CAJA PRINCIPAL', 100.0, 20.0, 0.0, 120.0), new BalancePruebaLine('11', 'EFECTIVO', 100.005, 20.0, 0.0, 120.005)], 6, 100.0, 20.0, 0.0, 120.0);

        $rows = $repository->ofBalance($balance);

        $this->assertSame([['11', '100.01'], ['110501', '100']], array_map(static fn (FilaClasificacion $row): array => [$row->code, $row->opening], $rows));
        $this->assertSame("110501;CAJA, PRINCIPAL;100;20;0;120;0\r\n", TxtF01::build($rows, true));
        // The file does not touch what was saved.
        $this->assertSame('9', $repository->rows('2026', '10101')[0]->opening);
    }

    public function test_an_empty_balance_does_not_erase_the_period(): void
    {
        $this->contraloriaDatabase();

        $this->expectException(InvalidContraloria::class);
        (new ClasificacionRecorder($this->throwawayConnection()))->save(new FiltrosF01('2026-01-01', '2026-06-30'), new BalancePruebaResult([], 6, 0, 0, 0, 0), new Entidad(), '2026-07-01', new AuditContext(1, 2, 3, '', '2026-07-01 10:00:00'));
    }
}
