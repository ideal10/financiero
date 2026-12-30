<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\ConciliacionBancaria\CierreConciliacionRecord;
use App\Pagination;

/**
 * The JSON the voucher screens' scripts (assets/js/Contabilidad/Procesos/
 * Comprobante/) read: the legacy key names, which they and the legacy exports
 * depend on, are only written here.
 */
final class ComprobanteScreenResponse
{
    /**
     * A voucher as `dataComprobante` answers it, with the closed bank
     * reconciliation its lines are in, if any.
     *
     * @param  list<ComprobanteLine>  $lines
     * @param  list<string>  $numbers
     * @param  array{type: string, number: string}|null  $reversal
     * @return array{status: true, arr_cabecera: array<string, string>, arr_items: list<array<string, string>>, consecutivos: list<array{id: string}>, rev_comprobante: array{tipo_comp: string, numerotipo: string}|false, fijo: string|null, closed_reconciliation: array{account: string, date_from: string, date_to: string, closed_by: string, closed_at: string}|null}
     */
    public static function voucher(CabeceraComprobante $header, array $lines, array $numbers, ?array $reversal, ?string $fixedFlag, ?CierreConciliacionRecord $closedReconciliation = null): array
    {
        return [
            'status' => true,
            'arr_cabecera' => [
                'numerotipo' => $header->number,
                'tipo_comp' => $header->type,
                'fecha' => $header->date,
                'concepto' => $header->concept,
                'estado' => $header->status,
            ],
            'arr_items' => array_map(self::line(...), $lines),
            'consecutivos' => array_map(fn (string $number): array => ['id' => $number], $numbers),
            'rev_comprobante' => $reversal === null ? false : ['tipo_comp' => $reversal['type'], 'numerotipo' => $reversal['number']],
            'fijo' => $fixedFlag,
            'closed_reconciliation' => $closedReconciliation === null ? null : ['account' => $closedReconciliation->account, ...$closedReconciliation->toArray()],
        ];
    }

    /**
     * The voucher types and cost centers the Crear form opens with.
     *
     * @param  list<array{code: string, name: string}>  $types
     * @param  list<array{code: string, name: string}>  $costCenters
     * @return array{tipo_comprobantes: list<array{codigo: string, nombre: string}>, centro_costos: list<array{id_cc: string, nombre: string}>}
     */
    public static function createOptions(array $types, array $costCenters): array
    {
        return [
            'tipo_comprobantes' => array_map(fn (array $type): array => ['codigo' => $type['code'], 'nombre' => $type['name']], $types),
            'centro_costos' => self::costCenters($costCenters),
        ];
    }

    /**
     * The result of saving a new voucher: where the screen goes to see it.
     *
     * @return array{status: true, msg: string, categoria: string, consecutivo: string}
     */
    public static function created(CabeceraComprobante $header, string $category): array
    {
        return ['status' => true, 'msg' => 'Comprobante contable guardado con exito!', 'categoria' => $category, 'consecutivo' => $header->number];
    }

    /**
     * The lines of a loaded template, or why it was refused.
     *
     * @param  list<ComprobanteLine>|string  $lines
     * @return array{status: true, data: list<array<string, string>>}|array{status: false, msg: string}
     */
    public static function templateLines(array|string $lines): array
    {
        return is_string($lines)
            ? ['status' => false, 'msg' => $lines]
            : ['status' => true, 'data' => array_map(self::line(...), $lines)];
    }

    /**
     * The categories and cost centers the search form opens with.
     *
     * @param  list<array{id: string, name: string}>  $categories
     * @param  list<array{code: string, name: string}>  $costCenters
     * @return array{categorias: list<array{id: string, nombre: string}>, centro_costos: list<array{id_cc: string, nombre: string}>}
     */
    public static function searchOptions(array $categories, array $costCenters): array
    {
        return [
            'categorias' => array_map(fn (array $category): array => ['id' => $category['id'], 'nombre' => $category['name']], $categories),
            'centro_costos' => self::costCenters($costCenters),
        ];
    }

