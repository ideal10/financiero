<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use AMS\BridgeAnswer;
use AMS\BridgeClient;
use App\Http\AmsContract;
use App\Query;
use mysqli;

/**
 * The outbox: what this side has to tell AMS, written in the transaction of
 * what it tells (`ams_salidas`). So a receipt that is saved is always told,
 * and one that is not never is, whether AMS answers or not. SalidasSender
 * delivers it.
 *
 * States: `pendiente` waits for its turn; `enviando` is taken by a request,
 * which has until `proximo_intento` to say what came of it; `enviado` was
 * accepted; `revisar` was refused for what it says and waits for staff;
 * `resuelto` needs nothing more, because it was undone.
 *
 * What has to be undone in AMS if this side never gets to save its part is
 * queued before asking for it (arm()) and closed with what is saved (disarm()):
 * it leaves by itself when nobody closes it, however the request ended.
 */
final readonly class SalidasRepository
{
    public const string TABLE = 'ams_salidas';

    /** The migration runs this too: the cash desk may come before anybody signs in again. */
    public const string CREATE_TABLE = 'CREATE TABLE IF NOT EXISTS '.self::TABLE.' (
        id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        tipo VARCHAR(40) NOT NULL,
        llave VARCHAR(191) NOT NULL,
        grupo VARCHAR(60) NOT NULL,
        cuerpo TEXT NOT NULL,
        huella CHAR(64) NOT NULL,
        correlacion CHAR(26) NOT NULL,
        estado VARCHAR(10) NOT NULL,
        intentos INT NOT NULL DEFAULT 0,
        proximo_intento DATETIME NOT NULL,
        codigo VARCHAR(60) NULL,
        mensaje VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
        respuesta TEXT NULL,
        creado_por VARCHAR(50) NOT NULL,
        creado_en DATETIME NOT NULL,
        enviado_en DATETIME NULL,
        UNIQUE KEY llave (llave),
        KEY grupo_estado (grupo, estado),
        KEY estado_intento (estado, proximo_intento)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci';

    /** How long a request has to deliver what it took; then another may take it. */
    private const int LEASE_SECONDS = 300;

    /** Seconds until the next attempt, by the attempts made; then, every hour. */
    private const array BACKOFF = [1 => 30, 2 => 120, 3 => 600, 4 => 1800];

    private const int LONGEST_BACKOFF = 3600;

    /** Bytes of a TEXT column. */
    private const int LONGEST_ANSWER = 65535;

    /** A condition: AMS never heard of the message. */
    private const string UNTOLD = "estado = 'pendiente' AND intentos = 0";

    /** The bodies are ASCII, so the table's charset does not matter. */
    private const int JSON = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES;

    public function __construct(private mysqli $connection)
    {
    }

    /** DDL ends an open transaction, so this goes before it. */
    public function createTable(): void
    {
        Query::execute($this->connection, self::CREATE_TABLE);
    }

    /**
     * Queues a message, inside the transaction of what it tells.
     *
     * @param  array<string, mixed>  $body
     * @param  string  $user  who did it
     */
    public function queue(TipoSalida $type, string $key, string $group, array $body, string $user): void
    {
        $this->insert($type, $key, $group, $body, $user);
    }

    /**
     * Queues a message that leaves in $seconds unless disarm() closes it first.
     * Call it outside a transaction: it must be there whatever happens next.
     * Arming it again, while it has not left, gives it the whole time again.
     *
     * @param  array<string, mixed>  $body
     * @return bool false when it already left or was closed
     */
    public function arm(TipoSalida $type, string $key, string $group, array $body, string $user, int $seconds): bool
    {
        $this->insert($type, $key, $group, $body, $user, $seconds, ' ON DUPLICATE KEY UPDATE proximo_intento = IF('.self::UNTOLD.', VALUES(proximo_intento), proximo_intento)');

        return Query::select($this->connection, 'SELECT 1 FROM '.self::TABLE.' WHERE llave = ? AND '.self::UNTOLD, [$key]) !== [];
    }

    /**
     * Closes an armed message in the transaction of what made it unnecessary.
     *
     * @return bool false when it already left: what it undoes does not stand
     */
    public function disarm(string $key): bool
    {
        return Query::execute($this->connection, 'UPDATE '.self::TABLE." SET estado = 'resuelto' WHERE llave = ? AND ".self::UNTOLD, [$key]) === 1;
    }

    /**
     * Queues what undoes an earlier message. When AMS was never told of that
     * one, neither has to be sent.
     *
     * @param  string  $undoneKey  the earlier message's
     * @param  array<string, mixed>  $body
     */
    public function queueReversal(TipoSalida $type, string $key, string $undoneKey, string $group, array $body, string $user): void
    {
        // Locked, so a request that is about to send it waits, and then finds it closed.
        $isUntold = Query::select($this->connection, 'SELECT id FROM '.self::TABLE.' WHERE llave = ? AND '.self::UNTOLD.' FOR UPDATE', [$undoneKey]) !== [];
        $this->queue($type, $key, $group, $body, $user);
        if ($isUntold) {
            Query::execute($this->connection, 'UPDATE '.self::TABLE." SET estado = 'resuelto' WHERE llave IN (?, ?)", [$undoneKey, $key]);
        }
    }

    /**
     * Takes the oldest message that is due and has none of its document
     * before it, or null. Only one request gets each.
     *
     * @param  string|null  $group  only of this document
     */
    public function take(?string $group = null): ?Salida
    {
        // The ones a request took and never told what came of them.
        Query::execute($this->connection, 'UPDATE '.self::TABLE." SET estado = 'pendiente' WHERE estado = 'enviando' AND proximo_intento <= NOW()");

        while (true) {
            $row = Query::select(
                $this->connection,
                'SELECT * FROM '.self::TABLE." s
                  WHERE s.estado = 'pendiente' AND s.proximo_intento <= NOW()".($group === null ? '' : ' AND s.grupo = ?').'
                    AND NOT EXISTS (SELECT 1 FROM '.self::TABLE." a WHERE a.grupo = s.grupo AND a.id < s.id AND a.estado IN ('pendiente', 'enviando'))
                  ORDER BY s.id LIMIT 1",
                $group === null ? [] : [$group],
            )[0] ?? null;
            if ($row === null) {
                return null;
            }
            $taken = Query::execute(
                $this->connection,
                'UPDATE '.self::TABLE." SET estado = 'enviando', intentos = intentos + 1, proximo_intento = NOW() + INTERVAL ".self::LEASE_SECONDS." SECOND
                  WHERE id = ? AND estado = 'pendiente' AND proximo_intento <= NOW()",
                [$row['id']],
            );
            if ($taken === 1) {
                return Salida::fromRow($row);
            }
        }
    }

    /**
     * Writes down what came of a message that was taken.
     */
    public function settle(Salida $message, BridgeAnswer $answer): void
    {
        $body = $answer->body === null ? null : json_encode($answer->body, self::JSON);
        // An error page with its trace may not fit: cut, it would not be JSON any more.
        $values = [$answer->code, mb_substr($answer->message, 0, 500), strlen((string) $body) > self::LONGEST_ANSWER ? null : $body];
        $where = " WHERE id = ? AND estado = 'enviando'";

        if ($answer->isDone()) {
            Query::execute($this->connection, 'UPDATE '.self::TABLE." SET estado = 'enviado', enviado_en = NOW(), codigo = ?, mensaje = ?, respuesta = ?{$where}", [...$values, $message->id]);
            if (isset($message->body['receipt_key'])) {
                // AMS has undone the receipt, or never had it: nobody has to look at why it was refused.
                Query::execute($this->connection, 'UPDATE '.self::TABLE." SET estado = 'resuelto' WHERE llave = ? AND estado = 'revisar'", [$message->body['receipt_key']]);
            }

            return;
        }
        if ($answer->isData()) {
            Query::execute($this->connection, 'UPDATE '.self::TABLE." SET estado = 'revisar', codigo = ?, mensaje = ?, respuesta = ?{$where}", [...$values, $message->id]);

            return;
        }

        $attempts = (int) Query::select($this->connection, 'SELECT intentos FROM '.self::TABLE.' WHERE id = ?', [$message->id])[0]['intentos'];
        // Nothing reached the document while the bridge is not set up, so that attempt does not count.
        $spent = $answer->isConfig() ? 1 : 0;
        $wait = $answer->retryAfter ?? ($answer->isConfig() ? self::BACKOFF[1] : self::BACKOFF[$attempts] ?? self::LONGEST_BACKOFF);
        Query::execute(
            $this->connection,
            'UPDATE '.self::TABLE." SET estado = 'pendiente', codigo = ?, mensaje = ?, respuesta = ?, intentos = intentos - ?, proximo_intento = NOW() + INTERVAL ? SECOND{$where}",
            [...$values, $spent, $wait, $message->id],
        );
    }

    /** Makes what a document still owes due now, whatever it was waiting for. */
    public function hurry(string $group): void
    {
        Query::execute($this->connection, 'UPDATE '.self::TABLE." SET proximo_intento = NOW() WHERE grupo = ? AND estado = 'pendiente'", [$group]);
    }

    /**
     * How a message is, and what AMS last said of it.
     *
     * @return array{state: string, message: string}|null
     */
    public function find(string $key): ?array
    {
        $row = Query::select($this->connection, 'SELECT estado, mensaje FROM '.self::TABLE.' WHERE llave = ?', [$key])[0] ?? null;

        return $row === null ? null : ['state' => (string) $row['estado'], 'message' => (string) $row['mensaje']];
    }

    /**
     * What these messages say, whatever came of them.
     *
     * @param  list<string>  $keys
     * @return array<string, array<string, mixed>> by key, without the ones that do not exist
     */
    public function bodies(array $keys): array
    {
        if ($keys === []) {
            return [];
        }
        $rows = Query::select($this->connection, 'SELECT llave, cuerpo FROM '.self::TABLE.' WHERE llave IN ('.implode(', ', array_fill(0, count($keys), '?')).')', $keys);

        return array_map(static fn (string $body): array => json_decode($body, true, flags: JSON_THROW_ON_ERROR), array_column($rows, 'cuerpo', 'llave'));
    }

    /**
     * Whether there is something of the document that AMS has not taken: what it answers of it may be old.
     *
     * @param  TipoSalida|null  $type  only of these messages
     */
    public function hasUndelivered(string $group, ?TipoSalida $type = null): bool
    {
        return Query::select(
            $this->connection,
            'SELECT 1 FROM '.self::TABLE." WHERE grupo = ? AND estado IN ('pendiente', 'enviando', 'revisar')".($type === null ? '' : ' AND tipo = ?').' LIMIT 1',
            $type === null ? [$group] : [$group, $type->value],
        ) !== [];
    }

    /**
     * What is waiting, for api/health.php and api/ams-outbox-flush.php.
     *
     * @return array{pending: int, failed: int, oldest_at: string|null}
     */
    public function backlog(): array
    {
        $row = Query::select($this->connection, 'SELECT COALESCE(SUM(estado <> \'revisar\'), 0) AS pending, COALESCE(SUM(estado = \'revisar\'), 0) AS failed,
                UNIX_TIMESTAMP(MIN(IF(estado <> \'revisar\', creado_en, NULL))) AS oldest_at
               FROM '.self::TABLE." WHERE estado IN ('pendiente', 'enviando', 'revisar')")[0];

        return [
            'pending' => (int) $row['pending'],
            'failed' => (int) $row['failed'],
            'oldest_at' => $row['oldest_at'] === null ? null : date('c', (int) $row['oldest_at']),
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  int  $seconds  until it is due
     */
    private function insert(TipoSalida $type, string $key, string $group, array $body, string $user, int $seconds = 0, string $onDuplicate = ''): void
    {
        Query::execute(
            $this->connection,
            'INSERT INTO '.self::TABLE." (tipo, llave, grupo, cuerpo, huella, correlacion, estado, proximo_intento, creado_por, creado_en)
             VALUES (?, ?, ?, ?, ?, ?, 'pendiente', NOW() + INTERVAL ? SECOND, ?, NOW()){$onDuplicate}",
            [$type->value, $key, $group, json_encode($body, self::JSON), AmsContract::hash($body), BridgeClient::correlationId(), $seconds, $user],
        );
    }
}
