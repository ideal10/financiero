<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

/**
 * Cuántos documentos (RP o CDP) se expidieron cada mes y por cuánto, sin
 * descontar las reversiones: las gráficas de los reportes de compromisos y de
 * disponibilidades.
 */
final class ExpedidosPorMes
{
    private const array MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    /** @var array<string, array<string, true>> los documentos de cada "aaaa-mm" */
    private array $documentos = [];

    /** @var array<string, float> */
    private array $valores = [];

    /**
     * Suma una fila. Un documento con varias filas cuenta una vez.
     */
    public function sumar(string $fecha, string $documento, float $valor): void
    {
        $mes = substr($fecha, 0, 7);
        $this->documentos[$mes][$documento] = true;
        $this->valores[$mes] = ($this->valores[$mes] ?? 0.0) + $valor;
    }

    /**
     * Los doce meses del año; en un rango de varios años, los del rango con
     * su año.
     *
     * @return list<array{mes: string, cantidad: int, valor: float}>
     */
    public function meses(FiltrosConsolidadoRp $filtros): array
    {
        $inicial = substr($filtros->fechaInicial, 0, 7);
        $final = substr($filtros->fechaFinal, 0, 7);
        $unAnio = substr($inicial, 0, 4) === substr($final, 0, 4);
        if ($unAnio) {
            [$inicial, $final] = [substr($inicial, 0, 4).'-01', substr($final, 0, 4).'-12'];
        }

        $meses = [];
        for ($mes = $inicial; $mes <= $final; $mes = self::siguiente($mes)) {
            $nombre = self::MESES[(int) substr($mes, 5) - 1];
            $meses[] = [
                'mes' => $unAnio ? $nombre : $nombre.' '.substr($mes, 0, 4),
                'cantidad' => count($this->documentos[$mes] ?? []),
                'valor' => round($this->valores[$mes] ?? 0.0, 2),
            ];
        }

        return $meses;
    }

    /** El mes que sigue a un "aaaa-mm". */
    private static function siguiente(string $mes): string
    {
        [$anio, $numero] = array_map('intval', explode('-', $mes));

        return $numero === 12 ? sprintf('%04d-01', $anio + 1) : sprintf('%04d-%02d', $anio, $numero + 1);
    }
}
