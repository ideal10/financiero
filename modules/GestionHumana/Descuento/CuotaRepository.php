<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use Illuminate\Database\Connection;

/**
 * Las cuotas de los descuentos y en qué van. La nómina y el egreso no guardan la cuota
 * sino el descuento y el mes, así que por ellos se encuentran.
 */
final readonly class CuotaRepository
{
    public const string TABLA = 'humretenempleados_det';

    /** `tesoegresosnomina_det.tipo` de un descuento. */
    private const string DESCUENTO = 'DS';

    public function __construct(private Connection $db)
    {
    }

    /** @return list<CuotaDescuento> */
    public function de(int $descuento): array
    {
        return $this->porDescuento($descuento)[$descuento] ?? [];
    }

    /**
     * @param  int|null  $descuento  null los trae de todos
     * @return array<int, list<CuotaDescuento>>  por descuento
     */
    public function porDescuento(?int $descuento = null): array
    {
        $liquidaciones = $this->liquidaciones($descuento);
        $egresos = $this->egresos($descuento);
        $filas = $this->db->table(self::TABLA)->when($descuento !== null, static fn ($query) => $query->where('cab_id', $descuento))
            ->orderBy('cuota')->orderBy('id')->get(['id', 'cab_id', 'tipo_pago', 'cuota', 'valor', 'mes', 'estado']);
        $cuotas = [];
        foreach ($filas as $fila) {
            $llave = "{$fila->cab_id}|{$fila->mes}";
            $egreso = $egresos[$llave] ?? null;
            $cuotas[(int) $fila->cab_id][] = new CuotaDescuento(
                (int) $fila->id,
                (int) $fila->cuota,
                (string) $fila->mes,
                (float) $fila->valor,
                (string) $fila->tipo_pago,
                $fila->estado === 'P' || $egreso !== null,
                $liquidaciones[$llave] ?? null,
                $egreso === null ? null : (int) $egreso->id_aprob,
                $egreso === null ? null : (int) $egreso->id_egreso,
                (string) ($egreso->cuentap ?? ''),
            );
        }

        return $cuotas;
    }

    /** @return array<string, int>  "descuento|AAAA-MM" => el pago de empleados, si no está anulado */
    private function liquidaciones(?int $descuento): array
    {
        $liquidaciones = [];
        $filas = $this->db->table('humnomina_det_desc as d')->join('humnomina as n', 'n.id_nom', '=', 'd.id_nom')
            ->where('n.estado', '<>', 'N')->where('d.id_descuento', $descuento === null ? '>' : '=', $descuento ?? 0)
            ->orderBy('n.id_nom')->get(['d.id_descuento', 'n.id_nom', 'n.mes', 'n.vigencia']);
        foreach ($filas as $fila) {
            $liquidaciones[sprintf('%d|%s-%02d', $fila->id_descuento, $fila->vigencia, $fila->mes)] = (int) $fila->id_nom;
        }

        return $liquidaciones;
    }

    /** @return array<string, object>  "descuento|AAAA-MM" => id_egreso, id_aprob y cuentap de los egresos activos */
    private function egresos(?int $descuento): array
    {
        return $this->db->table('tesoegresosnomina_det as d')->join('tesoegresosnomina as e', 'e.id_egreso', '=', 'd.id_egreso')
            ->join('humnomina_aprobado as a', 'a.id_aprob', '=', 'd.id_orden')
            ->where('d.tipo', self::DESCUENTO)->where('e.estado', 'S')->when($descuento !== null, static fn ($query) => $query->where('d.ndes', (string) $descuento))
            ->orderByDesc('d.id_det')->get(['d.ndes', 'd.mes', 'd.id_egreso', 'd.cuentap', 'a.id_aprob'])
            ->keyBy(static fn (object $fila): string => "{$fila->ndes}|{$fila->mes}")->all();
    }
}
