<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * Lo que comparten el Excel y el PDF del buscador: las columnas, las filas
 * (un acto anulado en gris), los totales, que dejan por fuera los anulados,
 * y la línea con los filtros.
 */
final readonly class ListadoModificaciones
{
    /** @var list<array{title: string, align: string, width: float, kind: string}> */
    public const array COLUMNS = [
        ['title' => 'Id', 'align' => 'C', 'width' => 10.0, 'kind' => 'code'],
        ['title' => 'Número', 'align' => 'C', 'width' => 14.0, 'kind' => 'code'],
        ['title' => 'Fecha', 'align' => 'C', 'width' => 17.0, 'kind' => 'date'],
        ['title' => 'Descripción', 'align' => 'L', 'width' => 0.0, 'kind' => 'text'],
        ['title' => 'Modificación', 'align' => 'C', 'width' => 22.0, 'kind' => 'text'],
        ['title' => 'Valor del acto', 'align' => 'R', 'width' => 28.0, 'kind' => 'amount'],
        ['title' => 'Ingreso / crédito', 'align' => 'R', 'width' => 28.0, 'kind' => 'amount'],
        ['title' => 'Gasto / contracrédito', 'align' => 'R', 'width' => 28.0, 'kind' => 'amount'],
        ['title' => 'Estado', 'align' => 'C', 'width' => 17.0, 'kind' => 'code'],
    ];

    public const int FIRST_VALUE = 5;

    /**
     * @param  list<FilaModificacion>  $filas
     * @param  list<string>  $sinLeer  secciones que no se pudieron leer
     */
    public function __construct(public BusquedaModificacionFilters $filters, public array $filas, public array $sinLeer = [])
    {
    }

    /**
     * @return list<string|float|null>
     */
    public static function cells(FilaModificacion $fila): array
    {
        $acto = $fila->acto;

        return [
            (string) $acto->id, $acto->consecutivo, $acto->fecha, $acto->descripcion, $fila->tipo->nombre(),
            $acto->valor($fila->tipo), $fila->credito, $fila->contracredito, $acto->nombreEstado(),
        ];
    }

    public static function anulada(FilaModificacion $fila): bool
    {
        return $fila->acto->estado === ActoModificable::ANULADO;
    }

    /**
     * @return array{valor: float, credito: float, contracredito: float}
     */
    public function totals(): array
    {
        $totales = ['valor' => 0.0, 'credito' => 0.0, 'contracredito' => 0.0];
        foreach ($this->filas as $fila) {
            if (self::anulada($fila)) {
                continue;
            }
            $totales['valor'] += $fila->acto->valor($fila->tipo);
            $totales['credito'] += (float) $fila->credito;
            $totales['contracredito'] += (float) $fila->contracredito;
        }

        return $totales;
    }

    public function subtitle(): string
    {
        $count = count($this->filas);

        return implode(' · ', array_filter([
            'Vigencia '.$this->filters->vigencia,
            $this->filters->tipo !== null ? 'Modificación: '.$this->filters->tipo->nombre() : '',
            $this->filters->estado !== '' ? 'Estado: '.ActoModificable::ESTADOS[$this->filters->estado] : '',
            $this->filters->texto !== '' ? 'Buscar: '.$this->filters->texto : '',
            $count === 1 ? '1 modificación' : number_format($count, 0, ',', '.').' modificaciones',
            'Los totales no incluyen los anulados',
        ]));
    }

    /**
     * @return list<string>
     */
    public function notes(): array
    {
        return $this->sinLeer === [] ? [] : ['No se pudo leer la base de '.implode(', ', $this->sinLeer).': los valores de los rubros quedan en blanco.'];
    }
}
