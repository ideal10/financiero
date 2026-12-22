<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SaldosRp;

use DateTimeImmutable;

/**
 * Los filtros del reporte de saldos: `fecha_inicial` y `fecha_final` (las de
 * expedición del RP), `contrato` (parte de su número) y `acumulado` (una fila
 * por RP en vez de una por rubro) y `con_saldo` (solo las filas con saldo por
 * ejecutar mayor que cero). Como en la legacy, hace falta el contrato o
 * las dos fechas; con solo el contrato busca en todos los años.
 */
final readonly class FiltrosSaldosRp
{
    public function __construct(
        public string $fechaInicial = '',
        public string $fechaFinal = '',
        public string $contrato = '',
        public bool $acumulado = false,
        public bool $conSaldo = false,
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada  la URL o el formulario
     *
     * @throws InvalidSaldosRp
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (string $clave): string => is_scalar($entrada[$clave] ?? null) ? trim((string) $entrada[$clave]) : '';
        $inicial = $texto('fecha_inicial');
        $final = $texto('fecha_final');
        $contrato = $texto('contrato');
        $errores = [];
        if (! self::esFechaOVacia($inicial)) {
            $errores['fecha_inicial'][] = 'La fecha inicial no es válida.';
        }
        if (! self::esFechaOVacia($final)) {
            $errores['fecha_final'][] = 'La fecha final no es válida.';
        }
        if ($errores === []) {
            if ($inicial === '' && $final === '') {
                if ($contrato === '') {
                    $errores['contrato'][] = 'Escriba el número del contrato o las dos fechas.';
                }
            } elseif ($inicial === '') {
                $errores['fecha_inicial'][] = 'Falta la fecha inicial.';
            } elseif ($final === '') {
                $errores['fecha_final'][] = 'Falta la fecha final.';
            } elseif ($final < $inicial) {
                $errores['fecha_final'][] = 'La fecha final es anterior a la inicial.';
            }
        }
        if ($errores !== []) {
            throw new InvalidSaldosRp('Revise los filtros.', $errores);
        }

        $marcado = static fn (string $clave): bool => in_array($texto($clave), ['1', 'true'], true);

        return new self($inicial, $final, $contrato, $marcado('acumulado'), $marcado('con_saldo'));
    }

    public function descripcion(): string
    {
        $mostrar = static fn (string $fecha): string => implode('/', array_reverse(explode('-', $fecha)));

        return implode(' · ', array_filter([
            $this->fechaInicial === '' ? 'Todas las fechas' : 'Del '.$mostrar($this->fechaInicial).' al '.$mostrar($this->fechaFinal),
            $this->contrato === '' ? '' : 'Contrato: '.$this->contrato,
            $this->acumulado ? 'Acumulado por RP' : 'Por rubro',
            $this->conSaldo ? 'Solo con saldo por ejecutar' : '',
        ]));
    }

    /**
     * Los filtros con los nombres del formulario, para la URL del Excel.
     *
     * @return array{fecha_inicial: string, fecha_final: string, contrato: string, acumulado: string, con_saldo: string}
     */
    public function toQuery(): array
    {
        return ['fecha_inicial' => $this->fechaInicial, 'fecha_final' => $this->fechaFinal, 'contrato' => $this->contrato, 'acumulado' => $this->acumulado ? '1' : '0', 'con_saldo' => $this->conSaldo ? '1' : '0'];
    }

    private static function esFechaOVacia(string $valor): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $valor === '' || ($fecha !== false && $fecha->format('Y-m-d') === $valor);
    }
}
