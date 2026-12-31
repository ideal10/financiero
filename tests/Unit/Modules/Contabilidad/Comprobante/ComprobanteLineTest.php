<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ComprobanteLineTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_an_amount_is_written_as_it_is(float $amount, string $text): void
    {
        $line = ComprobanteLine::of('111005001', '900', '01', 'X', $amount, 0.0);

        $this->assertSame([$text, '0'], [$line->debit, $line->credit]);
    }

    /**
     * @return iterable<string, array{float, string}>
     */
    public static function amounts(): iterable
    {
        yield 'whole pesos that number_format() writes as 665000.0000000001' => [665000.0, '665000'];
        yield 'cents' => [0.25, '0.25'];
        yield 'the noise of a sum' => [0.1 + 0.2, '0.3'];
        yield 'negative zero' => [-0.0, '0'];
        yield 'negative' => [-1500.5, '-1500.5'];
    }

    /** The amounts are stored in DOUBLE columns: the text has to give back the same number. */
    public function test_whole_pesos_and_cents_keep_their_value(): void
    {
        $changed = [];
        for ($cents = 1; $cents < 100_000_000_000; $cents = (int) ($cents * 1.003) + 7) {
            foreach ([(float) $cents, (float) ($cents / 100)] as $amount) {
                if ((float) ComprobanteLine::of('1', '', '', '', $amount, 0.0)->debit !== $amount) {
                    $changed[] = $amount;
                }
            }
        }

        $this->assertSame([], $changed);
    }
}
