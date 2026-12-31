<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * En qué nómina se descontaron los días de cada mes. La preliquidación no guarda la novedad
 * sino cuántos días quitó, así que se comparan con los que están registrados.
 */
final readonly class NominasNovedad
{
    private const string SUELDO = '01';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Los de esa novedad. Las de 2025 guardaron el número que el contrato tenía entonces, y hoy es
     * de otra persona: esas no tienen ninguno.
     *
     * @return array<string, MesDescontado>  por mes (AAAA-MM)
     */
    public function de(NovedadGuardada $novedad): array
    {
        return $this->esSuyo($novedad) ? $this->meses($novedad->clase, $novedad->contrato)[$novedad->contrato] ?? [] : [];
    }

    /** Si el contrato que guardó sigue siendo de esa persona. */
    public function esSuyo(NovedadGuardada $novedad): bool
    {
        return $this->db->table('hum_contratos')->where('id', $novedad->contrato)->where('tercero', $novedad->documento)->exists();
    }

    /**
     * @param  int|null  $contrato  null los trae de todos
     * @return array<int, array<string, MesDescontado>>  por contrato y por mes (AAAA-MM)
     */
    public function meses(ClaseNovedad $clase, ?int $contrato = null): array
    {
        $registrados = [];
        $activas = $this->db->table($clase->tablaDetalle().' as d')->join($clase->tabla().' as n', 'n.'.$clase->llave(), '=', 'd.'.$clase->llave())
            ->join('hum_contratos as c', static fn ($join) => $join->on('c.id', '=', 'n.cod_fun')->on('c.tercero', '=', 'n.doc_funcionario'))
            ->where('n.estado', 'S')->when($contrato !== null, static fn (Builder $query) => $query->where('n.cod_fun', $contrato))
            ->get(['n.cod_fun', 'd.vigencia', 'd.mes', 'd.'.$clase->columnaDias().' as dias']);
        foreach ($activas as $fila) {
            $mes = sprintf('%04d-%02d', $fila->vigencia, $fila->mes);
            $registrados[(int) $fila->cod_fun][$mes] = ($registrados[(int) $fila->cod_fun][$mes] ?? 0) + (int) $fila->dias;
        }

        $meses = [];
        $sueldos = $this->db->table('hum_novedadespagos as p')->join('hum_novedadespagos_cab as c', 'c.id', '=', 'p.codigo')
            ->leftJoin('humnomina as l', static fn ($join) => $join->on('l.id_nom', '=', 'c.prenomina')->where('l.estado', '<>', 'N'))
            ->where('c.estado', '<>', 'N')->where('p.tipo', self::SUELDO)->when($contrato !== null, static fn (Builder $query) => $query->where('p.idfun', $contrato))
            ->groupBy('p.idfun', 'c.id', 'c.vigencia', 'c.mes', 'l.id_nom')->orderBy('c.id')
            ->selectRaw('p.idfun, c.id, c.vigencia, c.mes, l.id_nom, SUM(p.'.$clase->columnaNomina().') AS dias')->get();
        foreach ($sueldos as $fila) {
            $mes = sprintf('%04d-%02d', $fila->vigencia, $fila->mes);
            $anterior = $meses[(int) $fila->idfun][$mes] ?? null;
            // Si el mes tiene varias, cuenta la que quitó los días; la liquidada va antes que la que no.
            if ($anterior === null || [$fila->id_nom !== null && $fila->dias > 0, (int) $fila->dias, $fila->id_nom !== null] >= [$anterior->liquidacion !== null && $anterior->descontados > 0, $anterior->descontados, $anterior->liquidacion !== null]) {
                $meses[(int) $fila->idfun][$mes] = new MesDescontado((int) $fila->id, $fila->id_nom === null ? null : (int) $fila->id_nom, (int) $fila->dias, $registrados[(int) $fila->idfun][$mes] ?? 0);
            }
        }

        return $meses;
    }
}
