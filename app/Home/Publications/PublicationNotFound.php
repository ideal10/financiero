<?php

declare(strict_types=1);

namespace App\Home\Publications;

use RuntimeException;

/** The entity publication asked for doesn't exist (deleted meanwhile). */
final class PublicationNotFound extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('La publicación no existe o fue eliminada.');
    }
}
