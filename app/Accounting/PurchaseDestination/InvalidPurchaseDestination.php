<?php

declare(strict_types=1);

namespace App\Accounting\PurchaseDestination;

use RuntimeException;

/**
 * Radicar destino de compra refused an RP or a change; the message is the
 * one the screen shows.
 */
final class InvalidPurchaseDestination extends RuntimeException
{
    /**
     * @param  bool  $alreadyFiled  the RP already has a filing that is not annulled
     */
    public function __construct(string $message, public readonly bool $alreadyFiled = false)
    {
        parent::__construct($message);
    }
}
