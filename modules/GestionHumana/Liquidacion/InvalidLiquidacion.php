<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

use DomainException;

/** Lo que se envió no se puede guardar; el mensaje es para el usuario. */
final class InvalidLiquidacion extends DomainException
{
    /** @param  string  $campo  el del formulario */
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }

    public static function cambio(): self
    {
        return new self('Los datos de la nómina cambiaron desde que los abrió. Vuelva a escogerla y revise los valores.', 'filas');
    }

    public static function noDisponible(): self
    {
        return new self('Ya fue liquidada o anulada. Actualice la página y escoja otra.', 'preliquidacion');
    }

    public static function cerrada(): self
    {
        return new self('No se puede modificar: está anulada, en una planilla o en una solicitud de CDP.');
    }

    public static function fecha(): self
    {
        return new self('Escriba la fecha de la liquidación.', 'fecha');
    }

    public static function sinVariable(string $parametro): self
    {
        return new self("Escoja la variable de {$parametro} en Parámetros de nómina.");
    }

    public static function sinDiferencias(): self
    {
        return new self('No hay retroactivo por pagar: se liquidó con los valores actuales o la diferencia ya se pagó.', 'preliquidacion');
    }

    public static function valor(string $empleado, string $aporte): self
    {
        return new self("El valor de {$aporte} de {$empleado} no es válido.", 'filas');
    }
}
