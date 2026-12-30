<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use Illuminate\Database\Connection;

/**
 * Las novedades de nómina que todavía guardan los modelos antiguos, para que su
 * auditoría diga qué se guardó o qué cambió.
 */
enum NovedadNomina
{
    case Preliquidacion;
    case Incapacidad;
    case Vacacion;
    case Descuento;

    /** @return array{string, string, array<string, string>}  tabla, llave y columna => nombre */
    private function cabecera(): array
    {
        return match ($this) {
            self::Preliquidacion => ['hum_novedadespagos_cab', 'id', ['fecha_nueva' => 'Fecha', 'vigencia' => 'Año', 'mes' => 'Mes', 'descripcion' => 'Descripción', 'horas_mensuales' => 'Horas mensuales', 'estado' => 'Estado']],
            self::Incapacidad => ['hum_incapacidades', 'num_inca', [
                'doc_funcionario' => 'Empleado', 'tipo_inca' => 'Tipo', 'cod_inca_n' => 'Código EPS', 'cod_inca_a' => 'Código EPS anterior', 'salario' => 'Salario', 'fecha_ini' => 'Desde', 'fecha_fin' => 'Hasta',
                'dias_total' => 'Días', 'valor_total' => 'Valor', 'paga_ibc' => 'Paga EPS y AFP', 'paga_arl' => 'Paga ARL', 'paga_para' => 'Paga parafiscales', 'estado' => 'Estado',
            ]],
            self::Vacacion => ['hum_vacaciones', 'num_vaca', [
                'doc_funcionario' => 'Empleado', 'modalidad' => 'Modalidad', 'periodos' => 'Años de trabajo', 'num_resolucion' => 'Resolución', 'salario' => 'Salario', 'fecha_ini' => 'Desde', 'fecha_fin' => 'Hasta',
                'dias_total' => 'Días', 'valor_total' => 'Valor', 'paga_ibc' => 'Paga EPS y AFP', 'paga_arl' => 'Paga ARL', 'paga_para' => 'Paga parafiscales', 'estado' => 'Estado',
            ]],
            self::Descuento => ['humretenempleados', 'id', ['empleado' => 'Empleado', 'id_retencion' => 'Variable', 'modo_pago' => 'Modo de pago', 'descripcion' => 'Descripción', 'deuda' => 'Valor', 'ncuotas' => 'Cuotas', 'fecha' => 'Fecha', 'estado' => 'Estado']],
        };
    }

    /** @return array{string, string, array<string, string>}  tabla, llave de la cabecera y columna => título */
    private function detalle(): array
    {
        return match ($this) {
            self::Preliquidacion => ['hum_novedadespagos', 'codigo', ['tipo' => 'Variable', 'documento' => 'Empleado', 'dias' => 'Días', 'valorb' => 'Básico', 'valord' => 'Valor', 'valor_calculado' => 'Calculado', 'motivo' => 'Motivo del cambio']],
            self::Incapacidad => ['hum_incapacidades_det', 'num_inca', ['vigencia' => 'Año', 'mes' => 'Mes', 'porcentaje' => 'Porcentaje', 'dias_inca' => 'Días', 'valor_dia' => 'Valor día', 'valor_total' => 'Valor']],
            self::Vacacion => ['hum_vacaciones_det', 'num_vaca', ['vigencia' => 'Año', 'mes' => 'Mes', 'dias_vaca' => 'Días', 'valor_dia' => 'Valor día', 'valor_total' => 'Valor']],
            self::Descuento => ['humretenempleados_det', 'cab_id', ['cuota' => 'Cuota', 'mes' => 'Mes', 'tipo_pago' => 'Tipo de pago', 'valor' => 'Valor', 'estado' => 'Estado']],
        };
    }

    /**
     * Cómo está guardada ahora. Se toma antes de cambiarla, para auditar().
     *
     * @return array{campos: array<string, string>, lineas: list<list<string>>}
     */
    public function foto(Connection $db, int $id): array
    {
        [$tabla, $llave, $campos] = $this->cabecera();
        [$tablaDetalle, $llaveDetalle, $columnas] = $this->detalle();

        return [
            'campos' => AuditSnapshot::fields($db->table($tabla)->where($llave, $id)->first(array_keys($campos)), $campos),
            'lineas' => AuditSnapshot::lines($db->table($tablaDetalle)->where($llaveDetalle, $id)->get(array_keys($columnas)), $columnas),
        ];
    }

    /**
     * El detalle de la auditoría: todo si es nueva, o solo lo que cambió.
     *
     * @param  array{campos: array<string, string>, lineas: list<list<string>>}|null  $antes  de foto(); null si se acaba de crear
     */
    public function auditar(Connection $db, int $id, ?array $antes = null): AuditDetail
    {
        $ahora = $this->foto($db, $id);
        $columnas = array_values($this->detalle()[2]);
        if ($antes === null) {
            return new AuditDetail($ahora['campos'], $columnas, $ahora['lineas']);
        }
        $identifica = array_key_first($ahora['campos']);

        return AuditDetail::changes([$identifica => $antes['campos'][$identifica]], $antes['campos'], $ahora['campos'], $columnas, $antes['lineas'], $ahora['lineas']);
    }
}
