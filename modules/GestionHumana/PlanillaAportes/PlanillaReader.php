<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PlanillaAportes;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\GestionHumana\Pago\EstadoPago;
use Modules\GestionHumana\Pago\PagoReader;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Las planillas guardadas (`humnomina` de tipo 2), como se guardaron. */
final readonly class PlanillaReader
{
    public const int TIPO = 2;

    /** Los pagos que une cada planilla. */
    public const string PAGOS = 'humnomina_planilla_det';

    private const string SUELDO = '01';

    public function __construct(private Connection $db)
    {
    }

    public function planillas(): Builder
    {
        return $this->db->table(PagoReader::TABLA.' as h')->where('h.tipo', self::TIPO);
    }

    public function existe(int $id): bool
    {
        return $this->planillas()->where('h.id_nom', $id)->exists();
    }

    /** @return array{anterior: int|null, siguiente: int|null} */
    public function vecinos(int $id): array
    {
        $anterior = $this->planillas()->where('h.id_nom', '<', $id)->max('h.id_nom');
        $siguiente = $this->planillas()->where('h.id_nom', '>', $id)->min('h.id_nom');

        return ['anterior' => $anterior === null ? null : (int) $anterior, 'siguiente' => $siguiente === null ? null : (int) $siguiente];
    }

    /**
     * Los pagos activos que no están en una planilla.
     *
     * @return list<array{id: int, fecha: string, mes: string, descripcion: string, preliquidacion: int, retroactivo: bool, sueldo: bool}>
     *     el más reciente primero; `sueldo`, si tiene ese pago: los de solo primas casi nunca llevan aportes
     */
    public function disponibles(): array
    {
        $conSueldo = array_flip($this->db->table(PagoReader::DETALLE)->where('tipopago', self::SUELDO)->distinct()->pluck('id_nom')->all());

        return array_values((new PagoReader($this->db))->pagos()->where('h.estado', '<>', 'N')
            ->whereNotExists(static fn (Builder $q): Builder => $q->selectRaw('1')->from(self::PAGOS.' as l')->whereColumn('l.id_nom', 'h.id_nom')->where('l.estado', '<>', 'N'))
            ->orderByDesc('h.id_nom')->get()->map(static fn (object $fila): array => [...self::pago($fila), 'sueldo' => isset($conSueldo[$fila->id_nom])])->all());
    }

    /**
     * @return array<string, mixed>|null  `filas`, con lo que lee AjustesManuales; `pagos`, los que une
     */
    public function leer(int $id): ?array
    {
        $cabecera = $this->planillas()->where('h.id_nom', $id)->first();
        if ($cabecera === null) {
            return null;
        }
        $solicitud = (new PagoReader($this->db))->solicitudes($id)[$id] ?? null;

        return [
            'id' => $id,
            'fecha' => (string) $cabecera->fecha,
            'mes' => sprintf('%04d-%02d', $cabecera->vigencia, $cabecera->mes),
            'descripcion' => (string) $cabecera->descripcion,
            'solicitud' => $solicitud,
            'estado' => EstadoPago::de((string) $cabecera->estado, $solicitud !== null)->value,
            'pagos' => $this->pagos($id),
            'filas' => $this->filas($id),
        ];
    }

    /** @return list<array<string, mixed>>  en el orden en que se guardaron */
    public function filas(int $id): array
    {
        return array_values($this->db->table(PagoReader::DETALLE.' as d')->leftJoin('terceros as t', 't.cedulanit', '=', 'd.cedulanit')
            ->leftJoin('ccpetsectores as s', 's.codigo', '=', $this->db->raw('LEFT(d.indicador_producto, 2)'))->where('d.id_nom', $id)->orderBy('d.id')
            ->get(['d.*', 's.nombre as sector', ...array_map(static fn (string $columna): string => "t.$columna", TerceroRecord::NAME_COLUMNS)])
            ->map(static fn (object $fila): array => [
                'type' => 'det',
                'renglon' => (int) $fila->id,
                'contrato_id' => (int) $fila->idfuncionario,
                'documento' => (string) $fila->cedulanit,
                'nombre_tercero' => TerceroRecord::name($fila),
                'tipo_pago' => (string) $fila->tipopago,
                'nombre' => (string) $fila->detalle,
                'salario' => (float) $fila->salbas,
                'dias' => (int) $fila->diaslab,
                'total' => (float) $fila->devendias,
                'valor_ibc' => (float) $fila->ibc,
                'valor_ibc_para' => (float) $fila->basepara,
                'valor_ibc_arl' => (float) $fila->basearp,
                'valor_arl' => (float) $fila->arp,
                'valor_salud_empleado' => (float) $fila->valor_salud_empleado,
                'valor_salud_empresa' => (float) $fila->saludemp,
                'valor_total_salud' => (float) $fila->totalsalud,
                'valor_pension_empleado' => (float) $fila->valor_pension_empleado,
                'valor_fondo' => (float) $fila->valor_fondo,
                'valor_pension_empresa' => (float) $fila->pensionemp,
                'valor_total_pension' => (float) $fila->totalpension,
                'valor_aporte_ccf' => (float) $fila->cajacf,
                'valor_aporte_sena' => (float) $fila->sena,
                'valor_aporte_icbf' => (float) $fila->icbf,
                'valor_aporte_inst' => (float) $fila->instecnicos,
                'valor_aporte_esap' => (float) $fila->esap,
                'valor_neto' => (float) $fila->netopagar,
                'valor_empleado' => (float) $fila->valor_empleado,
                'resultado' => (float) $fila->valor_resultado,
                'sector' => (string) ($fila->sector ?? '') ?: 'FUNCIONAMIENTO',
            ])->all());
    }

    /** @return list<array{id: int, fecha: string, mes: string, descripcion: string, preliquidacion: int, retroactivo: bool}> */
    private function pagos(int $id): array
    {
        return array_values($this->db->table(self::PAGOS.' as l')->join(PagoReader::TABLA.' as h', 'h.id_nom', '=', 'l.id_nom')->where('l.id_planilla', $id)
            ->orderByDesc('h.id_nom')->get(['h.*'])->map(self::pago(...))->all());
    }

    /** @return array{id: int, fecha: string, mes: string, descripcion: string, preliquidacion: int, retroactivo: bool} */
    private static function pago(object $fila): array
    {
        return [
            'id' => (int) $fila->id_nom, 'fecha' => (string) $fila->fecha, 'mes' => sprintf('%04d-%02d', $fila->vigencia, $fila->mes), 'descripcion' => (string) $fila->descripcion,
            'preliquidacion' => (int) $fila->novedad_id, 'retroactivo' => (bool) $fila->retroactivo,
        ];
    }
}
