<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Tablero;

/**
 * Lo que pide atención en el tablero, primero lo grave. Cada alerta trae
 * cuántos casos son, cuánto suman y a dónde lleva: una pestaña del tablero
 * (`pestana`) y, si hay, el reporte con el detalle (`reporte`).
 */
final readonly class AlertasTablero
{
    /** Un RP con esta edad y sin obligar ya debería tener una entrega. */
    public const int DIAS_RP = 180;

    /** Un CDP con esta edad y sin comprometer retiene un saldo que se puede liberar. */
    public const int DIAS_CDP = 90;

    private const string GRAVE = 'grave';

    private const string ATENCION = 'atencion';

    public function __construct(private Tablero $tablero)
    {
    }

    /**
     * @return list<array{clave: string, nivel: string, titulo: string, detalle: string, cantidad: int, valor: float, pestana: string, reporte: string, fuentes: list<string>}>
     */
    public function lista(): array
    {
        $fuentes = $this->tablero->porFuente();
        $diferencia = static fn (string $una, string $otra): array => array_filter(
            array_column(array_map(static fn (array $fuente): array => [$fuente['codigo'], round($fuente[$una] - $fuente[$otra], 2)], $fuentes), 1, 0),
            static fn (float $valor): bool => $valor != 0.0,
        );
        $positivas = static fn (array $valores): array => array_filter($valores, static fn (float $valor): bool => $valor > 0);
        $documentos = static fn (array $lista, int $dias): array => array_map(
            static fn (DocumentoPendiente $documento): float => $documento->saldo(),
            array_filter($lista, static fn (DocumentoPendiente $documento): bool => $documento->dias > $dias),
        );
        $quietos = array_column(array_filter(
            $this->tablero->porProyecto(),
            static fn (array $proyecto): bool => $proyecto['codigo'] !== '' && $proyecto['definitivo'] > 0 && $proyecto['compromisos'] <= 0,
        ), 'definitivo');
        $sinCaja = $positivas($diferencia('pagos', 'recaudo'));
        $sinRespaldo = $positivas($diferencia('compromisos', 'recaudo'));
        $descuadres = $diferencia('meta', 'definitivo');
        $sobregirados = array_filter(array_column((new TablasTablero($this->tablero))->rubros(), 'saldo'), static fn (float $saldo): bool => $saldo < 0);
        $sinRp = $this->tablero->pagosSinRp;

        $alertas = [
            $this->alerta('fuentes_sin_caja', self::GRAVE, 'Fuentes que pagaron más de lo recaudado', 'Revise de dónde salió la diferencia: otra fuente, saldos anteriores o un recaudo mal clasificado.', count($sinCaja), array_sum($sinCaja), 'equilibrio', 'fuentes', $sinCaja),
            $this->alerta('rubros_sobregirados', self::GRAVE, 'Rubros con más disponibilidades que presupuesto', 'Revise si falta una modificación o si el CDP salió con otra fuente o medio de pago.', count($sobregirados), -array_sum($sobregirados), 'gastos', 'gastos'),
            $this->alerta('rp_viejos', self::GRAVE, 'Compromisos con más de '.self::DIAS_RP.' días sin obligar', 'Revise si se van a ejecutar o si quedan para reserva.', count($documentos($this->tablero->rps, self::DIAS_RP)), array_sum($documentos($this->tablero->rps, self::DIAS_RP)), 'cierre', 'rp'),
            $this->alerta('pagos_sin_rp', self::GRAVE, 'Egresos sin un registro presupuestal con rubros', 'No suman en el reporte de compromisos.', $sinRp['cantidad'], $sinRp['valor'], '', 'rp'),
            $this->alerta('fuentes_sin_respaldo', self::ATENCION, 'Fuentes con más compromisos que recaudo', 'Lo que falta por recaudar para respaldar lo comprometido.', count($sinRespaldo), array_sum($sinRespaldo), 'equilibrio', 'fuentes', $sinRespaldo),
            $this->alerta('proyectos_quietos', self::ATENCION, 'Proyectos sin ningún compromiso', 'Tienen presupuesto y no han empezado a ejecutarse.', count($quietos), array_sum($quietos), 'gastos', ''),
            $this->alerta('cdp_viejos', self::ATENCION, 'Disponibilidades con más de '.self::DIAS_CDP.' días sin comprometer', 'Se pueden reversar para liberar el saldo.', count($documentos($this->tablero->cdps, self::DIAS_CDP)), array_sum($documentos($this->tablero->cdps, self::DIAS_CDP)), 'cierre', 'cdp'),
            $this->alerta('descuadres', self::ATENCION, 'Fuentes con distinto presupuesto de ingresos y de gastos', 'La suma de las diferencias entre los dos definitivos.', count($descuadres), array_sum(array_map(abs(...), $descuadres)), 'equilibrio', 'fuentes', $descuadres),
        ];

        return array_values(array_filter($alertas, static fn (array $alerta): bool => $alerta['cantidad'] > 0));
    }

    /**
     * @param  array<int|string, float>  $fuentes  por código, las que lleva el enlace
     * @return array{clave: string, nivel: string, titulo: string, detalle: string, cantidad: int, valor: float, pestana: string, reporte: string, fuentes: list<string>}
     */
    private function alerta(string $clave, string $nivel, string $titulo, string $detalle, int $cantidad, float $valor, string $pestana, string $reporte, array $fuentes = []): array
    {
        return [
            'clave' => $clave,
            'nivel' => $nivel,
            'titulo' => $titulo,
            'detalle' => $detalle,
            'cantidad' => $cantidad,
            'valor' => round($valor, 2),
            'pestana' => $pestana,
            'reporte' => $reporte,
            'fuentes' => array_values(array_filter(array_map(strval(...), array_keys($fuentes)), static fn (string $codigo): bool => $codigo !== '')),
        ];
    }
}
