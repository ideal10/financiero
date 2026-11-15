<?php

namespace AMS;

class PropertyTax
{
    private Client $client;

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

    public function recordPaymentReceipt(string $amount, ?int $invoiceConsecutive = null, ?int $authorizedInvoiceConsecutive = null): array
    {
        return $this->client->post('/property-tax/payment-receipts', array_filter([
            'invoice_consecutive' => $invoiceConsecutive,
            'authorized_invoice_consecutive' => $authorizedInvoiceConsecutive,
            'amount' => $amount,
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
}
