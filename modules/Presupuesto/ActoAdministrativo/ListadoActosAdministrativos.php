<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

/**
 * Lo que comparten el Excel y el PDF de la búsqueda: las columnas, las filas
 * (un acto anulado en gris), los totales de los valores, que dejan por fuera
 * los anulados, y la línea que dice con qué filtros se armó el listado.
 */
final readonly class ListadoActosAdministrativos
{
    /** @var list<array{title: string, align: string, width: float, kind: string}> */
    public const array COLUMNS = [
        ['title' => 'Id', 'align' => 'C', 'width' => 10.0, 'kind' => 'code'],
        ['title' => 'Número', 'align' => 'C', 'width' => 14.0, 'kind' => 'code'],
        ['title' => 'Vigencia', 'align' => 'C', 'width' => 14.0, 'kind' => 'code'],
        ['title' => 'Fecha', 'align' => 'C', 'width' => 17.0, 'kind' => 'date'],
        ['title' => 'Tipo de acto', 'align' => 'C', 'width' => 22.0, 'kind' => 'text'],
        ['title' => 'Tipo de acuerdo', 'align' => 'C', 'width' => 22.0, 'kind' => 'text'],
        ['title' => 'Descripción', 'align' => 'L', 'width' => 0.0, 'kind' => 'text'],
        ['title' => 'Inicial', 'align' => 'R', 'width' => 24.0, 'kind' => 'amount'],
        ['title' => 'Adición', 'align' => 'R', 'width' => 24.0, 'kind' => 'amount'],
        ['title' => 'Reducción', 'align' => 'R', 'width' => 24.0, 'kind' => 'amount'],
        ['title' => 'Traslado', 'align' => 'R', 'width' => 24.0, 'kind' => 'amount'],
        ['title' => 'Estado', 'align' => 'C', 'width' => 17.0, 'kind' => 'code'],
    ];

    /** La posición de la primera columna de valores. */
    public const int FIRST_VALUE = 7;

    /**
     * @param  list<ActoAdministrativo>  $acts
     */
    public function __construct(public BusquedaActoAdministrativoFilters $filters, public array $acts)
    {
    }

    /**
     * @return list<string|float>
     */
    public static function cells(ActoAdministrativo $act): array
    {
        return [
            (string) $act->id, (string) $act->number, $act->fiscalYear, $act->date, $act->actTypeName(), $act->agreementTypeName(),
            $act->description, $act->initial, $act->addition, $act->reduction, $act->transfer, $act->statusName(),
        ];
    }

    /**
     * Las sumas de los valores de los actos que no están anulados.
     *
     * @return array{initial: float, addition: float, reduction: float, transfer: float}
     */
    public function totals(): array
    {
        $totals = ['initial' => 0.0, 'addition' => 0.0, 'reduction' => 0.0, 'transfer' => 0.0];
        foreach ($this->acts as $act) {
            if ($act->status === ActoAdministrativo::ANNULLED) {
                continue;
            }
            $totals['initial'] += $act->initial;
            $totals['addition'] += $act->addition;
            $totals['reduction'] += $act->reduction;
            $totals['transfer'] += $act->transfer;
        }

        return $totals;
    }

    public function subtitle(): string
    {
        $filters = $this->filters;
        $dmy = static fn (string $date): string => implode('/', array_reverse(explode('-', $date)));
        $count = count($this->acts);

        return implode(' · ', array_filter([
            'Del '.$dmy($filters->dateFrom).' al '.$dmy($filters->dateTo),
            $filters->text !== '' ? 'Buscar: '.$filters->text : '',
            $filters->status !== '' ? 'Estado: '.ActoAdministrativo::STATUS_NAMES[$filters->status] : '',
            $count === 1 ? '1 acto' : number_format($count, 0, ',', '.').' actos',
            'Los totales no incluyen los anulados',
        ]));
    }
}
