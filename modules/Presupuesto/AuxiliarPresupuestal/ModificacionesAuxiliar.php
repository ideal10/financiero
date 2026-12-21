<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarPresupuestal;

use Illuminate\Database\Connection;

/**
 * Las líneas de adiciones, reducciones y traslados de un rubro, de actos
 * administrativos no anulados, por fecha (sin mirar la vigencia), como las
 * leían los dos modelos legacy. El consecutivo es "acto-Tipo:número"
 * (Acuerdo, Resolucion o Decreto) y el estado, siempre Activo.
 *
 * Diferencia deliberada: en ingresos la legacy mostraba "Anulado" en los
 * actos finalizados (solo llamaba Activo al estado S); aquí son Activo, como
 * en gastos.
 */
final readonly class ModificacionesAuxiliar
{
    /** Los nombres del tipo de acto administrativo (`tipo_acto_adm`); los demás son Decreto. */
    public const array TIPOS_ACTO = [1 => 'Acuerdo', 2 => 'Resolucion'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string  $tipoCuenta  G (gastos) o I (ingresos)
     * @return list<FilaAuxiliar>
     */
    public function adiciones(FiltrosAuxiliar $filtros, string $tipoCuenta): array
    {
        return $this->lineas($filtros, 'ccpet_adiciones', 'Adición', 'presupuesto/procesos/modificacion-programacion-presupuestal/buscar/1/', ['re.tipo_cuenta', $tipoCuenta]);
    }

    /**
     * @param  string  $tipoCuenta  G (gastos) o I (ingresos)
     * @return list<FilaAuxiliar>
     */
    public function reducciones(FiltrosAuxiliar $filtros, string $tipoCuenta): array
    {
        return $this->lineas($filtros, 'ccpet_reducciones', 'Reducción', 'presupuesto/procesos/modificacion-programacion-presupuestal/buscar/2/', ['re.tipo_cuenta', $tipoCuenta]);
    }

    /**
     * Un lado de los traslados (C crédito, R contracrédito), sin filtrar el
     * tipo de cuenta, como la legacy.
     *
     * @return list<FilaAuxiliar>
     */
    public function traslados(FiltrosAuxiliar $filtros, string $lado): array
    {
        return $this->lineas($filtros, 'ccpet_traslados', $lado === 'C' ? 'Credito' : 'Contra credito', 'ccp-visualizaTraslado.php?id=', ['re.tipo', $lado]);
    }

    /**
     * @param  array{0: string, 1: string}  $condicion
     * @return list<FilaAuxiliar>
     */
    private function lineas(FiltrosAuxiliar $filtros, string $tabla, string $comprobante, string $enlace, array $condicion): array
    {
        $query = $this->db->table($tabla.' as re')->join('ccpetacuerdos as ac', 'ac.id_acuerdo', '=', 're.id_acuerdo')
            ->where('ac.estado', '!=', 'N')->whereBetween('re.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->where($condicion[0], $condicion[1]);
        AuxiliarGastosQuery::filtrar($query, $filtros->rubro, ['cuenta' => 're.cuenta', 'seccion' => 're.seccion_presupuestal', 'medio' => 're.medio_pago', 'vigencia_gasto' => 're.codigo_vigenciag', 'fuente' => 're.fuente', 'bpin' => 're.bpim', 'indicador' => 're.programatico', 'meta' => 're.meta']);

        return $query->orderBy('re.fecha')->orderBy('re.id_acuerdo')
            ->get(['re.id_acuerdo', 're.fecha', 're.valor', 'ac.consecutivo', 'ac.tipo_acto_adm'])
            ->map(fn (object $fila): FilaAuxiliar => new FilaAuxiliar(
                FilaAuxiliar::DOCUMENTO,
                $comprobante,
                round((float) $fila->valor, 2),
                $fila->id_acuerdo.'-'.(self::TIPOS_ACTO[(int) $fila->tipo_acto_adm] ?? 'Decreto').':'.$fila->consecutivo,
                fecha: (string) $fila->fecha,
                estado: 'Activo',
                enlace: $enlace.$fila->id_acuerdo,
            ))->values()->all();
    }
}
