<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\LibroDiario;

use Modules\Contabilidad\LibroDiario\GeneralJournalCriteria;
use Modules\Contabilidad\LibroDiario\GeneralJournalOrder;
use Modules\Contabilidad\LibroDiario\GeneralJournalRequest;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GeneralJournalRequestTest extends TestCase
{
    public function test_it_reads_the_legacy_field_names(): void
    {
        $this->assertEquals(
            new GeneralJournalCriteria(2026, 3, GeneralJournalOrder::ByAccount, true),
            GeneralJournalRequest::criteria(['anio' => '2026', 'periodo1' => '3', 'orden' => '3', 'resumido' => '1']),
        );
        $this->assertFalse(GeneralJournalRequest::criteria(['anio' => '2026', 'periodo1' => '12', 'orden' => '1'])->summarized);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function wrongFilters(): array
    {
        return [
            'no month' => [['anio' => '2026', 'periodo1' => '-1', 'orden' => '1'], 'Seleccione el mes.'],
            'no year' => [['anio' => '-1', 'periodo1' => '3', 'orden' => '1'], 'Seleccione el año.'],
            'unknown order' => [['anio' => '2026', 'periodo1' => '3', 'orden' => '4'], 'Seleccione el orden.'],
            'no order' => [['anio' => '2026', 'periodo1' => '3'], 'Seleccione el orden.'],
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

        GeneralJournalRequest::criteria($input);
    }

    public function test_the_criteria_cover_the_whole_month(): void
    {
        $criteria = new GeneralJournalCriteria(2025, 2);

        $this->assertSame(['2025-02-01', '2025-02-28'], [$criteria->dateFrom(), $criteria->dateTo()]);
    }
}
