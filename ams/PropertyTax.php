<?php

namespace AMS;

class PropertyTax
{
    private readonly Client $client;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? new Client();
    }

    /**
     * Search properties. When $fiscalYear is given, each property's
     * assessment for that year is included; otherwise every assessment is
     * returned ordered by fiscal_year descending (pick the first for
     * "latest").
     */
    public function searchProperties(?string $search = null, ?int $fiscalYear = null): array
    {
        return $this->client->get('/property-tax/properties', array_filter([
            'search' => $search,
            'fiscal_year' => $fiscalYear,
        ]));
    }

    public function getPropertyOwners(string $propertyId, int $fiscalYear): array
    {
        return $this->client->get("/property-tax/properties/{$propertyId}/owners", ['fiscal_year' => $fiscalYear]);
    }

    /**
     * Deterministic property+owner+assessment+type+destination lookup by
     * cadastral code and owner identification number, used where a fuzzy
     * `searchProperties()` match isn't precise enough.
     */
    public function lookupProperty(string $cadastralCode, string $identificationNumber): ?array
    {
        try {
            return $this->client->get('/property-tax/properties/lookup', [
                'cadastral_code' => $cadastralCode,
                'identification_number' => $identificationNumber,
            ]);
        } catch (ApiException $e) {
            if ($e->statusCode === 404) {
                return null;
            }

            throw $e;
        }
    }

    /**
     * Unpaginated property+assessment listing for batch processes (e.g.
     * yearly income accrual).
     */
    public function bulkAssessments(int $fiscalYear): array
    {
        return $this->client->get('/property-tax/properties/bulk-assessments', ['fiscal_year' => $fiscalYear]);
    }

    /**
     * financiero's own legacy int ids (e.g. `idpredial`) are defined to
     * always match an account statement's/invoice's `consecutive`, so that's
     * what identifies these records across the bridge, not the AMS ULID.
     */
    public function getAccountStatement(int $consecutive): array
    {
        return $this->client->get("/property-tax/account-statements/{$consecutive}");
    }

    public function getAssessment(string $propertyId, int $fiscalYear): array
    {
        return $this->client->get("/property-tax/properties/{$propertyId}/assessments", ['fiscal_year' => $fiscalYear]);
    }

    /**
     * All of a property's assessments across every fiscal year, in one
     * request — avoids one getAssessment() call per fiscal_year when the
     * caller needs several years for the same property.
     */
    public function getAssessments(string $propertyId): array
    {
        return $this->client->get("/property-tax/properties/{$propertyId}/assessments");
    }

    public function softDeleteInvoice(int $consecutive): array
    {
        return $this->client->delete("/property-tax/invoices/{$consecutive}");
    }

    /**
     * Records the payment of an invoice or authorized invoice in AMS.
     * `$financieroReceiptNumber` is the local `tesoreciboscaja.id_recibos`;
     * `$allocation` (fiscal_year, concept, amount rows, concepts as in
     * AMS's year amounts) says how the money splits, and must then settle
     * every year of the document.
     *
     * @param array<int, array{fiscal_year: int, concept: string, amount: string|float}>|null $allocation
     */
    public function recordPaymentReceipt(
        string $amount,
        ?int $invoiceConsecutive = null,
        ?int $authorizedInvoiceConsecutive = null,
        ?int $financieroReceiptNumber = null,
        ?array $allocation = null
    ): array {
        return $this->client->post('/property-tax/payment-receipts', array_filter([
            'invoice_consecutive' => $invoiceConsecutive,
            'authorized_invoice_consecutive' => $authorizedInvoiceConsecutive,
            'amount' => $amount,
            'financiero_receipt_number' => $financieroReceiptNumber,
            'allocation' => $allocation,
        ], fn ($v) => $v !== null));
    }

    public function reversePaymentReceipt(int $consecutive): array
    {
        return $this->client->delete("/property-tax/payment-receipts/{$consecutive}");
    }

    /**
     * Reverses an invoice's currently-active payment receipt when only the
     * invoice's consecutive is known (financiero's legacy annulment flow
     * doesn't track a separate receipt id).
     */
    public function reverseInvoicePayment(int $invoiceConsecutive): array
    {
        return $this->client->delete("/property-tax/invoices/{$invoiceConsecutive}/payment-receipt");
    }

    /**
     * Like reverseInvoicePayment(), but a 404 (AMS has no such invoice, or no
     * active receipt on it, e.g. a gen-1 liquidation paid before AMS recorded
     * receipts) means there is nothing to reverse in AMS: returns false
     * instead of throwing. Any other failure still throws ApiException.
     */
    public function reverseInvoicePaymentIfRecorded(int $invoiceConsecutive): bool
    {
        try {
            $this->reverseInvoicePayment($invoiceConsecutive);
        } catch (ApiException $e) {
            if ($e->statusCode === 404) {
                return false;
            }

            throw $e;
        }

        return true;
    }

    public function createAuthorizedInvoice(int $accountStatementConsecutive, ?array $assessmentIds = null): array
    {
        return $this->client->post('/property-tax/authorized-invoices', array_filter([
            'account_statement_consecutive' => $accountStatementConsecutive,
            'assessment_ids' => $assessmentIds,
        ]));
    }

    /**
     * Account statements not yet turned into an authorized invoice or
     * agreement — used to pick one for the payment-agreement flow.
     */
    public function getUnconvertedAccountStatements(bool $createdToday = false): array
    {
        return $this->client->get('/property-tax/account-statements', array_filter([
            'unconverted' => true,
            'created_today' => $createdToday ?: null,
        ]));
    }

    /**
     * Creates a payment agreement ("acuerdo de pago") from an account
     * statement's assessments, spread across the given installment schedule
     * (`[['due_date' => ..., 'amount' => ...], ...]`, must sum to the
     * statement's total).
     */
    public function createAgreement(int $accountStatementConsecutive, array $installments, ?array $assessmentIds = null): array
    {
        return $this->client->post('/property-tax/agreements', array_filter([
            'account_statement_consecutive' => $accountStatementConsecutive,
            'installments' => $installments,
            'assessment_ids' => $assessmentIds,
        ], fn ($v) => $v !== null));
    }

    public function getAgreement(int $consecutive): array
    {
        return $this->client->get("/property-tax/agreements/{$consecutive}");
    }

    public function annulAgreement(int $consecutive): array
    {
        return $this->client->post("/property-tax/agreements/{$consecutive}/annul");
    }

    /**
     * Records an installment payment ("abono") against a payment agreement.
     * `$installments` is `[['number' => cuota number, 'amount' => amount], ...]`.
     */
    public function recordAgreementPayment(int $agreementConsecutive, array $installments): array
    {
        return $this->client->post('/property-tax/agreement-payments', [
            'agreement_consecutive' => $agreementConsecutive,
            'installments' => $installments,
        ]);
    }

    public function reverseAgreementPayment(int $consecutive): array
    {
        return $this->client->delete("/property-tax/agreement-payments/{$consecutive}");
    }

    public function generateExogenaReport(int $fiscalYear): array
    {
        return $this->client->get('/property-tax/exogena-1476', ['fiscal_year' => $fiscalYear]);
    }

    /**
     * Effective environmental ("ambiental") rate for a fiscal year: `rate`/
     * `divisor` and a `basis` of `property_charge` (percentage of the
     * already-computed property tax charge) or `appraisal_value` (per-mille of
     * the property's appraisal value) — replaces the legacy `estatutos`
     * lookup by `vigencia_hasta`.
     */
    public function getEnvironmentalRate(int $fiscalYear): ?array
    {
        try {
            return $this->client->get('/property-tax/concepts/environmental', ['fiscal_year' => $fiscalYear]);
        } catch (ApiException $e) {
            if ($e->statusCode === 404) {
                return null;
            }

            throw $e;
        }
    }

    /**
     * An invoice or authorized invoice by consecutive (the `id_recaudo` of a
     * property tax cash receipt): state, payer, per-year amounts and the
     * neighbouring consecutives. Throws ApiException (404) when unknown.
     */
    public function getDocument(int $consecutive): array
    {
        return $this->client->get("/property-tax/documents/{$consecutive}");
    }

    /**
     * Many documents by consecutive: `data` (documents) and `missing`
     * (consecutives AMS does not know).
     *
     * @param int[] $consecutives
     */
    public function lookupDocuments(array $consecutives): array
    {
        return $this->client->post('/property-tax/documents/lookup', ['consecutives' => array_values($consecutives)]);
    }

    /**
     * Documents by issue date range, state (open, paid, annulled) and/or
     * cadastral code: `data` and `next_cursor` (pass it back as `$cursor`).
     *
     * @param array<string, mixed> $filters document_type, issued_from, issued_to, cadastral_code, state, per_page
     */
    public function listDocuments(array $filters, ?string $cursor = null): array
    {
        return $this->client->get('/property-tax/documents', array_filter($filters + ['cursor' => $cursor], fn ($v) => $v !== null));
    }

    /**
     * Agreement payments by consecutive (a cash receipt whose `id_recaudo` is
     * an agreement payment): `data` and `missing`.
     *
     * @param int[] $consecutives
     */
    public function lookupAgreementPayments(array $consecutives): array
    {
        return $this->client->post('/property-tax/agreement-payments/lookup', ['consecutives' => array_values($consecutives)]);
    }

    /**
     * Agreement payments made between two dates (Y-m-d), reversed ones
     * included.
     */
    public function listAgreementPayments(string $paidFrom, string $paidTo): array
    {
        return $this->client->get('/property-tax/agreement-payments', ['paid_from' => $paidFrom, 'paid_to' => $paidTo]);
    }

    /**
     * What a property owes as of a date (default today): its outstanding
     * years with amounts, days of delay and the agreement or pending invoice
     * already covering each one.
     */
    public function getPropertyDebt(string $cadastralCode, ?string $asOf = null): array
    {
        return $this->client->get('/property-tax/property-debt', array_filter([
            'cadastral_code' => $cadastralCode,
            'as_of' => $asOf,
        ]));
    }

    /**
     * Debts of every property in a code range: `data` and `next_cursor`.
     *
     * @param array<string, mixed> $filters code_from, code_to, zone (urban|rural), minimum_total, as_of, per_page
     */
    public function listPropertyDebts(array $filters, ?string $cursor = null): array
    {
        return $this->client->get('/property-tax/property-debts', array_filter($filters + ['cursor' => $cursor], fn ($v) => $v !== null));
    }

    /**
     * Properties by partial code, owner name or identification, address or
     * code range (no filter lists all of them): `data` and `next_cursor`.
     *
     * @param array<string, mixed> $filters cadastral_code, owner_name, owner_identification, address, code_from, code_to, per_page
     */
    public function searchPropertyDirectory(array $filters, ?string $cursor = null): array
    {
        return $this->client->get('/property-tax/property-directory', array_filter($filters + ['cursor' => $cursor], fn ($v) => $v !== null));
    }

    /**
     * Many properties by cadastral code, each with its fiscal years' state
     * (all of them, or only `$fiscalYears`): `data` and `missing`.
     *
     * @param string[] $cadastralCodes
     * @param int[]|null $fiscalYears
     */
    public function lookupProperties(array $cadastralCodes, ?array $fiscalYears = null): array
    {
        return $this->client->post('/property-tax/property-directory/lookup', array_filter([
            'cadastral_codes' => array_values($cadastralCodes),
            'fiscal_years' => $fiscalYears,
        ], fn ($v) => $v !== null));
    }

    /**
     * A property's records, owners per year, IGAC mutations and the
     * forgiveness and exemptions that settled its years.
     */
    public function getPropertyHistory(string $cadastralCode): array
    {
        return $this->client->get('/property-tax/property-directory/history', ['cadastral_code' => $cadastralCode]);
    }

    /**
     * Forgiveness or exemptions (`$kind`: forgiveness, exoneration or
     * exemption) created between two dates, with their per-year amounts.
     */
    public function listSettlements(string $kind, string $from, string $to): array
    {
        return $this->client->get('/property-tax/settlements', ['kind' => $kind, 'from' => $from, 'to' => $to]);
    }
}
