<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

/** What the desk shows after saving an agreement payment or its reversal. */
final readonly class AbonoGuardado
{
    /**
     * @param  string  $notice  how AMS was told; '' when it has nothing to know
     */
    public function __construct(public int $number, public string $notice)
    {
    }
}
