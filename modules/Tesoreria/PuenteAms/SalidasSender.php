<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use AMS\BridgeClient;
use mysqli;
use Throwable;

/**
 * Delivers the outbox (SalidasRepository) to AMS. Nothing runs by itself on
 * this side, so it goes out right after what it tells is saved, and what is
 * left, when AMS asks for it every minute (api/ams-outbox-flush.php).
 */
final readonly class SalidasSender
{
    public const string SENT = 'aviso a AMS enviado';

    /** The most a person waits for AMS with a receipt already saved. */
    private const float DESK_SECONDS = 5;

    /** The most a call takes, and all of them, when AMS asks: it waits 30. */
    private const float CALL_SECONDS = 10;

    private const float FLUSH_SECONDS = 15;

    /** Too little to be worth a call. */
    private const float LEAST_SECONDS = 0.5;

    private SalidasRepository $messages;

    public function __construct(mysqli $connection, private BridgeClient $ams = new BridgeClient())
    {
        $this->messages = new SalidasRepository($connection);
    }

    /**
     * Sends everything that is due.
     *
     * @return array{sent: int, failed: int} how many AMS took and how many wait now for staff
     */
    public function flush(): array
    {
        return $this->send(null, self::FLUSH_SECONDS);
    }

    /**
     * Sends what a document still owes, now. It never throws: what it tells
     * is already saved, and it is tried again.
     */
    public function deliver(string $group): void
    {
        try {
            $this->messages->hurry($group);
            $this->send($group, self::DESK_SECONDS);
        } catch (Throwable $e) {
            error_log("[ams-bridge] {$group}: {$e->getMessage()}");
        }
    }

    /**
     * How a message is, for staff; '' when there is nothing to tell AMS. It
     * never throws either.
     */
    public function notice(string $key): string
    {
        try {
            $message = $this->messages->find($key);
        } catch (Throwable $e) {
            error_log("[ams-bridge] {$key}: {$e->getMessage()}");
            $message = ['state' => 'pendiente', 'message' => ''];
        }

        return match ($message['state'] ?? 'resuelto') {
            'resuelto' => '',
            'enviado' => self::SENT,
            'revisar' => "AMS rechazó el aviso y hay que revisarlo: {$message['message']}",
            default => 'aviso a AMS pendiente',
        };
    }

    /**
     * @return array{sent: int, failed: int}
     */
    private function send(?string $group, float $seconds): array
    {
        $deadline = microtime(true) + $seconds;
        $result = ['sent' => 0, 'failed' => 0];

        while (($left = $deadline - microtime(true)) >= self::LEAST_SECONDS && ($message = $this->messages->take($group)) !== null) {
            $answer = $this->ams->post($message->type->path(), $message->body, $message->key, $message->correlationId, $message->type->outcomes(), min($left, self::CALL_SECONDS));
            $this->messages->settle($message, $answer);

            if ($answer->isDone()) {
                $result['sent']++;
            } elseif ($answer->isData()) {
                $result['failed']++;
                error_log("[ams-bridge] {$message->key}: {$answer->code} {$answer->message}");
            } elseif ($answer->isConfig() || in_array($answer->code, ['temporary.unreachable', 'temporary.rate_limited'], true)) {
                // The next one would get the same.
                break;
            }
        }

        return $result;
    }
}
