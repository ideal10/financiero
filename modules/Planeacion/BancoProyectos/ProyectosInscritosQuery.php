<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Los proyectos que se pueden pedir en una solicitud: activos, inscritos y con
 * recursos en el banco en esa vigencia.
 */
final readonly class ProyectosInscritosQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string  $texto  parte del BPIN, del nombre o del programa
     * @return array{rows: list<array{id: int, bpin: string, objeto: string, programa: string}>, total: int}
     */
    public function buscar(string $texto, string $vigencia, int $pagina, int $porPagina): array
    {
        $query = $this->db->table('plan_banco_proyectos as b')->where('b.estado', 'S')->where('b.inscrito', 1)
            ->whereExists(static fn (Builder $recurso): Builder => $recurso->selectRaw('1')->from('plan_banco_proyectos_det as d')->whereColumn('d.banco_proyecto_id', 'b.id')->where('d.vigencia', $vigencia));
        if ($texto !== '') {
            $like = '%'.addcslashes($texto, '%_\\').'%';
            $query->where(static fn (Builder $q): Builder => $q->where('b.bpin', 'like', $like)->orWhere('b.objeto', 'like', $like)->orWhere('b.programa', $texto));
        }
        $total = (clone $query)->count();
        $filas = $query->orderByDesc('b.id')->offset(($pagina - 1) * $porPagina)->limit($porPagina)->get(['b.id', 'b.bpin', 'b.objeto', 'b.programa']);
        $nombres = $this->db->table('ccpetprogramas')->whereIn('codigo', $filas->pluck('programa'))->pluck('nombre', 'codigo');

        return [
            'rows' => $filas->map(static fn (\stdClass $fila): array => [
                'id' => (int) $fila->id, 'bpin' => (string) $fila->bpin, 'objeto' => (string) $fila->objeto,
                'programa' => trim($fila->programa.' - '.$nombres->get($fila->programa), ' -'),
            ])->all(),
            'total' => $total,
        ];
    }
}
