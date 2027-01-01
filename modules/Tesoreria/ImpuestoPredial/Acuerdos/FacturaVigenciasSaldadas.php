<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use AMS\BridgeClient;
use App\Http\AmsAnswer;
use App\Http\AmsFailure;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\PuenteAms\AvisoReciboCaja;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;
use Modules\Tesoreria\PuenteAms\SalidasRepository;
use Modules\Tesoreria\PuenteAms\SalidasSender;
use Modules\Tesoreria\PuenteAms\TipoSalida;
use mysqli;

/**
 * The AMS document that records the fiscal years an agreement payment of the
 * desk (abono) settled.
 *
 * These agreements live here (`tesoacuerdopredial*`, their payments in
 * `tesoabono*`), but AMS owns the property tax debt: a fiscal year stops being
 * owed there only when a paid invoice covers it. So a payment that brings
 * fiscal years to fully paid turns them into an AMS authorized invoice, taken
 * from the account statement the agreement was made from
 * (`tesoacuerdopredial.recibo`), and its cash receipt pays it. The invoice's
 * consecutive is the payment's `tesoabono.cierre` and the receipt's
 * `id_recaudo`.
 *
 * The invoice has to exist before anything is saved here, because the receipt
 * needs its number. Its annulment is therefore queued first, by the key the
 * screen carries, and closed in the transaction that saves the payment: if
 * that never happens, whether the save failed, the answer was lost or the
 * process died, the annulment leaves by itself. If AMS never got the request,
 * it keeps the annulment as a mark and refuses the request when it arrives.
 */
