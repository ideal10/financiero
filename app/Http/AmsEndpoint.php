<?php

declare(strict_types=1);

namespace App\Http;

use App\Identity\Identity;
use App\Request;
use App\Tenancy;
use App\UnknownTenant;
use Closure;
use Modules\Contabilidad\Comprobante\ClosedPeriod;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\MissingUser;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\IndustriaComercio\ContabilizacionIcaRefused;
use Modules\Tesoreria\PagoElectronico\ReversalRefused;
use mysqli_sql_exception;
use PDOException;
use Throwable;

/**
 * What every api/*.php script runs in: it resolves the tenant, checks AMS's
 * token and the method, reads the request, runs the script's handler and
 * answers in JSON whatever happens, as an AmsAnswer. A script holds only what
 * its endpoint does.
 *
 * The handler gets an AmsRequest and returns an AmsAnswer, or throws: an
 * AmsFailure, or one of the refusals of the accounting code, which the
 * exception map here turns into its code. A transaction it left open is
 * rolled back.
 */
final class AmsEndpoint
{
    /** MariaDB errors that mean the database could not be reached or was lost. */
    private const array CONNECTION_ERRORS = [1040, 1044, 1045, 1049, 1053, 2002, 2006, 2013, 2055];

    private static bool $serving = false;

    /**
     * Serves a read.
     *
     * @param  Closure(AmsRequest): AmsAnswer  $handle
     * @param  Closure(): ?AmsAnswer|null  $refusal  checks who calls, instead of ams_inbound_token_refusal()
     */
    public static function get(string $type, Closure $handle, ?Closure $refusal = null): void
    {
        self::serve('GET', $type, $handle, refusal: $refusal);
    }

    /**
     * Serves a write, whose body is a JSON object.
     *
     * @param  Closure(AmsRequest): AmsAnswer  $handle
     * @param  bool  $takesDryRun  whether the handler can say what it would book without saving it
     * @param  Closure(): ?AmsAnswer|null  $refusal  checks who calls, instead of ams_inbound_token_refusal()
     */
    public static function post(string $type, Closure $handle, bool $takesDryRun = false, ?Closure $refusal = null): void
    {
        self::serve('POST', $type, $handle, $takesDryRun, $refusal);
    }

    /**
     * Whether this request is one of AMS's, for the legacy bootstrap code that
     * answers by itself (sin_conexion() in comun.inc).
     */
    public static function isServing(): bool
    {
        return self::$serving;
    }

    /**
     * @param  Closure(AmsRequest): AmsAnswer  $handle
     * @param  Closure(): ?AmsAnswer|null  $refusal
     */
    private static function serve(string $method, string $type, Closure $handle, bool $takesDryRun = false, ?Closure $refusal = null): void
    {
        ini_set('display_errors', '0');
        self::$serving = true;
        header('Content-Type: application/json;charset=utf8');

        $request = null;
        $detail = '';

        try {
            self::resolveTenant();
            // The legacy bootstrap starts the session, which needs the tenant.
            require_once dirname(__DIR__, 2).'/comun.inc';

            $answer = ($refusal ?? ams_inbound_token_refusal(...))();
            if ($answer === null) {
                $request = self::request($method, $takesDryRun);
                // api/*.php work with exceptions, unlike the legacy pages comun.inc is for.
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
                $answer = $handle($request);
            }
        } catch (Throwable $e) {
            $request?->rollback();
            $answer = self::failureFor($e, $request);
            if (in_array($answer->body['code'], [AmsAnswer::INTERNAL, AmsAnswer::DATABASE_UNAVAILABLE], true)) {
                $detail = sprintf(' %s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine());
            }
        }

        self::log($type, $answer, $detail);
        $answer->send();
    }

    /**
     * @throws UnknownTenant
     */
    private static function resolveTenant(): void
    {
        if (Request::host() !== '' && Tenancy::isEnabled()) {
            Tenancy::current();
        }
    }

    /**
     * @throws AmsFailure when the method is another one, or for a dry run the endpoint does not take
     * @throws InvalidPayloadException when the body is not a JSON object
     */
    private static function request(string $method, bool $takesDryRun): AmsRequest
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
            throw new AmsFailure(AmsAnswer::PAYLOAD_INVALID, "Este servicio se llama con {$method}.");
        }
        if ($method === 'GET') {
            return new AmsRequest($_GET);
        }
        $isDryRun = ($_SERVER['HTTP_X_BRIDGE_DRY_RUN'] ?? '') === '1';
        if ($isDryRun && ! $takesDryRun) {
            throw AmsFailure::noDryRun();
        }

