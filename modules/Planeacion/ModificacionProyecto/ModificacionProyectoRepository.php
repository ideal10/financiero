<?php

declare(strict_types=1);

namespace Modules\Planeacion\ModificacionProyecto;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;

/**
 * Lee las modificaciones al proyecto: a una la identifican su tipo y el acto de
 * Planeación que la autoriza (`plan_acuerdos`); sus rubros están en
 * `plan_adiciones`, `plan_reducciones` o `plan_traslados`. Un acto anulado no
 * tiene modificaciones.
 */
final readonly class ModificacionProyectoRepository
{
    public function __construct(private Connection $db)
    {
    }

    /** El acto, si no es inicial ni está anulado y tiene valor para esa modificación. */
    public function acto(TipoModificacion $tipo, int $id): ?ActoModificable
    {
        $fila = $this->db->table('plan_acuerdos')->where('id_acuerdo', $id)->where('estado', '!=', ActoModificable::ANULADO)->where('tipo', '!=', 'I')
            ->where($tipo->columnaValor(), '>', 0)->first();

        return $fila === null ? null : ActoModificable::fromRow($fila);
    }

    /**
     * Los rubros guardados, uno por línea: los que la pantalla anterior dejó en
     * dos filas se suman.
     *
     * @return list<LineaModificacion>
     */
    public function lineas(TipoModificacion $tipo, int $acto): array
    {
        $llave = ['seccion_presupuestal', 'medio_pago', 'codigo_vigenciag', 'bpim', 'programatico', 'cuenta', 'fuente', 'meta', $tipo->columnaTipo()];

        return array_values($this->db->table($tipo->tablaPlaneacion())->where('id_acuerdo', $acto)
            ->select($llave)->selectRaw('SUM(valor) AS total')->groupBy($llave)
            ->orderBy('programatico')->orderBy('bpim')->orderBy('meta')->orderBy('fuente')->orderBy($tipo->columnaTipo())->get()
            ->map(static fn (\stdClass $fila): LineaModificacion => new LineaModificacion(
                '',
                (string) $fila->{$tipo->columnaTipo()},
                '3',
                (string) $fila->seccion_presupuestal,
                (string) $fila->codigo_vigenciag,
                (string) $fila->medio_pago,
                (string) $fila->cuenta,
                (string) $fila->fuente,
                (string) $fila->bpim,
                (string) $fila->programatico,
                (string) $fila->meta,
                round((float) $fila->total, 2),
            ))->all());
    }

    /**
     * Los actos activos a los que se les pueden registrar rubros, del más
     * reciente al más antiguo.
     *
     * @return list<array{id: int, nombre: string, vigencia: string, valor: float, registrado: float}>
     */
    public function pendientes(TipoModificacion $tipo): array
    {
        return array_values($this->db->query()->fromSub($this->modificaciones(), 'm')->where('tipo', $tipo->value)->where('estado', '!=', ModificacionProyectoSearch::FINALIZADA)
            ->orderByDesc('id_acuerdo')->get()
            ->map(static fn (\stdClass $fila): array => [
                'id' => (int) $fila->id_acuerdo,
                'nombre' => $fila->consecutivo.' - '.$fila->numero_acuerdo,
                'vigencia' => (string) $fila->vigencia,
                'valor' => (float) $fila->valor,
                'registrado' => round((float) $fila->registrado, 2),
            ])->all());
    }

    /**
     * Los actos con esa modificación, para pasar de uno a otro.
     *
     * @return list<array{id: int}>
     */
    public function ids(TipoModificacion $tipo): array
    {
        return $this->db->table('plan_acuerdos')->where('estado', '!=', ActoModificable::ANULADO)->where('tipo', '!=', 'I')->where($tipo->columnaValor(), '>', 0)
            ->orderBy('id_acuerdo')->pluck('id_acuerdo')->map(static fn (mixed $id): array => ['id' => (int) $id])->all();
    }

    /**
     * @return array{tipo: int, acto: int}|null  la del acto más reciente
     */
    public function ultima(): ?array
    {
        $fila = $this->db->query()->fromSub($this->modificaciones(), 'm')->orderByDesc('id_acuerdo')->orderBy('tipo')->first(['tipo', 'id_acuerdo']);

        return $fila === null ? null : ['tipo' => (int) $fila->tipo, 'acto' => (int) $fila->id_acuerdo];
    }

    /**
     * @return array{rows: list<array<string, mixed>>, total: int}  una fila por acto y tipo de modificación
     */
    public function search(ModificacionProyectoSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('estado', $search->status);
        }
        $total = (clone $query)->count();
        $query->orderByDesc('id_acuerdo')->orderBy('tipo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => $query->get()->map(static fn (\stdClass $fila): array => [
                'id' => $fila->tipo.'/'.$fila->id_acuerdo,
                'number' => (int) $fila->consecutivo,
                'year' => (string) $fila->vigencia,
                'date' => (string) $fila->fecha,
                'kind' => ModificacionProyectoSearch::TIPOS[(int) $fila->tipo],
                'concept' => (string) $fila->numero_acuerdo,
                'lines' => (int) $fila->rubros,
                'value' => (float) $fila->valor,
                'registered' => round((float) $fila->registrado, 2),
                'status' => (string) $fila->estado,
                'status_label' => ModificacionProyectoSearch::ESTADOS[$fila->estado] ?? (string) $fila->estado,
            ])->all(),
            'total' => $total,
        ];
    }

    /**
     * Cuántas hay en cada estado con los demás filtros, y cuánto suman.
     *
     * @return array<string, array{count: int, amount: float}>
     */
    public function statusTotals(ModificacionProyectoSearch $search): array
    {
        $totals = array_fill_keys(array_keys(ModificacionProyectoSearch::ESTADOS), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('estado, COUNT(*) AS total, SUM(valor) AS suma')->groupBy('estado')->get() as $fila) {
            $totals[(string) $fila->estado] = ['count' => (int) $fila->total, 'amount' => (float) $fila->suma];
        }

        return $totals;
    }

    /** Los filtros, menos el estado. */
    private function matching(ModificacionProyectoSearch $search): Builder
    {
        $query = $this->db->query()->fromSub($this->modificaciones(), 'm');
        if ($search->number !== null) {
            return $query->where('consecutivo', $search->number);
        }
        if ($search->text !== '') {
            $query->where('numero_acuerdo', 'like', '%'.addcslashes($search->text, '%_\\').'%');
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(valor, 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->kind !== '') {
            $query->where('tipo', (int) $search->kind);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('fecha', '<=', $search->dateTo));
        }

        return $query;
    }

    /**
     * Cada acto con cada una de sus modificaciones, lo que tiene registrado (en
     * un traslado, el lado que lleva menos) y lo que le falta.
     */
    private function modificaciones(): Builder
    {
        $consultas = array_map(function (TipoModificacion $tipo): Builder {
            $registrado = $tipo === TipoModificacion::Traslado
                ? "LEAST(SUM(CASE WHEN tipo = 'C' THEN valor ELSE 0 END), SUM(CASE WHEN tipo = 'R' THEN valor ELSE 0 END))"
                : 'SUM(valor)';
            $valor = 'a.'.$tipo->columnaValor();
            $detalle = $this->db->table($tipo->tablaPlaneacion())->selectRaw("id_acuerdo, COUNT(*) AS rubros, {$registrado} AS registrado")->groupBy('id_acuerdo');

            return $this->db->table('plan_acuerdos as a')->leftJoinSub($detalle, 'd', 'd.id_acuerdo', '=', 'a.id_acuerdo')
                ->where('a.estado', '!=', ActoModificable::ANULADO)->where('a.tipo', '!=', 'I')->where($valor, '>', 0)
                ->select('a.id_acuerdo', 'a.consecutivo', 'a.numero_acuerdo', 'a.fecha', 'a.vigencia')
                ->selectRaw("{$tipo->value} AS tipo, {$valor} AS valor, COALESCE(d.rubros, 0) AS rubros, COALESCE(d.registrado, 0) AS registrado,
                    CASE WHEN a.estado = 'F' THEN 'F' WHEN ROUND(COALESCE(d.registrado, 0), 2) >= ROUND({$valor}, 2) THEN 'C' ELSE 'S' END AS estado");
        }, TipoModificacion::cases());

        return $consultas[0]->unionAll($consultas[1])->unionAll($consultas[2]);
    }
}
