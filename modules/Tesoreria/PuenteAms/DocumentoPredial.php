<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use App\Http\AmsContract;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use App\Money\Cents;
use InvalidArgumentException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * A property tax document of AMS (an invoice or an authorized invoice), as
 * AMS sends it for the copy (api/property-tax-liquidations.php) or answers it
 * when the cash desk asks for the debt. Its amounts are in cents.
 */
final readonly class DocumentoPredial
{
    public const string INVOICE = 'invoice';

    public const string AUTHORIZED_INVOICE = 'authorized_invoice';

    public const string OPEN = 'open';

    public const string PAID = 'paid';

    public const string ANNULLED = 'annulled';

    /** Amounts of a year; `property` is already net of the incentive discount. */
    private const array YEAR_AMOUNTS = [
        'property', 'property_interest', 'property_interest_discount', 'incentive_discount',
        'fire_department', 'fire_department_interest', 'fire_department_interest_discount',
        'environmental', 'environmental_interest', 'environmental_interest_discount',
        'street_lighting', 'administrative_charge', 'total',
    ];

    private const array YEAR_RATES = ['appraisal', 'rate_per_mille'];

    /** What a year charges: concept => the discount it carries apart. */
    private const array CHARGES = [
        'property' => null,
        'property_interest' => 'property_interest_discount',
        'fire_department' => null,
        'fire_department_interest' => 'fire_department_interest_discount',
        'environmental' => null,
        'environmental_interest' => 'environmental_interest_discount',
        'street_lighting' => null,
        'administrative_charge' => null,
    ];

    /**
     * The names AMS deployments from before the nomenclature change send; the
     * fallback goes away with the copy at the property tax retirement cutover.
     */
    private const array OLD_NAMES = [
        'property' => 'predial',
        'property_interest' => 'predial_interest',
        'property_interest_discount' => 'predial_interest_discount',
        'fire_department' => 'bomberil',
        'fire_department_interest' => 'bomberil_interest',
        'fire_department_interest_discount' => 'bomberil_interest_discount',
        'environmental' => 'ambiental',
        'environmental_interest' => 'ambiental_interest',
        'environmental_interest_discount' => 'ambiental_interest_discount',
    ];

    /**
     * @param  string|null  $type  INVOICE or AUTHORIZED_INVOICE; an AMS older than the contract does not say
     * @param  string|null  $id  its ID in AMS, when AMS says it
     * @param  string  $state  OPEN, PAID or ANNULLED
     * @param  string  $issuedAt  Y-m-d
     * @param  list<array<string, int|string>>  $years  `fiscal_year`, the rates as text and the amounts in cents
     * @param  array{moratorium: float, incentive: float, tax: float}|null  $rates  only what is sent for the copy has them
     * @param  string|null  $user  who issued it, likewise
     */
    private function __construct(
        public int $consecutive,
        public ?string $type,
        public ?string $id,
        public string $state,
        public string $cadastralCode,
        public string $payer,
        public string $issuedAt,
        public string $concept,
        public int $ownerOrder,
        public int $ownerTotal,
        public int $total,
        public array $years,
        public ?array $rates = null,
        public ?string $user = null,
    ) {
    }

    /**
     * What AMS sends for the copy.
     *
     * @throws AmsFailure|InvalidPayloadException|AmountMismatch
     */
    public static function fromSync(AmsRequest $request): self
    {
        $input = $request->input;
        $request->requireFields(['consecutive', 'cadastral_code', 'payer_identification', 'issued_at', 'concept', 'total', 'years']);
        // As always here: an AMS from before the whole pesos sends cents too.
        $cents = static function (mixed $amount, string $name): int {
            try {
                return is_numeric($amount) ? Cents::nearest($amount) : throw new InvalidArgumentException();
            } catch (InvalidArgumentException) {
                throw new InvalidPayloadException("{$name} debe ser numérico.");
            }
        };

        return self::build($input, (string) $input['payer_identification'], $input['total'], $input, $cents, [
            'moratorium' => (float) ($input['moratorium_rate'] ?? 0),
            'incentive' => (float) ($input['incentive_discount_rate'] ?? 0),
            'tax' => (float) ($input['property_tax_rate'] ?? 0),
        ], (string) ($input['user'] ?? 'AMS'));
    }

    /**
     * What AMS answers of a document (`GET property-tax/documents/{n}`).
     *
     * @param  array<string, mixed>  $body
     *
     * @throws AmsFailure|InvalidPayloadException|AmountMismatch when it is not what the contract says, or its parts are not its total
     */
    public static function fromAnswer(array $body): self
    {
        $answer = new AmsRequest($body, contract: AmsContract::VERSION);
        $answer->requireFields(['consecutive', 'document_type', 'state', 'cadastral_code', 'issued_at', 'concept', 'amount', 'years']);
        if (! in_array($body['document_type'], [self::INVOICE, self::AUTHORIZED_INVOICE], true)) {
            throw new InvalidPayloadException('document_type no es el de un documento de predial.');
        }
        if (! in_array($body['state'], [self::OPEN, self::PAID, self::ANNULLED], true)) {
            throw new InvalidPayloadException('state no es un estado conocido.');
        }
        $payer = is_array($body['payer'] ?? null) ? $body['payer'] : [];

        $document = self::build($body, (string) ($payer['identification_number'] ?? ''), $body['amount'], ['owner_order' => $payer['order'] ?? 0, 'owner_total' => $payer['owner_total'] ?? 0], $answer->cents(...));
        foreach ($document->years as $year) {
            if (array_sum(self::charges($year)) !== $year['total']) {
                throw new AmountMismatch("Los conceptos de la vigencia {$year['fiscal_year']} no suman su total.");
            }
        }

        return $document;
    }

    /**
     * The authorized invoice AMS just made because this side asked for it
     * (`POST property-tax/authorized-invoices`). Its answer leaves out what
     * whoever asked already knows.
     *
     * @param  array<string, mixed>  $body
     * @param  string  $issuedAt  Y-m-d
     *
     * @throws AmsFailure|InvalidPayloadException|AmountMismatch
     */
    public static function fromRequestedInvoice(array $body, string $cadastralCode, string $payer, string $issuedAt, string $concept): self
    {
        $document = self::fromAnswer([
            ...$body, 'state' => self::OPEN, 'cadastral_code' => $cadastralCode, 'issued_at' => $issuedAt,
            'concept' => $concept, 'payer' => ['identification_number' => $payer],
        ]);

        return $document->type === self::AUTHORIZED_INVOICE ? $document : throw new InvalidPayloadException('document_type no es el de una factura autorizada.');
    }

    /**
     * What each year pays of each concept, net of discounts and without the
     * ones that pay nothing.
     *
     * @return list<array{fiscal_year: int, concept: string, amount: int}>
     */
    public function allocation(): array
    {
        $allocation = [];
        foreach ($this->years as $year) {
            foreach (array_filter(self::charges($year)) as $concept => $amount) {
                $allocation[] = ['fiscal_year' => (int) $year['fiscal_year'], 'concept' => $concept, 'amount' => $amount];
            }
        }

        return $allocation;
    }

    /** The sum of an amount in every year, in cents. */
    public function sum(string $amount): int
    {
        return (int) array_sum(array_column($this->years, $amount));
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $owner  `owner_order` and `owner_total`
     * @param  callable(mixed, string): int  $cents  reads an amount
     * @param  array{moratorium: float, incentive: float, tax: float}|null  $rates
     */
    private static function build(array $input, string $payer, mixed $total, array $owner, callable $cents, ?array $rates = null, ?string $user = null): self
    {
        if (! is_numeric($input['consecutive']) || (int) $input['consecutive'] <= 0) {
            throw new InvalidPayloadException('consecutive debe ser un entero positivo.');
        }
        if (! is_array($input['years']) || ! strtotime((string) $input['issued_at'])) {
            throw new InvalidPayloadException('years debe ser una lista e issued_at una fecha válida.');
        }

        $years = [];
        foreach ($input['years'] as $year) {
            if (! isset($year['fiscal_year']) || ! is_numeric($year['fiscal_year'])) {
                throw new InvalidPayloadException('Cada vigencia necesita un fiscal_year numérico.');
            }
            $fiscalYear = (int) $year['fiscal_year'];
            $row = ['fiscal_year' => $fiscalYear];
            foreach (self::YEAR_RATES as $field) {
                $row[$field] = is_numeric($year[$field] ?? null) ? (string) $year[$field] : throw new InvalidPayloadException("La vigencia {$fiscalYear} necesita un {$field} numérico.");
            }
            foreach (self::YEAR_AMOUNTS as $field) {
                $row[$field] = $cents($year[$field] ?? $year[self::OLD_NAMES[$field] ?? $field] ?? null, "{$field} de la vigencia {$fiscalYear}");
            }
            $years[$fiscalYear] = $row;
        }

        $type = $input['document_type'] ?? null;
        $id = $input['document_id'] ?? null;
        $document = new self(
            (int) $input['consecutive'],
            is_string($type) ? $type : null,
            is_string($id) ? $id : null,
            in_array($input['state'] ?? null, [self::PAID, self::ANNULLED], true) ? $input['state'] : self::OPEN,
            mb_substr((string) $input['cadastral_code'], 0, 30),
            mb_substr($payer, 0, 30),
            date('Y-m-d', (int) strtotime((string) $input['issued_at'])),
            mb_substr((string) $input['concept'], 0, 200),
            (int) ($owner['owner_order'] ?? 0),
            (int) ($owner['owner_total'] ?? 0),
            $cents($total, 'El total'),
            array_values($years),
            $rates,
            $user === null ? null : mb_substr($user, 0, 50),
        );
        if ($document->sum('total') !== $document->total) {
            throw new AmountMismatch('Los totales de las vigencias ('.Cents::toString($document->sum('total')).') no suman el total de la factura '.Cents::toString($document->total).'.');
        }

        return $document;
    }

    /**
     * @param  array<string, int|string>  $year
     * @return array<string, int>
     */
    private static function charges(array $year): array
    {
        $charges = [];
        foreach (self::CHARGES as $concept => $discount) {
            $charges[$concept] = (int) $year[$concept] - ($discount === null ? 0 : (int) $year[$discount]);
        }

        return $charges;
    }
}