        $input = json_decode((string) file_get_contents('php://input'), true);

        if (! is_array($input)) {
            throw new InvalidPayloadException('El cuerpo de la solicitud debe ser un objeto JSON.');
        }
        $key = trim((string) ($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? ''));
        if (strlen($key) > 191) {
            throw new InvalidPayloadException('La llave del mensaje es demasiado larga.');
        }

        return new AmsRequest($input, $key === '' ? null : $key, (int) ($_SERVER['HTTP_X_BRIDGE_CONTRACT'] ?? 0), $isDryRun);
    }

    private static function failureFor(Throwable $e, ?AmsRequest $request): AmsAnswer
    {
        return match (true) {
            $e instanceof AmsFailure => AmsAnswer::failure($e->amsCode, $e->amsMessage, $e->data),
            $e instanceof UnknownTenant => AmsAnswer::failure(AmsAnswer::TENANT_UNKNOWN),
            $e instanceof MissingAccounts => AmsAnswer::failure(AmsAnswer::ACCOUNTS_MISSING, $e->getMessage(), ['missing' => $e->missing]),
            $e instanceof MissingUser => AmsAnswer::failure(AmsAnswer::USER_MISSING, $e->getMessage()),
            $e instanceof AmountMismatch => AmsAnswer::failure(AmsAnswer::AMOUNT_MISMATCH, $e->getMessage()),
            $e instanceof InvalidPayloadException => AmsAnswer::failure(AmsAnswer::PAYLOAD_INVALID, $e->getMessage()),
            $e instanceof ClosedPeriod && self::isUnknownUser($request) => AmsAnswer::failure(AmsAnswer::USER_MISSING),
            $e instanceof ClosedPeriod => AmsAnswer::failure(AmsAnswer::PERIOD_CLOSED, $e->getMessage()),
            $e instanceof InvalidComprobanteWrite,
            $e instanceof ReversalRefused,
            $e instanceof ContabilizacionIcaRefused => AmsAnswer::failure(AmsAnswer::PAYLOAD_INVALID, $e->getMessage()),
            self::isConnectionError($e) => AmsAnswer::failure(AmsAnswer::DATABASE_UNAVAILABLE),
            default => AmsAnswer::failure(AmsAnswer::INTERNAL),
        };
    }

    /**
     * A closed period is also what a user Financiero does not know gets, as
     * they have no lock date; staff fix that one in another place.
     */
    private static function isUnknownUser(?AmsRequest $request): bool
    {
        $document = $request?->input[UsuarioAms::FIELD] ?? null;
        if (! is_scalar($document) || trim((string) $document) === '') {
            return false;
        }

        try {
            return Identity::users()->byDocument(trim((string) $document)) === null;
        } catch (Throwable) {
            return false;
        }
    }

    private static function isConnectionError(?Throwable $e): bool
    {
        for (; $e !== null; $e = $e->getPrevious()) {
            $code = match (true) {
                $e instanceof PDOException => $e->errorInfo[1] ?? $e->getCode(),
                $e instanceof mysqli_sql_exception => $e->getCode(),
                default => null,
            };
            if (in_array($code, self::CONNECTION_ERRORS, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * One line per failure and per message AMS can be traced by its
     * correlation id, which is the same on every retry.
     */
    private static function log(string $type, AmsAnswer $answer, string $detail): void
    {
        $header = static fn (string $name): string => substr((string) preg_replace('/[^A-Za-z0-9:._-]/', '', (string) ($_SERVER[$name] ?? '')), 0, 191);
        $correlation = $header('HTTP_X_CORRELATION_ID');
        if ($correlation === '' && $answer->status < 400) {
            return;
        }

        error_log(sprintf(
            '[ams-bridge] %s correlation=%s key=%s %d %s%s',
            $type,
            $correlation === '' ? '-' : $correlation,
            $header('HTTP_IDEMPOTENCY_KEY') ?: '-',
            $answer->status,
            $answer->body['code'] ?? $answer->body['outcome'] ?? 'ok',
            str_replace(["\r", "\n"], ' ', $detail),
        ));
    }
}
