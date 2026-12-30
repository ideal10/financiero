<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariablesGenerales;

use App\Audit\AuditDetail;

/**
 * Los valores de nómina de una vigencia (`admfiscales`): los que fija el
 * Gobierno cada año y los terceros a los que se pagan los aportes.
 */
final readonly class VariablesGenerales
{
    /** campo => [columna, nombre] de cada valor en pesos. */
    public const array VALORES = [
        'uvt' => ['uvt', 'UVT'],
        'salario' => ['salario', 'Salario mínimo'],
        'transporte' => ['transporte', 'Auxilio de transporte'],
        'base_transporte' => ['btransporte', 'Tope de auxilio de transporte'],
        'alimentacion' => ['alimentacion', 'Subsidio de alimentación'],
        'base_alimentacion' => ['balimentacion', 'Tope de subsidio de alimentación'],
        'base_fondo' => ['bfsol', 'Base del fondo de solidaridad'],
        'tope_bonificacion' => ['tope_bonificacion', 'Tope de la bonificación por servicios'],
    ];

    /** campo => [columna, nombre] de cada porcentaje. En cero, la bonificación no se calcula sola. */
    public const array PORCENTAJES = [
        'bonificacion_menor' => ['bonificacion_menor', 'Bonificación por servicios hasta el tope'],
        'bonificacion_mayor' => ['bonificacion_mayor', 'Bonificación por servicios desde el tope'],
    ];

    /** campo => [columna, nombre] de cada número de días. En cero, la recreación no se calcula sola. */
    public const array DIAS = [
        'dias_recreacion' => ['dias_recreacion', 'Días de la bonificación de recreación'],
    ];

    /** campo => [columna, nombre] de cada tercero. La ARL está en `indiceinca` y los institutos en `iti`. */
    public const array TERCEROS = [
        'arl' => ['indiceinca', 'ARL'],
        'icbf' => ['icbf', 'ICBF'],
        'sena' => ['sena', 'SENA'],
        'inst' => ['iti', 'Institutos técnicos'],
        'ccf' => ['cajas', 'Caja de compensación'],
        'esap' => ['esap', 'ESAP'],
    ];

    /** La base de la jornada de 48 horas semanales, la más larga. */
    public const int MAXIMO_HORAS = 240;

    /** Los de un mes. */
    private const int MAXIMO_DIAS = 30;

    /** Sin ellos no se puede liquidar. */
    private const array MAYORES_QUE_CERO = ['uvt', 'salario'];

    /**
     * @param  array<string, float>  $valores  por campo de VALORES, PORCENTAJES y DIAS
     * @param  array<string, string>  $terceros  el documento, por campo de TERCEROS
     * @param  int  $horasMensuales  entre las que se divide el salario para saber cuánto vale una; 0 si faltan
     */
    public function __construct(public int $vigencia, public array $valores, public array $terceros, public int $horasMensuales)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  vigencia, horas_mensuales y los campos de VALORES, PORCENTAJES, DIAS y TERCEROS; un valor vacío es cero
     *
     * @throws InvalidVariablesGenerales con el primer campo que falla
     */
    public static function fromInput(array $entrada): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';

        if (preg_match('/^20\d{2}$/D', $texto('vigencia')) !== 1) {
            throw new InvalidVariablesGenerales('Escriba la vigencia con cuatro cifras.', 'vigencia');
        }

        $valores = [];
        foreach (self::VALORES + self::PORCENTAJES + self::DIAS as $campo => [, $nombre]) {
            $valor = $texto($campo) === '' ? '0' : $texto($campo);
            if (preg_match('/^\d{1,12}(\.\d{1,2})?$/D', $valor) !== 1) {
                throw new InvalidVariablesGenerales("{$nombre}: escriba un número sin signo, con dos decimales como máximo.", $campo);
            }
            if (in_array($campo, self::MAYORES_QUE_CERO, true) && (float) $valor <= 0.0) {
                throw new InvalidVariablesGenerales("{$nombre}: debe ser mayor que cero.", $campo);
            }
            if (isset(self::PORCENTAJES[$campo]) && (float) $valor > 100) {
                throw new InvalidVariablesGenerales("{$nombre}: no puede pasar de 100 %.", $campo);
            }
            if (isset(self::DIAS[$campo]) && ((float) $valor > self::MAXIMO_DIAS || (float) $valor !== floor((float) $valor))) {
                throw new InvalidVariablesGenerales("{$nombre}: escriba un número entero de 0 a ".self::MAXIMO_DIAS.'.', $campo);
            }
            $valores[$campo] = (float) $valor;
        }

        $horas = $texto('horas_mensuales');
        if (preg_match('/^\d{1,3}$/D', $horas) !== 1 || (int) $horas < 1 || (int) $horas > self::MAXIMO_HORAS) {
            throw new InvalidVariablesGenerales('Horas mensuales: escriba un número entero de 1 a '.self::MAXIMO_HORAS.'.', 'horas_mensuales');
        }

        $terceros = [];
        foreach (self::TERCEROS as $campo => [, $nombre]) {
            $terceros[$campo] = $texto($campo);
            if ($terceros[$campo] === '') {
                throw new InvalidVariablesGenerales("{$nombre}: escoja el tercero.", $campo);
            }
        }

        return new self((int) $texto('vigencia'), $valores, $terceros, (int) $horas);
    }

    /**
     * @param  object  $fila  de `admfiscales`
     */
    public static function fromRow(object $fila): self
    {
        return new self(
            (int) $fila->vigencia,
            // Las que se agregan faltan hasta que corre su migración.
            array_map(static fn (array $campo): float => (float) ($fila->{$campo[0]} ?? 0), self::VALORES + self::PORCENTAJES + self::DIAS),
            array_map(static fn (array $campo): string => trim((string) $fila->{$campo[0]}), self::TERCEROS),
            (int) $fila->horas_mensuales,
        );
    }

    /**
     * @return array<string, int|float|string>  columna => valor
     */
    public function toRow(): array
    {
        $fila = ['vigencia' => (string) $this->vigencia, 'horas_mensuales' => $this->horasMensuales];
        foreach (self::VALORES + self::PORCENTAJES + self::DIAS as $campo => [$columna]) {
            $fila[$columna] = $this->valores[$campo];
        }
        foreach (self::TERCEROS as $campo => [$columna]) {
            $fila[$columna] = $this->terceros[$campo];
        }

        return $fila;
    }

    /**
     * @return array<string, string>  nombre => valor, para la auditoría
     */
    public function campos(): array
    {
        $campos = ['Vigencia' => (string) $this->vigencia];
        foreach (self::VALORES as $campo => [, $nombre]) {
            $campos[$nombre] = AuditDetail::amount($this->valores[$campo]);
        }
        foreach (self::PORCENTAJES as $campo => [, $nombre]) {
            $campos[$nombre] = "{$this->valores[$campo]} %";
        }
        foreach (self::DIAS as $campo => [, $nombre]) {
            $campos[$nombre] = (string) $this->valores[$campo];
        }
        $campos['Horas mensuales'] = (string) $this->horasMensuales;
        foreach (self::TERCEROS as $campo => [, $nombre]) {
            $campos[$nombre] = $this->terceros[$campo];
        }

        return $campos;
    }
}
