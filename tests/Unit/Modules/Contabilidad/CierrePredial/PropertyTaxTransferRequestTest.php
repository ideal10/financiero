<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CierrePredial;

use Modules\Contabilidad\CierrePredial\PropertyTaxTransferRequest;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PropertyTaxTransferRequestTest extends TestCase
{
    public function test_it_reads_the_fiscal_year_and_cost_center(): void
    {
        $criteria = PropertyTaxTransferRequest::criteria(['vigencia' => ' 2025 ', 'cc' => '01']);

        $this->assertSame(['2025', '01', '2025-01-01', '2025-12-31'], [$criteria->fiscalYear, $criteria->costCenter, $criteria->firstDay(), $criteria->lastDay()]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('wrongInput')]
    public function test_it_refuses_a_wrong_form(array $input, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        PropertyTaxTransferRequest::criteria($input);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function wrongInput(): array
    {
        return [
            'no fiscal year' => [['cc' => '01'], 'Se debe ingresar vigencia y Centro de Costos'],
            'no cost center' => [['vigencia' => '2025', 'cc' => ''], 'Se debe ingresar vigencia y Centro de Costos'],
            'a fiscal year that is not a year' => [['vigencia' => '25', 'cc' => '01'], 'La vigencia no es válida.'],
            'a cost center with other characters' => [['vigencia' => '2025', 'cc' => "01'"], 'El centro de costo no es válido.'],
        ];
    }

    public function test_it_offers_the_users_fiscal_year_and_the_two_before_it(): void
    {
        $this->assertSame([2023, 2024, 2025], PropertyTaxTransferRequest::fiscalYears('2025'));
    }

    public function test_a_user_with_no_fiscal_year_is_offered_none(): void
    {
        $this->assertSame([], PropertyTaxTransferRequest::fiscalYears(''));
    }
}
