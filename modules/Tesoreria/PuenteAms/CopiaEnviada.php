<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use App\Http\AmsAnswer;
use App\Http\AmsContract;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use mysqli;
use mysqli_sql_exception;

/**
 * The copy AMS sends of a property tax document with its `revision`, which
 * counts the changes of the document: its content and its state, in one
 * message (api/property-tax-liquidations.php).
 *
 * - The newest revision wins, whatever the order they arrive in. An older one,
 *   or the same with another content, changes nothing and is answered with the
 *   one held: AMS, restored from a backup, counts again from there.
 * - Another document with the number of the copy is refused.
 * - A document the cash desk collected stays paid until AMS has its receipt:
 *   what AMS says of it before that may be old.
 */
final readonly class CopiaEnviada
{
    private const array STATES = ['S', 'P', 'N'];

    private const int DEADLOCK = 1213;

    private const int ATTEMPTS = 3;

    /**
     * @param  DocumentoPredial|null  $document  null when AMS deleted it
     * @param  'S'|'P'|'N'  $state
     */
    private function __construct(
        private AmsRequest $request,
        private int $consecutive,
        private int $revision,
        private string $type,
        private ?string $documentId,
        private string $state,
        private ?DocumentoPredial $document,
    ) {
    }

    /** Whether the message is one of these: an AMS older than the contract sends no revision. */
    public static function isIn(AmsRequest $request): bool
    {
        return isset($request->input['revision']);
    }

    /**
     * @throws AmsFailure|InvalidPayloadException|\Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch
     */
    public static function fromRequest(AmsRequest $request): self
    {
        $input = $request->input;
        $number = static fn (string $field): int => filter_var($input[$field] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]])
            ?: throw new InvalidPayloadException("{$field} debe ser un entero positivo.");
        [$consecutive, $revision] = [$number('consecutive'), $number('revision')];
        if (! in_array($input['document_type'] ?? null, [DocumentoPredial::INVOICE, DocumentoPredial::AUTHORIZED_INVOICE], true)) {
            throw new InvalidPayloadException('document_type no es el de un documento de predial.');
        }
        if (! in_array($input['state'] ?? null, self::STATES, true)) {
            throw new InvalidPayloadException("state debe ser 'S', 'P' o 'N'.");
        }
        $isDeleted = ($input['deleted'] ?? false) === true;
        if ($isDeleted && $input['state'] !== 'N') {
            throw new InvalidPayloadException("Un documento eliminado llega con state 'N'.");
        }
        $id = $input['document_id'] ?? null;

        return new self(
            $request,
            $consecutive,
            $revision,
            $input['document_type'],
            is_string($id) && $id !== '' ? $id : null,
            $input['state'],
            $isDeleted ? null : DocumentoPredial::fromSync($request),
        );
    }

    /**
     * Two new documents sent at once may lock each other out: each holds the
     * place of its number, which is where the other goes. The one MariaDB
     * undoes is saved again.
     *
     * @throws AmsFailure when the number is of another document
     */
    public function save(): AmsAnswer
    {
        $hash = AmsContract::hash($this->request->input);
        $connection = $this->request->mysqli();
        $copy = new CopiaLiquidacion($connection);
        $messages = new SalidasRepository($connection);
        $copy->ensureColumns();
        $messages->createTable();

        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->saveOver($connection, $copy, $messages, $hash);
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() !== self::DEADLOCK || $attempt === self::ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }

    /**
     * @throws AmsFailure
     */
    private function saveOver(mysqli $connection, CopiaLiquidacion $copy, SalidasRepository $messages, string $hash): AmsAnswer
    {
        $connection->begin_transaction();
        $held = $copy->lockVersion($this->consecutive);
        if ($this->documentId !== null && ! in_array($held['document_id'] ?? null, [null, '', $this->documentId], true)) {
            throw new AmsFailure(AmsAnswer::DOCUMENT_NUMBER_TAKEN);
        }
        if ($held !== null && $held['revision'] !== null && $held['revision'] >= $this->revision) {
            $connection->rollback();

            return $held['revision'] === $this->revision && $held['hash'] === $hash
                ? $this->answer('synced', 'Esta versión ya se tenía.', $this->revision, $held['state'], isReplay: true)
                : $this->answer('superseded', 'Ya se tenía una versión más nueva.', $held['revision'], $held['state'], isSkipped: true);
        }

        $isCollectedHere = ($held['state'] ?? null) === 'P' && $messages->hasUndelivered(AvisoReciboCaja::group($this->type, $this->consecutive), TipoSalida::PaymentReceipt);
        $state = $isCollectedHere ? 'P' : $this->state;
        if ($this->document !== null) {
            $copy->write($this->document);
        }
        // A deleted document that was never copied has nothing to annul.
        $copy->mark($this->consecutive, $state);
        $copy->saveVersion($this->consecutive, $this->revision, $hash, $this->state);
        $connection->commit();

        return $this->answer('synced', match (true) {
            $state !== $this->state => 'Copia actualizada; sigue pagada mientras AMS recibe su recibo de caja.',
            $this->document === null => 'Copia anulada.',
            default => 'Copia actualizada.',
        }, $this->revision, $state);
    }

    /**
     * @param  int  $revision  the one the copy has
     * @param  string  $state  the one the copy has
     */
    private function answer(string $outcome, string $message, int $revision, string $state, bool $isSkipped = false, bool $isReplay = false): AmsAnswer
    {
        return AmsAnswer::done($outcome, $message, [
            'consecutive' => $this->consecutive, 'revision' => $revision, 'state' => $state, 'skipped' => $isSkipped, 'replayed' => $isReplay,
        ]);
    }
}
