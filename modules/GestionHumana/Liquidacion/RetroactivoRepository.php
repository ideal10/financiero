<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/** Lee los retroactivos que ya se pagaron, para no pagarlos otra vez. */
final readonly class RetroactivoRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Lo pagado en los retroactivos activos de una preliquidación.
     *
     * @param  int|null  $antesDe  solo los anteriores a esa liquidación; null, todos
     * @return array<int, array{salarios: list<float>, pagos: array<string, float>}>  por contrato: los salarios a los que llegó, uno por cargo, y lo pagado por variable
     */
    public function pagados(int $novedad, ?int $antesDe = null): array
    {
        $filas = $this->detalle()->where('h.novedad_id', $novedad)
            ->when($antesDe !== null, static fn (Builder $q): Builder => $q->where('h.id_nom', '<', $antesDe))
            ->groupBy('d.idfuncionario', 'd.tipopago', 'd.salbas')->orderBy('d.salbas')
            ->selectRaw('d.idfuncionario, d.tipopago, d.salbas AS salario, SUM(d.devendias) AS valor')->get();

        $contratos = [];
        foreach ($filas as $fila) {
            $contrato = $contratos[(int) $fila->idfuncionario] ?? ['salarios' => [], 'pagos' => []];
            $contrato['salarios'] = array_values(array_unique([...$contrato['salarios'], (float) $fila->salario]));
            $contrato['pagos'][(string) $fila->tipopago] = ($contrato['pagos'][(string) $fila->tipopago] ?? 0.0) + (float) $fila->valor;
            $contratos[(int) $fila->idfuncionario] = $contrato;
        }

        return $contratos;
    }

    /**
     * Los salarios con que se liquidó un retroactivo guardado: su planilla usa
     * esos, aunque después hayan cambiado.
     *
     * @return array<int, list<float>>  por contrato, uno por cargo
     */
    public function salarios(int $liquidacion): array
    {
        return $this->detalle()->where('h.id_nom', $liquidacion)->orderBy('d.salbas')->get(['d.idfuncionario', 'd.salbas'])
            ->groupBy(static fn (object $fila): int => (int) $fila->idfuncionario)
            ->map(static fn ($filas): array => array_values(array_unique($filas->map(static fn (object $fila): float => (float) $fila->salbas)->all())))->all();
    }

    /**
     * Los retroactivos escritos a mano en preliquidaciones de la vigencia. No
     * dicen de qué mes son: por eso se avisan y no se descuentan.
     *
     * @param  list<string>  $variables  los códigos de Retroactivo::variables()
     * @param  list<int>  $contratos
     * @return list<string>
     */
    public function avisos(int $vigencia, array $variables, array $contratos): array
    {
        return $this->db->table('hum_novedadespagos as p')->join('hum_novedadespagos_cab as c', 'c.id', '=', 'p.codigo')
            ->where('c.estado', 'S')->where('c.vigencia', (string) $vigencia)->where('p.valord', '>', 0)
            ->whereIn('p.tipo', $variables)->whereIn('p.idfun', $contratos)
            ->groupBy('c.id', 'c.descripcion')->orderBy('c.id')
            ->selectRaw('c.id, c.descripcion, COUNT(DISTINCT p.idfun) AS empleados, SUM(p.valord) AS valor')->get()
            ->map(static fn (object $fila): string => sprintf(
                'La preliquidación %d - %s ya tiene $%s de retroactivos para %d de estos empleados.',
                $fila->id,
                $fila->descripcion,
                number_format((float) $fila->valor, 0, ',', '.'),
                $fila->empleados,
            ))->all();
    }

    private function detalle(): Builder
    {
        return $this->db->table('humnomina_det as d')->join('humnomina as h', 'h.id_nom', '=', 'd.id_nom')
            ->where('h.tipo', 1)->where('h.retroactivo', 1)->where('h.estado', '<>', 'N');
    }
}
