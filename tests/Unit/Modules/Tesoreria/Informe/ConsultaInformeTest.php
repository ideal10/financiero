<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Informe;

use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\InformeTesoreria;
use Modules\Tesoreria\Informe\InvalidInforme;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConsultaInformeTest extends TestCase
{
    public function test_it_reads_the_filters_of_the_report(): void
    {
        $request = ConsultaInforme::fromInput(InformeTesoreria::Pagos, ['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31', 'tipo' => 'nomina', 'estado' => 'anulados', 'cuenta' => '123-45', 'tercero' => '900', 'texto' => 'papel', 'solo' => '1']);

        $this->assertEquals(new ConsultaInforme('2026-03-01', '2026-03-31', 'nomina', 'anulados', '123-45', '900', '', 'papel', true), $request);
        $this->assertTrue($request->isAnnulled());
        $this->assertSame('Clase: Egreso de nómina · Estado: Anulados y reversados · Cuenta: 123-45 · Tercero: 900 · Texto: papel · Solo con retenciones o descuentos', $request->heading(InformeTesoreria::Pagos)->filters);
    }

    public function test_it_ignores_what_the_report_does_not_use_and_unknown_choices(): void
    {
        $extra = ['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31', 'tipo' => "x' OR 1=1", 'estado' => 'todos', 'cuenta' => '1', 'tercero' => '2', 'concepto' => 'I-01', 'solo' => '1'];

        $this->assertEquals(new ConsultaInforme('2026-03-01', '2026-03-31'), ConsultaInforme::fromInput(InformeTesoreria::Predial, $extra));
        $this->assertSame('Ninguno', ConsultaInforme::fromInput(InformeTesoreria::Predial, $extra)->heading(InformeTesoreria::Predial)->filters);
        $payments = ConsultaInforme::fromInput(InformeTesoreria::Pagos, $extra);
        $this->assertSame(['', InformeTesoreria::ACTIVE, ''], [$payments->type, $payments->status, $payments->concept]);
    }

    public function test_the_bank_balances_only_ask_for_the_cut_off_date(): void
    {
        $request = ConsultaInforme::fromInput(InformeTesoreria::SaldosBancos, ['fecha_inicial' => '2027-01-01', 'fecha_final' => '2026-03-31']);

        $this->assertSame(['', '2026-03-31', 'activas'], [$request->from, $request->until, $request->status]);
        $this->expectExceptionMessage('La fecha de corte no es válida.');
        ConsultaInforme::fromInput(InformeTesoreria::SaldosBancos, []);
    }

    /**
     * @param  array<string, mixed>  $dates
     */
    #[DataProvider('invalidDates')]
    public function test_it_refuses_dates_that_are_not_a_period(array $dates, string $message): void
    {
        $this->expectException(InvalidInforme::class);
        $this->expectExceptionMessage($message);

        ConsultaInforme::fromInput(InformeTesoreria::Recaudos, $dates);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidDates(): iterable
    {
        yield 'sin fechas' => [[], 'La fecha inicial no es válida.'];
        yield 'inyección' => [['fecha_inicial' => "2026-01-01' OR '1'='1", 'fecha_final' => '2026-01-31'], 'La fecha inicial no es válida.'];
        yield 'arreglo' => [['fecha_inicial' => ['2026-01-01'], 'fecha_final' => '2026-01-31'], 'La fecha inicial no es válida.'];
        yield 'día que no existe' => [['fecha_inicial' => '2026-02-01', 'fecha_final' => '2026-02-30'], 'La fecha final no es válida.'];
        yield 'al revés' => [['fecha_inicial' => '2026-02-02', 'fecha_final' => '2026-02-01'], 'La fecha inicial no puede ser mayor que la final.'];
    }

    public function test_the_text_ignores_accents_and_case(): void
    {
        $request = new ConsultaInforme('2026-01-01', '2026-01-31', text: 'NOMINA');

        $this->assertTrue($request->hasText(7, 'Pago de nómina'));
        $this->assertFalse($request->hasText(7, 'Pago'));
    }

    public function test_every_report_is_in_one_option_only(): void
    {
        $listed = array_merge(...array_values(InformeTesoreria::byGroup(InformeTesoreria::tesoreria())), ...array_values(InformeTesoreria::byGroup(InformeTesoreria::retenciones())), ...array_values(InformeTesoreria::byGroup(InformeTesoreria::ica())));

        $this->assertCount(count(InformeTesoreria::cases()), $listed);
        $this->assertEqualsCanonicalizing(array_column(InformeTesoreria::cases(), 'value'), array_column($listed, 'value'));
    }
}
