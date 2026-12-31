<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

use App\Search\ResultPage;
use Illuminate\Database\Connection;

/** Las retenciones para Buscar y su Excel. Son pocas por año: se leen todas y los filtros se aplican aquí. */
final readonly class RetencionFinder
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{retenciones: list<RetencionEncontrada>, total: int, paginas: int, estados: array<string, array{count: int, amount: float}>}
     *     retenciones, las de la página
     */
    public function buscar(RetencionSearch $search): array
    {
        $encontradas = array_filter($this->todas(), $search->encuentra(...));
        $estados = [];
        foreach ($encontradas as $una) {
            $estados[$una->estado]['count'] = ($estados[$una->estado]['count'] ?? 0) + 1;
            $estados[$una->estado]['amount'] = ($estados[$una->estado]['amount'] ?? 0.0) + $una->total;
        }
        $pagina = ResultPage::of(array_filter($encontradas, $search->enEstado(...)), $search->pagina, $search->porPagina);

        return ['retenciones' => $pagina['rows'], 'total' => $pagina['total'], 'paginas' => $pagina['pages'], 'estados' => $estados];
    }

    /** @return list<RetencionEncontrada>  la más reciente primero */
    private function todas(): array
    {
        $personas = $this->db->table('hum_retencionesfun')->get(['cc', 'docfuncionario', 'nomfuncionario', 'valorretencion'])->groupBy(static fn (object $fila): int => (int) $fila->cc);

        return array_values($this->db->table('hum_retencionesfun_cab as c')->leftJoin('hum_novedadespagos_cab as p', 'p.id', '=', 'c.novedad_id')->orderByDesc('c.id')
            ->get(['c.*', 'p.mes', 'p.vigencia', 'p.descripcion'])->map(static function (object $fila) use ($personas): RetencionEncontrada {
                $suyas = $personas[(int) $fila->id] ?? collect();

                return new RetencionEncontrada(
                    id: (int) $fila->id,
                    fecha: (string) $fila->fecha,
                    preliquidacion: (int) $fila->novedad_id,
                    mes: $fila->mes === null ? '' : sprintf('%04d-%02d', $fila->vigencia, $fila->mes),
                    descripcion: (string) $fila->descripcion,
                    liquidacion: (int) $fila->id_nom ?: null,
                    personas: $suyas->filter(static fn (object $una): bool => (float) $una->valorretencion > 0)->count(),
                    total: (float) $fila->total,
                    estado: match (true) {
                        $fila->estado === 'N' => RetencionEncontrada::ANULADA,
                        (int) $fila->id_nom > 0 => RetencionEncontrada::LIQUIDADA,
                        default => RetencionEncontrada::PENDIENTE,
                    },
                    buscable: implode(' ', [$fila->descripcion, ...$suyas->map(static fn (object $una): string => "{$una->docfuncionario} {$una->nomfuncionario}")]),
                );
            })->all());
    }
}
