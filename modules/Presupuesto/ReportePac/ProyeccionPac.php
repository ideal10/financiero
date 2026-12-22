<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReportePac;

use DateTimeImmutable;
use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\Regresion;

/**
 * Lo que se recaudaría y pagaría en los meses que faltan del año, con la
 * regresión de la legacy: mínimos cuadrados con el mes y si cierra trimestre
 * (marzo, junio, septiembre y diciembre), sin valores negativos. Hacen falta
 * cuatro meses con recaudo y cuatro con pagos.
 *
 * Diferencias deliberadas: el año es el de la fecha final (la legacy proyectaba
 * siempre 2026), y solo aprende de los meses completos del rango (contaba en
 * cero los anteriores a la fecha inicial).
 */
final readonly class ProyeccionPac
{
    private const int MESES_NECESARIOS = 4;

    private const array FIN_DE_TRIMESTRE = [3, 6, 9, 12];

    /**
     * @param  list<array{nombre: string, recaudo: float, pago: float, proyectado: bool}>  $meses  los completos y luego los proyectados
     * @param  string  $aviso  por qué no hay meses proyectados
     */
    private function __construct(public string $anio, public array $meses, public string $aviso = '')
    {
    }

    public static function de(ReportePac $reporte, DateTimeImmutable $hoy): self
    {
        $filtros = $reporte->filtros;
        $periodo = PeriodoPrediccion::para($filtros->fechaFinal, $hoy);
        $anio = (string) $periodo->anio;
        $inicial = max($filtros->fechaInicial, $anio.'-01-01');
        $primero = (int) substr($inicial, 5, 2) + (substr($inicial, 8, 2) === '01' ? 0 : 1);
        $final = new DateTimeImmutable($filtros->fechaFinal);
        $ultimo = min($periodo->ultimoMes, (int) $final->format('n') - ($final->format('j') === $final->format('t') ? 0 : 1));

        $porMes = array_column($reporte->porMes(), null, 'mes');
        $meses = $muestras = [];
        for ($mes = $primero; $mes <= $ultimo; $mes++) {
            $dato = $porMes[$periodo->mes($mes)] ?? null;
            $meses[] = ['nombre' => MesesEjecucion::nombre($mes), 'recaudo' => $dato['recaudo'] ?? 0.0, 'pago' => $dato['pago'] ?? 0.0, 'proyectado' => false];
            $muestras[] = self::muestra($mes);
        }
        if ($ultimo === 12) {
            return new self($anio, $meses, 'El año está completo: no hay meses por proyectar.');
        }
        $recaudos = array_column($meses, 'recaudo');
        $pagos = array_column($meses, 'pago');
        $insuficiente = new self($anio, $meses, 'Para proyectar hacen falta al menos cuatro meses completos con recaudos y con pagos.');
        if (min(count(array_filter($recaudos)), count(array_filter($pagos))) < self::MESES_NECESARIOS) {
            return $insuficiente;
        }

        $futuros = range($ultimo + 1, 12);
        $recaudo = Regresion::predecir($muestras, $recaudos, array_map(self::muestra(...), $futuros));
        $pago = Regresion::predecir($muestras, $pagos, array_map(self::muestra(...), $futuros));
        if ($recaudo === null || $pago === null) {
            return $insuficiente;
        }
        foreach ($futuros as $indice => $mes) {
            $meses[] = [
                'nombre' => MesesEjecucion::nombre($mes),
                'recaudo' => round(max(0.0, $recaudo[$indice]), 2),
                'pago' => round(max(0.0, $pago[$indice]), 2),
                'proyectado' => true,
            ];
        }

        return new self($anio, $meses);
    }

    /**
     * @return array{int, int}
     */
    private static function muestra(int $mes): array
    {
        return [$mes, in_array($mes, self::FIN_DE_TRIMESTRE, true) ? 1 : 0];
    }
}
