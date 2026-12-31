<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Pago;

use App\Search\ResultPage;
use Illuminate\Database\Connection;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Los pagos para Buscar y su Excel. Son pocos por año: se leen todos y los filtros se aplican aquí. */
final readonly class PagoFinder
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{pagos: list<PagoEncontrado>, total: int, paginas: int, estados: array<string, array{count: int, amount: float}>}
     *     pagos, los de la página
     */
    public function buscar(PagoSearch $search): array
    {
        $encontrados = array_filter($this->todos(), $search->encuentra(...));
        $estados = [];
        foreach ($encontrados as $uno) {
            $estado = $uno->estado->value;
            $estados[$estado]['count'] = ($estados[$estado]['count'] ?? 0) + 1;
            $estados[$estado]['amount'] = ($estados[$estado]['amount'] ?? 0.0) + $uno->neto;
        }
        $pagina = ResultPage::of(array_filter($encontrados, $search->enEstado(...)), $search->pagina, $search->porPagina);

        return ['pagos' => $pagina['rows'], 'total' => $pagina['total'], 'paginas' => $pagina['pages'], 'estados' => $estados];
    }

    /** @return list<PagoEncontrado>  el más reciente primero */
    private function todos(): array
    {
        $lector = new PagoReader($this->db);
        $solicitudes = $lector->solicitudes();
        $planillas = $lector->planillas();
        $columnas = array_map(static fn (string $columna): string => "t.$columna", TerceroRecord::NAME_COLUMNS);
        $personas = $lector->pagos()->join(PagoReader::DETALLE.' as d', 'd.id_nom', '=', 'h.id_nom')->leftJoin('terceros as t', 't.cedulanit', '=', 'd.cedulanit')
            ->groupBy('h.id_nom', 'd.cedulanit', ...$columnas)->selectRaw('h.id_nom, d.cedulanit, SUM(d.netopagar) AS neto')->addSelect($columnas)->get()
            ->groupBy(static fn (object $fila): int => (int) $fila->id_nom);

        return array_values($lector->pagos()->orderByDesc('h.id_nom')->get()->map(static function (object $fila) use ($solicitudes, $planillas, $personas): PagoEncontrado {
            $id = (int) $fila->id_nom;
            $suyas = $personas[$id] ?? collect();

            return new PagoEncontrado(
                id: $id,
                fecha: (string) $fila->fecha,
                mes: sprintf('%04d-%02d', $fila->vigencia, $fila->mes),
                tipo: (int) $fila->retroactivo === 1 ? PagoEncontrado::RETROACTIVO : PagoEncontrado::NOMINA,
                preliquidacion: (int) $fila->novedad_id,
                descripcion: (string) $fila->descripcion,
                personas: $suyas->count(),
                neto: (float) $suyas->sum('neto'),
                solicitud: $solicitudes[$id] ?? null,
                planilla: $planillas[$id] ?? null,
                estado: EstadoPago::de((string) $fila->estado, isset($solicitudes[$id])),
                buscable: implode(' ', [$fila->descripcion, ...$suyas->map(static fn (object $una): string => $una->cedulanit.' '.TerceroRecord::name($una))]),
            );
        })->all());
    }
}
