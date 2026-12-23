<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

/**
 * Decide si una retención está bien parametrizada para los procesos que la
 * usan (obligación, egreso, bienes y servicios, SGR, nómina).
 *
 * Errores, porque el comprobante o el presupuesto quedarían incompletos:
 * - no tiene líneas, o los porcentajes no suman 100;
 * - no se definió si es de terceros;
 * - una línea sin concepto de ingreso, una propia sin concepto de causación,
 *   o un concepto sin cuenta contable activa;
 * - una propia (afecta el presupuesto de ingresos) con una línea sin cuenta
 *   presupuestal, con una que no está seleccionada, sin la clasificadora que
 *   la cuenta pide o sin fuente.
 *
 * Avisos, que no cambian lo que se contabiliza: propia sin sección, fuente que
 * ya no existe, de terceros con cuenta presupuestal (no se usa) o con concepto
 * de causación o SGR (no los lleva), o un valor fuera de 0 a 100.
 */
final class RetencionParametrizacion
{
    private const float TOLERANCE = 0.005;

    /**
     * @param  bool  $checksBudget  si el proceso afecta el presupuesto de ingresos con la retención
     * @param  bool  $checksConcepts  si se revisan los conceptos contables
     */
    public static function diagnose(RetencionDefinicion $withholding, RetencionFacts $facts, bool $checksBudget = true, bool $checksConcepts = true): RetencionDiagnostico
    {
        $errors = [];
        $warnings = [];

        if ($withholding->lines === []) {
            $errors['No tiene detalle (conceptos y porcentaje).'] = 'Sin detalle';
        } elseif (abs(($total = array_sum($withholding->percentages())) - 100.0) > self::TOLERANCE) {
            $errors[sprintf('Los porcentajes suman %s y deben sumar 100.', rtrim(rtrim(sprintf('%.2F', $total), '0'), '.'))] = 'Porcentajes que no suman 100';
        }
        if (! $withholding->isOwn() && ! $withholding->isForThirdParties()) {
            $errors['Falta definir si es de terceros.'] = 'Sin definir si es de terceros';
        }
        if ($withholding->value < 0 || $withholding->value > 100) {
            $warnings['El valor de la retención no está entre 0 y 100.'] = 'Valor fuera de 0 a 100';
        }

        foreach ($withholding->lines as $line) {
            if ($checksConcepts) {
                $errors = [...$errors, ...self::conceptErrors($withholding, $line, $facts)];
                if ($withholding->isForThirdParties() && ($line->causationConcept !== '' || $line->sgrConcept !== '')) {
                    $warnings['Tiene concepto de causación o SGR, que una de terceros no lleva. Ábrala y guárdela para quitarlo.'] = 'Concepto que no lleva';
                }
            }
            if (! $checksBudget) {
                continue;
            }
            if ($withholding->isOwn()) {
                $errors = [...$errors, ...self::budgetErrors($line, $facts)];
                if ($line->section === '') {
                    $warnings['Falta la sección presupuestal de una línea.'] = 'Sin sección presupuestal';
                }
                if ($line->source !== '' && ! isset($facts->sources[RetencionFacts::key($line->source)])) {
                    $warnings["La fuente {$line->source} no existe en el catálogo de fuentes."] = 'Fuente que ya no existe';
                }
            } elseif ($line->account !== '') {
                $warnings["Tiene la cuenta presupuestal {$line->account}, que no se usa porque no está marcada como propia."] = 'Cuenta presupuestal que no se usa';
            }
        }

        return new RetencionDiagnostico($withholding->code, $withholding->name, array_keys($errors), array_keys($warnings), [...$errors, ...$warnings]);
    }

    /**
     * @return array<string, string> el tipo de anomalía de cada mensaje
     */
    private static function conceptErrors(RetencionDefinicion $withholding, RetencionDefinicionLinea $line, RetencionFacts $facts): array
    {
        $errors = [];
        if ($line->incomeConcept === '') {
            $errors['Una línea no tiene concepto de ingreso.'] = 'Sin concepto de ingreso';
        }
        if ($withholding->isOwn() && $line->causationConcept === '') {
            $errors['Una línea no tiene concepto de causación, obligatorio cuando no es de terceros.'] = 'Sin concepto de causación';
        }
        $concepts = [
            CuentasConcepto::INCOME => $line->incomeConcept,
            CuentasConcepto::CAUSATION => $withholding->recognizesIncome($line) ? $line->causationConcept : '',
            CuentasConcepto::SGR => $line->sgrConcept,
        ];
        foreach ($concepts as $type => $concept) {
            if ($concept !== '' && ! isset($facts->concepts[$type.'|'.RetencionFacts::key($concept)])) {
                $errors[sprintf('El concepto %s %s no existe o no tiene cuenta contable activa.', CuentasConcepto::NAMES[$type], $concept)] = 'Concepto sin cuenta contable';
            }
        }

        return $errors;
    }

    /**
     * @return array<string, string> el tipo de anomalía de cada mensaje
     */
    private static function budgetErrors(RetencionDefinicionLinea $line, RetencionFacts $facts): array
    {
        $errors = [];
        if ($line->account === '') {
            $errors['Falta la cuenta presupuestal de una línea.'] = 'Sin cuenta presupuestal';
        } else {
            if (! RetencionFacts::hasAccount($facts->enabledAccounts, $line->account)) {
                $errors["La cuenta presupuestal {$line->account} no está entre las cuentas de ingresos seleccionadas."] = 'Cuenta presupuestal no habilitada';
            }
            if ($line->classifierAccount === '' && RetencionFacts::hasAccount($facts->classifiedAccounts, $line->account)) {
                $errors["La cuenta presupuestal {$line->account} requiere cuenta clasificadora."] = 'Sin cuenta clasificadora';
            }
        }
        if ($line->source === '') {
            $errors['Falta la fuente de financiación de una línea.'] = 'Sin fuente';
        }

        return $errors;
    }
}
