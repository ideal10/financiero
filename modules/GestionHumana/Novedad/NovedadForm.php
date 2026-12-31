<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use DateTimeImmutable;

/** Lo que se escribe en unas vacaciones o una incapacidad. */
final readonly class NovedadForm
{
    private const string PERIODO = '/^\d{4}-(0[1-9]|1[0-2])$/';

    private const int MAX_TEXTO = 100;

    /** Dos años: más es un error al escribir la fecha. */
    private const int MAX_DIAS = 731;

    /**
     * @param  string  $tipo  la modalidad o la licencia
     * @param  array<string, string>  $textos  por su columna, los de ClaseNovedad::textos()
     * @param  list<LineaNovedad>  $lineas  los días y el valor que se dejaron en cada mes
     */
    private function __construct(
        public ClaseNovedad $clase,
        public int $contrato,
        public DateTimeImmutable $desde,
        public DateTimeImmutable $hasta,
        public string $tipo,
        public array $textos,
        public bool $salud,
        public bool $riesgos,
        public bool $parafiscales,
        public array $lineas,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  contrato, desde, hasta, tipo, los textos, salud, riesgos, parafiscales y lineas
     *
     * @throws InvalidNovedad
     */
    public static function fromInput(ClaseNovedad $clase, array $input): self
    {
        $texto = static fn (string $campo): string => is_scalar($input[$campo] ?? null) ? trim((string) $input[$campo]) : '';
        $textos = [];
        foreach ($clase->textos() as $columna => $nombre) {
            $textos[$columna] = $clase === ClaseNovedad::Incapacidad ? mb_strtoupper($texto($columna)) : $texto($columna);
            if (mb_strlen($textos[$columna]) > self::MAX_TEXTO) {
                throw new InvalidNovedad("$nombre: puede tener hasta ".self::MAX_TEXTO.' caracteres.', $columna);
            }
        }
        if ((int) $texto('contrato') <= 0) {
            throw new InvalidNovedad('Escoja el contrato.', 'contrato');
        }
        if (! isset($clase->tipos()[$texto('tipo')])) {
            throw new InvalidNovedad($clase === ClaseNovedad::Vacacion ? 'Escoja si las vacaciones son disfrutadas o compensadas en dinero.' : 'Escoja el tipo de incapacidad o licencia.', 'tipo');
        }
        $desde = self::fecha($texto('desde'), 'Escriba la fecha inicial.', 'desde');
        $hasta = self::fecha($texto('hasta'), 'Escriba la fecha final.', 'hasta');
        if ($hasta < $desde) {
            throw new InvalidNovedad('La fecha final no puede ser anterior a la inicial.', 'hasta');
        }
        if ((int) $desde->diff($hasta)->days >= self::MAX_DIAS) {
            throw new InvalidNovedad('Son más de dos años. Revise las fechas.', 'hasta');
        }
        $lineas = array_values(array_map(self::linea(...), is_array($input['lineas'] ?? null) ? $input['lineas'] : []));

        return new self($clase, (int) $texto('contrato'), $desde, $hasta, $texto('tipo'), $textos, (bool) ($input['salud'] ?? false), (bool) ($input['riesgos'] ?? false), (bool) ($input['parafiscales'] ?? false), $lineas);
    }

    /** Los del calendario, con el primero y el último. */
    public function dias(): int
    {
        return (int) $this->desde->diff($this->hasta)->days + 1;
    }

    private static function fecha(string $texto, string $mensaje, string $campo): DateTimeImmutable
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);

        return $fecha === false || $fecha->format('Y-m-d') !== $texto ? throw new InvalidNovedad($mensaje, $campo) : $fecha;
    }

    private static function linea(mixed $linea): LineaNovedad
    {
        $periodo = is_array($linea) && is_string($linea['periodo'] ?? null) ? $linea['periodo'] : '';
        if (preg_match(self::PERIODO, $periodo) !== 1) {
            throw new InvalidNovedad('Los meses no son los de estas fechas. Recargue la página.', 'lineas');
        }
        $dias = filter_var($linea['dias'] ?? null, FILTER_VALIDATE_INT);
        $valor = $linea['valor_dia'] ?? null;
        if ($dias === false || $dias < 0 || ! is_numeric($valor) || $valor < 0) {
            throw new InvalidNovedad('Escriba los días y el valor del día de cada mes, sin negativos.', 'lineas');
        }

        return new LineaNovedad((int) substr($periodo, 0, 4), (int) substr($periodo, 5), is_numeric($linea['porcentaje'] ?? null) ? (float) $linea['porcentaje'] : 100.0, $dias, round((float) $valor));
    }
}
