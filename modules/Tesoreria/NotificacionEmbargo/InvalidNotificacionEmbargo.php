<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotificacionEmbargo;

use DomainException;

/**
 * La notificación no se puede guardar; el mensaje, en español, dice por qué.
 */
final class InvalidNotificacionEmbargo extends DomainException
{
}
