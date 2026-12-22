<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\InvalidRpBasico;
use Modules\Presupuesto\Rp\ReversionRp;
use Modules\Presupuesto\Rp\RpBasico;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RpBasicoTest extends TestCase
{
    private const array INPUT = [
        'date' => '15/03/2026', 'cdp' => '10', 'contract' => ' OC-12 ', 'third_party' => '900123', 'bank_account' => '123456',
        'purpose' => 'Compra de papelería', 'contract_registration' => '',
        'lines' => '{"1":{"value":"600"},"2":{"value":"300","cpcs":{"83111":"200","83112":"100"}},"3":{"value":""}}',
    ];

    public function test_it_reads_the_form_with_the_lines_as_json(): void
    {
        $rp = RpBasico::fromInput(self::INPUT);

        $this->assertSame(['2026-03-15', '2026', 10, 'OC-12', null], [$rp->date, $rp->fiscalYear(), $rp->cdpNumber, $rp->contract, $rp->contractRegistration]);
        $this->assertSame(
            [[1, 600.0, []], [2, 300.0, ['83111' => 200.0, '83112' => 100.0]], [3, 0.0, []]],
            array_map(static fn ($line): array => [$line->cdpLineId, $line->value, $line->cpcs], $rp->lines),
        );
        $this->assertSame(44, RpBasico::fromInput([...self::INPUT, 'contract_registration' => '44'])->contractRegistration);
    }

    public function test_it_reads_the_contract_value_seen_and_whether_its_difference_was_accepted(): void
    {
        $plain = RpBasico::fromInput(self::INPUT);
        $accepted = RpBasico::fromInput([...self::INPUT, 'contract_value' => '900.5', 'difference_accepted' => '1']);

        $this->assertSame([null, false], [$plain->contractValue, $plain->differenceAccepted]);
        $this->assertSame([900.5, true], [$accepted->contractValue, $accepted->differenceAccepted]);
    }

    /**
     * @param  array<string, string>  $override
     */
    #[DataProvider('incomplete')]
    public function test_a_form_missing_data_is_refused(array $override): void
    {
        $this->expectExceptionObject(new InvalidRpBasico(RpBasico::MISSING_DATA));

        RpBasico::fromInput([...self::INPUT, ...$override]);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function incomplete(): array
    {
        return [
            'no date' => [['date' => '']],
            'impossible date' => [['date' => '31/02/2026']],
            'no cdp' => [['cdp' => 'x']],
            'no contract' => [['contract' => ' ']],
            'no third party' => [['third_party' => '']],
            'no bank account' => [['bank_account' => '']],
            'no purpose' => [['purpose' => '']],
            'bad registration' => [['contract_registration' => 'abc']],
            'no lines' => [['lines' => '{}']],
            'bad value' => [['lines' => '{"1":{"value":"seis"}}']],
        ];
    }

    public function test_a_total_reversal_ignores_values_and_a_partial_one_needs_them(): void
    {
        $input = ['movement_type' => '401', 'date' => '01/04/2026', 'rp' => '8', 'description' => 'Anulación', 'values' => '{"5":"100"}'];

        $total = ReversionRp::fromInput($input);
        $partial = ReversionRp::fromInput([...$input, 'movement_type' => '402']);

        $this->assertSame([true, [], '2026'], [$total->isTotal(), $total->values, $total->fiscalYear()]);
        $this->assertSame([false, [5 => 100.0]], [$partial->isTotal(), $partial->values]);
        foreach ([['movement_type' => '201'], ['movement_type' => '402', 'values' => '{}'], ['description' => ''], ['rp' => ''], ['values' => '{"5":"x"}', 'movement_type' => '402']] as $override) {
            try {
                ReversionRp::fromInput([...$input, ...$override]);
                $this->fail('Accepted '.json_encode($override));
            } catch (InvalidRpBasico $e) {
                $this->assertSame(ReversionRp::MISSING_DATA, $e->getMessage());
            }
        }
    }
}
