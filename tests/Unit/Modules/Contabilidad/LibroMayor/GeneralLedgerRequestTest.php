<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\LibroMayor;

use Modules\Contabilidad\LibroMayor\GeneralLedgerCriteria;
use Modules\Contabilidad\LibroMayor\GeneralLedgerRequest;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GeneralLedgerRequestTest extends TestCase
{
    public function test_it_reads_the_legacy_field_names(): void
    {
        $criteria = GeneralLedgerRequest::criteria(['nivel' => '5', 'anio' => '2026', 'periodo1' => '03', 'cc' => '01', 'consolidado' => '1', 'cierre' => '1']);

        $this->assertEquals(new GeneralLedgerCriteria(5, 2026, 3, '01', true, true), $criteria);
        $this->assertSame('', $criteria->costCenterFilter());
    }

    public function test_the_options_are_off_unless_posted_as_1(): void
    {
        $criteria = GeneralLedgerRequest::criteria(['nivel' => '2', 'anio' => '2025', 'periodo1' => '12']);

        $this->assertSame([false, false, ''], [$criteria->consolidated, $criteria->includeClosing, $criteria->costCenterFilter()]);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function wrongFilters(): array
    {
        return [
            'no level' => [['anio' => '2026', 'periodo1' => '3'], 'Seleccione el nivel.'],
            'no month' => [['nivel' => '5', 'anio' => '2026', 'periodo1' => '-1'], 'Seleccione el mes.'],
            'month 13' => [['nivel' => '5', 'anio' => '2026', 'periodo1' => '13'], 'Seleccione el mes.'],
            'no year' => [['nivel' => '5', 'anio' => '-1', 'periodo1' => '3'], 'Seleccione el año.'],
            'cost center' => [['nivel' => '5', 'anio' => '2026', 'periodo1' => '3', 'cc' => "01' OR 1"], 'El centro de costo no es válido.'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('wrongFilters')]
    public function test_it_refuses_wrong_filters(array $input, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        GeneralLedgerRequest::criteria($input);
    }

    public function test_the_criteria_cover_the_whole_month(): void
    {
        $criteria = new GeneralLedgerCriteria(5, 2024, 2);

        $this->assertSame(['2024-02-01', '2024-02-29', '2024-01-31'], [$criteria->dateFrom(), $criteria->dateTo(), $criteria->dayBefore()]);
    }
}
