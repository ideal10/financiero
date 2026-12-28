<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CuentaBancaria;

use Modules\Tesoreria\Parametrizacion\Anomalia;

/**
 * Lo que está mal en una cuenta bancaria. Es error lo que hace que ningún
 * documento la ofrezca, porque todos la buscan con su banco y su cuenta
 * contable (EgresoCatalog, RecaudoTransferenciaCatalog…), y el número repetido,
 * porque los documentos que guardan solo el número no saben cuál es.
 */
final class CuentaBancariaParametrizacion
{
    /** Las cifras seguidas que ya se toman por un número de cuenta. */
    private const int NUMBER_DIGITS = 8;

    /**
     * @param  object|null  $chart  la cuenta contable (`nombre`, `tipo`, `estado`), null si no existe
     * @param  bool|null  $bankIsActive  null si el banco no es un tercero
     * @param  list<string>  $sameNumber  las otras cuentas contables con el mismo número
     * @return list<Anomalia>  primero los errores
     */
    public static function diagnose(CuentaBancaria $account, ?object $chart, ?bool $bankIsActive, array $sameNumber): array
    {
        $errors = $warnings = [];
        if ($chart === null) {
            $errors[] = new Anomalia('Cuenta contable que no existe', "La cuenta contable {$account->account} no está en el plan de cuentas: ningún documento la ofrece.", true);
        } elseif (strcasecmp((string) $chart->tipo, 'Auxiliar') !== 0 || (string) $chart->estado !== 'S') {
            $errors[] = new Anomalia('Cuenta contable no disponible', "La cuenta contable {$account->account} está inactiva o no es auxiliar: no recibe movimientos.", true);
        }
        if ($bankIsActive === null) {
            $errors[] = new Anomalia('Banco que no existe', "El banco {$account->bank} no está entre los terceros: ningún documento la ofrece.", true);
        } elseif (! $bankIsActive) {
            $warnings[] = new Anomalia('Banco inactivo', 'El tercero del banco está inactivo.', false);
        }
        if ($account->number === '') {
            $errors[] = new Anomalia('Sin número', 'No tiene el número de la cuenta en el banco.', true);
        } elseif ($sameNumber !== []) {
            $errors[] = new Anomalia('Número repetido', "El número {$account->number} también está en ".implode(', ', $sameNumber).': los documentos no saben a cuál corresponde.', true);
        }

        $expected = TipoCuenta::deCuenta($account->account);
        if ($expected !== null && $expected->value !== $account->type) {
            $warnings[] = new Anomalia('Tipo no coincide', "Está como {$account->type}, pero la cuenta contable es de tipo {$expected->value}.", false);
        }
        $named = $chart === null ? '' : self::otherNumber((string) $chart->nombre, $account->number);
        if ($named !== '') {
            $warnings[] = new Anomalia('Número distinto en contabilidad', "Aquí es {$account->number}, y el nombre de la cuenta contable dice {$named}.", false);
        }

        return [...$errors, ...$warnings];
    }

    /**
     * El número que trae el nombre de la cuenta contable, si ninguno de los que
     * trae es el de la cuenta (a veces va sin los ceros o cortado); '' si coincide.
     */
    private static function otherNumber(string $name, string $number): string
    {
        preg_match_all('/\d{'.self::NUMBER_DIGITS.',}/', (string) preg_replace('/(?<=\d)-(?=\d)/', '', $name), $found);
        $number = ltrim($number, '0');
        foreach ($found[0] as $candidate) {
            $candidate = ltrim($candidate, '0');
            if ($number !== '' && (str_contains($candidate, $number) || str_contains($number, $candidate))) {
                return '';
            }
        }

        return $found[0][0] ?? '';
    }
}