final readonly class FacturaVigenciasSaldadas
{
    /** How long the save has before the annulment leaves. */
    private const int ARMED_SECONDS = 600;

    /** The most a person waits for the invoice, and for what AMS has of it. */
    private const float SECONDS = 20;

    private SalidasRepository $messages;

    private SalidasSender $sender;

    public function __construct(mysqli $connection, private BridgeClient $ams = new BridgeClient(), private EstadosCuentaAms $statements = new EstadosCuentaAms())
    {
        $this->messages = new SalidasRepository($connection);
        $this->sender = new SalidasSender($connection, $ams);
    }

    /**
     * Queues the annulment of the invoice that is about to be asked for with
     * the key. Outside a transaction.
     *
     * @return bool false when it was already annulled, or the payment already saved
     */
    public function arm(string $key, string $user): bool
    {
        return $this->messages->arm(TipoSalida::InvoiceAnnulment, self::annulmentKey($key), self::group($key), self::annulment($key), $user, self::ARMED_SECONDS);
    }

    /** Keeps the invoice, in the transaction that saves the payment. */
    public function keep(string $key): bool
    {
        return $this->messages->disarm(self::annulmentKey($key));
    }

    /** Annuls the invoice now, when the payment was not saved. */
    public function discard(string $key): void
    {
        $this->sender->deliver(self::group($key));
    }

    /**
     * The assessments of the fiscal years in the account statement an
     * agreement was made from, whose consecutive is `tesoacuerdopredial.recibo`.
     * That column is corrected by hand, and older releases kept other numbers
     * in it, so the statement has to be of the same property.
     *
     * @param  list<int>  $fiscalYears
     * @return non-empty-array<int, string> their AMS IDs by fiscal year, from the oldest one: the order is part of what AMS compares when the same key comes back
     *
     * @throws InvalidAbono
     */
    public function assessments(AcuerdoPredial $agreement, array $fiscalYears): array
    {
        $statement = $agreement->statement;
        if (! ctype_digit($statement) || (int) $statement <= 0) {
            throw new InvalidAbono(
                "El acuerdo no guarda el número del estado de cuenta de AMS del que se creó (guarda \"{$statement}\"). "
                .'Corrija tesoacuerdopredial.recibo con el consecutivo del estado de cuenta antes de registrar el abono.'
            );
        }
        try {
            $answer = $this->statements->find((int) $statement);
        } catch (InvalidAcuerdo $e) {
            throw new InvalidAbono($e->getMessage(), previous: $e);
        }

        if (($answer['property']['cadastral_code'] ?? null) !== $agreement->cadastralCode) {
            throw new InvalidAbono("El estado de cuenta {$statement} de AMS no es del predio {$agreement->cadastralCode} del acuerdo. Corrija tesoacuerdopredial.recibo antes de registrar el abono.");
        }

        $ids = [];
        foreach ($answer['assessments'] ?? [] as $assessment) {
            if (in_array((int) $assessment['fiscal_year'], $fiscalYears, true)) {
                $ids[(int) $assessment['fiscal_year']] = (string) $assessment['id'];
            }
        }
        $missing = array_diff($fiscalYears, array_keys($ids));
        if ($missing !== [] || $ids === []) {
            throw new InvalidAbono("El estado de cuenta {$statement} de AMS no liquida las vigencias ".implode(', ', $missing).'.');
        }
        ksort($ids);

        return $ids;
    }

    /**
     * Asks AMS for the invoice. The same key gets the same invoice back. Arm
     * its annulment first.
     *
     * @param  non-empty-array<int, string>  $assessments  see assessments()
     * @param  string  $date  today, Y-m-d
     *
     * @throws InvalidAbono with its key spent, unless AMS said nothing or cannot be used: then the same one may be tried again
     */
    public function create(string $key, AcuerdoPredial $agreement, array $assessments, string $concept, string $date): DocumentoPredial
    {
        $answer = $this->ams->post('/property-tax/authorized-invoices', [
            'account_statement_consecutive' => (int) $agreement->statement,
            'assessment_ids' => array_values($assessments),
            'purpose' => 'agreement_payment',
        ], self::invoiceKey($key), BridgeClient::correlationId(), ['recorded'], self::SECONDS);

        if (! $answer->isDone()) {
            throw new InvalidAbono($answer->code === AmsAnswer::IDEMPOTENCY_CONFLICT
                ? 'El abono cambió desde el intento anterior, que se anuló: guárdelo otra vez.'
                : $answer->forStaff(), $answer->isData());
        }
        try {
            $invoice = DocumentoPredial::fromRequestedInvoice($answer->body ?? [], $agreement->cadastralCode, $agreement->payer, $date, $concept);
        } catch (AmsFailure|InvalidPayloadException|AmountMismatch $e) {
            throw new InvalidAbono("AMS creó la liquidación con datos que no se pueden recaudar: {$e->getMessage()}", true, $e);
        }
        // These are the years that are marked as paid here.
        $years = array_column($invoice->years, 'fiscal_year');
        sort($years);

        return $years === array_keys($assessments) ? $invoice : throw new InvalidAbono('AMS creó la liquidación con otras vigencias.', true);
    }

    /**
     * Checks, before a payment is reversed, that its `cierre` is the AMS
     * invoice of the same property and fiscal years.
     *
     * @param  list<int>  $fiscalYears
     * @return array{type: string, state: string} the AMS document
     *
     * @throws InvalidAbono
     */
    public function check(int $consecutive, string $cadastralCode, array $fiscalYears): array
    {
        if ($consecutive <= 0) {
            throw new InvalidAbono('El abono no tiene liquidación (cierre) que anular en AMS.');
        }
        $answer = $this->ams->get("/property-tax/documents/{$consecutive}", ['ready'], self::SECONDS);
        if (! $answer->isDone()) {
            throw new InvalidAbono($answer->code === AmsAnswer::DOCUMENT_MISSING ? "La liquidación {$consecutive} del abono no existe en AMS." : $answer->forStaff());
        }

        $years = array_map(intval(...), array_column($answer->body['years'] ?? [], 'fiscal_year'));
        sort($years);
        sort($fiscalYears);
        if (($answer->body['cadastral_code'] ?? null) !== $cadastralCode || $years !== $fiscalYears) {
            throw new InvalidAbono("La liquidación {$consecutive} de AMS no corresponde al predio {$cadastralCode} ni a las vigencias del abono; no se anula.");
        }

        return ['type' => (string) ($answer->body['document_type'] ?? ''), 'state' => (string) ($answer->body['state'] ?? '')];
    }

    /**
     * Queues the annulment of the invoice of a payment that is being reversed,
     * in its transaction and after the reversal of its receipt: AMS does not
     * annul a paid one. It goes by its number, which every payment has, also
     * those from before the keys.
     *
     * @return string the key of the message
     */
    public function annul(string $documentType, int $consecutive, string $user): string
    {
        $key = AbonoPredial::newKey();
        $this->messages->queue(
            TipoSalida::InvoiceAnnulment,
            self::annulmentKey($key),
            AvisoReciboCaja::group($documentType, $consecutive),
            [...self::annulment($key), 'document_type' => $documentType, 'consecutive' => $consecutive],
            $user,
        );

        return self::annulmentKey($key);
    }

    /** How a message is, for staff. */
    public function notice(string $messageKey): string
    {
        return $this->sender->notice($messageKey);
    }

    /**
     * @return array{invoice_key: string, document_type: string, consecutive: int|null}
     */
    private static function annulment(string $key): array
    {
        return ['invoice_key' => self::invoiceKey($key), 'document_type' => DocumentoPredial::AUTHORIZED_INVOICE, 'consecutive' => null];
    }

    private static function invoiceKey(string $key): string
    {
        return "fin:desk:{$key}:invoice";
    }

    private static function annulmentKey(string $key): string
    {
        return "fin:desk:{$key}:annul";
    }

    private static function group(string $key): string
    {
        return "desk:{$key}";
    }
}
