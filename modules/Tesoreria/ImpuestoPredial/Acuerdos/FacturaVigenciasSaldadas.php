<?php

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use AMS\ApiException;
use AMS\PropertyTax;
use Exception;

/**
 * The AMS document that records the fiscal years a local agreement payment
 * (abono) settled.
 *
 * Payment agreements live in financiero (`tesoacuerdopredial*`, their payments
 * in `tesoabono*`), but AMS owns the property tax debt: a fiscal year stops
 * being owed there only when a paid invoice covers it. So, as v0.1 did with its
 * `factura_predials` row, a payment that brings fiscal years to fully paid turns
 * them into an AMS authorized invoice, taken from the account statement the
 * agreement was made from (`tesoacuerdopredial.recibo`, the statement's
 * consecutive), and records its payment. AMS then marks those years paid and
 * mirrors the invoice into `tesoliquidapredial*` under the invoice's
 * consecutive, which is also the payment's `tesoabono.cierre` and its cash
 * receipt's `id_recaudo`.
 */
final class FacturaVigenciasSaldadas
{
    /** @var PropertyTax */
    private $ams;

    public function __construct(?PropertyTax $ams = null)
    {
        $this->ams = $ams ?? new PropertyTax();
    }

    /**
     * Authorizes an invoice in AMS for the given fiscal years of the account
     * statement an agreement was made from.
     *
     * @param string|int $accountStatement the statement's consecutive, as `tesoacuerdopredial.recibo` holds it
     * @param int[] $fiscalYears
     *
     * @return int the authorized invoice's consecutive
     */
    public function create($accountStatement, array $fiscalYears): int
    {
        $accountStatement = trim((string) $accountStatement);

        if (! ctype_digit($accountStatement) || (int) $accountStatement <= 0) {
            throw new Exception(
                "El acuerdo no guarda el número del estado de cuenta de AMS del que se creó (guarda \"$accountStatement\"). "
                . 'Corrija tesoacuerdopredial.recibo con el consecutivo del estado de cuenta antes de registrar el abono.'
            );
        }

        $fiscalYears = $this->normalizeYears($fiscalYears);

        if ($fiscalYears === []) {
            throw new Exception('No hay vigencias que liquidar.');
        }

        $statement = $this->ams->getAccountStatement((int) $accountStatement);
        $assessmentIds = [];

        foreach ($statement['assessments'] ?? [] as $assessment) {
            $fiscalYear = (int) ($assessment['fiscal_year'] ?? 0);

            if (in_array($fiscalYear, $fiscalYears, true)) {
                $assessmentIds[$fiscalYear] = (string) $assessment['id'];
            }
        }

        $missing = array_values(array_diff($fiscalYears, array_keys($assessmentIds)));

        if ($missing !== []) {
            throw new Exception(
                "El estado de cuenta $accountStatement de AMS no liquida las vigencias " . implode(', ', $missing) . '.'
            );
        }

        $invoice = $this->ams->createAuthorizedInvoice((int) $accountStatement, array_values($assessmentIds));

        if (empty($invoice['consecutive'])) {
            throw new Exception('AMS no devolvió el consecutivo de la liquidación autorizada.');
        }

        return (int) $invoice['consecutive'];
    }

    /**
     * Records in AMS that the invoice was paid by the local cash receipt.
     */
    public function recordPayment(int $consecutive, float $amount, int $receiptNumber): void
    {
        $this->ams->recordPaymentReceipt(number_format($amount, 2, '.', ''), null, $consecutive, $receiptNumber);
    }

    /**
     * Checks, before a payment is reversed, that its `cierre` is the AMS
     * invoice of the same property and fiscal years, and that AMS can take
     * its payment back. A payment settled before AMS 0.2 points to a v0.1
     * invoice whose payment AMS never recorded, so AMS has nothing to reverse
     * and would keep the years paid.
     *
     * @param int[] $fiscalYears
     *
     * @return array<string, mixed> the AMS document
     */
    public function assertCanAnnul(int $consecutive, string $cadastralCode, array $fiscalYears): array
    {
        if ($consecutive <= 0) {
            throw new Exception('El abono no tiene liquidación (cierre) que anular en AMS.');
        }

        try {
            $document = $this->ams->getDocument($consecutive);
        } catch (ApiException $e) {
            if ($e->statusCode === 404) {
                throw new Exception("La liquidación $consecutive del abono no existe en AMS.");
            }

            throw $e;
        }

        $documentYears = $this->normalizeYears(array_column($document['years'] ?? [], 'fiscal_year'));

        if ((string) ($document['cadastral_code'] ?? '') !== $cadastralCode || $documentYears !== $this->normalizeYears($fiscalYears)) {
            throw new Exception(
                "La liquidación $consecutive de AMS no corresponde al predio $cadastralCode ni a las vigencias del abono; no se anula."
            );
        }

        return $document;
    }

    /**
     * Takes back the AMS payment of the invoice and annuls it, so AMS owes its
     * fiscal years again and annuls its mirror. Safe to repeat.
     *
     * @param array<string, mixed> $document the document assertCanAnnul() returned
     */
    public function annul(array $document): void
    {
        $consecutive = (int) $document['consecutive'];
        $state = (string) ($document['state'] ?? '');

        if ($state === 'annulled') {
            return;
        }

        if ($state === 'paid' && ! $this->ams->reverseInvoicePaymentIfRecorded($consecutive)) {
            throw new Exception(
                "AMS no tiene registrado el pago de la liquidación $consecutive (anterior a AMS 0.2), así que no puede "
                . 'volver a cobrar sus vigencias. Reverse el pago de esas vigencias en AMS antes de reversar el abono.'
            );
        }

        $this->ams->softDeleteInvoice($consecutive);
    }

    /**
     * Undoes create() (and recordPayment(), when `$paid`) after the local
     * payment could not be saved.
     */
    public function discard(int $consecutive, bool $paid): void
    {
        if ($paid) {
            $this->ams->reverseInvoicePaymentIfRecorded($consecutive);
        }

        $this->ams->softDeleteInvoice($consecutive);
    }

    /**
     * @param array<int, int|string> $fiscalYears
     *
     * @return int[] unique, ascending
     */
    private function normalizeYears(array $fiscalYears): array
    {
        $fiscalYears = array_values(array_unique(array_map('intval', $fiscalYears)));
        sort($fiscalYears);

        return $fiscalYears;
    }
}
