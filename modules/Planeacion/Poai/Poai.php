<?php

declare(strict_types=1);

namespace Modules\Planeacion\Poai;

use App\Search\FilterLabel;

/**
 * El Plan Operativo Anual de Inversiones de una vigencia: sus recursos por
 * dependencia y proyecto, y los avisos de lo que conviene revisar en el plan
 * indicativo, el banco o la inscripción (del plan completo, no de lo filtrado).
 */
final readonly class Poai
{
    public const string TITULO = 'Plan Operativo Anual de Inversiones (POAI)';

    /**
     * @param  list<RenglonPoai>  $renglones  por dependencia, proyecto, meta y fuente
     * @param  list<string>  $avisos
     * @param  array{lineas: array<array-key, string>, sectores: array<array-key, string>, dependencias: array<array-key, string>, fuentes: array<array-key, string>}  $opciones  código => nombre, de los recursos sin filtrar
     */
    public function __construct(
        public FiltrosPoai $filtros,
        public string $plan,
        public array $renglones,
        public array $avisos,
        public array $opciones,
    ) {
    }

    /**
     * @return list<ProyectoPoai>
     */
    public function proyectos(): array
    {
        $proyectos = [];
        foreach ($this->renglones as $renglon) {
            $proyectos[$renglon->proyecto][] = $renglon;
        }

        return array_map(static fn (array $renglones): ProyectoPoai => new ProyectoPoai($renglones), array_values($proyectos));
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (RenglonPoai $renglon): float => $renglon->valor, $this->renglones)), 2);
    }

    /** Las metas distintas con recursos. */
    public function metas(): int
    {
        return count(array_unique(array_map(static fn (RenglonPoai $renglon): string => $renglon->indicador.'|'.$renglon->meta, $this->renglones)));
    }

    /** Los filtros aplicados, en palabras. */
    public function descripcion(): string
    {
        $nombre = fn (string $lista, string $codigo): string => $codigo === '' ? '' : ($this->opciones[$lista][$codigo] ?? $codigo);

        return FilterLabel::of([
            'Vigencia' => $this->filtros->vigencia,
            'Línea' => $nombre('lineas', $this->filtros->linea),
            'Sector' => $nombre('sectores', $this->filtros->sector),
            'Dependencia' => $nombre('dependencias', $this->filtros->dependencia),
            'Fuente' => $nombre('fuentes', $this->filtros->fuente),
        ]);
    }

    /** Una cantidad sin ceros sobrantes: 5, 2.5, 1,200. */
    public static function cantidad(?float $cantidad): string
    {
        return $cantidad === null ? '' : rtrim(rtrim(number_format($cantidad, 2), '0'), '.');
    }

    public function nombreArchivo(string $extension): string
    {
        return "poai_{$this->filtros->vigencia}.{$extension}";
    }
}
