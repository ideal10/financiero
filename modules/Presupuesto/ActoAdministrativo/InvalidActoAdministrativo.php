<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

use DomainException;

/**
 * Un acto administrativo que no se puede guardar, editar ni anular. El
 * mensaje se muestra tal cual al usuario; $errors trae los mensajes de cada
 * campo del formulario, que la pantalla muestra debajo de él.
 */
final class InvalidActoAdministrativo extends DomainException
{
    /**
     * @param  array<string, list<string>>  $errors  campo => mensajes
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
