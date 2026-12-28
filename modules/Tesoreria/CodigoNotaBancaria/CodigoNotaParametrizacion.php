<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CodigoNotaBancaria;

use Modules\Tesoreria\Parametrizacion\Anomalia;

/**
 * Lo que está mal en la configuración de un código de nota bancaria.
 *
 * Errores, porque la nota no se puede hacer o entra mal al presupuesto: sin
 * concepto, o con uno sin cuenta contable; un rubro incompleto o que ya no
 * existe; un gasto con rubro de ingresos.
 *
 * Avisos: un ingreso sin rubro (es correcto si el dinero es de terceros) y un
 * ingreso con rubro cuya cuenta contable no es de ingresos.
 */
final class CodigoNotaParametrizacion
{
    /** Clase de la cuenta contable => qué es, si no es de ingresos. */
    private const array NOT_INCOME = ['2' => 'de pasivo (dinero que se le debe a otro)', '5' => 'de gasto', '6' => 'de costo'];

    /**
     * @param  bool  $conceptExists  si el concepto está en el catálogo
     * @param  array<string, string>  $accounts  centro de costo => cuenta contable del concepto, vacía si no tiene
     * @param  bool  $accountEnabled  si la cuenta presupuestal es una de ingresos seleccionada de detalle
     * @param  bool  $accountIsClassified  si pide cuenta clasificadora
     * @return list<Anomalia>  primero los errores
     */
    public static function diagnose(TipoCodigo $type, ?ConfiguracionNota $settings, bool $conceptExists, array $accounts, bool $accountEnabled, bool $accountIsClassified, bool $sourceExists): array
    {
        if ($settings === null || $settings->concept === '') {
            return [new Anomalia('Sin concepto contable', 'No tiene concepto contable: no se puede usar en una nota.', true)];
        }

        $accounts = array_filter($accounts, static fn (string $account): bool => $account !== '');
        $errors = $warnings = [];
        if (! $conceptExists) {
            $errors[] = new Anomalia('Concepto que no existe', "El concepto contable {$settings->concept} ya no existe.", true);
        } elseif ($accounts === []) {
            $errors[] = new Anomalia('Concepto sin cuenta contable', "El concepto {$settings->concept} no tiene cuenta contable vigente en ningún centro de costo: no se puede usar en una nota.", true);
        }

        if ($type === TipoCodigo::Gasto) {
            if ($settings->account !== '') {
                $errors[] = new Anomalia('Gasto con rubro de ingresos', "Es un gasto y tiene el rubro {$settings->account}: la nota lo sumaría al recaudo.", true);
            }

            return $errors;
        }

        if ($settings->account === '') {
            $warnings[] = new Anomalia('No entra al presupuesto', 'No tiene rubro: lo que abone el banco no se registra como ingreso. Es correcto solo si el dinero es de terceros.', false);

            return [...$errors, ...$warnings];
        }
        if (! $accountEnabled) {
            $errors[] = new Anomalia('Rubro no habilitado', "La cuenta presupuestal {$settings->account} no está entre las cuentas de ingresos seleccionadas.", true);
        }
        if ($settings->source === '') {
            $errors[] = new Anomalia('Rubro sin fuente', "La cuenta presupuestal {$settings->account} no tiene fuente: la nota no la registra en el presupuesto.", true);
        } elseif (! $sourceExists) {
            $errors[] = new Anomalia('Fuente que no existe', "La fuente {$settings->source} no está en el catálogo.", true);
        }
        if ($accountIsClassified && $settings->classifierAccount === '') {
            $errors[] = new Anomalia('Sin cuenta clasificadora', "La cuenta presupuestal {$settings->account} requiere cuenta clasificadora.", true);
        }
        foreach ($accounts as $account) {
            $kind = self::NOT_INCOME[$account[0]] ?? null;
            if ($kind !== null) {
                $warnings[] = new Anomalia('Contabilidad y presupuesto no coinciden', "Entra al presupuesto como ingreso, pero su cuenta contable {$account} es {$kind}. Confírmelo con contabilidad.", false);
                break;
            }
        }

        return [...$errors, ...$warnings];
    }
}
