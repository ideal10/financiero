<?php

declare(strict_types=1);

namespace Modules\Tesoreria\VentaBienesServicios;

use Modules\Tesoreria\Parametrizacion\Anomalia;

/**
 * Lo que está mal en la parametrización de un ingreso de venta de bienes y
 * servicios.
 *
 * Errores, porque no se puede liquidar o se contabiliza incompleto: sin
 * concepto o con uno sin cuenta contable activa; sin cuenta presupuestal ni
 * fuentes (la liquidación lo da por no parametrizado, ver
 * LiquidacionCatalog); una cuenta no seleccionada o sin la clasificadora que
 * pide.
 *
 * Avisos: solo le falta la cuenta (no afecta el presupuesto) o solo las
 * fuentes.
 */
final class IngresoVentaParametrizacion
{
    /**
     * @param  object|null  $line  su línea (concepto, cuentapres, cuenta_clasificadora), o null si no tiene
     * @param  bool  $conceptExists  si el concepto está en el catálogo
     * @param  bool  $conceptHasAccount  si tiene una cuenta contable activa
     * @param  bool  $accountEnabled  si la cuenta está entre las cuentas de ingresos seleccionadas
     * @param  bool  $accountIsClassified  si la cuenta pide cuenta clasificadora
     * @return list<Anomalia>
     */
    public static function diagnose(?object $line, bool $conceptExists, bool $conceptHasAccount, bool $accountEnabled, bool $accountIsClassified, bool $hasSources): array
    {
        $concept = (string) ($line->concepto ?? '');
        $account = (string) ($line->cuentapres ?? '');
        $anomalias = [];

        if ($concept === '' || $concept === IngresoVentaForm::NONE) {
            $anomalias[] = new Anomalia('Sin concepto contable', 'No tiene concepto contable, por lo que no genera asiento.', true);
        } elseif (! $conceptExists || ! $conceptHasAccount) {
            $anomalias[] = new Anomalia('Concepto sin cuenta contable', "El concepto {$concept} no existe o no tiene cuenta contable activa, por lo que no genera asiento.", true);
        }

        if ($account === '' && ! $hasSources) {
            $anomalias[] = new Anomalia('Sin rubro de ingresos', 'No tiene cuenta presupuestal ni fuentes: no se puede liquidar.', true);
        } elseif ($account === '') {
            $anomalias[] = new Anomalia('Sin cuenta presupuestal', 'No tiene cuenta presupuestal: el recaudo no afecta el presupuesto.', false);
        } else {
            if (! $accountEnabled) {
                $anomalias[] = new Anomalia('Cuenta presupuestal no habilitada', "La cuenta presupuestal {$account} no está entre las cuentas de ingresos seleccionadas.", true);
            }
            if ($accountIsClassified && (string) ($line->cuenta_clasificadora ?? '') === '') {
                $anomalias[] = new Anomalia('Sin cuenta clasificadora', "La cuenta presupuestal {$account} requiere cuenta clasificadora.", true);
            }
            if (! $hasSources) {
                $anomalias[] = new Anomalia('Sin fuente', 'No tiene fuentes para escoger al liquidar.', false);
            }
        }

        usort($anomalias, static fn (Anomalia $a, Anomalia $b): int => $b->isError <=> $a->isError);

        return $anomalias;
    }
}
