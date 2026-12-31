<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use AMS\BridgeClient;
use App\Http\AmsAnswer;
use App\Http\AmsFailure;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\PuenteAms\AvisoReciboCaja;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;
use mysqli;
use Throwable;

/**
 * What is owed of a property tax document, asked to AMS each time: the copy
 * here may be old, and collecting from it charged documents already paid
 * online or annulled. Without AMS's answer nothing is collected.
 */
final readonly class DeudaPredial
{
    private const string SILENCE = 'No se puede confirmar la deuda; intente de nuevo.';

    /** The most a person waits for the answer. */
    private const float SECONDS = 5;

    private CopiaLiquidacion $copy;

    private AvisoReciboCaja $notices;

    public function __construct(private mysqli $connection, private BridgeClient $ams = new BridgeClient())
    {
        $this->copy = new CopiaLiquidacion($connection);
        $this->notices = new AvisoReciboCaja($connection, $ams);
    }

    /** DDL ends an open transaction, so this goes before it. */
    public function ensureSchema(): void
    {
        $this->copy->ensureColumns();
        $this->notices->ensureTable();
    }

    /**
     * Asks for the document to show it, and writes the answer over the copy,
     * which the screen reads.
     *
     * @throws InvalidReciboCaja when it cannot be collected
     */
    public function open(string $number): void
    {
        $this->ensureSchema();
        $document = $this->confirm($number);
        $this->inTransaction(function () use ($document): void {
            $this->copy->lock($document->consecutive);
            // Somebody may have collected it since AMS answered.
            if (! $this->copy->isCollected($document->consecutive)) {
                $this->copy->write($document);
            }
        });
    }

    /**
     * The document as AMS has it now, still to be paid. When AMS says that it
     * is not, the copy is corrected.
     *
     * @throws InvalidReciboCaja when it cannot be collected
     */
    public function confirm(string $number): DocumentoPredial
    {
        $consecutive = ctype_digit($number) ? (int) $number : 0;
        if ($consecutive <= 0) {
            throw new InvalidReciboCaja("No hay una liquidación activa número {$number}.");
        }

        // A receipt or an annulment AMS does not know of yet changes its answer.
        $isSettled = $this->notices->settle($consecutive);
        $answer = $this->ams->get("/property-tax/documents/{$consecutive}", ['ready'], self::SECONDS);
        if (! $answer->isDone()) {
            throw new InvalidReciboCaja(match (true) {
                $answer->code === AmsAnswer::DOCUMENT_MISSING => "El documento {$consecutive} no existe en AMS.",
                $answer->isConfig(), $answer->isData() => "{$answer->message} ".self::SILENCE,
                default => 'AMS no responde. '.self::SILENCE,
            });
        }

        try {
            $document = DocumentoPredial::fromAnswer($answer->body ?? []);
        } catch (AmsFailure|InvalidPayloadException|AmountMismatch $e) {
            throw new InvalidReciboCaja("AMS envió el documento {$consecutive} con datos que no se pueden recaudar: {$e->getMessage()}");
        }
        if ($document->consecutive !== $consecutive) {
            throw new InvalidReciboCaja("AMS envió otro documento en lugar del {$consecutive}. ".self::SILENCE);
        }
        if ($document->state !== DocumentoPredial::OPEN) {
            $isPaid = $document->state === DocumentoPredial::PAID;
            if ($isSettled) {
                $this->inTransaction(fn (): bool => $this->copy->mark($consecutive, $isPaid ? 'P' : 'N'));
            }

            throw new InvalidReciboCaja("El documento {$consecutive} ".($isPaid ? 'ya está pagado' : 'está anulado').' en AMS.'.($isSettled ? '' : ' Hay avisos de este documento que AMS todavía no recibe.'));
        }
        if ($document->payer === '') {
            throw new InvalidReciboCaja("El documento {$consecutive} no tiene contribuyente en AMS: asígnelo allá para poder recaudarlo.");
        }

        return $document;
    }

    private function inTransaction(callable $write): void
    {
        $this->connection->begin_transaction();
        try {
            $write();
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
