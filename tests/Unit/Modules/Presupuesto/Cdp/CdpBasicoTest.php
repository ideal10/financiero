<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CdpBasico;
use Modules\Presupuesto\Cdp\InvalidCdpBasico;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CdpBasicoTest extends TestCase
{
    public function test_it_reads_the_posted_cdp_and_its_lines(): void
    {
        $cdp = CdpBasico::fromInput([
            'date' => '15/03/2026',
            'requested_by' => ' Hacienda ',
            'purpose' => 'Compra ',
            'lines' => json_encode([self::line(['value' => '600.5']), self::line(['expense_type' => '3', 'project' => '2026001', 'program' => '190101', 'value' => '99.5', 'cpc' => ''])]),
        ]);

        $this->assertSame(['2026-03-15', '2026', ' Hacienda ', 'Compra '], [$cdp->date, $cdp->fiscalYear(), $cdp->requestedBy, $cdp->purpose]);
        $this->assertSame(700.0, $cdp->total());
        $this->assertSame([' 2.1.1 ', '2.1.1'], [self::line()['account'], $cdp->lines[0]->account]);
        $this->assertFalse($cdp->lines[0]->isInvestment());
        $this->assertTrue($cdp->lines[1]->isInvestment());
        $this->assertSame('', $cdp->lines[1]->balanceFilters('2026')->account);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('incompleteCdps')]
    public function test_an_incomplete_cdp_is_refused(array $input): void
    {
        $this->expectException(InvalidCdpBasico::class);
        $this->expectExceptionMessage(CdpBasico::MISSING_DATA);

        CdpBasico::fromInput([...['date' => '15/03/2026', 'purpose' => 'Compra', 'lines' => [self::line()]], ...$input]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function incompleteCdps(): iterable
    {
        yield 'no date' => [['date' => '']];
        yield 'not a date' => [['date' => '31/02/2026']];
        yield 'another format' => [['date' => '2026-03-15']];
        yield 'no purpose' => [['purpose' => '  ']];
        yield 'no lines' => [['lines' => []]];
        yield 'lines that are not a list' => [['lines' => 'x']];
    }

    /**
     * @param  array<string, string>  $line
     */
    #[DataProvider('incompleteLines')]
    public function test_an_incomplete_line_is_refused_with_the_screens_message(array $line, string $message): void
    {
        $this->expectException(InvalidCdpBasico::class);
        $this->expectExceptionMessage($message);

        CdpBasico::fromInput(['date' => '15/03/2026', 'purpose' => 'Compra', 'lines' => [self::line($line)]]);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function incompleteLines(): iterable
    {
        yield 'expense type' => [['expense_type' => ''], 'Falta escoger el tipo de gasto.'];
        yield 'section' => [['budget_section' => ''], 'Falta escoger la sección presupuestal.'];
        yield 'payment method' => [['payment_method' => ''], 'Falta escoger el medio de pago.'];
        yield 'validity' => [['expense_validity' => ''], 'Falta escoger la vigencia del gasto.'];
        yield 'account' => [['account' => ''], 'Falta escoger la cuenta presupuestal CCPET.'];
        yield 'source' => [['source' => ''], 'Falta escoger la fuente.'];
        yield 'zero value' => [['value' => '0'], 'Falta digitar el valor.'];
        yield 'text value' => [['value' => 'mil'], 'Falta digitar el valor.'];
        yield 'project' => [['expense_type' => '3', 'program' => '190101'], 'Falta escoger el proyecto de inversión.'];
        yield 'program' => [['expense_type' => '3', 'project' => '2026001'], 'Falta escoger el indicador programático MGA.'];
        yield 'divipola' => [['divipola' => ''], 'Falta escoger el código DIVIPOLA.'];
        yield 'chip' => [['chip' => ''], 'Falta escoger el código CHIP.'];
    }

    public function test_lines_differing_only_in_divipola_chip_or_value_are_repeated(): void
    {
        $this->expectException(InvalidCdpBasico::class);
        $this->expectExceptionMessage(CdpBasico::DUPLICATE_LINE);

        CdpBasico::fromInput(['date' => '15/03/2026', 'purpose' => 'Compra', 'lines' => [self::line(), self::line(['divipola' => '1', 'chip' => '2', 'value' => '5'])]]);
    }

    public function test_lines_with_another_cpc_are_not_repeated(): void
    {
        $cdp = CdpBasico::fromInput(['date' => '15/03/2026', 'purpose' => 'Compra', 'lines' => [self::line(), self::line(['cpc' => '3215402'])]]);

        $this->assertCount(2, $cdp->lines);
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    private static function line(array $values = []): array
    {
        return [
            'expense_type' => '1', 'budget_section' => '16', 'payment_method' => 'CSF', 'expense_validity' => '1', 'account' => ' 2.1.1 ',
            'source' => '1.2.1', 'value' => '100', 'cpc' => '3215401', 'divipola' => '50223', 'chip' => '210150223', ...$values,
        ];
    }
}
