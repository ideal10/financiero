<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee las normas de nómina: las activas de cada concepto, para el botón Norma,
 * y todas, para la pantalla que las carga.
 */
final readonly class NormaRepository
{
    public const string TABLA = 'hum_normas';

    public const int POR_PAGINA = 25;

    public function __construct(private Connection $db)
    {
    }

    /**
     * Cada concepto con su porqué y sus normas activas, primero las que rigen
     * siempre, como lo lee assets/js/Components/norma_consulta.js.
     *
     * @return array<string, array{titulo: string, porque: string, cambia_cada_anio: bool, citas: list<array{id: int, norma: string, articulo: string, enlace: string, dice: string, vigencia: int|null}>}>
     */
    public function catalogo(ConceptoNorma ...$conceptos): array
    {
        $citas = $this->db->table(self::TABLA)
            ->where('estado', 'S')->whereIn('concepto', array_column($conceptos, 'value'))
            ->orderBy('vigencia')->orderBy('id')
            ->get(['id', 'concepto', 'norma', 'articulo', 'enlace', 'dice', 'vigencia'])
            ->groupBy('concepto');

        $catalogo = [];
        foreach ($conceptos as $concepto) {
            $catalogo[$concepto->value] = [
                'titulo' => $concepto->titulo(),
                'porque' => $concepto->porque(),
                'cambia_cada_anio' => $concepto->cambiaCadaAnio(),
                'citas' => array_map(static fn (object $fila): array => [
                    'id' => (int) $fila->id,
                    'norma' => (string) $fila->norma,
                    'articulo' => (string) $fila->articulo,
                    'enlace' => (string) $fila->enlace,
                    'dice' => (string) $fila->dice,
                    'vigencia' => $fila->vigencia === null ? null : (int) $fila->vigencia,
                ], array_values($citas->get($concepto->value)?->all() ?? [])),
            ];
        }

        return $catalogo;
    }

    /**
     * Una página de normas por concepto, la vigencia más reciente primero.
     *
     * @param  string  $texto  parte de la norma, del artículo o de lo que dice
     * @param  string  $estado  S, N o vacío para todas
     * @param  int  $porPagina  0 para todas
     * @return array{filas: list<array<string, int|string|null>>, total: int, paginas: int, pagina: int}
     */
    public function buscar(string $texto = '', string $concepto = '', string $vigencia = '', string $estado = '', int $porPagina = self::POR_PAGINA, int $pagina = 1): array
    {
        $contiene = '%'.addcslashes($texto, '\\%_').'%';
        $consulta = $this->db->table(self::TABLA)
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny(['norma', 'articulo', 'dice'], 'like', $contiene))
            ->when($concepto !== '', static fn (Builder $q): Builder => $q->where('concepto', $concepto))
            ->when($vigencia !== '', static fn (Builder $q): Builder => $q->where('vigencia', (int) $vigencia))
            ->when($estado !== '', static fn (Builder $q): Builder => $q->where('estado', $estado));

        $total = (clone $consulta)->count();
        $paginas = $porPagina === 0 ? 1 : max(1, (int) ceil($total / $porPagina));
        $pagina = max(1, min($pagina, $paginas));
        if ($porPagina > 0) {
            $consulta->forPage($pagina, $porPagina);
        }

        return [
            'filas' => array_map(static fn (object $fila): array => [
                ...(array) $fila,
                'titulo' => ConceptoNorma::tryFrom((string) $fila->concepto)?->titulo() ?? (string) $fila->concepto,
            ], $consulta->orderBy('concepto')->orderByDesc('vigencia')->orderByDesc('id')->get()->all()),
            'total' => $total,
            'paginas' => $paginas,
            'pagina' => $pagina,
        ];
    }

    public function encontrar(int $id): ?Cita
    {
        $fila = $this->db->table(self::TABLA)->where('id', $id)->first();

        return $fila === null ? null : Cita::fromRow($fila);
    }

    /**
     * Los ids de la anterior y la siguiente, activas o no; 0 si no hay.
     *
     * @return array{anterior: int, siguiente: int}
     */
    public function vecinos(int $id): array
    {
        return [
            'anterior' => (int) $this->db->table(self::TABLA)->where('id', '<', $id)->max('id'),
            'siguiente' => (int) $this->db->table(self::TABLA)->where('id', '>', $id)->min('id'),
        ];
    }
}
