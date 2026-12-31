<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PlanillaAportes;

use App\Search\ResultPage;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Modules\GestionHumana\Pago\EstadoPago;
use Modules\GestionHumana\Pago\PagoReader;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Las planillas para Buscar y su Excel. Son pocas por año: se leen todas y los filtros se aplican aquí. */
final readonly class PlanillaFinder
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{planillas: list<PlanillaEncontrada>, total: int, paginas: int, estados: array<string, array{count: int, amount: float}>}
     *     planillas, las de la página
     */
    public function buscar(PlanillaSearch $search): array
    {
        $encontradas = array_filter($this->todas(), $search->encuentra(...));
        $estados = [];
        foreach ($encontradas as $una) {
            $estado = $una->estado->value;
            $estados[$estado]['count'] = ($estados[$estado]['count'] ?? 0) + 1;
            $estados[$estado]['amount'] = ($estados[$estado]['amount'] ?? 0.0) + $una->total;
        }
        $pagina = ResultPage::of(array_filter($encontradas, $search->enEstado(...)), $search->pagina, $search->porPagina);

        return ['planillas' => $pagina['rows'], 'total' => $pagina['total'], 'paginas' => $pagina['pages'], 'estados' => $estados];
    }

    /** @return list<PlanillaEncontrada>  la más reciente primero */
    private function todas(): array
    {
        $lector = new PlanillaReader($this->db);
        $solicitudes = (new PagoReader($this->db))->solicitudes();
        $pagos = $this->db->table(PlanillaReader::PAGOS)->orderByDesc('id_nom')->get(['id_planilla', 'id_nom'])->groupBy(static fn (object $fila): int => (int) $fila->id_planilla)
            ->map(static fn (Collection $filas): array => array_map(intval(...), $filas->pluck('id_nom')->all()));
        $columnas = array_map(static fn (string $columna): string => "t.$columna", TerceroRecord::NAME_COLUMNS);
        $personas = $lector->planillas()->join(PagoReader::DETALLE.' as d', 'd.id_nom', '=', 'h.id_nom')->leftJoin('terceros as t', 't.cedulanit', '=', 'd.cedulanit')
            ->groupBy('h.id_nom', 'd.cedulanit', ...$columnas)->selectRaw('h.id_nom, d.cedulanit, SUM(d.netopagar) AS entidad, SUM(d.valor_resultado) AS total')->addSelect($columnas)->get()
            ->groupBy(static fn (object $fila): int => (int) $fila->id_nom);

        return array_values($lector->planillas()->orderByDesc('h.id_nom')->get()->map(static function (object $fila) use ($solicitudes, $pagos, $personas): PlanillaEncontrada {
            $id = (int) $fila->id_nom;
            $suyas = $personas[$id] ?? collect();

            return new PlanillaEncontrada(
                id: $id,
                fecha: (string) $fila->fecha,
                mes: sprintf('%04d-%02d', $fila->vigencia, $fila->mes),
                descripcion: (string) $fila->descripcion,
                pagos: $pagos[$id] ?? [],
                personas: $suyas->count(),
                entidad: (float) $suyas->sum('entidad'),
                total: (float) $suyas->sum('total'),
                solicitud: $solicitudes[$id] ?? null,
                estado: EstadoPago::de((string) $fila->estado, isset($solicitudes[$id])),
                buscable: implode(' ', [$fila->descripcion, ...$suyas->map(static fn (object $una): string => $una->cedulanit.' '.TerceroRecord::name($una))]),
            );
        })->all());
    }
}
