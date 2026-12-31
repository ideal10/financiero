<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PlanillaAportes;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Liquidacion\CalculoLiquidacion;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\Liquidacion\PagosPreliquidacion;
use Modules\GestionHumana\Liquidacion\Planilla;
use Modules\GestionHumana\Liquidacion\RenglonNomina;
use Modules\GestionHumana\Pago\PagoReader;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;

/** Los aportes de cada persona por los pagos escogidos, calculados hoy. */
final readonly class PropuestaPlanilla
{
    private const string SUELDO = '01';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  list<int>  $escogidos  números de pagos de empleados
     * @return array{pagos: list<array<string, mixed>>, filas: list<array<string, mixed>>, avisos: list<string>}
     *     `avisos`, de quien cambió sus novedades después de que se le pagó
     *
     * @throws InvalidLiquidacion si alguno ya no está disponible o no llevan aportes
     * @throws SinVariablesGenerales
     */
    public function de(array $escogidos): array
    {
        $escogidos = array_values(array_unique($escogidos));
        $pagos = array_values(array_filter((new PlanillaReader($this->db))->disponibles(), static fn (array $pago): bool => in_array($pago['id'], $escogidos, true)));
        if ($pagos === [] || count($pagos) !== count($escogidos)) {
            throw new InvalidLiquidacion('Uno de los pagos se anuló o ya está en otra planilla. Actualice la página y escójalos otra vez.', 'pagos');
        }
        $personas = [];
        foreach ($pagos as ['id' => $id, 'preliquidacion' => $preliquidacion, 'retroactivo' => $retroactivo]) {
            $personas[$id] = (new PagosPreliquidacion($this->db))->personas($preliquidacion, $retroactivo, $retroactivo ? $id : null);
        }
        $guardados = new PagoReader($this->db);
        $filas = Planilla::filas(
            CalculoLiquidacion::filas((new CalculoLiquidacion($this->db))->de(Planilla::unir($personas))),
            static fn (array $fila): array => $guardados->descontado((int) $fila['liquidacion_id'], (int) $fila['contrato_id'], (string) $fila['documento'], (string) $fila['tipo_pago'], (string) $fila['nombre']),
        );
        if ($filas === []) {
            throw new InvalidLiquidacion('Los pagos escogidos no llevan aportes.', 'pagos');
        }

        return ['pagos' => $pagos, 'filas' => $filas, 'avisos' => $this->avisos(array_column($pagos, 'id'), $filas)];
    }

    /**
     * Si la incapacidad o las vacaciones cambiaron después de pagar, lo descontado ya no tiene su
     * renglón o la persona pasa de treinta días.
     *
     * @param  list<int>  $pagos
     * @param  list<array<string, mixed>>  $filas
     * @return list<string>
     */
    private function avisos(array $pagos, array $filas): array
    {
        $descontado = $this->db->table(PagoReader::DETALLE)->whereIn('id_nom', $pagos)->where('tipopago', '<>', RenglonNomina::VACACIONES)
            ->groupBy('cedulanit')->selectRaw('cedulanit, SUM(valor_salud_empleado + valor_pension_empleado + valor_fondo) AS valor')->pluck('valor', 'cedulanit');
        $personas = [];
        foreach ($filas as $fila) {
            $personas['d'.$fila['documento']][] = $fila;
        }
        $avisos = [];
        foreach ($personas as $suyas) {
            $nombre = $suyas[0]['nombre_tercero'];
            $pagado = (float) ($descontado[$suyas[0]['documento']] ?? 0);
            $recibido = (float) array_sum(array_map(static fn (array $fila): float => $fila['pagado_salud'] + $fila['pagado_pension'] + $fila['pagado_fondo'], $suyas));
            if (abs($pagado - $recibido) >= 1) {
                $avisos[] = sprintf('A %s se le descontaron %s en el pago y aquí quedan %s.', $nombre, number_format($pagado), number_format($recibido));
            }
            $dias = array_sum(array_map(static fn (array $fila): int => $fila['tipo_pago'] === self::SUELDO ? $fila['dias'] : 0, $suyas));
            if ($dias > Planilla::DIAS_MES) {
                $avisos[] = "$nombre tiene $dias días entre el sueldo y sus novedades.";
            }
        }

        return $avisos;
    }
}
