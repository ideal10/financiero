<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CuentaBancaria;

/**
 * `tesobancosctas.tipo`. Solo desde una corriente se giran cheques.
 */
enum TipoCuenta: string
{
    case Ahorros = 'Ahorros';
    case Corriente = 'Corriente';

    /**
     * El que dice el Catálogo General de Cuentas: 111005 cuenta corriente y
     * 111006 cuenta de ahorro. Null si la cuenta contable no lo dice.
     */
    public static function deCuenta(string $account): ?self
    {
        return match (substr($account, 0, 6)) {
            '111005' => self::Corriente,
            '111006' => self::Ahorros,
            default => null,
        };
    }
}
