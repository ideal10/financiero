<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

/**
 * Lo que se contabiliza de los activos fijos, cada cosa en sus dos tablas; el
 * valor es el de la ruta.
 */
enum TipoActivo: string
{
    case Creacion = 'creacion';
    case Depreciacion = 'depreciacion';
    case Deterioro = 'deterioro';

    /** El de la ruta, que no distingue mayúsculas. */
    public static function fromRuta(string $ruta): ?self
    {
        return self::tryFrom(strtolower($ruta));
    }

    public function nombre(): string
    {
        return match ($this) {
            self::Creacion => 'Creación de activos',
            self::Depreciacion => 'Depreciación de activos',
            self::Deterioro => 'Deterioro de activos',
        };
    }

    public function tabla(): string
    {
        return match ($this) {
            self::Creacion => 'acti_activos_cab',
            self::Depreciacion => 'acti_depreciacionactivos_cab',
            self::Deterioro => 'acti_deterioro_cab',
        };
    }

    public function detalle(): string
    {
        return match ($this) {
            self::Creacion => 'acti_activos_det',
            self::Depreciacion => 'acti_depreciacionactivos_det',
            self::Deterioro => 'acti_deterioro_det',
        };
    }

    /**
     * Las cuentas de cada fila: la columna de detalle() y su nombre.
     *
     * @return array<string, string>
     */
    public function cuentas(): array
    {
        return match ($this) {
            self::Creacion => ['cuenta_activo' => 'Activo', 'cuenta_perdida' => 'Pérdida', 'cuenta_recuperacion' => 'Recuperación', 'cuenta_retiro' => 'Retiro'],
            self::Depreciacion, self::Deterioro => ['cuenta_debito' => 'Débito', 'cuenta_credito' => 'Crédito'],
        };
    }

    /** Solo en la creación la cuenta depende de la disposición del activo; en las otras se guarda 0. */
    public function conDisposicion(): bool
    {
        return $this === self::Creacion;
    }
}
