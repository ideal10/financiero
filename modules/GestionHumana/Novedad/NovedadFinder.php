<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use Illuminate\Database\Connection;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Las vacaciones o las incapacidades para Buscar y su Excel. Son unas decenas por año: se leen
 * todas y los filtros se aplican aquí, porque lo que descontó la nómina sale de otras tablas.
 */
final readonly class NovedadFinder
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{novedades: list<NovedadEncontrada>, total: int, paginas: int, estados: array<string, array{count: int}>, revisar: int}
     *     novedades, las de la página; revisar, cuántas hay en total que la nómina descontó con otros días
     */
    public function buscar(NovedadSearch $search): array
    {
        $todas = $this->todas($search->clase);
        $encontradas = array_filter($todas, $search->encuentra(...));
        $novedades = array_values(array_filter($encontradas, $search->enEstado(...)));

        return [
            'novedades' => $search->porPagina === null ? $novedades : array_slice($novedades, ($search->pagina - 1) * $search->porPagina, $search->porPagina),
            'total' => count($novedades),
            'paginas' => $search->porPagina === null ? 1 : max(1, (int) ceil(count($novedades) / $search->porPagina)),
            'estados' => array_map(static fn (int $cuantas): array => ['count' => $cuantas], array_count_values(array_column($encontradas, 'estado'))),
            'revisar' => count(array_filter($todas, static fn (NovedadEncontrada $novedad): bool => $novedad->difiere)),
        ];
    }

    /** @return list<NovedadEncontrada>  la más reciente primero */
    private function todas(ClaseNovedad $clase): array
    {
        $filas = $this->db->table($clase->tabla())->orderByDesc($clase->llave())->get();
        $terceros = $this->db->table('terceros')->whereIn('cedulanit', $filas->pluck('doc_funcionario')->map(strval(...))->unique()->values())
            ->get(['cedulanit', ...TerceroRecord::NAME_COLUMNS])->keyBy('cedulanit');
        $detalle = $this->db->table($clase->tablaDetalle())->get()->groupBy(static fn (object $fila): int => (int) $fila->{$clase->llave()});
        $nominas = (new NominasNovedad($this->db))->meses($clase);
        $personas = $this->db->table('hum_contratos')->pluck('tercero', 'id');

        return array_values($filas->map(static function (object $fila) use ($clase, $terceros, $detalle, $nominas, $personas): NovedadEncontrada {
            $novedad = NovedadGuardada::fromRow($clase, $fila, $detalle[(int) $fila->{$clase->llave()}] ?? []);
            // El número de contrato de las de 2025 puede ser hoy de otra persona.
            $meses = (string) ($personas[$novedad->contrato] ?? '') === $novedad->documento ? $nominas[$novedad->contrato] ?? [] : [];

            return new NovedadEncontrada(
                $novedad->id,
                $novedad->fecha,
                $novedad->contrato,
                $novedad->documento,
                isset($terceros[$novedad->documento]) ? TerceroRecord::name($terceros[$novedad->documento]) : '',
                $novedad->tipo,
                $clase->tipos()[$novedad->tipo] ?? $novedad->tipo,
                implode(' · ', array_filter($novedad->textos)),
                $novedad->desde,
                $novedad->hasta,
                (int) $fila->dias_total,
                (float) $fila->valor_total,
                $novedad->estado,
                $novedad->estado === 'S' && array_any($novedad->lineas, static fn (LineaNovedad $linea): bool => $linea->dias > 0 && ($meses[$linea->periodo()] ?? null)?->difiere() === true),
            );
        })->all());
    }
}
