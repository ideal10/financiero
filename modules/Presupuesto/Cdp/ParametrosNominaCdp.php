<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * La parametrización de nómina que dice a qué cuenta presupuestal va cada
 * pago y cada aporte: los códigos de `humparametrosliquida`, el concepto de
 * cada código según el tipo de gasto (`ccpethumvariables` los pagos,
 * `humparafiscalesccpet_det` los aportes) y la cuenta de cada concepto
 * (`ccpetcuentas_concepto_contable`).
 */
final readonly class ParametrosNominaCdp
{
    /**
     * Los aportes del empleador, en el orden en que el legacy armaba las
     * líneas: la letra que va antes del código en `tipoPago`, el sector con
     * que se busca su concepto y su nombre. La pensión siempre busca el
     * sector privado, también la de los fondos públicos (rareza del legacy).
     */
    public const array CONTRIBUTIONS = [
        'health' => ['prefix' => 'S', 'sector' => 'n/a', 'name' => 'Aporte a salud'],
        'pension' => ['prefix' => 'P', 'sector' => 'privado', 'name' => 'Aporte a pensión'],
        'occupationalRisk' => ['prefix' => 'F', 'sector' => 'n/a', 'name' => 'Aporte a riesgos laborales'],
        'familyFund' => ['prefix' => 'F', 'sector' => 'n/a', 'name' => 'Aporte a caja de compensación'],
        'icbf' => ['prefix' => 'F', 'sector' => 'n/a', 'name' => 'Aporte al ICBF'],
        'sena' => ['prefix' => 'F', 'sector' => 'n/a', 'name' => 'Aporte al SENA'],
        'technicalInstitutes' => ['prefix' => 'F', 'sector' => 'n/a', 'name' => 'Aporte a institutos técnicos'],
        'esap' => ['prefix' => 'F', 'sector' => 'n/a', 'name' => 'Aporte a la ESAP'],
    ];

    /**
     * @param  string  $salaryCode  el tipo de pago del sueldo
     * @param  array<string, string>  $contributionCodes  por llave de CONTRIBUTIONS
     * @param  array<string, string>  $conceptNames  nombre por tipo de pago
     * @param  array<string, array<string, string>>  $concepts  concepto por tipo de pago y tipo de cuenta
     * @param  array<string, array<string, string>>  $contributionConcepts  concepto por "código|sector" y tipo de cuenta
     * @param  array<string, string>  $accounts  cuenta por "concepto|tipo de cuenta"
     */
    public function __construct(
        public string $salaryCode,
        public array $contributionCodes,
        public array $conceptNames,
        private array $concepts,
        private array $contributionConcepts,
        private array $accounts,
    ) {
    }

    /**
     * El tipo de cuenta de un gasto: F, IN o CP con vinculación permanente
     * y FT, IT o CT con cualquier otra.
     */
    public static function accountType(string $linkage, string $expenseType): string
    {
        $permanent = $linkage === 'P';

        return match ($expenseType) {
            LineaNominaCdp::OPERATING => $permanent ? 'F' : 'FT',
            LineaNominaCdp::INVESTMENT => $permanent ? 'IN' : 'IT',
            default => $permanent ? 'CP' : 'CT',
        };
    }

    /**
     * Los tipos de cuenta de un tipo de gasto, con cualquier vinculación.
     *
     * @return list<string>
     */
    public static function accountTypes(string $expenseType): array
    {
        return [self::accountType('P', $expenseType), self::accountType('', $expenseType)];
    }

    /**
     * La cuenta de un pago, vacía si falta parametrizarla.
     */
    public function paymentAccount(string $code, string $accountType): string
    {
        return $this->account($this->concepts[$code][$accountType] ?? '', $accountType);
    }

    /**
     * La cuenta de un aporte del empleador, vacía si falta parametrizarla.
     */
    public function contributionAccount(string $contribution, string $accountType): string
    {
        $key = ($this->contributionCodes[$contribution] ?? '').'|'.self::CONTRIBUTIONS[$contribution]['sector'];

        return $this->account($this->contributionConcepts[$key][$accountType] ?? '', $accountType);
    }

    private function account(string $concept, string $accountType): string
    {
        // Sin concepto no se busca: hay cuentas con el concepto vacío y el
        // legacy tomaba la primera de ellas.
        return $concept === '' ? '' : ($this->accounts[$concept.'|'.$accountType] ?? '');
    }
}
