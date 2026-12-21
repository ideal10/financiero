<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use Illuminate\Database\Connection;

/**
 * Las modificaciones registradas, para el buscador: cada acto de la vigencia
 * (que no sea de presupuesto inicial) con valor de adición, reducción o
 * traslado da una fila por modificación, como las listaba la legacy al
 * elegir el tipo; se suman los ingresos (créditos) y gastos
 * (contracréditos) de sus rubros en todas las secciones de la red. Del acto
 * más reciente al más antiguo.
 */
final readonly class BusquedaModificacionQuery
{
    /**
     * @param  list<SeccionRed>  $secciones
     */
    public function __construct(private Connection $db, private array $secciones)
    {
    }

    /**
     * @return array{filas: list<FilaModificacion>, total: int, paginas: int, sin_leer: list<string>}
     */
    public function buscar(BusquedaModificacionFilters $filtros): array
    {
        $filas = [];
        $query = $this->db->table('ccpetacuerdos')
            ->where('vigencia', $filtros->vigencia)
            ->where('tipo', '!=', 'I')
            ->orderByDesc('id_acuerdo');
        $filtros->estado === '' ? $query->where('estado', '!=', ActoModificable::ANULADO) : $query->where('estado', $filtros->estado);
        if ($filtros->texto !== '') {
            ctype_digit($filtros->texto)
                ? $query->where(fn ($q) => $q->where('consecutivo', (int) $filtros->texto)->orWhere('id_acuerdo', (int) $filtros->texto))
                : $query->where('numero_acuerdo', 'like', '%'.$filtros->texto.'%');
        }
        foreach ($query->get() as $fila) {
            $acto = ActoModificable::fromRow($fila);
            foreach ($filtros->tipo === null ? TipoModificacion::cases() : [$filtros->tipo] as $tipo) {
                if ($acto->valor($tipo) > 0) {
                    $filas[] = new FilaModificacion($acto, $tipo);
                }
            }
        }

        $total = count($filas);
        if ($filtros->porPagina > 0) {
            $filas = array_slice($filas, ($filtros->pagina - 1) * $filtros->porPagina, $filtros->porPagina);
        }
        [$filas, $sinLeer] = $this->conTotales($filas);

        return [
            'filas' => $filas,
            'total' => $total,
            'paginas' => $filtros->porPagina > 0 ? max(1, (int) ceil($total / $filtros->porPagina)) : 1,
            'sin_leer' => $sinLeer,
        ];
    }

    /**
     * @param  list<FilaModificacion>  $filas
     * @return array{0: list<FilaModificacion>, 1: list<string>}
     */
    private function conTotales(array $filas): array
    {
        $sumas = [];
        $sinLeer = [];
        foreach (TipoModificacion::cases() as $tipo) {
            $ids = array_values(array_unique(array_map(
                fn (FilaModificacion $fila): int => $fila->acto->id,
                array_filter($filas, fn (FilaModificacion $fila): bool => $fila->tipo === $tipo),
            )));
            if ($ids === []) {
                continue;
            }
            $columna = $tipo->columnaTipo();
            foreach ($this->secciones as $seccion) {
                try {
                    $resultado = $seccion->conexion()->table($tipo->tabla())
                        ->selectRaw("id_acuerdo, SUM(CASE WHEN {$columna} IN ('I', 'C') THEN valor ELSE 0 END) AS credito, SUM(CASE WHEN {$columna} IN ('I', 'C') THEN 0 ELSE valor END) AS contracredito")
                        ->whereIn('id_acuerdo', $ids)
                        ->groupBy('id_acuerdo')
                        ->get();
                } catch (InvalidModificacion) {
                    $sinLeer[$seccion->codigo] = $seccion->codigo.' - '.$seccion->nombre;

                    continue;
                }
                foreach ($resultado as $suma) {
                    $llave = $tipo->value.'|'.$suma->id_acuerdo;
                    $sumas[$llave]['credito'] = ($sumas[$llave]['credito'] ?? 0.0) + (float) $suma->credito;
                    $sumas[$llave]['contracredito'] = ($sumas[$llave]['contracredito'] ?? 0.0) + (float) $suma->contracredito;
                }
            }
        }

        $completo = $sinLeer === [];

        return [array_map(fn (FilaModificacion $fila): FilaModificacion => new FilaModificacion(
            $fila->acto,
            $fila->tipo,
            $completo ? round($sumas[$fila->tipo->value.'|'.$fila->acto->id]['credito'] ?? 0.0, 2) : null,
            $completo ? round($sumas[$fila->tipo->value.'|'.$fila->acto->id]['contracredito'] ?? 0.0, 2) : null,
        ), $filas), array_values($sinLeer)];
    }
}
