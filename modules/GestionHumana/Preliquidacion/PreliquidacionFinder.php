<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

use App\Search\ResultPage;
use Illuminate\Database\Connection;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Las preliquidaciones para Buscar y su Excel. Son un centenar por año: se leen todas y los filtros se aplican aquí. */
final readonly class PreliquidacionFinder
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{preliquidaciones: list<PreliquidacionEncontrada>, total: int, paginas: int, estados: array<string, array{count: int, amount: float}>}
     *     preliquidaciones, las de la página
     */
    public function buscar(PreliquidacionSearch $search): array
    {
        $encontradas = array_filter($this->todas(), $search->encuentra(...));
        $estados = [];
        foreach ($encontradas as $una) {
            $estados[$una->estado]['count'] = ($estados[$una->estado]['count'] ?? 0) + 1;
            $estados[$una->estado]['amount'] = ($estados[$una->estado]['amount'] ?? 0.0) + $una->total;
        }
        $pagina = ResultPage::of(array_filter($encontradas, $search->enEstado(...)), $search->pagina, $search->porPagina);

        return [
            'preliquidaciones' => $pagina['rows'],
            'total' => $pagina['total'],
            'paginas' => $pagina['pages'],
            'estados' => $estados,
        ];
    }

    /** @return list<PreliquidacionEncontrada>  la más reciente primero */
    private function todas(): array
    {
        $variables = VariablesPreliquidacion::leer($this->db);
        $pagos = $this->db->table('hum_novedadespagos')->groupBy('codigo', 'tipo', 'documento')->orderBy('tipo')->selectRaw('codigo, tipo, documento, SUM(valord) AS valor')->get();
        $nombres = $this->db->table('terceros')->whereIn('cedulanit', $pagos->pluck('documento')->map(strval(...))->unique()->values())
            ->get(['cedulanit', ...TerceroRecord::NAME_COLUMNS])->keyBy('cedulanit')->map(static fn (object $tercero): string => TerceroRecord::name($tercero));
        $pagos = $pagos->groupBy(static fn (object $fila): int => (int) $fila->codigo);

        return array_values($this->db->table('hum_novedadespagos_cab')->orderByDesc('id')->get()->map(static function (object $fila) use ($pagos, $nombres, $variables): PreliquidacionEncontrada {
            $suyos = $pagos[(int) $fila->id] ?? collect();
            $codigos = $suyos->pluck('tipo')->map(strval(...))->unique()->values()->all();
            $documentos = $suyos->pluck('documento')->map(strval(...))->unique()->values()->all();

            return new PreliquidacionEncontrada(
                id: (int) $fila->id,
                fecha: (string) $fila->fecha_nueva,
                mes: sprintf('%04d-%02d', $fila->vigencia, $fila->mes),
                descripcion: (string) $fila->descripcion,
                liquidacion: (int) $fila->prenomina ?: null,
                variables: $codigos,
                pagos: implode(', ', array_map($variables->nombre(...), $codigos)),
                personas: count($documentos),
                total: (float) $suyos->sum('valor'),
                estado: match (true) {
                    $fila->estado === 'N' => PreliquidacionEncontrada::ANULADA,
                    (int) $fila->prenomina > 0 => PreliquidacionEncontrada::LIQUIDADA,
                    default => PreliquidacionEncontrada::PENDIENTE,
                },
                buscable: implode(' ', [$fila->descripcion, ...$documentos, ...array_map(static fn (string $documento): string => $nombres[$documento] ?? '', $documentos)]),
            );
        })->all());
    }
}
