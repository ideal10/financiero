<?php

declare(strict_types=1);

namespace Modules\Administracion;

use DomainException;

/**
 * Un usuario o un perfil que no se puede guardar o eliminar como llegó. El
 * mensaje se le muestra a quien lo hace, y cada error va junto a su campo.
 */
final class InvalidFormulario extends DomainException
{
    /**
     * @param  array<string, string>  $errors  campo => qué le falta
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }

    /**
     * @param  array<string, string>  $errors  no vacío
     */
    public static function fields(array $errors): self
    {
        return new self(implode(' ', $errors), $errors);
    }
}
