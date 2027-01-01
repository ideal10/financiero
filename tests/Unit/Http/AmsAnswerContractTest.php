<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\AmsAnswer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * AmsAnswer builds what the contract's example files say AMS gets: each code
 * with its status, and the answers to a booking and to a reversal.
 */
final class AmsAnswerContractTest extends TestCase
{
    private const string EXAMPLES = __DIR__.'/../../Fixtures/AmsBridge/v1';

    /**
     * The message the examples give these codes is one case of them.
     */
    private const array VARYING_MESSAGES = [AmsAnswer::PAYLOAD_INVALID, AmsAnswer::CONFLICT];

    /** The keys a failure may carry of its own. */
    private const array OWN_KEYS = ['missing', 'tercero'];

    #[DataProvider('failures')]
    public function test_a_failure_of_the_examples_has_that_status_and_envelope(int $status, array $body): void
    {
        $code = $body['code'];
        if (in_array($code, self::VARYING_MESSAGES, true)) {
            $answer = AmsAnswer::failure($code, $body['message']);
        } else {
            $answer = AmsAnswer::failure($code);
        }

        $this->assertSame($status, $answer->status);
        foreach ($body as $key => $value) {
            if (! in_array($key, self::OWN_KEYS, true)) {
                $this->assertSame($value, $answer->body[$key], $key);
            }
        }
    }

    /**
     * Every code AmsAnswer knows that an example of financiero's side uses.
     *
     * @return array<string, array{int, array<string, mixed>}>
     */
    public static function failures(): array
    {
        $known = array_filter((new ReflectionClass(AmsAnswer::class))->getConstants(), is_string(...));
        $failures = [];
        foreach (self::examples() as $file => $example) {
            foreach ($example['answers'] as $answer) {
                if (($answer['body']['ok'] ?? null) === false && in_array($answer['body']['code'], $known, true)) {
                    $failures["{$file} {$answer['name']}"] = [$answer['status'], $answer['body']];
                }
            }
        }

        return $failures;
    }

    public function test_the_answers_to_a_booking_and_its_reversal_are_those_of_the_examples(): void
    {
        $voucher = self::examples()['agreement_payment_voucher.json'];
        $reversal = self::examples()['agreement_payment_voucher_reversal.json'];

        $reference = ['tipo_comp' => 34, 'numerotipo' => 31, 'id_recibos' => [503, 504]];

        $this->assertAnswers($voucher, 'booked', AmsAnswer::booked(['already_processed' => false, ...$reference]));
        $this->assertAnswers($voucher, 'replayed', AmsAnswer::booked(['already_processed' => true, ...$reference]));
        $this->assertAnswers($voucher, 'booking_reversed', AmsAnswer::failure(AmsAnswer::BOOKING_REVERSED));
        $this->assertAnswers($reversal, 'reversed', AmsAnswer::reversed(['already_reversed' => false, ...$reference]));
        $this->assertAnswers($reversal, 'replayed', AmsAnswer::reversed(['already_reversed' => true, ...$reference]));
        $this->assertAnswers($reversal, 'nothing_to_reverse', AmsAnswer::reversed(['nothing_to_reverse' => true]));
        $this->assertSame(true, AmsAnswer::reversed(['nothing_to_reverse' => true, 'replayed' => true])->body['replayed'], 'The mark was already there.');
    }

    public function test_a_dry_run_answers_as_the_examples(): void
    {
        $entries = [['account' => '111006', 'debit' => '270000', 'credit' => '0'], ['account' => '130507', 'debit' => '0', 'credit' => '270000']];

        $this->assertAnswers(self::examples()['electronic_payment_voucher.json'], 'dry_run', AmsAnswer::wouldBook($entries));
    }

    /**
     * Every key of the example is in the answer with its value; the answer
     * may carry more, the keys AMS read before the contract.
     *
     * @param  array{answers: list<array{name: string, status: int, body: array<string, mixed>}>}  $example
     */
    private function assertAnswers(array $example, string $name, AmsAnswer $answer): void
    {
        $expected = array_column($example['answers'], null, 'name')[$name];
        $found = array_intersect_key($answer->body, $expected['body']);

        $this->assertSame($expected['status'], $answer->status, $name);
        $this->assertEquals($expected['body'], $found, $name);
    }

    /**
     * @return array<string, array<string, mixed>> the examples AMS sends financiero, by file
     */
    private static function examples(): array
    {
        $examples = [];
        foreach (glob(self::EXAMPLES.'/*.json') ?: [] as $path) {
            $example = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            if (($example['direction'] ?? null) === 'ams_to_financiero') {
                $examples[basename($path)] = $example;
            }
        }

        return $examples;
    }
}
