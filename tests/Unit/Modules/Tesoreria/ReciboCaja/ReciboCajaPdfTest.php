<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Tesoreria\ReciboCaja\ReciboCajaDetail;
use Modules\Tesoreria\ReciboCaja\ReciboCajaLine;
use Modules\Tesoreria\ReciboCaja\ReciboCajaPdf;
use PHPUnit\Framework\TestCase;

final class ReciboCajaPdfTest extends TestCase
{
    public function test_a_receipt_fits_one_page_in_cash_by_bank_and_of_an_agreement(): void
    {
        $this->assertSame(1, $this->pdf()->render()->getNumPages());
        $this->assertSame(1, $this->pdf(mode: 'banco')->render()->getNumPages());
        $this->assertSame(1, $this->pdf(isAgreement: true)->render()->getNumPages());
        $this->assertSame(1, $this->pdf(lines: 0)->render()->getNumPages());
    }

    public function test_a_long_detail_flows_onto_more_pages(): void
    {
        $this->assertGreaterThan(1, $this->pdf(lines: 90)->render()->getNumPages());
    }

    public function test_an_annulled_or_reversed_one_carries_its_watermark(): void
    {
        $active = strlen($this->pdf()->render()->Output('', 'S'));

        foreach (['N', 'R'] as $status) {
            $this->assertGreaterThan(10000 + $active, strlen($this->pdf(status: $status)->render()->Output('', 'S')), $status);
        }
    }

    private function pdf(string $status = 'S', string $mode = 'caja', bool $isAgreement = false, int $lines = 2): ReciboCajaPdf
    {
        $receipt = new ReciboCajaDetail(
            '12',
            $isAgreement ? '1' : '3',
            $isAgreement,
            '40',
            '2026-03-10',
            '2026',
            $mode,
            '111005',
            '123-45',
            '123-45 - Cuenta Ahorros',
            'BANCO UNO',
            'Arriendo de marzo',
            '900',
            'ANA PEREZ',
            '1000',
            '2',
            '4',
            $status,
            '',
            'ana',
            array_fill(0, $lines, new ReciboCajaLine('07', 'ARRIENDOS', '500')),
            [],
            'Caja principal',
        );
        $images = dirname(__DIR__, 5).'/assets/img/';

        return new ReciboCajaPdf(new Issuer('Municipio', '1'), $receipt, 'mil pesos m/cte', null, 'jdoe', '10.0.0.1', ['N' => $images.'anulado.png', 'R' => $images.'reversado.png'], [new Signatory('LUIS GIL', 'TESORERO')]);
    }
}