    /**
     * @param  list<array{code: string, name: string, fixed: string}>  $types
     * @return array{tipo_comprobantes: list<array{codigo: string, nombre: string, fijo: string}>}
     */
    public static function types(array $types): array
    {
        return ['tipo_comprobantes' => array_map(fn (array $type): array => ['codigo' => $type['code'], 'nombre' => $type['name'], 'fijo' => $type['fixed']], $types)];
    }

    /**
     * @param  array{rows: list<array{code: string, name: string, nature: string, type: string}>, pagination: Pagination}  $page
     * @return array{data: list<array{cuenta: string, nombre: string, naturaleza: string, tipo: string}>, start_page: int, limit_page: int, total_pages: int, total_records: int}
     */
    public static function accounts(array $page): array
    {
        return self::pickerPage(
            array_map(fn (array $row): array => ['cuenta' => $row['code'], 'nombre' => $row['name'], 'naturaleza' => $row['nature'], 'tipo' => $row['type']], $page['rows']),
            $page['pagination'],
        );
    }

    /**
     * @param  array{rows: list<array{document: string, name: string|null}>, pagination: Pagination}  $page
     * @return array{data: list<array{cedulanit: string, nombre: string|null}>, start_page: int, limit_page: int, total_pages: int, total_records: int}
     */
    public static function thirdParties(array $page): array
    {
        return self::pickerPage(
            array_map(fn (array $row): array => ['cedulanit' => $row['document'], 'nombre' => $row['name']], $page['rows']),
            $page['pagination'],
        );
    }

    /**
     * The name of a typed account, which must be auxiliary.
     *
     * @param  array{name: string, type: string}|null  $account
     * @return array{status: true, nombre: string}|array{status: false, msg: string}
     */
    public static function accountName(?array $account): array
    {
        if ($account === null) {
            return ['status' => false, 'msg' => 'Esta cuenta no existe'];
        }

        return strtolower($account['type']) === 'auxiliar'
            ? ['status' => true, 'nombre' => $account['name']]
            : ['status' => false, 'msg' => 'Esta cuenta no es auxiliar'];
    }

    /**
     * The name of a typed third party.
     *
     * @return array{status: true, nombre: string}|array{status: false, msg: string}
     */
    public static function thirdPartyName(?string $name): array
    {
        return $name === null
            ? ['status' => false, 'msg' => 'Este tercero no existe']
            : ['status' => true, 'nombre' => $name];
    }

    /**
     * The line as the screen's table reads it, the names after their codes.
     *
     * @return array<string, string>
     */
    private static function line(ComprobanteLine $line): array
    {
        return [
            'numero_cuenta' => $line->account,
            'documento' => $line->thirdParty,
            'centro_costo' => $line->costCenter,
            'detalle' => $line->detail,
            'valor_debito' => $line->debit,
            'valor_credito' => $line->credit,
            'cuenta' => $line->account.' - '.$line->accountName,
            'tercero' => $line->thirdParty.' - '.$line->thirdPartyName,
            'nombre_centro_costo' => $line->costCenter.' - '.$line->costCenterName,
            'valor_debito_format' => number_format((float) $line->debit, 2),
            'valor_credito_format' => number_format((float) $line->credit, 2),
        ];
    }

    /**
     * @param  list<array{code: string, name: string}>  $costCenters
     * @return list<array{id_cc: string, nombre: string}>
     */
    private static function costCenters(array $costCenters): array
    {
        return array_map(fn (array $costCenter): array => ['id_cc' => $costCenter['code'], 'nombre' => $costCenter['name']], $costCenters);
    }

    /**
     * @param  list<array<string, string|null>>  $rows
     * @return array{data: list<array<string, string|null>>, start_page: int, limit_page: int, total_pages: int, total_records: int}
     */
    private static function pickerPage(array $rows, Pagination $pagination): array
    {
        return [
            'data' => $rows,
            'start_page' => $pagination->startPage(),
            'limit_page' => $pagination->limitPage(),
            'total_pages' => $pagination->totalPages(),
            'total_records' => $pagination->total,
        ];
    }
}
