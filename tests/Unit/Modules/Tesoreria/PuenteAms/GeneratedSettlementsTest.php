<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PuenteAms;

use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Generated forgiveness, exonerations and exemptions: the principal of the
 * three taxes is booked on its two accounts, and the message's amount, which
 * has the interest too, is checked against the details.
 */
final class GeneratedSettlementsTest extends TestCase
{
    use GeneratesCases;
    use ThrowawayDatabase;

    private const array LABELS = [ContabilizacionLiquidacion::FORGIVENESS => 'Prescripcion', ContabilizacionLiquidacion::EXONERATION => 'Exoneracion', ContabilizacionLiquidacion::EXEMPTION => 'Exento'];

    /** Voucher type => tax => [account debited, account credited]. */
    private const array ACCOUNTS = [
        ContabilizacionLiquidacion::FORGIVENESS => ['property' => ['419510002', '130507002'], 'fire_department' => ['419548001', '130562002'], 'environmental' => ['991590001', '939015001']],
        ContabilizacionLiquidacion::EXONERATION => ['property' => ['419510003', '130507003'], 'fire_department' => ['419548003', '130562003'], 'environmental' => ['991590003', '939015003']],
        ContabilizacionLiquidacion::EXEMPTION => ['property' => ['419510004', '130507004'], 'fire_department' => ['419548004', '130562004'], 'environmental' => ['991590004', '939015004']],
    ];

    public function test_a_settlement_books_the_principal_of_each_tax(): void
    {
        $con = $this->chart();

        $this->eachCase(3000, $this->settlement(...), function (array $settlement) use ($con): void {
            $years = ContabilizacionLiquidacion::validate(new AmsRequest($settlement, contract: 1), 'consecutive');
            $lines = ContabilizacionLiquidacion::lines($con, $settlement['voucher_type'], $years, 'Label', $settlement['cadastral_code']);

            $this->assertSame($this->expected($settlement), $this->balances($lines));
            $this->assertSame(array_sum(array_column($lines, 'debit')), array_sum(array_column($lines, 'credit')));

            foreach ([$settlement['amount'] + 1, $settlement['amount'] - 1] as $amount) {
                try {
                    ContabilizacionLiquidacion::validate(new AmsRequest(['amount' => (string) $amount, ...array_diff_key($settlement, ['amount' => 0])], contract: 1), 'consecutive');
                    $this->fail('An amount a peso off was taken.');
                } catch (AmountMismatch|InvalidPayloadException $e) {
                    $this->assertSame($amount < 0 ? InvalidPayloadException::class : AmountMismatch::class, $e::class);
                }
            }
        });
    }

    public function test_what_is_saved_is_what_was_sent(): void
    {
        $con = $this->chart();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(100), valor_inicial VARCHAR(100), valor_final VARCHAR(100))');
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1001', '2000-01-01')");
        $consecutive = 0;

        $this->eachCase(150, $this->settlement(...), function (array $settlement) use ($con, &$consecutive): void {
            $expected = $this->expected($settlement);
            $type = $settlement['voucher_type'];
            $request = new AmsRequest([...$settlement, 'consecutive' => ++$consecutive], "settlement:{$consecutive}", 1);
            if ($expected === []) {
                $this->assertNothingToBook(static fn () => ContabilizacionLiquidacion::book($con, $request, 'consecutive', $type, self::LABELS[$type]));

                return;
            }
            $number = ContabilizacionLiquidacion::book($con, $request, 'consecutive', $type, self::LABELS[$type])->body['numerotipo'];

            $rows = $con->query("SELECT cuenta AS account, CAST(ROUND(valdebito * 100) AS SIGNED) AS debit, CAST(ROUND(valcredito * 100) AS SIGNED) AS credit FROM comprobante_det WHERE tipo_comp = {$type} AND numerotipo = {$number}")->fetch_all(MYSQLI_ASSOC);
            $this->assertSame($expected, $this->balances($rows));

            $value = array_sum(array_filter($expected, static fn (int $cents): bool => $cents > 0));
            $this->assertSame(
                [[(string) ($value / 100).'.00', (string) ($value / 100), (string) ($value / 100)]],
                $con->query("SELECT r.valor, c.total_debito, c.total_credito FROM ams_registro_contable r JOIN comprobante_cab c ON c.tipo_comp = {$type} AND c.numerotipo = {$number} WHERE r.documento = '{$consecutive}'")->fetch_all(MYSQLI_NUM),
            );
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function settlement(): array
    {
        $assessments = $this->assessments($this->random->getInt(2010, 2026));

        return [
            'consecutive' => 5, 'cadastral_code' => CubarralChart::URBAN, 'owner_identification' => '900', 'date' => '2026-12-30', 'user_document' => '1001',
            'voucher_type' => $this->random->pickArrayKeys(self::ACCOUNTS, 1)[0], 'amount' => (string) $this->totalOf($assessments), 'assessments' => $assessments,
        ];
    }

    /**
     * @param  array<string, mixed>  $settlement
     * @return array<string, int>
     */
    private function expected(array $settlement): array
    {
        $lines = [];
        foreach ($settlement['assessments'] as $assessment) {
            foreach ($assessment['details'] as $detail) {
                [$debited, $credited] = self::ACCOUNTS[$settlement['voucher_type']][$detail['type']] ?? ['', ''];
                if ($debited !== '') {
                    $lines[] = ['account' => $debited, 'debit' => $detail['net_value'].'00', 'credit' => 0];
                    $lines[] = ['account' => $credited, 'debit' => 0, 'credit' => $detail['net_value'].'00'];
                }
            }
        }

        return $this->balances($lines);
    }

    private function assertNothingToBook(callable $book): void
    {
        try {
            $book();
            $this->fail('A settlement with nothing to book was booked.');
        } catch (InvalidPayloadException $e) {
            $this->assertStringContainsString('no traen predial', $e->getMessage());
        }
    }

    private function chart(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createConceptAccountsTable($con);
        foreach (self::ACCOUNTS as $type => $taxes) {
            foreach ($taxes as $tax => [$debited, $credited]) {
                $concept = ContabilizacionLiquidacion::concepts($type)[$tax];
                $this->seedConceptAccount($con, $concept, $debited, true);
                $this->seedConceptAccount($con, $concept, $credited, false);
            }
        }

        return $con;
    }
}
