<?php

declare(strict_types=1);

namespace Modules\Mipg\Tareas;

/**
 * What somebody can do with a task they have open.
 */
enum AccionTarea: string
{
    /** Answer it: it is finished for them. */
    case Answer = 'contestar';

    /** Ask others; it stays open for them. */
    case Consult = 'consultar';

    /** Hand it over to somebody else; it is finished for them. */
    case Redirect = 'redirigir';

    /** Let others read it; it stays open for them. */
    case Share = 'compartir';

    /** `planacresponsables.estado` of who receives it. */
    public function recipientStatus(): string
    {
        return match ($this) {
            self::Answer, self::Share => 'LN',
            self::Consult => 'CN',
            self::Redirect => 'AR',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Answer => 'Contestó',
            self::Consult => 'Consultó',
            self::Redirect => 'Redirigió',
            self::Share => 'Compartió',
        };
    }
}
