<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\BalancePrueba;

use Modules\Contabilidad\BalancePrueba\BalancePruebaRequest;
use Modules\Contabilidad\BalancePrueba\BalancePruebaSource;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BalancePruebaRequestTest extends TestCase
{
    public function test_it_reads_the_screens_filters(): void
    {
        $request = BalancePruebaRequest::fromInput([
            'nivel' => '3', 'fecha' => '2026-01-01', 'fecha2' => '2026-03-31', 'cuenta1' => '1', 'cuenta2' => '19',
            'centros' => '01, 02,', 'cierre' => '1', 'sin_reversion' => '0', 'origen' => 'entidad',
        ]);

        $criteria = $request->criteria;
        $this->assertSame([3, '2026-01-01', '2026-03-31', '1', '19', ['01', '02'], true, false], [
            $criteria->level, $criteria->dateFrom, $criteria->dateTo, $criteria->accountFrom, $criteria->accountTo,
            $criteria->costCenters, $criteria->includeClosing, $criteria->withoutReversals,
        ]);
        $this->assertSame([BalancePruebaSource::ENTITY, ''], [$request->source, $request->externalCode]);
    }

    public function test_cost_centers_apply_only_to_the_entitys_own_ledger(): void
    {
        $aggregate = BalancePruebaRequest::fromInput(['nivel' => '1', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'centros' => ['01'], 'origen' => 'agregado']);
        $external = BalancePruebaRequest::fromInput(['nivel' => '1', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'centros' => ['01'], 'origen' => 'externo', 'externo' => '18']);

        $this->assertSame([], $aggregate->criteria->costCenters);
        $this->assertSame([BalancePruebaSource::EXTERNAL, '18', []], [$external->source, $external->externalCode, $external->criteria->costCenters]);
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('wrongFilters')]
    public function test_it_refuses_wrong_filters(array $input, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        BalancePruebaRequest::fromInput($input + ['nivel' => '1', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31']);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function wrongFilters(): array
    {
        return [
            'before 2018' => [['fecha' => '2017-12-01'], 'Las fechas deben ser mayores del 2017.'],
            'not a date' => [['fecha2' => '31/01/2026'], 'Las fechas no son válidas.'],
            'reversed period' => [['fecha' => '2026-02-01'], 'La fecha inicial no puede ser mayor que la final.'],
            'no level' => [['nivel' => ''], 'Seleccione el nivel.'],
            'letters in an account' => [['cuenta1' => '11a'], 'Las cuentas solo llevan números.'],
            'unknown source' => [['origen' => 'otro'], 'El origen no es válido.'],
            'external without entity' => [['origen' => 'externo'], 'Seleccione la entidad externa.'],
        ];
    }

    public function test_an_unknown_source_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        BalancePruebaSource::resolve('otro');
    }
}
