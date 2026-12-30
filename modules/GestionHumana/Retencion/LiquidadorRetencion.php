<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

use Closure;
use Modules\GestionHumana\Norma\ConceptoNorma;

/**
 * La retención de cada empleado de una preliquidación. Cuenta todo lo que se le
 * paga en el mes: retiene lo que falte después de lo ya retenido en las otras
 * liquidaciones (docs/es/gestion-humana/retencion.md).
 */
final readonly class LiquidadorRetencion
{
    /** El renglón de los días de vacaciones dentro de la nómina, en NovedadModel. */
    private const int VACACIONES = 2;

    /** @param  Closure(int): float  $uvt  la de una vigencia */
    public function __construct(private PagosRepository $pagos, private Closure $uvt)
    {
    }

    /**
     * @param  list<array<string, mixed>>  $empleados  'novedades' de CalculosNovedadModel::getNovedadesCalculadas()
     * @param  array<string, OpcionesRetencion>  $opciones  por 'd' y el documento
     * @return list<FilaRetencion>
     */
    public function calcular(array $empleados, int $vigencia, int $mes, int $novedad, array $opciones = []): array
    {
        $actual = SemestreRetencion::numero($vigencia, $mes);
        $enero = SemestreRetencion::numero($vigencia, 1);
        $semestre = SemestreRetencion::de($vigencia, $mes);
        $pagos = $this->pagos->porMes(min($enero, $semestre->desde), $actual, array_map(static fn (array $e): string => (string) $e['documento'], $empleados), $novedad);
        $calculadora = new CalculadoraRetencion(($this->uvt)($vigencia));

        $filas = [];
        foreach ($empleados as $empleado) {
            $renglones = array_values(array_filter($empleado['novedades'], static fn (array $r): bool => (int) ($r['novedad'] ?? 0) !== self::VACACIONES));
            if ($renglones === []) {
                continue;
            }
            $clave = 'd'.$empleado['documento'];
            $suyos = $pagos[$clave] ?? [];
            $ingreso = $this->ingreso((string) ($empleado['fecha_ingreso'] ?? ''), $suyos);
            $filas[] = $this->fila($renglones, $suyos, $opciones[$clave] ?? new OpcionesRetencion(), $calculadora, $semestre, $ingreso, $actual, $enero);
        }

        return $filas;
    }

    /**
     * @param  non-empty-list<array<string, mixed>>  $renglones
     * @param  array<int, PagosMes>  $pagos
     */
    private function fila(array $renglones, array $pagos, OpcionesRetencion $opciones, CalculadoraRetencion $calculadora, SemestreRetencion $semestre, int $ingreso, int $actual, int $enero): FilaRetencion
    {
        $estos = PagosMes::suma(array_map(static fn (array $r): PagosMes => PagosMes::pago(
            (string) $r['tipo'],
            (float) $r['total'],
            (float) $r['valor_salud_empleado'] + (float) $r['valor_pension_empleado'] + (float) $r['valor_fondo'],
        ), $renglones));
        $otros = $pagos[$actual] ?? new PagosMes();
        $delMes = $estos->mas($otros);
        $exentaUsada = $calculadora->exentaUsada(array_filter($pagos, static fn (int $numero): bool => $numero >= $enero && $numero < $actual, ARRAY_FILTER_USE_KEY));

        $aviso = '';
        $porcentaje = null;
        if ($opciones->procedimiento === 2) {
            $previos = array_filter($pagos, static fn (int $numero): bool => $numero >= $semestre->desde && $numero <= $semestre->hasta, ARRAY_FILTER_USE_KEY);
            $meses = $semestre->mesesDesde($ingreso);
            if ($meses > count($previos)) {
                $aviso = 'No se puede usar el procedimiento 2: el sistema tiene '.count($previos)." de los {$meses} meses que pide. Se calculó con el 1.";
                $opciones = new OpcionesRetencion(1, $opciones->deducciones);
            } elseif ($meses === 0) {
                $aviso = 'Todavía no tiene porcentaje fijo: entró después del último cálculo. Hasta el próximo se usa el que da el mismo mes.';
                $porcentaje = $calculadora->porcentajeFijo([$delMes], 1, $opciones->deducciones);
            } else {
                $porcentaje = (new CalculadoraRetencion(($this->uvt)($semestre->anioCalculo)))->porcentajeFijo(array_values($previos), $meses, $opciones->deducciones);
            }
        }

        $calculo = $porcentaje === null
            ? $calculadora->procedimiento1($delMes, $opciones->deducciones, $exentaUsada)
            : $calculadora->procedimiento2($delMes, $opciones->deducciones, $porcentaje, $exentaUsada);
        $total = $calculo['retencion'] + ($calculo['retencionNavidad'] ?? 0.0);
        $falta = $estos->gravable() > 0 ? (int) round(max(0.0, $total - $otros->retenido)) : 0;
        $recibido = $estos->gravable() + $estos->sinRetencion;
        $calculada = min($falta, (int) floor($recibido));
        if ($calculada < $falta) {
            $aviso = trim($aviso.' La retención que falta en el mes es $'.number_format($falta).', más de lo que recibe en esta preliquidación.');
        }

        $primero = $renglones[0];

        return new FilaRetencion(
            documento: (string) $primero['documento'],
            nombre: trim((string) $primero['nombre_tercero']),
            contrato: (string) $primero['contrato_id'],
            recibido: $recibido,
            variables: $this->variables($renglones),
            opciones: $opciones,
            base: $calculo['mes']->base() + $calculo['mesada'] + (($calculo['navidad'] ?? null)?->base() ?? 0.0),
            calculada: $calculada,
            pasos: $this->pasos($estos, $otros, $calculo, $porcentaje, $total, $calculada, $calculadora->uvt),
            aviso: $aviso,
        );
    }

    /**
     * El primer mes en que trabajó: el del contrato, o uno anterior si ya se le pagaba.
     *
     * @param  array<int, PagosMes>  $pagos
     */
    private function ingreso(string $fecha, array $pagos): int
    {
        $meses = array_keys($pagos);
        if (preg_match('/^(\d{4})-(\d{2})/', $fecha, $partes) === 1 && (int) $partes[1] > 0) {
            $meses[] = SemestreRetencion::numero((int) $partes[1], (int) $partes[2]);
        }

        return $meses === [] ? 0 : min($meses);
    }

    /**
     * @param  list<array<string, mixed>>  $renglones
     * @return list<array{codigo: string, nombre: string}> primero los que pagan retención
     */
    private function variables(array $renglones): array
    {
        // La incapacidad lleva el código del sueldo: si están los dos, se muestra el sueldo.
        usort($renglones, static fn (array $a, array $b): int => (int) ($a['novedad'] ?? 0) <=> (int) ($b['novedad'] ?? 0));
        $variables = [];
        foreach ($renglones as $renglon) {
            if ((float) $renglon['total'] > 0) {
                $variables[(string) $renglon['tipo']] ??= ['codigo' => (string) $renglon['tipo'], 'nombre' => (string) $renglon['nombre']];
            }
        }
        usort($variables, static fn (array $a, array $b): int => [ClasePago::de($a['codigo']) === ClasePago::SinRetencion, $a['codigo']] <=> [ClasePago::de($b['codigo']) === ClasePago::SinRetencion, $b['codigo']]);

        return $variables;
    }

    /**
     * La cuenta línea por línea, como la ve el usuario.
     *
     * @param  array{mes: Depuracion, navidad?: Depuracion|null, mesada: float, retencion: float, retencionNavidad?: float}  $calculo
     * @return list<array{texto: string, detalle: string, valor: float, tipo: string, norma: string|null, resultado: bool}>
     */
    private function pasos(PagosMes $estos, PagosMes $otros, array $calculo, ?float $porcentaje, float $total, int $calculada, float $uvt): array
    {
        $pesos = static fn (float $valor): string => '$'.number_format($valor);
        $pasos = [];
        $linea = static function (string $texto, float $valor, ?ConceptoNorma $norma = null, string $detalle = '', string $tipo = 'pesos', bool $resultado = false) use (&$pasos): void {
            $pasos[] = ['texto' => $texto, 'detalle' => $detalle, 'valor' => $valor, 'tipo' => $tipo, 'norma' => $norma?->value, 'resultado' => $resultado];
        };

        $sinRetencion = $estos->sinRetencion + $otros->sinRetencion;
        if ($sinRetencion > 0) {
            $linea('Cesantías, sus intereses y viáticos', $sinRetencion, ConceptoNorma::RetencionPagos, 'No pagan retención: no entran en la cuenta.');
        }
        if ($estos->gravable() <= 0) {
            $linea('Retención por descontar', 0, null, 'En esta preliquidación no hay pagos con retención.', 'pesos', true);

            return $pasos;
        }

        $mes = $calculo['mes'];
        $mesadas = $estos->mesada + $otros->mesada;
        if ($mes->ingresos > 0 || $mesadas > 0) {
            // En el procedimiento 1 la prima de Navidad tiene sus propias líneas.
            $deOtras = $otros->gravable() - ($porcentaje === null ? $otros->navidad : 0.0);
            $linea('Pagos del mes', $mes->ingresos + $mesadas, ConceptoNorma::RetencionPagos, $deOtras > 0 ? 'Incluye '.$pesos($deOtras).' de otras liquidaciones del mes.' : '');
            if ($mesadas > 0) {
                $linea('Mesada sin retención', $calculo['mesada'] - $mesadas, ConceptoNorma::RetencionPagos, 'Solo paga lo que pase de 1.000 UVT.');
            }
            if ($mes->ingresos > 0) {
                $this->depuracion($linea, $mes);
            }
            $base = $mes->base() + $calculo['mesada'];
            $linea('Base de retención', $base, null, number_format($base / $uvt, 2).' UVT de '.$pesos($uvt).'.', 'pesos', true);
            if ($porcentaje !== null) {
                $linea('Porcentaje fijo del semestre', round($porcentaje * 100, 2), ConceptoNorma::RetencionProcedimiento, '', 'porcentaje');
            }
            $linea($porcentaje === null ? 'Retención según la tabla' : 'Retención del mes', $calculo['retencion'], ConceptoNorma::RetencionTarifa, $porcentaje === null && $calculo['retencion'] <= 0 ? 'La tabla empieza a cobrar desde 95 UVT.' : '');
        }

        if (($calculo['navidad'] ?? null) !== null) {
            $linea('Prima de Navidad', $calculo['navidad']->ingresos, ConceptoNorma::RetencionProcedimiento, 'Se calcula aparte de los demás pagos del mes.');
            $this->depuracion($linea, $calculo['navidad']);
            $linea('Retención de la prima de Navidad', $calculo['retencionNavidad'], ConceptoNorma::RetencionTarifa, 'Sobre una base de '.$pesos($calculo['navidad']->base()).'.');
        }
        if ($otros->retenido > 0) {
            $linea('Ya retenido en el mes', -$otros->retenido, null, 'En otras liquidaciones.');
        }
        $linea('Retención por descontar', $calculada, null, $otros->retenido > $total ? 'Ya se retuvo más de lo que corresponde al mes.' : '', 'pesos', true);

        return $pasos;
    }

    private function depuracion(\Closure $linea, Depuracion $depuracion): void
    {
        if ($depuracion->aportes > 0) {
            $linea('Salud, pensión y fondo de solidaridad', -$depuracion->aportes, ConceptoNorma::RetencionPagos);
        }
        foreach (['Dependientes' => $depuracion->dependientes, 'Intereses de vivienda' => $depuracion->vivienda, 'Medicina prepagada' => $depuracion->medicina] as $texto => $valor) {
            if ($valor > 0) {
                $linea($texto, -$valor, ConceptoNorma::RetencionDeducciones);
            }
        }
        $linea('Parte exenta del 25 %', -$depuracion->exenta, ConceptoNorma::RetencionExenta);
        if ($depuracion->pedido() - $depuracion->aceptado > 0.5) {
            $linea('Lo que pasa del tope', $depuracion->pedido() - $depuracion->aceptado, ConceptoNorma::RetencionTope, 'Deducciones y parte exenta: hasta el 40 % del ingreso neto y 1.340 UVT en el año.');
        }
    }
}
