<?php

declare(strict_types=1);

namespace Modules\Administracion;

/**
 * El nombre de un módulo como se muestra. El catálogo (`modulos`) tiene mal
 * escrito el de Administración, y de ese nombre sale la dirección de su
 * portada (principal/modulo/adminstracion): se corrige al mostrarlo, no allá.
 */
final class NombreModulo
{
    private const array CORRECTED = ['Adminstración' => 'Administración'];

    public static function shown(string $name): string
    {
        return self::CORRECTED[trim($name)] ?? $name;
    }
}
