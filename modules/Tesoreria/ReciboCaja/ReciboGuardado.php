<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

/**
 * A cash receipt that was just saved.
 */
final readonly class ReciboGuardado
{
    /**
     * @param  string  $notice  how AMS's notice is, for staff; '' when there is none (AvisoReciboCaja)
     */
    public function __construct(public int $number, public string $notice = '')
    {
    }
}
