<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

use DateTimeImmutable;

/**
 * Los filtros del reporte de compromisos, con los nombres del formulario de
 * la legacy (`fecha_inicial`, `fecha_final`, `dependencia`, `vigencia` —la
 * del gasto—, `tipo`, `filtro_saldo`, `filtro_pagar`). Vacío no filtra. La
 * dependencia y la vigencia del gasto admiten varias (`dependencia[]`) o una
 * sola, como en la legacy.
 *
 * El reporte de disponibilidades usa los mismos, sin los dos de saldo.
 *
 * El `area` de la legacy no se lee: ni la pantalla la mostraba ni la consulta
 * la usaba.
 */
final readonly class FiltrosConsolidadoRp
{
    public const string CON_SALDO = '1';

    public const string SIN_SALDO = '2';

    /**
     * @param  list<string>  $dependencias
     * @param  list<string>  $vigenciasGasto
     */
    public function __construct(
        public string $fechaInicial,
        public string $fechaFinal,
        public array $dependencias = [],
        public array $vigenciasGasto = [],
        public string $tipo = '',
        public string $saldo = '',
        public string $porPagar = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada  la URL o el formulario
     *
     * @throws InvalidConsolidadoRp
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (string $clave): string => is_scalar($entrada[$clave] ?? null) ? trim((string) $entrada[$clave]) : '';
        $lista = static fn (string $clave): array => array_values(array_unique(array_filter(
            array_map(static fn (mixed $valor): string => is_scalar($valor) ? trim((string) $valor) : '', (array) ($entrada[$clave] ?? [])),
            static fn (string $valor): bool => $valor !== '',
        )));
        $estado = static fn (string $clave): string => in_array($texto($clave), [self::CON_SALDO, self::SIN_SALDO], true) ? $texto($clave) : '';

        $errores = [];
        $inicial = $texto('fecha_inicial');
        $final = $texto('fecha_final');
        if (! self::esFecha($inicial)) {
            $errores['fecha_inicial'][] = 'La fecha inicial no es válida.';
        }
        if (! self::esFecha($final)) {
            $errores['fecha_final'][] = 'La fecha final no es válida.';
        } elseif ($errores === [] && $final < $inicial) {
            $errores['fecha_final'][] = 'La fecha final es anterior a la inicial.';
        }
        if ($errores !== []) {
            throw new InvalidConsolidadoRp('Revise los filtros.', $errores);
        }

        return new self($inicial, $final, $lista('dependencia'), $lista('vigencia'), $texto('tipo'), $estado('filtro_saldo'), $estado('filtro_pagar'));
    }

    /**
     * Si un rubro es de las dependencias, las vigencias del gasto y el tipo
     * pedidos; el tipo es el comienzo de la cuenta.
     */
    public function incluye(string $dependencia, string $vigenciaGasto, string $cuenta): bool
    {
        return ($this->dependencias === [] || in_array($dependencia, $this->dependencias, true))
            && ($this->vigenciasGasto === [] || in_array($vigenciaGasto, $this->vigenciasGasto, true))
            && str_starts_with($cuenta, $this->tipo);
    }

    /**
     * Si una fila cumple los filtros de saldo y de por pagar. Como en la
     * legacy, "con saldo" es mayor que cero y "sin saldo" es cero: un valor
     * negativo solo sale con "Todo".
     */
    public function admite(FilaConsolidadoRp $fila): bool
    {
        $cumple = static fn (string $filtro, float $valor): bool => match ($filtro) {
            self::CON_SALDO => $valor > 0,
            self::SIN_SALDO => $valor === 0.0,
            default => true,
        };

        return $cumple($this->saldo, $fila->saldo()) && $cumple($this->porPagar, $fila->porPagar());
    }

    public function rango(): string
    {
        $mostrar = static fn (string $fecha): string => implode('/', array_reverse(explode('-', $fecha)));

        return 'Del '.$mostrar($this->fechaInicial).' al '.$mostrar($this->fechaFinal);
    }

    /**
     * Los filtros elegidos con sus nombres, para el encabezado de los
     * archivos.
     *
     * @param  array{dependencia?: array<string, string>, vigencia?: array<string, string>, tipo?: array<string, string>}  $nombres  por código
     */
    public function descripcion(array $nombres): string
    {
        $elegido = static fn (array $codigos, string $clave, string $todos = 'todas'): string => $codigos === [] ? $todos
            : implode(', ', array_map(static fn (string $codigo): string => trim($codigo.' '.($nombres[$clave][$codigo] ?? '')), $codigos));
        $estado = [self::CON_SALDO => 'con saldo', self::SIN_SALDO => 'sin saldo'];
        $partes = [
            'Dependencia: '.$elegido($this->dependencias, 'dependencia'),
            'Vigencia del gasto: '.$elegido($this->vigenciasGasto, 'vigencia'),
            'Tipo de gasto: '.$elegido($this->tipo === '' ? [] : [$this->tipo], 'tipo', 'todos'),
        ];
        if ($this->saldo !== '') {
            $partes[] = 'Compromiso '.$estado[$this->saldo];
        }
        if ($this->porPagar !== '') {
            $partes[] = 'Por pagar '.$estado[$this->porPagar];
        }

        return implode(' · ', $partes);
    }

    /**
     * Los filtros con los nombres del formulario, para la URL del PDF y del
     * Excel.
     *
     * @return array<string, string|list<string>>
     */
    public function toQuery(): array
    {
        return [
            'fecha_inicial' => $this->fechaInicial,
            'fecha_final' => $this->fechaFinal,
            'dependencia' => $this->dependencias,
            'vigencia' => $this->vigenciasGasto,
            'tipo' => $this->tipo,
            'filtro_saldo' => $this->saldo,
            'filtro_pagar' => $this->porPagar,
        ];
    }

    /**
     * Los códigos elegidos en poco espacio, para el recuadro del PDF.
     *
     * @param  list<string>  $codigos
     */
    public static function resumir(array $codigos): string
    {
        return match (true) {
            $codigos === [] => 'Todas',
            count($codigos) > 4 => count($codigos).' elegidas',
            default => implode(', ', $codigos),
        };
    }

    private static function esFecha(string $valor): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }
}
