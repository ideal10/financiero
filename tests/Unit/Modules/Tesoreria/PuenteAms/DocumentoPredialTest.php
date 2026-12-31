<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PuenteAms;

use App\Http\AmsFailure;
use App\Http\AmsRequest;
use App\Money\Cents;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\FakesAmsAnswers;

/**
 * A property tax document as AMS sends it, and what each year of it pays.
 */
final class DocumentoPredialTest extends TestCase
{
    use FakesAmsAnswers;

    public function test_the_answer_of_the_contract_is_read_and_allocated_as_its_receipt_says(): void
    {
        $document = DocumentoPredial::fromAnswer(self::answer());

        $this->assertSame(
            [1201, 'invoice', 'open', '010000010001000', '900000001', '2026-12-30', 1, 1, 27000000],
            [$document->consecutive, $document->type, $document->state, $document->cadastralCode, $document->payer, $document->issuedAt, $document->ownerOrder, $document->ownerTotal, $document->total],
        );
        $this->assertSame(
            self::contractExample('payment_receipt')['request']['allocation'],
            array_map(static fn (array $part): array => [...$part, 'amount' => Cents::toString($part['amount'])], $document->allocation()),
        );
    }

    public function test_what_is_sent_for_the_copy_is_the_same_document(): void
    {
        $document = DocumentoPredial::fromSync(new AmsRequest(self::contractExample('invoice_sync')['request'], contract: 1));
        $answer = DocumentoPredial::fromAnswer(self::answer());

        $this->assertSame($answer->years, $document->years);
        $this->assertSame([['moratorium' => 0.0, 'incentive' => 0.0, 'tax' => 5.5], 'AMS', '01JGF0000000000000000000NV'], [$document->rates, $document->user, $document->id]);
        $this->assertSame([null, null], [$answer->rates, $answer->user]);
    }

    /** AMS deployments from before the nomenclature change and from before the whole pesos. */
    public function test_an_old_message_for_the_copy_is_still_read(): void
    {
        $old = array_fill_keys(['appraisal', 'rate_per_mille', 'incentive_discount', 'street_lighting', 'administrative_charge', 'predial_interest', 'predial_interest_discount', 'bomberil', 'bomberil_interest', 'bomberil_interest_discount', 'ambiental', 'ambiental_interest', 'ambiental_interest_discount'], 0);
        $document = DocumentoPredial::fromSync(new AmsRequest([
            'consecutive' => '31', 'cadastral_code' => '01', 'payer_identification' => 900, 'issued_at' => '2026-01-10T08:00:00-05:00', 'concept' => 'Predial', 'total' => 100.5,
            'years' => [[...$old, 'fiscal_year' => '2026', 'predial' => 100.5, 'total' => '100.50']],
        ]));

        $this->assertSame([31, null, '2026-01-10', 10050, 10050], [$document->consecutive, $document->type, $document->issuedAt, $document->total, $document->sum('property')]);
    }

    /**
     * @param  array<string, mixed>  $change
     * @param  class-string<\Throwable>  $refusal
     */
    #[DataProvider('badAnswers')]
    public function test_an_answer_that_is_not_the_contracts_is_refused(array $change, string $refusal): void
    {
        $this->expectException($refusal);

        DocumentoPredial::fromAnswer([...self::answer(), ...$change]);
    }

    /**
     * @return array<string, array{array<string, mixed>, class-string<\Throwable>}>
     */
    public static function badAnswers(): array
    {
        $years = self::answer()['years'];
        $year = static fn (array $change): array => ['years' => [[...$years[0], ...$change], $years[1]]];

        return [
            'without its amount' => [['amount' => null], InvalidPayloadException::class],
            'of another kind' => [['document_type' => 'ica_slip'], InvalidPayloadException::class],
            'in an unknown state' => [['state' => 'draft'], InvalidPayloadException::class],
            'with cents' => [['amount' => '270000.50'], InvalidPayloadException::class],
            'with a number for an amount' => [$year(['property' => 100000]), InvalidPayloadException::class],
            'with a negative part' => [$year(['environmental' => '-1']), InvalidPayloadException::class],
            'whose years are not its total' => [['amount' => '270001'], AmountMismatch::class],
            'whose parts are not the total of the year' => [$year(['property' => '99999']), AmountMismatch::class],
            'without years' => [['years' => []], InvalidPayloadException::class],
        ];
    }

    public function test_a_message_for_the_copy_without_payer_says_so(): void
    {
        $this->expectException(AmsFailure::class);

        DocumentoPredial::fromSync(new AmsRequest([...self::contractExample('invoice_sync')['request'], 'payer_identification' => '']));
    }

    /**
     * @return array<string, mixed>
     */
    private static function answer(): array
    {
        return self::contractExample('document')['answers'][0]['body'];
    }
}
