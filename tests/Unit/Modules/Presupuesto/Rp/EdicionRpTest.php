<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\EdicionRp;
use Modules\Presupuesto\Rp\InvalidRpBasico;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EdicionRpTest extends TestCase
{
    public function test_it_reads_the_form_trimming_all_but_the_purpose(): void
    {
        $edit = EdicionRp::fromInput(self::form(['contract' => ' OC-12 ', 'purpose' => ' Papelería ']));

        $this->assertEquals(new EdicionRp('2026', 4, '402', '2026-03-06', 'OC-12', '1006', ' Papelería ', '900123', '123456'), $edit);
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('incompleteForms')]
    public function test_the_date_movement_third_party_and_bank_account_are_required(array $input): void
    {
        $this->expectExceptionObject(new InvalidRpBasico(EdicionRp::MISSING_DATA));

        EdicionRp::fromInput(self::form($input));
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function incompleteForms(): array
    {
        return [
            'no date' => [['date' => '']],
            'a date not d/m/Y' => [['date' => '2026-03-06']],
            'another movement' => [['movement_type' => '301']],
            'no rp' => [['rp' => 'x']],
            'no third party' => [['third_party' => ' ']],
            'no bank account' => [['bank_account' => '']],
        ];
    }

    /**
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    private static function form(array $input = []): array
    {
        return [
            'fiscal_year' => '2026', 'rp' => '4', 'movement_type' => '402', 'date' => '06/03/2026', 'contract' => 'OC-12',
            'supervisor' => '1006', 'purpose' => 'Papelería', 'third_party' => '900123', 'bank_account' => '123456', ...$input,
        ];
    }
}
