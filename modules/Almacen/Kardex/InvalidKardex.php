<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use RuntimeException;

/**
 * Por qué no se puede guardar, para mostrarlo al usuario.
 */
final class InvalidKardex extends RuntimeException
{
    /** Lo que los parámetros pueden dejar en un aviso. */
    public const string STOCK = 'stock';

    public const string SOPORTE = 'soporte';

    /**
     * @param  string  $warning  STOCK o SOPORTE si es un aviso que se puede aceptar; '' si no
     */
    public function __construct(string $message, public readonly string $warning = '')
    {
        parent::__construct($message);
    }
}
