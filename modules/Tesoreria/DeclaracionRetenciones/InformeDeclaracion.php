<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

use App\Query;
use Modules\Tesoreria\Informe\TablaInforme;
use Modules\Tesoreria\Tercero\TerceroRecord;
use mysqli;

/**
 * Las tablas de cada informe: la primera es su detalle y la segunda, el
 * resumen.
 */
final readonly class InformeDeclaracion
{
    /**
     * @param  list<TablaInforme>  $tables
     */
    private function __construct(public MovimientosDeclarados $found, public array $tables)
    {
    }

    /**
     * @throws InvalidDeclaracion si los filtros no dejan ningún concepto
     */
    public static function read(mysqli $connection, TipoInforme $type, ConsultaDeclaracion $request): self
    {
        $catalog = new DeclaracionCatalog($connection);
        $found = ($type === TipoInforme::Pagos ? new PagosReader($connection, $catalog) : new MovimientosReader($connection, $catalog))->read($request);

        return new self($found, $type === TipoInforme::Banco
            ? [self::byAccount($found), self::accountsByConcept($found)]
            : [self::documents($found, self::names($connection, $found), $type !== TipoInforme::Pagos), self::summary($found, $type !== TipoInforme::Pagos)]);
    }

    /** La de esa llave o, si no existe, la primera. */
    public function table(string $key): TablaInforme
    {
        return array_find($this->tables, static fn (TablaInforme $table): bool => $table->key === $key) ?? $this->tables[0];
    }

    /**
     * @return array{tablas: list<array<string, mixed>>, movimientos: int, total: float, avisos: list<string>}
     */
    public function toArray(): array
    {
        return [
            'tablas' => array_map(static fn (TablaInforme $table): array => $table->toArray(), $this->tables),
            'movimientos' => count($this->found->movements),
            'total' => $this->found->value(),
            'avisos' => $this->found->notices,
        ];
    }

    /**
     * @param  array<string, string>  $names
     */
    private static function documents(MovimientosDeclarados $found, array $names, bool $hasBase): TablaInforme
    {
        return new TablaInforme('documentos', 'Documentos', [
            ['title' => 'Documento', 'type' => TablaInforme::TEXT, 'pdf' => 32.0, 'excel' => 28],
            ['title' => 'Número', 'type' => TablaInforme::NUMBER, 'pdf' => 15.0, 'excel' => 11],
            ['title' => 'Fecha', 'type' => TablaInforme::DATE, 'pdf' => 17.0, 'excel' => 12],
            ['title' => 'NIT o cédula', 'type' => TablaInforme::CODE, 'pdf' => 21.0, 'excel' => 16],
            ['title' => 'Tercero', 'type' => TablaInforme::TEXT, 'pdf' => 52.0, 'excel' => 38],
            ['title' => 'Concepto', 'type' => TablaInforme::TEXT, 'excel' => 55],
            ...self::amounts($hasBase),
        ], array_map(static fn (array $group): array => self::group($group['concept']->label(), array_map(static fn (Movimiento $movement): array => [
            'cells' => [$movement->source->label(), $movement->number, $movement->date, $movement->thirdParty, $names["_{$movement->thirdParty}"] ?? '', $movement->detail, ...($hasBase ? [$movement->base] : []), $movement->value],
            'path' => $movement->source->path($movement->number),
        ], $group['movements']), $group['movements'], $hasBase), $found->byConcept()), self::totals($found->movements, $hasBase));
    }

    private static function summary(MovimientosDeclarados $found, bool $hasBase): TablaInforme
    {
        return new TablaInforme('resumen', 'Resumen por concepto', [
            ['title' => 'Código', 'type' => TablaInforme::CODE, 'pdf' => 20.0, 'excel' => 12],
            ['title' => 'Retención, ingreso o descuento', 'type' => TablaInforme::TEXT, 'excel' => 60],
            ['title' => 'Destino', 'type' => TablaInforme::TEXT, 'pdf' => 40.0, 'excel' => 22],
            ['title' => 'Documentos', 'type' => TablaInforme::NUMBER, 'pdf' => 22.0, 'excel' => 13],
            ...self::amounts($hasBase),
        ], self::single(array_map(static fn (array $group): array => [
            'cells' => [$group['concept']->key(), $group['concept']->name, $group['concept']->destinationLabel(), count($group['movements']), ...self::totals($group['movements'], $hasBase)],
            'path' => '',
        ], $found->byConcept())), self::totals($found->movements, $hasBase));
    }

    /** Cuánto hay que girar desde cada cuenta y de qué. */
    private static function byAccount(MovimientosDeclarados $found): TablaInforme
    {
        $accounts = [];
        foreach ($found->byConcept() as ['concept' => $concept, 'movements' => $movements]) {
            foreach (self::groupByAccount($movements) as $label => $own) {
                $accounts[$label]['movements'] = [...$accounts[$label]['movements'] ?? [], ...$own];
                $accounts[$label]['rows'][] = ['cells' => [$concept->key(), $concept->name, $concept->destinationLabel(), count($own), ...self::totals($own, true)], 'path' => ''];
            }
        }
        // Las cuentas primero; al final, lo que no tiene.
        uasort($accounts, static fn (array $a, array $b): int => [$a['movements'][0]->account->account === '', $a['movements'][0]->account->label()] <=> [$b['movements'][0]->account->account === '', $b['movements'][0]->account->label()]);

        return new TablaInforme('cuentas', 'Por cuenta bancaria', [
            ['title' => 'Código', 'type' => TablaInforme::CODE, 'pdf' => 20.0, 'excel' => 12],
            ['title' => 'Retención, ingreso o descuento', 'type' => TablaInforme::TEXT, 'excel' => 60],
            ['title' => 'Destino', 'type' => TablaInforme::TEXT, 'pdf' => 40.0, 'excel' => 22],
            ['title' => 'Documentos', 'type' => TablaInforme::NUMBER, 'pdf' => 22.0, 'excel' => 13],
            ...self::amounts(true),
        ], array_map(static fn (array $account): array => self::group($account['movements'][0]->account->label(), $account['rows'], $account['movements'], true), array_values($accounts)), self::totals($found->movements, true));
    }

    private static function accountsByConcept(MovimientosDeclarados $found): TablaInforme
    {
        return new TablaInforme('conceptos', 'Por retención, ingreso o descuento', [
            ['title' => 'Cuenta bancaria', 'type' => TablaInforme::CODE, 'pdf' => 40.0, 'excel' => 22],
            ['title' => 'Banco', 'type' => TablaInforme::TEXT, 'excel' => 60],
            ['title' => 'Documentos', 'type' => TablaInforme::NUMBER, 'pdf' => 22.0, 'excel' => 13],
            ...self::amounts(true),
        ], array_map(static fn (array $group): array => self::group($group['concept']->label(), array_values(array_map(static fn (array $own): array => [
            'cells' => [$own[0]->account->account, $own[0]->account->name, count($own), ...self::totals($own, true)],
            'path' => '',
        ], self::groupByAccount($group['movements']))), $group['movements'], true), $found->byConcept()), self::totals($found->movements, true));
    }

    /**
     * @param  non-empty-list<Movimiento>  $movements
     * @return array<string, non-empty-list<Movimiento>>  por cuenta
     */
    private static function groupByAccount(array $movements): array
    {
        $accounts = [];
        foreach ($movements as $movement) {
            $accounts['_'.$movement->account->label()][] = $movement;
        }

        return $accounts;
    }

    /**
     * @param  list<array{cells: list<string|int|float>, path: string}>  $rows
     * @param  list<Movimiento>  $movements
     * @return array{title: string, rows: list<array{cells: list<string|int|float>, path: string}>, totals: list<float>}
     */
    private static function group(string $title, array $rows, array $movements, bool $hasBase): array
    {
        return ['title' => $title, 'rows' => $rows, 'totals' => self::totals($movements, $hasBase)];
    }

    /**
     * @param  list<array{cells: list<string|int|float>, path: string}>  $rows
     * @return list<array{title: string, rows: list<array{cells: list<string|int|float>, path: string}>, totals: list<float>}>
     */
    private static function single(array $rows): array
    {
        return $rows === [] ? [] : [['title' => '', 'rows' => $rows, 'totals' => []]];
    }

    /**
     * @return list<array{title: string, type: string, pdf: float, excel: int}>
     */
    private static function amounts(bool $hasBase): array
    {
        $amount = static fn (string $title): array => ['title' => $title, 'type' => TablaInforme::AMOUNT, 'pdf' => 28.0, 'excel' => 18];

        return $hasBase ? [$amount('Base'), $amount('Valor')] : [$amount('Valor pagado')];
    }

    /**
     * @param  list<Movimiento>  $movements
     * @return list<float>
     */
    private static function totals(array $movements, bool $hasBase): array
    {
        return [...($hasBase ? [MovimientosDeclarados::sum($movements, 'base')] : []), MovimientosDeclarados::sum($movements, 'value')];
    }

    /**
     * @return array<string, string>  "_documento" => nombre
     */
    private static function names(mysqli $connection, MovimientosDeclarados $found): array
    {
        $names = [];
        foreach (array_chunk(array_values(array_unique(array_column($found->movements, 'thirdParty'))), 500) as $chunk) {
            foreach (Query::select($connection, 'SELECT cedulanit, '.TerceroRecord::nameSql().' AS nombre FROM terceros WHERE cedulanit IN ('.DeclaracionCatalog::marks($chunk).')', $chunk) as $row) {
                $names["_{$row['cedulanit']}"] = trim((string) $row['nombre']);
            }
        }

        return $names;
    }
}
