<?php

declare(strict_types=1);

namespace Modules\Contabilidad\DestinoCompra;

use App\Pagination;

/**
 * Reads what the Crear and Ver screens' script
 * (assets/js/Contabilidad/Procesos/radicar_destino.js) posts and writes the
 * JSON it reads. The legacy key names that script depends on are only
 * written here.
 */
final class DestinoCompraScreen
{
    /**
     * The settings of the posted lines (`detalle_rp`), keyed by $idKey:
     * id_cdpdetalle (the RP line) on Crear, id (the filed line) on Ver.
     *
     * @param  array<string, mixed>  $request
     * @return list<ConfiguracionRubro>
     */
    public static function settings(array $request, string $idKey): array
    {
        $lines = is_array($request['detalle_rp'] ?? null) ? $request['detalle_rp'] : [];

        return array_values(array_map(function (mixed $line) use ($idKey): ConfiguracionRubro {
            $line = is_array($line) ? $line : [];
            $accounts = is_array($line['cuentas_contables'] ?? null) ? $line['cuentas_contables'] : [];

            return new ConfiguracionRubro(
                self::text($line, $idKey),
                self::text($line, 'destino_compra'),
                self::text($line, 'contabiliza') !== 'N',
                array_values(array_map(fn (mixed $pair): array => [
                    'debit' => self::text(is_array($pair) ? $pair : [], 'cuenta_debito'),
                    'credit' => self::text(is_array($pair) ? $pair : [], 'cuenta_credito'),
                ], $accounts)),
            );
        }, $lines));
    }

    /**
     * The posted withholdings (`retenciones`): the id (idretencion, else id),
     * the code, the percentage and the value.
     *
     * @param  array<string, mixed>  $request
     * @return list<array{id: int, code: string, percentage: float, value: float}>
     */
    public static function withholdings(array $request): array
    {
        $withholdings = is_array($request['retenciones'] ?? null) ? $request['retenciones'] : [];

        return array_values(array_map(function (mixed $withholding): array {
            $withholding = is_array($withholding) ? $withholding : [];
            $id = $withholding['idretencion'] ?? $withholding['id'] ?? 0;

            return [
                'id' => is_numeric($id) ? (int) $id : 0,
                'code' => self::text($withholding, 'codigo'),
                'percentage' => is_numeric($withholding['porcentaje'] ?? null) ? (float) $withholding['porcentaje'] : 0.0,
                'value' => is_numeric($withholding['valor'] ?? null) ? (float) $withholding['valor'] : 0.0,
            ];
        }, $withholdings));
    }

    /**
     * Whether the user marked that no withholdings apply.
     *
     * @param  array<string, mixed>  $request
     */
    public static function noWithholdings(array $request): bool
    {
        return ! empty($request['no_aplica_retenciones']);
    }

    /**
     * A posted value as text, trimmed with runs of spaces as one; empty when
     * it is not text or a number.
     *
     * @param  array<string, mixed>  $values
     */
    public static function text(array $values, string $key): string
    {
        $value = $values[$key] ?? '';
        if (! is_scalar($value) || is_bool($value)) {
            return '';
        }

        return trim((string) preg_replace('/\s+/', ' ', (string) $value));
    }

    /**
     * The options of Crear (`getDataCreate`).
     *
     * @param  list<array{code: string, name: string}>  $destinations
     * @param  list<array<string, string>>  $withholdings
     * @return array{destinos_compra: list<array{codigo: string, nombre: string}>, retenciones: list<array<string, string>>}
     */
    public static function options(array $destinations, array $withholdings): array
    {
        return [
            'destinos_compra' => array_map(fn (array $destination): array => ['codigo' => $destination['code'], 'nombre' => $destination['name']], $destinations),
            'retenciones' => $withholdings,
        ];
    }

    /**
     * A page of the RP picker (`getDataRps`).
     *
     * @param  list<array{number: string, description: string, fiscal_year: string, date: string, value: string, third_party: string, third_party_name: string|null}>  $rows
     * @return array{rps: list<array<string, string|null>>, start_page: int, limit_page: int, total_pages: int}
     */
    public static function pickerPage(array $rows, Pagination $pagination): array
    {
        return [
            'rps' => array_map(fn (array $row): array => [
                'consvigencia' => $row['number'],
                'detalle' => $row['description'],
                'vigencia' => $row['fiscal_year'],
                'fecha' => $row['date'],
                'valor' => $row['value'],
                'tercero' => $row['third_party'],
                'nombre_tercero' => $row['third_party_name'],
            ], $rows),
            'start_page' => $pagination->startPage(),
            'limit_page' => $pagination->limitPage(),
            'total_pages' => $pagination->totalPages(),
        ];
    }

