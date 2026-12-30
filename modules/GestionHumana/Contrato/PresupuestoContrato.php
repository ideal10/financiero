<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

/**
 * De dónde se paga un contrato: `hum_contratos_ptto`, y la forma de pago en
 * `hum_contratos_ptto_pagos`. La nómina lee el último renglón de cada contrato.
 */
final readonly class PresupuestoContrato
{
    public const array VINCULACIONES = ['P' => 'Permanente', 'T' => 'Temporal'];

    public const array TIPOS = ['F' => 'Funcionamiento', 'I' => 'Inversión', 'G' => 'Gastos de comercialización'];

    /**
     * @param  array<string, string>  $columnas  las de hum_contratos_ptto, sin id, contrato ni fecha
     * @param  list<array{unidad: string, seccion: string, centro: string, porcentaje: float}>  $pagos
     */
    private function __construct(public array $columnas, public array $pagos)
    {
    }

    /**
     * Las reglas de la pantalla anterior: con salario de funcionamiento, lo demás también lo es, y
     * comercialización es para todo o para nada. Diferencia: la forma de pago debe sumar 100 %.
     *
     * @param  array<string, mixed>  $entrada
     * @param  bool  $conMeta  configbasica.meta: si no, la meta del proyecto no se guarda
     *
     * @throws InvalidContrato
     */
    public static function fromInput(array $entrada, bool $conMeta): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';
        if (! isset(self::VINCULACIONES[$texto('vinculacion')])) {
            throw new InvalidContrato('Escoja si el cargo es permanente o temporal.', 'vinculacion');
        }
        $salario = $texto('ptto_salario');
        $otros = ['ptto_pago' => $texto('ptto_pago'), 'ptto_para' => $texto('ptto_para')];
        foreach (['ptto_salario' => $salario, ...$otros] as $campo => $tipo) {
            if (! isset(self::TIPOS[$tipo])) {
                throw new InvalidContrato('Escoja de qué presupuesto se paga.', $campo);
            }
        }
        if ($salario !== 'I' && array_diff($otros, [$salario]) !== [] || $salario === 'I' && in_array('G', $otros, true)) {
            throw new InvalidContrato($salario === 'F'
                ? 'Si el salario es de funcionamiento, los otros pagos y los parafiscales también.'
                : 'Gastos de comercialización se escoge para todo o para nada.', 'ptto_salario');
        }
        foreach (['unidad' => 'la unidad ejecutora', 'seccion' => 'la sección presupuestal', 'centro' => 'el centro de costo'] as $campo => $nombre) {
            if ($texto($campo) === '') {
                throw new InvalidContrato("Escoja $nombre.", $campo);
            }
        }
        $proyecto = is_array($entrada['proyecto'] ?? null) ? $entrada['proyecto'] : [];
        if ($salario === 'I' && ((int) ($proyecto['id'] ?? 0) <= 0 || (string) ($proyecto['indicador'] ?? '') === '')) {
            throw new InvalidContrato('Escoja el proyecto de inversión.', 'proyecto');
        }
        if ($salario === 'I' && $texto('fuente') === '') {
            throw new InvalidContrato('Escoja la fuente.', 'fuente');
        }

        return new self([
            'vinculacion' => $texto('vinculacion'), 'ptto_salario' => $salario, ...$otros,
            'unidad_id' => $texto('unidad'), 'seccion_id' => $texto('seccion'), 'cc_id' => $texto('centro'),
            'fuente' => $salario === 'I' ? $texto('fuente') : '',
            'id_bpin' => $salario === 'I' ? (string) (int) $proyecto['id'] : '',
            'indicador' => $salario === 'I' ? (string) $proyecto['indicador'] : '',
            'meta' => $salario === 'I' && $conMeta ? trim((string) ($proyecto['meta'] ?? '')) : '',
        ], self::pagosDe($entrada['forma_pago'] ?? []));
    }

    /**
     * @return list<array{unidad: string, seccion: string, centro: string, porcentaje: float}>
     */
    private static function pagosDe(mixed $filas): array
    {
        $pagos = [];
        foreach (is_array($filas) ? $filas : [] as $fila) {
            $pago = ['unidad' => trim((string) ($fila['unidad'] ?? '')), 'seccion' => trim((string) ($fila['seccion'] ?? '')), 'centro' => trim((string) ($fila['centro'] ?? '')), 'porcentaje' => round((float) ($fila['porcentaje'] ?? 0), 2)];
            if ($pago['unidad'] === '' || $pago['seccion'] === '' || $pago['centro'] === '') {
                throw new InvalidContrato('Complete la unidad, la sección y el centro de costo de cada forma de pago.', 'forma_pago');
            }
            if ($pago['porcentaje'] <= 0) {
                throw new InvalidContrato('El porcentaje de cada forma de pago debe ser mayor a 0.', 'forma_pago');
            }
            $clave = implode('|', array_slice($pago, 0, 3));
            if (isset($pagos[$clave])) {
                throw new InvalidContrato('Hay dos formas de pago con la misma unidad, sección y centro de costo: déjelas en una.', 'forma_pago');
            }
            $pagos[$clave] = $pago;
        }
        $total = round(array_sum(array_column($pagos, 'porcentaje')), 2);
        if ($total !== 100.0) {
            throw new InvalidContrato('La forma de pago debe sumar 100 %. Suma '.rtrim(rtrim(number_format($total, 2, '.', ''), '0'), '.').' %.', 'forma_pago');
        }

        return array_values($pagos);
    }
}
