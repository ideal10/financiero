<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;

/**
 * Lo que el pago toma de cada contrato: el tipo, el periodo, las entidades y porcentajes de
 * seguridad social y el presupuesto. El cargo y el salario vienen en la preliquidación.
 */
final readonly class CondicionesNomina
{
    private const int DIAS_MES = 30;

    public function __construct(private Connection $db)
    {
    }

    /**
     * De la seguridad social y del presupuesto rige el último renglón; de las renovaciones, la que
     * ya había empezado a esa fecha.
     *
     * @param  list<int>  $contratos
     * @param  string  $fecha  Y-m-d, el último día del mes que se paga
     * @return array<int, array{ingreso: string, renglon: array<string, mixed>}>  por contrato; `renglon`, lo que se
     *     agrega a cada uno de sus pagos, con los porcentajes en fracción
     */
    public function de(array $contratos, string $fecha): array
    {
        $renovaciones = (new RenovacionRepository($this->db))->vigentes($fecha);
        $periodos = $this->db->table('humperiodos')->pluck('dias', 'id_periodo');
        $seguridad = $this->ultimos($this->db->table('hum_contratos_seguridad as s')->leftJoin('hum_nivelesarl as a', 'a.id', '=', 's.riesgo_id')->whereIn('s.contrato_id', $contratos)
            ->orderBy('s.id')->get(['s.contrato_id', 's.salud', 's.pension', 's.cesantias', 's.tercero_eps', 's.tercero_arl', 's.tercero_afp', 's.tercero_fondo', 'a.tarifa']));
        $fondos = $this->db->table('hum_terceros_emprse')->whereIn('numdocumento', $seguridad->pluck('tercero_afp')->all())->pluck('tipoemprse', 'numdocumento');
        $presupuesto = $this->ultimos($this->db->table('hum_contratos_ptto as p')->leftJoin('ccpproyectospresupuesto as b', 'b.id', '=', 'p.id_bpin')->whereIn('p.contrato_id', $contratos)
            ->orderBy('p.id')->get(['p.contrato_id', 'p.vinculacion', 'p.ptto_salario', 'p.ptto_pago', 'p.ptto_para', 'p.fuente', 'p.indicador', 'b.codigo as bpin', 'p.cc_id', 'p.seccion_id', 'p.meta']));

        $condiciones = [];
        foreach ($this->db->table('hum_contratos')->whereIn('id', $contratos)->get(['id', 'tipo', 'periodo', 'fecha_inicial']) as $contrato) {
            $id = (int) $contrato->id;
            $rige = $renovaciones[$id] ?? $contrato;
            $suya = $seguridad[$id] ?? null;
            $suyo = $presupuesto[$id] ?? null;
            $texto = static fn (?object $fila, string $columna): string => (string) ($fila->{$columna} ?? '');
            $condiciones[$id] = ['ingreso' => (string) ContratoRepository::fecha($contrato->fecha_inicial), 'renglon' => [
                'tipo_contrato' => (int) $rige->tipo,
                'periodo' => (int) ($periodos[$rige->periodo] ?? 0) ?: self::DIAS_MES,
                'salud' => (float) ($suya->salud ?? 0) / 100,
                'pension' => (float) ($suya->pension ?? 0) / 100,
                'arl' => (float) ($suya->tarifa ?? 0) / 100,
                'tipo_fondo' => (string) ($fondos[$texto($suya, 'tercero_afp')] ?? ''),
                'cesantias' => $texto($suya, 'cesantias'),
                'tercero_eps' => $texto($suya, 'tercero_eps'),
                'tercero_arl' => $texto($suya, 'tercero_arl'),
                'tercero_afp' => $texto($suya, 'tercero_afp'),
                'tercero_fondo' => $texto($suya, 'tercero_fondo'),
                'vinculacion' => $texto($suyo, 'vinculacion'),
                'ptto_salario' => $texto($suyo, 'ptto_salario'),
                'ptto_pago' => $texto($suyo, 'ptto_pago'),
                'ptto_para' => $texto($suyo, 'ptto_para'),
                'bpin' => $texto($suyo, 'bpin'),
                'indicador' => $texto($suyo, 'indicador'),
                'meta' => $texto($suyo, 'meta'),
                'fuente' => $texto($suyo, 'fuente'),
                'centro' => $texto($suyo, 'cc_id'),
                'seccion' => $texto($suyo, 'seccion_id'),
            ]];
        }

        return $condiciones;
    }

    /**
     * @param  Collection<int, object>  $filas  de la primera a la última
     * @return Collection<int, object>  la última de cada contrato
     */
    private function ultimos(Collection $filas): Collection
    {
        return $filas->keyBy(static fn (object $fila): int => (int) $fila->contrato_id);
    }
}
