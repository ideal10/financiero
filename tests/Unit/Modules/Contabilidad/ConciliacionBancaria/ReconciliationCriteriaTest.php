<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ReconciliationCriteria;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReconciliationCriteriaTest extends TestCase
{
    public function test_it_reads_the_screen_filters(): void
    {
        $criteria = ReconciliationCriteria::fromInput(['cuenta' => ' 111005001 ', 'fecha_inicial' => '2026-10-05', 'fecha_final' => '2026-10-20']);

        $this->assertSame(['111005001', '2026-10-05', '2026-10-20'], [$criteria->account, $criteria->dateFrom, $criteria->dateTo]);
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function invalidFilters(): array
    {
        return [
            'no account' => [['cuenta' => '', 'fecha_inicial' => '2026-10-01', 'fecha_final' => '2026-10-31']],
            'no start date' => [['cuenta' => '111005001', 'fecha_final' => '2026-10-31']],
            'no end date' => [['cuenta' => '111005001', 'fecha_inicial' => '2026-10-01', 'fecha_final' => '']],
            'not a date' => [['cuenta' => '111005001', 'fecha_inicial' => '01/10/2026', 'fecha_final' => '2026-10-31']],
            'not a day' => [['cuenta' => '111005001', 'fecha_inicial' => '2026-02-30', 'fecha_final' => '2026-10-31']],
            'an array' => [['cuenta' => ['111005001'], 'fecha_inicial' => '2026-10-01', 'fecha_final' => '2026-10-31']],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidFilters')]
    public function test_missing_or_invalid_filters_are_a_data_error(array $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Error de datos');

        ReconciliationCriteria::fromInput($input);
    }

    public function test_it_saves_for_the_whole_months_of_the_dates(): void
    {
        $this->assertSame(['2026-02-01', '2026-03-31'], (new ReconciliationCriteria('1', '2026-02-15', '2026-03-10'))->savedPeriod());
        $this->assertSame(['2024-02-01', '2024-02-29'], (new ReconciliationCriteria('1', '2024-02-01', '2024-02-29'))->savedPeriod());
    }
}
