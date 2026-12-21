<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SeleccionCuentas;

/**
 * Los dos catálogos CCPET que la entidad adapta: sus cuentas, las que marca
 * para trabajar (por dependencia) y el presupuesto inicial donde se usan.
 */
enum CatalogoPresupuestal: string
{
    case Gastos = 'gastos';
    case Ingresos = 'ingresos';

    public function nombre(): string
    {
        return $this === self::Gastos ? 'gastos' : 'ingresos';
    }

    /** El catálogo CCPET, con las cuentas auxiliares de cada dependencia. */
    public function tablaCuentas(): string
    {
        return $this === self::Gastos ? 'cuentasccpet' : 'cuentasingresosccpet';
    }

    /** Las cuentas que la entidad marcó para trabajar, por dependencia. */
    public function tablaSeleccionadas(): string
    {
        return $this === self::Gastos ? 'cuentasgastosccpetseleccionadas' : 'cuentasingresosccpetseleccionadas';
    }

    /** El presupuesto inicial, donde se revisa si un auxiliar está en uso. */
    public function tablaInicial(): string
    {
        return $this === self::Gastos ? 'ccpetinicialgastosfun' : 'ccpetinicialing';
    }

    /** El largo de `nombre_auxiliar` en la tabla del catálogo. */
    public function largoNombreAuxiliar(): int
    {
        return $this === self::Gastos ? 100 : 1000;
    }

    /** La otra pantalla, para pasar de una a otra. */
    public function otro(): self
    {
        return $this === self::Gastos ? self::Ingresos : self::Gastos;
    }
}
