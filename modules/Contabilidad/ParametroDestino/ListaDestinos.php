<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ParametroDestino;

/**
 * Las dos listas de destinos de Parametrización > Contabilidad > Destino de
 * compra. Se manejan igual, cada una con sus tablas; solo la de salidas de
 * almacén dice desde qué fecha rige cada rango de cuentas.
 */
enum ListaDestinos
{
    case Compra;
    case SalidaAlmacen;

    public function tabla(): string
    {
        return $this === self::Compra ? 'almdestinocompra' : 'almdestinocompra_almacen';
    }

    public function tablaRangos(): string
    {
        return $this === self::Compra ? 'almdestinocompra_det' : 'almdestinocompra_det_almacen';
    }

    /** El nombre de la función en el reporte de auditoría. */
    public function funcion(): string
    {
        return $this === self::Compra ? 'Destinos de compra' : 'Destinos de salida de almacén';
    }

    public function conFecha(): bool
    {
        return $this === self::SalidaAlmacen;
    }

    /** Lo que cabe en la columna `nombre`. */
    public function largoNombre(): int
    {
        return $this === self::Compra ? 200 : 300;
    }
}
