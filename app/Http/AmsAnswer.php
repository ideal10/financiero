<?php

declare(strict_types=1);

namespace App\Http;

/**
 * One answer of an api/*.php endpoint to AMS: the envelope of the bridge
 * contract (AmsContract), its codes and their HTTP status. The prefix of a
 * code says what AMS does with it: `temporary.` is sent again, `config.`
 * pauses the entity until it is fixed and `data.` waits for staff.
 *
 * The keys AMS read before the contract (`error`, `already_processed`,
 * `id_recibos`, `numerotipo`, `already_reversed`…) stay beside the new ones.
 * `message` is shown to staff: Spanish, never SQL or an exception's text.
 */
final class AmsAnswer
{
    public const string TOKEN_MISSING = 'config.token_missing';

    public const string TOKEN_INVALID = 'config.token_invalid';

    public const string ACCOUNTS_MISSING = 'config.accounts_missing';

    public const string ENDPOINT_MISSING = 'config.endpoint_missing';

    public const string TENANT_UNKNOWN = 'config.tenant_unknown';

    public const string PAYLOAD_INVALID = 'data.payload_invalid';

    public const string AMOUNT_MISMATCH = 'data.amount_mismatch';

    public const string PAYER_MISSING = 'data.payer_missing';

    public const string USER_MISSING = 'data.user_missing';

    public const string PERIOD_CLOSED = 'data.period_closed';

    public const string DOCUMENT_MISSING = 'data.document_missing';

    /** What AMS sends no longer matches what is stored: a third party or a process changed meanwhile. */
    public const string CONFLICT = 'data.conflict';

    /** The message's key already booked another content. */
    public const string IDEMPOTENCY_CONFLICT = 'data.idempotency_conflict';

    /** The copy of an invoice is of another document: AMS gave its number twice. */
    public const string DOCUMENT_NUMBER_TAKEN = 'data.document_number_taken';

    public const string BOOKING_REVERSED = 'data.booking_reversed';

    public const string INSTALLMENT_NOT_OPEN = 'data.installment_not_open';

    public const string INTERNAL = 'temporary.internal';

    public const string DATABASE_UNAVAILABLE = 'temporary.database_unavailable';

    /** @var array<string, array{int, string}> each code's HTTP status and its message when none is given */
    private const array CODES = [
        self::TOKEN_MISSING => [401, 'La solicitud llegó sin token.'],
        self::TOKEN_INVALID => [403, 'El token no es el de esta entidad.'],
        self::ACCOUNTS_MISSING => [422, 'Falta parametrizar cuentas contables.'],
        self::ENDPOINT_MISSING => [404, 'Financiero no tiene este servicio.'],
        self::TENANT_UNKNOWN => [404, 'Financiero no reconoce esta entidad.'],
        self::PAYLOAD_INVALID => [422, 'Los datos de la solicitud no son válidos.'],
        self::AMOUNT_MISMATCH => [422, 'Las partes no suman el total.'],
        self::PAYER_MISSING => [422, 'El predio no tiene propietario principal.'],
        self::USER_MISSING => [422, 'El funcionario no existe en Financiero.'],
        self::PERIOD_CLOSED => [422, 'El periodo contable de la fecha está cerrado.'],
        self::DOCUMENT_MISSING => [404, 'El documento no existe en Financiero.'],
        self::CONFLICT => [409, 'Los datos cambiaron en Financiero.'],
        self::IDEMPOTENCY_CONFLICT => [409, 'Este mensaje ya se recibió con otro contenido.'],
        self::DOCUMENT_NUMBER_TAKEN => [409, 'Ese número ya pertenece a otro documento de AMS.'],
        self::BOOKING_REVERSED => [409, 'La reversión de este registro ya se recibió.'],
        self::INSTALLMENT_NOT_OPEN => [409, 'La cuota no está abierta en Financiero.'],
        self::INTERNAL => [500, 'Error inesperado.'],
        self::DATABASE_UNAVAILABLE => [503, 'La base de datos no está disponible.'],
    ];

    /**
     * @param  array<mixed>  $body
     * @param  resource|null  $file  sent instead of the body
     */
    private function __construct(public readonly int $status, public readonly array $body, private readonly mixed $file = null, private readonly int $size = 0)
    {
    }

    /**
     * The content of a file, as it is.
     *
     * @param  resource  $stream
     */
    public static function file(mixed $stream, int $size): self
    {
        return new self(200, [], $stream, $size);
    }

    /**
     * A success in the envelope. $data adds the keys of the endpoint and may
     * set `code`, for a success that still warns (health).
     *
     * @param  array<string, mixed>  $data
     */
    public static function done(string $outcome, string $message, array $data = [], int $status = 200): self
    {
        return new self($status, ['ok' => true, 'outcome' => $outcome, 'code' => null, 'retryable' => false, 'message' => $message, ...$data]);
    }

    /**
     * The body as it is, without the envelope: the reads older than the
     * contract keep their shape.
     *
     * @param  array<mixed>  $body
     */
    public static function plain(array $body): self
    {
        return new self(200, $body);
    }

    /**
     * @param  array<string, mixed>  $data  more keys of the answer
     */
    public static function failure(string $code, ?string $message = null, array $data = []): self
    {
        [$status, $default] = self::CODES[$code];
        $message ??= $default;

        return new self($status, [
            'ok' => false,
            'outcome' => null,
            'code' => $code,
            'retryable' => str_starts_with($code, 'temporary.'),
            'message' => $message,
            'error' => $message,
            ...$data,
        ]);
    }

    /**
     * The answer to a booking, from what was booked (`already_processed`,
     * `id_recibos`, `numerotipo`…).
     *
     * @param  array<string, mixed>  $result
     */
    public static function booked(array $result): self
    {
        return self::done('booked', 'Contabilizado.', [...$result, 'replayed' => ($result['already_processed'] ?? false) === true]);
    }

    /**
     * The answer to a dry run: the lines the voucher would have.
     *
     * @param  list<array{account: string, debit: string, credit: string}>  $entries
     */
    public static function wouldBook(array $entries): self
    {
        return self::done('would_book', 'No se guardó nada.', ['entries' => $entries]);
    }

    /**
     * The answer to a reversal, from what was reversed (`nothing_to_reverse`,
     * `already_reversed`, the vouchers voided).
     *
     * @param  array<string, mixed>  $result
     */
    public static function reversed(array $result): self
    {
        if (($result['nothing_to_reverse'] ?? false) === true) {
            return self::done('nothing_to_reverse', 'No había nada contabilizado; queda anotada la reversión.', ['replayed' => false, ...$result]);
        }

        $isReplay = ($result['already_reversed'] ?? false) === true;

        return self::done('reversed', 'Reversado.', [...($isReplay ? [] : ['reversed' => true]), ...$result, 'replayed' => $isReplay]);
    }

    public function send(): void
    {
        if ($this->file !== null) {
            header('Content-Type: application/octet-stream');
            header('Content-Length: '.$this->size);
            fpassthru($this->file);
            exit;
        }
        if (! headers_sent()) {
            header('Content-Type: application/json;charset=utf8');
        }
        JsonResponse::send($this->status, $this->body);
    }
}
