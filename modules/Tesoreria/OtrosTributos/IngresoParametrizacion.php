<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

/**
 * Decides whether an income code (`tesoingresos`, `tesoingresos_det`) is
 * parametrized well enough for the processes that post with it (cash
 * receipts, unclassified collections and their identification, transfer
 * collections, internal incomes) to write every accounting entry and budget
 * row it promises.
 *
 * Errors, which make the posting incomplete:
 * - no lines in the latest vigencia, or a line without a concept or whose
 *   concept does not exist or has no active account of the mark the process
 *   posts (no accounting entry);
 * - percentages that do not add up to 100 (the posting would not match the
 *   amount collected);
 * - for the lines that post to the budget (the income is own and affects the
 *   budget, or the line has an account anyway): no budget account, an account
 *   that is not a selected income account, no classifier account where the
 *   budget account has a classifier, and no source in the line or in the
 *   income's sources.
 *
 * Warnings, which do not change the posting: a header without "terceros" or
 * "afecta presupuesto", and a budget account on an income not marked as own
 * and budgetary (the processes post it all the same).
 */
final class IngresoParametrizacion
{
    private const float PERCENTAGE_TOLERANCE = 0.005;

    /**
     * @param  bool  $checksBudget  whether the process posts budget rows (the unclassified collections do not)
     * @param  bool  $checksSource  whether it takes the source from the income (the transfer collections take it from the settlement)
     */
    public static function diagnose(IngresoFacts $facts, AccountMark $mark = AccountMark::Any, bool $checksBudget = true, bool $checksSource = true): IngresoDiagnostico
    {
        $errors = [];
        $warnings = [];

        if ($facts->lines === []) {
            $errors['No tiene líneas de contabilización (concepto y porcentaje).'] = 'Sin detalle contable';
        }

        $concepts = [];
        $total = 0.0;
        foreach ($facts->lines as $line) {
            $total += is_numeric($line->percentage) ? (float) $line->percentage : 0.0;
            if ($line->concept === '') {
                $errors['Una línea no tiene concepto contable.'] = 'Sin concepto contable';
            } elseif (! isset($concepts[IngresoRepository::key($line->concept)])) {
                $concepts[IngresoRepository::key($line->concept)] = true;
                $errors = [...$errors, ...self::conceptErrors($facts, $line->concept, $mark)];
            }
        }
        if ($facts->lines !== [] && abs($total - 100.0) > self::PERCENTAGE_TOLERANCE) {
            $errors[sprintf('Los porcentajes suman %s y deben sumar 100.', rtrim(rtrim(sprintf('%.2F', $total), '0'), '.'))] = 'Porcentajes que no suman 100';
        }

        if ($checksBudget) {
            $errors = [...$errors, ...self::budgetErrors($facts, $checksSource)];
        }

        if ($facts->thirdParty === null || $facts->affectsBudget === null) {
            $warnings['Falta definir si es para terceros y si afecta presupuesto.'] = 'Sin definir terceros y presupuesto';
        } elseif (! $facts->isBudgetary() && array_filter($facts->lines, static fn (IngresoLinea $line): bool => $line->budgetAccount !== '') !== []) {
            $warnings['Tiene cuenta presupuestal pero no está marcado como propio que afecta presupuesto; los procesos igual afectan el presupuesto.'] = 'Cuenta presupuestal que no corresponde';
        }

        return new IngresoDiagnostico($facts->code, $facts->name, array_keys($errors), array_keys($warnings), [...$errors, ...$warnings]);
    }

    /**
     * @return array<string, string> el tipo de anomalía de cada mensaje
     */
    private static function conceptErrors(IngresoFacts $facts, string $concept, AccountMark $mark): array
    {
        if (isset($facts->conceptMarks[IngresoRepository::key($concept)][$mark->value])) {
            return [];
        }

        $mark = $mark->description() === '' ? '' : ' '.$mark->description();

        return ["El concepto {$concept} no existe o no tiene cuenta contable activa{$mark}, por lo que no genera asiento." => 'Concepto sin cuenta contable'];
    }

    /**
     * @return array<string, string> el tipo de anomalía de cada mensaje
     */
    private static function budgetErrors(IngresoFacts $facts, bool $checksSource): array
    {
        $errors = [];
        foreach ($facts->lines as $line) {
            if ($line->budgetAccount === '') {
                if ($facts->isBudgetary()) {
                    $errors['Falta la cuenta presupuestal de una línea.'] = 'Sin cuenta presupuestal';
                }

                continue;
            }
            $account = IngresoRepository::key($line->budgetAccount);
            if (! isset($facts->enabledAccounts[$account])) {
                $errors["La cuenta presupuestal {$line->budgetAccount} no está entre las cuentas de ingresos seleccionadas."] = 'Cuenta presupuestal no habilitada';
            }
            if (isset($facts->classifiedAccounts[$account]) && $line->classifierAccount === '') {
                $errors["La cuenta presupuestal {$line->budgetAccount} requiere cuenta clasificadora."] = 'Sin cuenta clasificadora';
            }
            if ($checksSource && $line->source === '' && ! $facts->hasSources) {
                $errors['Falta la fuente de financiación (ni en la línea ni en las fuentes del ingreso).'] = 'Sin fuente';
            }
        }

        return $errors;
    }
}
