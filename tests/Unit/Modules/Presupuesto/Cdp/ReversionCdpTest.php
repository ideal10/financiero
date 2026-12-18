<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\InvalidCdpBasico;
use Modules\Presupuesto\Cdp\ReversionCdp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReversionCdpTest extends TestCase
{
    public function test_it_reads_the_posted_reversal(): void
    {
        $reversal = ReversionCdp::fromInput(['movement_type' => '402', 'date' => '01/06/2026', 'cdp' => '5', 'description' => 'Libera ', 'values' => '{"11":"100.5","12":"0"}']);

        $this->assertSame(['402', '2026-06-01', '2026', 5, 'Libera '], [$reversal->movementType, $reversal->date, $reversal->fiscalYear(), $reversal->cdpNumber, $reversal->description]);
        $this->assertSame([11 => 100.5, 12 => 0.0], $reversal->values);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('incompleteReversals')]
    public function test_an_incomplete_reversal_is_refused(array $input): void
    {
        $this->expectException(InvalidCdpBasico::class);
        $this->expectExceptionMessage(ReversionCdp::MISSING_DATA);

        ReversionCdp::fromInput([...['movement_type' => '401', 'date' => '01/06/2026', 'cdp' => '5', 'description' => 'Libera', 'values' => ['1' => '10']], ...$input]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function incompleteReversals(): iterable
    {
        yield 'a creation' => [['movement_type' => '201']];
        yield 'no date' => [['date' => '']];
        yield 'no cdp' => [['cdp' => '']];
        yield 'a cdp that is not a number' => [['cdp' => "5' OR '1'='1"]];
        yield 'no description' => [['description' => ' ']];
        yield 'no values' => [['values' => []]];
        yield 'a value that is not a number' => [['values' => ['1' => 'diez']]];
    }
}
