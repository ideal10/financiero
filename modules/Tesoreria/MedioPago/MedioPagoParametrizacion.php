<?php

declare(strict_types=1);

namespace Modules\Tesoreria\MedioPago;

use Modules\Tesoreria\Parametrizacion\Anomalia;

/**
 * Lo que está mal en un medio de pago. Es error lo que deja el documento sin
 * cuenta contable o sin tercero, y el tercero repetido: un recaudo guarda solo
 * el NIT, y con dos medios toma el primero.
 */
final class MedioPagoParametrizacion
{
    /**
     * @param  object|null  $chart  la cuenta contable (`tipo`, `estado`), null si no existe
     * @param  bool|null  $thirdPartyIsActive  null si no es un tercero
     * @param  list<string>  $sameThirdParty  los nombres de los otros medios activos con el mismo tercero
     * @param  bool  $isBankAccount  si la cuenta contable es la de una cuenta bancaria
     * @param  bool  $isRepeated  si otro medio del mismo uso tiene el mismo número
     * @return list<Anomalia>  primero los errores
     */
    public static function diagnose(MedioPago $medio, ?object $chart, ?bool $thirdPartyIsActive, array $sameThirdParty, bool $isBankAccount, bool $isRepeated): array
    {
        $errors = $warnings = [];
        if ($isRepeated) {
            $errors[] = new Anomalia('Número repetido', "Hay otro medio de {$medio->use->label()} con el número {$medio->number}: el proceso toma cualquiera.", true);
        }
        if ($medio->account === '') {
            $errors[] = new Anomalia('Sin cuenta contable', 'No tiene cuenta contable: no se puede contabilizar.', true);
        } elseif ($chart === null) {
            $errors[] = new Anomalia('Cuenta contable que no existe', "La cuenta contable {$medio->account} no está en el plan de cuentas.", true);
        } elseif (strcasecmp((string) $chart->tipo, 'Auxiliar') !== 0 || (string) $chart->estado !== 'S') {
            $errors[] = new Anomalia('Cuenta contable no disponible', "La cuenta contable {$medio->account} está inactiva o no es auxiliar: no recibe movimientos.", true);
        } elseif ($isBankAccount) {
            $warnings[] = new Anomalia('Es una cuenta bancaria', "La cuenta contable {$medio->account} es la de una cuenta bancaria: un medio sin situación de fondos no mueve el banco.", false);
        }

        if ($medio->use->hasThirdParty()) {
            if ($medio->thirdParty === '') {
                $errors[] = new Anomalia('Sin tercero', 'No tiene tercero: los recaudos no lo encuentran.', true);
            } elseif ($thirdPartyIsActive === null) {
                $errors[] = new Anomalia('Tercero que no existe', "El tercero {$medio->thirdParty} no existe.", true);
            } elseif (! $thirdPartyIsActive) {
                $warnings[] = new Anomalia('Tercero inactivo', "El tercero {$medio->thirdParty} está inactivo.", false);
            }
            if ($sameThirdParty !== []) {
                $errors[] = new Anomalia('Tercero repetido', "El tercero {$medio->thirdParty} también es de ".implode(', ', $sameThirdParty).': el recaudo toma el primero.', true);
            }
        }

        return [...$errors, ...$warnings];
    }
}
