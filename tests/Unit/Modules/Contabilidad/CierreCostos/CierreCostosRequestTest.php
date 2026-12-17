<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CierreCostos;

use Modules\Contabilidad\CierreCostos\CierreCostosCriteria;
use Modules\Contabilidad\CierreCostos\CierreCostosRequest;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CierreCostosRequestTest extends TestCase
{
    public function test_it_reads_the_fiscal_year_and_month(): void
    {
        $criteria = CierreCostosRequest::criteria(['vigencia' => ' 2025 ', 'mes' => '9']);

        $this->assertSame(['2025', 9, '09', '2025-09-01', '2025-09-30'], [$criteria->fiscalYear, $criteria->month, $criteria->period(), $criteria->firstDay(), $criteria->lastDay()]);
    }

    public function test_the_last_day_follows_the_month_and_leap_years(): void
    {
        $lastDays = array_map(fn (array $case): string => (new CierreCostosCriteria($case[0], $case[1]))->lastDay(), [['2024', 2], ['2025', 2], ['1900', 2], ['2000', 2], ['2025', 4], ['2025', 12]]);

        $this->assertSame(['2024-02-29', '2025-02-28', '1900-02-28', '2000-02-29', '2025-04-30', '2025-12-31'], $lastDays);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('wrongInput')]
    public function test_it_refuses_a_wrong_form(array $input, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        CierreCostosRequest::criteria($input);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function wrongInput(): array
    {
        return [
            'no fiscal year' => [['mes' => '3'], 'Debe ingresar Vigencia y Mes Inicial'],
            'no month' => [['vigencia' => '2025', 'mes' => ''], 'Debe ingresar Vigencia y Mes Inicial'],
            'a fiscal year that is not a year' => [['vigencia' => '25', 'mes' => '3'], 'La vigencia no es válida.'],
            'the legacy "Seleccione" month' => [['vigencia' => '2025', 'mes' => '-1'], 'El mes no es válido.'],
            'a thirteenth month' => [['vigencia' => '2025', 'mes' => '13'], 'El mes no es válido.'],
        ];
    }

    public function test_it_offers_the_users_fiscal_year_and_the_four_before_it(): void
    {
        $this->assertSame([2021, 2022, 2023, 2024, 2025], CierreCostosRequest::fiscalYears('2025'));
    }

    public function test_a_user_with_no_fiscal_year_is_offered_none(): void
    {
        $this->assertSame([], CierreCostosRequest::fiscalYears(''));
    }
}
