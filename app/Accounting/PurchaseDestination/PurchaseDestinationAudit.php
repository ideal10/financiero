<?php

declare(strict_types=1);

namespace App\Accounting\PurchaseDestination;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use DateTimeImmutable;

/**
 * The audit entries of Radicar destino de compra, with the detail the legacy
 * screen logged: a filing created or edited (its RP, whether withholdings
 * apply and each one, and a table of its lines) and a filing annulled. The
 * reference is the filing's id.
 */
final class PurchaseDestinationAudit
{
    /** The function its entries are listed under in the audit report. */
    public const string FUNCTION_NAME = 'Radicar destino de compra';

    /** The columns of the lines table. */
    public const array COLUMNS = [
        'Cuenta', 'Sección presupuestal', 'BPIM', 'Fuente', 'Producto/Servicio', 'Indicador', 'Sector',
        'Vigencia gasto', 'Medio pago', 'Valor', 'Destino compra', 'Cuenta débito', 'Cuenta crédito', 'Contabiliza',
    ];

    /**
     * @param  array{fiscal_year: string, budget_commitment: int, date: string, third_party: string, value: float, contract: string, cdp: int, description: string}  $header  as stored
     * @param  list<array{budget: BudgetLine, setting: LineSetting}>  $lines
     * @param  list<Withholding>  $withholdings
     */
    public static function created(AuditContext $context, int $id, array $header, string $thirdPartyName, array $lines, array $withholdings, bool $noWithholdings): AuditEntry
    {
        return new AuditEntry($context, AuditAction::Create, self::FUNCTION_NAME, (string) $id, self::detail(
            [
                'Consecutivo' => (string) $id,
                'Vigencia RP' => $header['fiscal_year'],
                'Registro Presupuestal (RP)' => (string) $header['budget_commitment'],
                'Fecha RP' => self::date($header['date']),
                'Número CDP' => (string) $header['cdp'],
                'Número contrato' => $header['contract'],
                'Tercero' => self::thirdParty($header['third_party'], $thirdPartyName),
                'Valor RP' => self::money($header['value']),
                'Objeto' => $header['description'],
            ],
            $lines,
            $withholdings,
            $noWithholdings,
        ));
    }

    /**
     * @param  array{id: string, budget_commitment: string, fiscal_year: string, status: string, date: string, third_party: string, value: string, contract: string, cdp: string, description: string}  $filing  as stored
     * @param  list<array{budget: BudgetLine, setting: LineSetting}>  $lines  the stored budget data with the new settings
     * @param  list<Withholding>  $withholdings
     */
    public static function edited(AuditContext $context, array $filing, string $thirdPartyName, array $lines, array $withholdings, bool $noWithholdings): AuditEntry
    {
        return new AuditEntry($context, AuditAction::Edit, self::FUNCTION_NAME, $filing['id'], self::detail(
            [
                'Consecutivo' => $filing['id'],
                'Vigencia RP' => $filing['fiscal_year'],
                'Registro Presupuestal (RP)' => $filing['budget_commitment'],
                'Fecha RP' => self::date($filing['date']),
                'Número CDP' => $filing['cdp'],
                'Número contrato' => $filing['contract'],
                'Tercero' => self::thirdParty($filing['third_party'], $thirdPartyName),
                'Valor RP' => self::money((float) $filing['value']),
                'Objeto' => $filing['description'],
            ],
            $lines,
            $withholdings,
            $noWithholdings,
        ));
    }

    /**
     * @param  array{id: string, budget_commitment: string, fiscal_year: string, status: string, date: string, third_party: string, value: string, contract: string, cdp: string, description: string}  $filing  as stored before it was annulled
     */
    public static function annulled(AuditContext $context, array $filing): AuditEntry
    {
        return new AuditEntry($context, AuditAction::Annul, self::FUNCTION_NAME, $filing['id'], new AuditDetail([
            'Consecutivo' => $filing['id'],
            'Vigencia RP' => $filing['fiscal_year'],
            'Registro Presupuestal (RP)' => $filing['budget_commitment'],
            'Fecha RP' => self::date($filing['date']),
            'Tercero' => $filing['third_party'],
            'Valor RP' => self::money((float) $filing['value']),
            'Objeto' => $filing['description'],
            'Estado anterior' => 'Activo',
            'Nuevo estado' => 'Anulado',
        ]));
    }

    /**
     * @param  array<string, string>  $header
     * @param  list<array{budget: BudgetLine, setting: LineSetting}>  $lines
     * @param  list<Withholding>  $withholdings
     */
    private static function detail(array $header, array $lines, array $withholdings, bool $noWithholdings): AuditDetail
    {
        $header['Aplica retenciones'] = $noWithholdings ? 'No' : 'Sí';
        $header['Total retenciones'] = self::money(array_sum(array_map(fn (Withholding $withholding): float => $withholding->value, $withholdings)));
        foreach ($withholdings as $index => $withholding) {
            $code = $withholding->code !== '' ? "Cód: {$withholding->code} " : '';
            $name = $withholding->name !== '' ? " ({$withholding->name})" : '';
            $header['Retención '.($index + 1)] = "{$code}{$name} [ID: {$withholding->id}] - {$withholding->percentage}%: ".self::money($withholding->value);
        }

        return new AuditDetail($header, self::COLUMNS, array_map(
            fn (array $line): array => [
                $line['budget']->account,
                $line['budget']->storedBudgetSection(),
                $line['budget']->bpin,
                $line['budget']->source,
                $line['budget']->product,
                $line['budget']->productIndicator,
                $line['budget']->sector,
                $line['budget']->spendingPeriod,
                $line['budget']->paymentMethod,
                self::money((float) $line['budget']->value),
                $line['setting']->destination,
                implode(', ', array_column($line['setting']->accounts, 'debit')),
                implode(', ', array_column($line['setting']->accounts, 'credit')),
                $line['setting']->postingFlag(),
            ],
            $lines,
        ));
    }

    private static function thirdParty(string $document, string $name): string
    {
        return $name !== '' ? "{$document} - {$name}" : $document;
    }

    /**
     * A Y-m-d date as d/m/Y, or empty.
     */
    private static function date(string $date): string
    {
        $parsed = $date === '' ? false : DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed === false ? '' : $parsed->format('d/m/Y');
    }

    /**
     * An amount as formatNum() wrote it: "$1,234.50".
     */
    private static function money(float $amount): string
    {
        return '$'.number_format($amount, 2, '.', ',');
    }
}
