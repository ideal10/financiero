<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

/**
 * El resultado del reporte: los contratos con sus totales, lo contratado con
 * cada tercero y lo que muestran las gráficas.
 */
final readonly class ReporteContratos
{
    public const string TITULO = 'Reporte de contratos';

    /** Los títulos de ContratoReportado::cifras(), en su orden. */
    public const array CIFRAS = [
        'valor' => 'Valor inicial',
        'adiciones' => 'Adiciones',
        'total' => 'Valor total',
        'compromiso' => 'Comprometido',
        'obligacion' => 'Ejecutado',
        'saldo' => 'Por ejecutar',
        'pago' => 'Pagado',
        'por_pagar' => 'Por pagar',
    ];

    /**
     * @param  list<ContratoReportado>  $contratos
     * @param  array<string, array<string, string>>  $nombres  los de los filtros, por lista y código
     * @param  list<ContratoReportado>|null  $admitidos  los que admiten los demás filtros, sin mirar el estado ni la alerta; para los conteos
     */
    public function __construct(
        public FiltrosReporteContratos $filtros,
        public array $contratos,
        public array $nombres = [],
        private ?array $admitidos = null,
    ) {
    }

    /**
     * @return array<string, float>
     */
    public function totales(): array
    {
        return self::sumar($this->contratos);
    }

    /**
     * Lo contratado con cada tercero, del mayor valor al menor.
     *
     * @return list<array<string, string|int|float>>
     */
    public function contratistas(): array
    {
        $grupos = [];
        foreach ($this->contratos as $contrato) {
            $grupos[' '.$contrato->principal->documento][] = $contrato;
        }
        $filas = array_map(static fn (array $contratos): array => [
            'documento' => $contratos[0]->principal->documento,
            'contratista' => $contratos[0]->principal->contratista,
            'contratos' => count($contratos),
            ...self::sumar($contratos),
        ], array_values($grupos));
        usort($filas, static fn (array $a, array $b): int => [$b['total'], $a['contratista']] <=> [$a['total'], $b['contratista']]);

        return $filas;
    }

    /**
     * Cuántos contratos hay en cada estado y con cada alerta, en el orden de
     * los enum y sin los que están en cero. Cada lista cuenta sin mirar lo que
     * se eligió en ella, para que sus otras opciones no desaparezcan.
     *
     * @return array{estados: array<string, int>, alertas: list<array{nombre: string, cantidad: int, explicacion: string}>}
     */
    public function conteos(): array
    {
        $estados = array_fill_keys(array_column(EstadoContrato::cases(), 'value'), 0);
        $alertas = array_fill_keys(array_column(AlertaContrato::cases(), 'value'), 0);
        foreach ($this->admitidos ?? $this->contratos as $contrato) {
            if ($this->filtros->admite($contrato, ['estado'])) {
                $estados[$contrato->estado()->value]++;
            }
            if ($this->filtros->admite($contrato, ['alerta'])) {
                foreach ($contrato->alertas() as $alerta) {
                    $alertas[$alerta->value]++;
                }
            }
        }
        $filas = [];
        foreach (array_filter($alertas) as $nombre => $cantidad) {
            $filas[] = ['nombre' => $nombre, 'cantidad' => $cantidad, 'explicacion' => AlertaContrato::from($nombre)->explicacion()];
        }

        return ['estados' => array_filter($estados), 'alertas' => $filas];
    }

    /**
     * El valor total por tipo y por modalidad, de mayor a menor; y cuántos
     * contratos inician y terminan cada mes.
     *
     * @return array{tipos: list<array{nombre: string, cantidad: int, valor: float}>, modalidades: list<array{nombre: string, cantidad: int, valor: float}>, meses: list<array{mes: string, inician: int, terminan: int}>}
     */
    public function graficas(): array
    {
        $meses = [];
        foreach ($this->contratos as $contrato) {
            foreach (['inician' => $contrato->principal->inicio, 'terminan' => $contrato->terminacion()] as $campo => $fecha) {
                if ($fecha !== '') {
                    $mes = substr($fecha, 0, 7);
                    $meses[$mes] ??= ['mes' => substr($mes, 5).'/'.substr($mes, 0, 4), 'inician' => 0, 'terminan' => 0];
                    $meses[$mes][$campo]++;
                }
            }
        }
        ksort($meses);

        return [
            'tipos' => $this->porNombre(static fn (ContratoReportado $contrato): string => $contrato->tipo()),
            'modalidades' => $this->porNombre(static fn (ContratoReportado $contrato): string => $contrato->principal->nombreModalidad ?: 'Sin modalidad'),
            'meses' => array_values($meses),
        ];
    }

    public function descripcion(): string
    {
        return $this->filtros->descripcion($this->nombres);
    }

    public function nombreArchivo(string $extension): string
    {
        return 'reporte-contratos-'.$this->filtros->fechaInicial.'-a-'.$this->filtros->fechaFinal.'.'.$extension;
    }

    /**
     * @param  callable(ContratoReportado): string  $nombre
     * @return list<array{nombre: string, cantidad: int, valor: float}>
     */
    private function porNombre(callable $nombre): array
    {
        $filas = [];
        foreach ($this->contratos as $contrato) {
            $clave = $nombre($contrato);
            $filas[$clave] ??= ['nombre' => $clave, 'cantidad' => 0, 'valor' => 0.0];
            $filas[$clave]['cantidad']++;
            $filas[$clave]['valor'] = round($filas[$clave]['valor'] + $contrato->valorTotal(), 2);
        }
        usort($filas, static fn (array $a, array $b): int => $b['valor'] <=> $a['valor']);

        return $filas;
    }

    /**
     * @param  list<ContratoReportado>  $contratos
     * @return array<string, float>
     */
    private static function sumar(array $contratos): array
    {
        $totales = array_fill_keys(array_keys(self::CIFRAS), 0.0);
        foreach ($contratos as $contrato) {
            foreach ($contrato->cifras() as $clave => $valor) {
                $totales[$clave] = round($totales[$clave] + $valor, 2);
            }
        }

        return $totales;
    }
}
