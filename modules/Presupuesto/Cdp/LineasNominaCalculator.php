<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * Convierte lo que liquidó una nómina en las líneas de su CDP, como lo
 * hacía CdpNominaModel::get_data_solicitud(): por cada contrato y tipo de
 * pago, una línea por el devengado y una por cada aporte del empleador
 * mayor que cero, repartidas entre las secciones y centros de costo del
 * contrato (`hum_contratos_ptto_pagos`) cuando los tiene.
 *
 * Se conserva, cada cosa con su prueba: el sueldo usa el tipo de gasto del
 * salario y los demás pagos el de los pagos; solo la inversión toma de la
 * nómina el proyecto, el indicador y la fuente; la pensión busca siempre el
 * sector privado.
 *
 * Diferencias deliberadas, cada una con su prueba: lo que no se puede
 * certificar trae el motivo (el legacy dejaba la cuenta o el proyecto
 * vacíos y así los guardaba), y la última parte de un contrato repartido se
 * lleva los centavos del redondeo, para que las partes sumen el pago.
 */
final readonly class LineasNominaCalculator
{
    public function __construct(private ParametrosNominaCdp $parameters)
    {
    }

    /**
     * @param  list<PagoNomina>  $payments
     * @param  array<string, list<array{section: string, costCenter: string, percentage: float}>>  $splits  por contrato
     * @return list<LineaNominaCdp>
     */
    public function lines(array $payments, array $splits): array
    {
        $lines = [];
        foreach ($payments as $payment) {
            $parts = $splits[$payment->contractId] ?? [];
            if ($payment->earned > 0) {
                $type = $payment->concept === $this->parameters->salaryCode ? $payment->salaryType : $payment->paymentType;
                $account = $this->parameters->paymentAccount($payment->concept, ParametrosNominaCdp::accountType($payment->linkage, $type));
                $name = $this->parameters->conceptNames[$payment->concept] ?? "Pago {$payment->concept}";
                array_push($lines, ...$this->split($payment, $parts, $payment->concept, $name, $payment->earned, $type, $account));
            }

            foreach (ParametrosNominaCdp::CONTRIBUTIONS as $contribution => $definition) {
                $value = $payment->contributions[$contribution] ?? 0.0;
                if ($value <= 0) {
                    continue;
                }
                $type = $payment->contributionType;
                $account = $this->parameters->contributionAccount($contribution, ParametrosNominaCdp::accountType($payment->linkage, $type));
                $code = $definition['prefix'].($this->parameters->contributionCodes[$contribution] ?? '');
                array_push($lines, ...$this->split($payment, $parts, $code, $definition['name'], $value, $type, $account));
            }
        }

        return $lines;
    }

    /**
     * @param  list<array{section: string, costCenter: string, percentage: float}>  $parts
     * @return list<LineaNominaCdp>
     */
    private function split(PagoNomina $payment, array $parts, string $code, string $name, float $value, string $type, string $account): array
    {
        $value = round($value, 2);
        $percentage = array_sum(array_column($parts, 'percentage'));
        $isInvestment = $type === LineaNominaCdp::INVESTMENT;
        $parts = $parts === [] ? [['section' => $payment->budgetSection, 'costCenter' => $payment->costCenter, 'percentage' => 100.0]] : $parts;
        $isWhole = $percentage === 0 || abs($percentage - 100) < 0.005;

        $lines = [];
        $assigned = 0.0;
        foreach ($parts as $index => $part) {
            $isLast = $index === count($parts) - 1;
            $share = $isLast && $isWhole ? round($value - $assigned, 2) : round($value * $part['percentage'] / 100, 2);
            $assigned = round($assigned + $share, 2);
            $lines[] = new LineaNominaCdp(
                key: "{$payment->contractId}-{$payment->concept}-{$code}-{$index}",
                contractId: $payment->contractId,
                document: $payment->document,
                employeeName: $payment->employeeName,
                paymentCode: $code,
                paymentName: $name,
                value: $share,
                budgetSection: $part['section'],
                costCenter: $part['costCenter'],
                expenseType: $type,
                account: $account,
                project: $isInvestment ? $payment->project : '',
                program: $isInvestment ? $payment->program : '',
                goal: $payment->goal,
                source: $isInvestment ? $payment->source : '',
                problem: match (true) {
                    $type === '' => 'El contrato no dice si se paga por funcionamiento o por inversión.',
                    $account === '' => 'Falta parametrizar la cuenta presupuestal de este concepto.',
                    $isInvestment && ($payment->project === '' || $payment->program === '') => 'Es de inversión y la nómina no trae el proyecto o el indicador.',
                    $part['section'] === '' => 'No tiene sección presupuestal.',
                    ! $isWhole => 'Los porcentajes de las secciones del contrato no suman 100.',
                    default => '',
                },
            );
        }

        return $lines;
    }
}
