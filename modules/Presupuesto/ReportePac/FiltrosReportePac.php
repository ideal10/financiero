<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReportePac;

use DateTimeImmutable;

/**
 * Los filtros del reporte PAC: el rango de fechas, las vigencias del gasto
 * y las fuentes. Vacío es "todas".
 */
final readonly class FiltrosReportePac
{
    /**
     * @param  list<string>  $vigenciasGasto
     * @param  list<string>  $fuentes
     */
    public function __construct(
        public string $fechaInicial,
        public string $fechaFinal,
        public array $vigenciasGasto = [],
        public array $fuentes = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada  la URL o el formulario
     *
     * @throws InvalidReportePac
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (mixed $valor): string => is_scalar($valor) ? trim((string) $valor) : '';
        $inicial = $texto($entrada['fecha_inicial'] ?? '');
        $final = $texto($entrada['fecha_final'] ?? '');
        $lista = static fn (string $clave): array => array_values(array_unique(array_filter(
            array_map($texto, (array) ($entrada[$clave] ?? [])),
            static fn (string $valor): bool => $valor !== '',
        )));
        $vigenciasGasto = $lista('vigencia_gasto');
        $fuentes = $lista('fuentes');

        $errores = [];
        if (! self::esFecha($inicial)) {
            $errores['fecha_inicial'][] = 'La fecha inicial no es válida.';
        }
        if (! self::esFecha($final)) {
            $errores['fecha_final'][] = 'La fecha final no es válida.';
        } elseif ($errores === [] && $final < $inicial) {
            $errores['fecha_final'][] = 'La fecha final es anterior a la inicial.';
        }
        foreach ($vigenciasGasto as $vigencia) {
            if (! ctype_digit($vigencia)) {
                $errores['vigencia_gasto'] = ['Una de las vigencias del gasto no es válida.'];
            }
        }
        foreach ($fuentes as $fuente) {
            if (preg_match('/^[\w.\-]{1,30}$/u', $fuente) !== 1) {
                $errores['fuentes'] = ['Una de las fuentes no es válida.'];
            }
        }
        if ($errores !== []) {
            throw new InvalidReportePac('Revise los filtros.', $errores);
        }

        return new self($inicial, $final, $vigenciasGasto, $fuentes);
    }

    public function rango(): string
    {
        $mostrar = static fn (string $fecha): string => implode('/', array_reverse(explode('-', $fecha)));

        return 'Del '.$mostrar($this->fechaInicial).' al '.$mostrar($this->fechaFinal);
    }

    public function variosAnios(): bool
    {
        return substr($this->fechaInicial, 0, 4) !== substr($this->fechaFinal, 0, 4);
    }

    /**
     * Los filtros con los nombres del formulario, para la URL del PDF y del
     * Excel.
     *
     * @return array{fecha_inicial: string, fecha_final: string, vigencia_gasto: list<string>, fuentes: list<string>}
     */
    public function toQuery(): array
    {
        return [
            'fecha_inicial' => $this->fechaInicial,
            'fecha_final' => $this->fechaFinal,
            'vigencia_gasto' => $this->vigenciasGasto,
            'fuentes' => $this->fuentes,
        ];
    }

    private static function esFecha(string $valor): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }
}