    /**
     * An RP that can be filed (`getDataRp`).
     *
     * @param  array{number: string, fiscal_year: string, date: string, cdp_fiscal_year: string, contract: string, cdp: string, third_party: string, third_party_name: string|null, purpose: string, value: string, balance: string, status: string, movement: string, contract_record: string, secop_url: string}  $commitment
     * @param  list<Rubro>  $lines
     * @return array{status: true, rp: array<string, string|null>, detalle: list<array<string, string>>}
     */
    public static function commitment(array $commitment, array $lines): array
    {
        return [
            'status' => true,
            'rp' => [
                'consvigencia' => $commitment['number'],
                'vigencia' => $commitment['fiscal_year'],
                'fecha' => $commitment['date'],
                'vigenciacdp' => $commitment['cdp_fiscal_year'],
                'contrato' => $commitment['contract'],
                'idcdp' => $commitment['cdp'],
                'tercero' => $commitment['third_party'],
                'nombre_tercero' => $commitment['third_party_name'],
                'objeto' => $commitment['purpose'],
                'valor' => $commitment['value'],
                'saldo' => $commitment['balance'],
                'estado' => $commitment['status'],
                'tipo_mov' => $commitment['movement'],
                'id_registro_contrato' => $commitment['contract_record'],
                'secop_url' => $commitment['secop_url'],
            ],
            'detalle' => array_map(
                fn (Rubro $line): array => ['id_cdpdetalle' => $line->budgetLineId, ...self::budgetLine($line)],
                $lines,
            ),
        ];
    }

    /**
     * The debit accounts of the picker (`getDataCuentasDebito`).
     *
     * @param  list<array{account: string, credit_account: string, cost_center: string, name: string}>  $accounts
     * @return array{cuentas_debito: list<array{cuenta: string, asociado_a: string, cc: string, nombre_cuenta: string}>}
     */
    public static function debitAccounts(array $accounts): array
    {
        return ['cuentas_debito' => array_map(fn (array $account): array => [
            'cuenta' => $account['account'],
            'asociado_a' => $account['credit_account'],
            'cc' => $account['cost_center'],
            'nombre_cuenta' => $account['name'],
        ], $accounts)];
    }

    /**
     * A filing as Ver reads it (`getDataView`).
     *
     * @param  array{header: array{id: string, budget_commitment: string, fiscal_year: string, status: string, date: string, contract: string, cdp: string, third_party: string, third_party_name: string|null, purpose: string, value: string, contract_record: string, secop_url: string}, lines: list<RubroRadicado>, withholdings: list<array{id: string, filing: string, withholding_id: string, resolved_withholding_id: string, code: string, percentage: string, value: string, name: string}>}  $filing
     * @param  list<array{code: string, name: string}>  $destinations
     * @param  list<array<string, string>>  $withholdings
     * @param  list<string>  $ids
     * @return array<string, mixed>
     */
    public static function filing(array $filing, array $destinations, array $withholdings, array $ids): array
    {
        $header = $filing['header'];

        return [
            'status' => true,
            'cabecera' => [
                'id' => $header['id'],
                'rp' => $header['budget_commitment'],
                'vigencia' => $header['fiscal_year'],
                'estado' => $header['status'],
                'fecha' => $header['date'],
                'contrato' => $header['contract'],
                'idcdp' => $header['cdp'],
                'tercero' => $header['third_party'],
                'nombre_tercero' => $header['third_party_name'],
                'objeto' => $header['purpose'],
                'valor' => $header['value'],
                'id_registro_contrato' => $header['contract_record'],
                'secop_url' => $header['secop_url'],
            ],
            'detalle' => array_map(fn (RubroRadicado $line): array => [
                'id' => $line->id,
                'vigencia' => $line->fiscalYear,
                'consvigencia' => $line->filing,
                ...self::budgetLine($line->budget),
                'destino_compra' => $line->destination,
                'cuenta_debito' => $line->debitAccount,
                'cuenta_credito' => $line->creditAccount,
                'contabiliza' => $line->posting,
                'cuentas_contables' => array_map(
                    fn (array $pair): array => ['cuenta_debito' => $pair['debit'], 'cuenta_credito' => $pair['credit']],
                    $line->accounts,
                ),
            ], $filing['lines']),
            'retenciones_radicadas' => array_map(fn (array $withholding): array => [
                'id' => $withholding['id'],
                'iddestino' => $withholding['filing'],
                'idretencion' => $withholding['withholding_id'],
                'id_retencion' => $withholding['resolved_withholding_id'],
                'codigo' => $withholding['code'],
                'porcentaje' => $withholding['percentage'],
                'valor' => $withholding['value'],
                'nombre' => $withholding['name'],
            ], $filing['withholdings']),
            ...self::options($destinations, $withholdings),
            'consecutivos' => array_map(fn (string $id): array => ['id' => $id], $ids),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function budgetLine(Rubro $line): array
    {
        return [
            'cuenta' => $line->account,
            'nombre_cuenta' => $line->accountName,
            'productoservicio' => $line->product,
            'nombre_productoservicio' => $line->productName,
            'fuente' => $line->source,
            'nombre_fuente' => $line->sourceName,
            'valor' => $line->value,
            'estado' => $line->status,
            'indicador_producto' => $line->productIndicator,
            'nombre_indicador' => $line->indicatorName,
            'medio_pago' => $line->paymentMethod,
            'codigo_vigenciag' => $line->spendingPeriod,
            'nombre_vigenciag' => $line->spendingPeriodName,
            'codigo_politicap' => $line->publicPolicy,
            'bpim' => $line->bpin,
            'seccion_presupuestal' => $line->budgetSection,
            'nombre_seccion_presupuestal' => $line->budgetSectionName,
            'codigo_sector' => $line->sector,
            'nombre_sector' => $line->sectorName,
        ];
    }
}
