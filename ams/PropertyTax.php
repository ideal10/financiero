<?php

namespace AMS;

class PropertyTax
{
    private Client $client;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? new Client;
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
        ]));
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

    public function createAuthorizedInvoice(int $accountStatementConsecutive, ?array $assessmentIds = null): array
    {
        return $this->client->post('/property-tax/authorized-invoices', array_filter([
            'account_statement_consecutive' => $accountStatementConsecutive,
            'assessment_ids' => $assessmentIds,
        ]));
    }

    public function generateExogenaReport(int $fiscalYear): array
    {
        return $this->client->get('/property-tax/exogena-1476', ['fiscal_year' => $fiscalYear]);
    }
}
