<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CdpNomina;
use Modules\Presupuesto\Cdp\InvalidCdpNomina;
use Modules\Presupuesto\Cdp\ParteNominaCdp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CdpNominaTest extends TestCase
{
    private const array INPUT = ['request_id' => '7', 'date' => '10/12/2026', 'requested_by' => ' Talento humano ', 'purpose' => 'Nómina', 'sources' => '{"5-01-01-0":"1.2.1.0.00"}'];

    public function test_it_reads_the_form(): void
    {
        $cdp = CdpNomina::fromInput(self::INPUT);

        $this->assertSame([7, '2026-12-10', '2026', 'Talento humano', 'Nómina', ['5-01-01-0' => '1.2.1.0.00']], [$cdp->requestId, $cdp->date, $cdp->fiscalYear(), $cdp->requestedBy, $cdp->purpose, $cdp->sources]);
    }

    public function test_it_reads_the_lines_split_among_several_rubros(): void
    {
        $cdp = CdpNomina::fromInput([...self::INPUT, 'sources' => '{}', 'splits' => '{"5-01-01-0":[{"account":"2.1","source":"1.2","value":"600.50"},{"account":"2.2","source":"1.3","value":"399.50"}]}']);

        $this->assertSame([], $cdp->sources);
        $this->assertEquals(['5-01-01-0' => [new ParteNominaCdp('2.1', '1.2', 600.5), new ParteNominaCdp('2.2', '1.3', 399.5)]], $cdp->splits);
    }

    /**
     * @param  array<string, mixed>  $change
     */
    #[DataProvider('invalidInputs')]
    public function test_it_refuses_what_is_missing_or_does_not_fit(array $change, string $message): void
    {
        $this->expectException(InvalidCdpNomina::class);
        $this->expectExceptionMessage($message);

        CdpNomina::fromInput([...self::INPUT, ...$change]);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidInputs(): array
    {
        return [
            'sin solicitud' => [['request_id' => ''], 'la solicitud'],
            'solicitud no numérica' => [['request_id' => '7 OR 1'], 'la solicitud'],
            'sin fecha' => [['date' => ''], 'La fecha'],
            'fecha que no existe' => [['date' => '31/02/2026'], 'La fecha'],
            'sin solicitante' => [['requested_by' => '  '], 'quién solicita'],
            'solicitante largo' => [['requested_by' => str_repeat('a', 201)], 'quién solicita'],
            'sin objeto' => [['purpose' => ''], 'el objeto'],
            'objeto largo' => [['purpose' => str_repeat('ñ', 801)], 'el objeto'],
            'sin fuentes' => [['sources' => '{}'], 'la fuente'],
            'fuentes ilegibles' => [['sources' => 'x'], 'la fuente'],
            'reparto ilegible' => [['splits' => 'x'], 'la fuente'],
            'reparto sin partes' => [['splits' => '{"a":[]}'], 'Falta repartir'],
            'parte sin cuenta' => [['splits' => '{"a":[{"source":"1","value":"5"}]}'], 'Falta la cuenta'],
            'parte negativa' => [['splits' => '{"a":[{"account":"2","source":"1","value":"-5"}]}'], 'no es válido'],
            'parte en cero' => [['splits' => '{"a":[{"account":"2","source":"1","value":"0.00"}]}'], 'no es válido'],
            'parte con milésimas' => [['splits' => '{"a":[{"account":"2","source":"1","value":"5.001"}]}'], 'no es válido'],
        ];
    }
}
