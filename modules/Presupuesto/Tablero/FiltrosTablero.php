<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Tablero;

use DateTimeImmutable;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;

/**
 * Los filtros del tablero presupuestal: un rango de fechas de un mismo año,
 * las dependencias, las fuentes (sin sufijo, como en el reporte por fuente) y
 * las vigencias del gasto. Vacío es "todas".
 *
 * El rango no cruza de año porque el tablero mira una vigencia: el
 * presupuesto inicial es de un año, y los años anteriores ya se comparan
 * aparte (HistoricoTablero).
 */
final readonly class FiltrosTablero
{
    /**
     * @param  list<string>  $dependencias
     * @param  list<string>  $fuentes
     * @param  list<string>  $vigenciasGasto
     */
    public function __construct(
        public string $fechaInicial,
        public string $fechaFinal,
        public array $dependencias = [],
        public array $fuentes = [],
        public array $vigenciasGasto = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada  el formulario
     *
     * @throws InvalidTablero
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (mixed $valor): string => is_scalar($valor) ? trim((string) $valor) : '';
        $lista = static fn (string $clave): array => array_values(array_unique(array_filter(
            array_map($texto, (array) ($entrada[$clave] ?? [])),
            static fn (string $valor): bool => $valor !== '',
        )));
        $inicial = $texto($entrada['fecha_inicial'] ?? '');
        $final = $texto($entrada['fecha_final'] ?? '');

        $errores = [];
        if (! self::esFecha($inicial)) {
            $errores['fecha_inicial'][] = 'La fecha inicial no es válida.';
        }
        if (! self::esFecha($final)) {
            $errores['fecha_final'][] = 'La fecha final no es válida.';
        } elseif ($errores === [] && $final < $inicial) {
            $errores['fecha_final'][] = 'La fecha final es anterior a la inicial.';
        } elseif ($errores === [] && substr($final, 0, 4) !== substr($inicial, 0, 4)) {
            $errores['fecha_final'][] = 'Las dos fechas deben ser del mismo año.';
        }
        if ($errores !== []) {
            throw new InvalidTablero('Revise los filtros.', $errores);
        }

        return new self($inicial, $final, $lista('dependencias'), $lista('fuentes'), $lista('vigencias_gasto'));
    }

    public function incluye(string $dependencia, string $fuente, string $vigenciaGasto): bool
    {
        return ($this->dependencias === [] || in_array($dependencia, $this->dependencias, true))
            && ($this->fuentes === [] || in_array(self::fuente($fuente), $this->fuentes, true))
            && ($this->vigenciasGasto === [] || in_array($vigenciaGasto, $this->vigenciasGasto, true));
    }

    /** Si solo se eligieron las fechas. */
    public function sinFiltros(): bool
    {
        return $this->dependencias === [] && $this->fuentes === [] && $this->vigenciasGasto === [];
    }

    public function anio(): int
    {
        return (int) substr($this->fechaInicial, 0, 4);
    }

    /**
     * El mismo rango de días en otro año; el 29 de febrero pasa al 28.
     *
     * @return array{string, string}
     */
    public function rangoEn(int $anio): array
    {
        $mover = static function (string $fecha) use ($anio): string {
            $dia = substr($fecha, 5);

            return $anio.'-'.($dia === '02-29' && ! checkdate(2, 29, $anio) ? '02-28' : $dia);
        };

        return [$mover($this->fechaInicial), $mover($this->fechaFinal)];
    }

    /**
     * Los filtros de los reportes de compromisos y de disponibilidades, que
     * no tienen el de fuente.
     */
    public function consolidado(): FiltrosConsolidadoRp
    {
        return new FiltrosConsolidadoRp($this->fechaInicial, $this->fechaFinal, $this->dependencias, $this->vigenciasGasto);
    }

    /** El día de corte en palabras: "21 de diciembre". */
    public function corte(): string
    {
        return (int) substr($this->fechaFinal, 8).' de '.mb_strtolower(MesesEjecucion::nombre((int) substr($this->fechaFinal, 5, 2)));
    }

    public function rango(): string
    {
        $mostrar = static fn (string $fecha): string => implode('/', array_reverse(explode('-', $fecha)));

        return 'Del '.$mostrar($this->fechaInicial).' al '.$mostrar($this->fechaFinal);
    }

    /**
     * @return array{fecha_inicial: string, fecha_final: string, dependencias: list<string>, fuentes: list<string>, vigencias_gasto: list<string>}
     */
    public function toArray(): array
    {
        return [
            'fecha_inicial' => $this->fechaInicial,
            'fecha_final' => $this->fechaFinal,
            'dependencias' => $this->dependencias,
            'fuentes' => $this->fuentes,
            'vigencias_gasto' => $this->vigenciasGasto,
        ];
    }

    /** El código de la fuente sin el sufijo (`1.2.3.2.03_01`), como en el reporte por fuente. */
    public static function fuente(string $codigo): string
    {
        return explode('_', trim($codigo))[0];
    }

    private static function esFecha(string $valor): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }
}
