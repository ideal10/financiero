<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

/**
 * Lo que se pacta en un contrato de trabajo: horario, obligaciones y cláusulas. Se guarda en
 * `jornada` y `contrato`, con el JSON de siempre, que también lee Novedades de contratos.
 */
final readonly class DocumentoTrabajo
{
    public const array JORNADAS = [1 => 'Lunes a viernes', 2 => 'Lunes a sábado', 3 => 'Lunes a domingo'];

    /** Las horas de cada jornada: el nombre de los días y sus dos claves en `horario`. */
    private const array TRAMOS = [
        1 => ['Lunes a viernes', 'inicio', 'final'],
        2 => ['Sábado', 'inicio_sabado', 'final_sabado'],
        3 => ['Domingo', 'inicio_domingo', 'final_domingo'],
    ];

    private const int EMPLEADOR = 1;

    private const int TRABAJADOR = 2;

    /**
     * @param  array<string, string>  $horario  HH:MM por clave de TRAMOS
     * @param  list<string>  $empleador  sus obligaciones
     * @param  list<string>  $trabajador
     * @param  list<array{clausula: string, paragrafo: string}>  $clausulas
     */
    private function __construct(public int $jornada, public array $horario, public array $empleador, public array $trabajador, public array $clausulas)
    {
    }

    /** El de quien no tiene contrato de trabajo: las columnas no admiten nulos. */
    public static function vacio(): self
    {
        return self::fromJson('', '');
    }

    /** Lo que se propone al crear. Se puede cambiar. */
    public static function propuesto(): self
    {
        return new self(1, ['inicio' => '08:00', 'final' => '17:30', 'inicio_sabado' => '08:00', 'final_sabado' => '13:00', 'inicio_domingo' => '', 'final_domingo' => ''], [
            'Pagar en la forma pactada el monto equivalente a la remuneración.',
            'Realizar la afiliación y correspondiente aporte a parafiscales.',
            'Dotar al TRABAJADOR de los elementos de trabajo necesarios para el correcto desempeño de la gestión contratada.',
            'Las obligaciones especiales enunciadas en los artículos 56 y 57 del Código Sustantivo del Trabajo.',
        ], [
            'Cumplir a cabalidad con el objeto del contrato, en la forma convenida.',
            'Las obligaciones especiales enunciadas en los artículos 56 y 58 del Código Sustantivo del Trabajo.',
        ], array_map(static fn (string $clausula): array => ['clausula' => $clausula, 'paragrafo' => ''], [
            'Terminación unilateral del contrato. El presente contrato se podrá terminar unilateralmente y sin indemnización alguna, por cualquiera de las partes, siempre y cuando se configure algunas de las situaciones previstas en el artículo 62 del Código Sustantivo del Trabajo o haya incumplimiento grave de alguna cláusula prevista en el contrato de trabajo. Se considera incumplimiento grave el desconocimiento de las obligaciones o prohibiciones previstas en el contrato.',
            'Este contrato ha sido redactado estrictamente de acuerdo con la ley y la jurisprudencia y será interpretado de buena fe y en consonancia con el Código Sustantivo del Trabajo cuyo objeto, definido en su artículo 1º, es lograr la justicia en las relaciones entre empleadores y trabajadores dentro de un espíritu de coordinación económica y equilibrio social.',
            'El presente contrato reemplaza en su integridad y deja sin efecto alguno cualquiera otro contrato verbal o escrito celebrado por las partes con anterioridad. Las modificaciones que se acuerden al presente contrato se anotarán a continuación de su texto.',
        ]));
    }

    /**
     * @param  mixed  $entrada  lo de toArray(), como lo manda el formulario
     *
     * @throws InvalidContrato
     */
    public static function fromInput(mixed $entrada): self
    {
        $entrada = is_array($entrada) ? $entrada : [];
        $jornada = (int) ($entrada['jornada'] ?? 0);
        if (! isset(self::JORNADAS[$jornada])) {
            throw new InvalidContrato('Escoja la jornada laboral.', 'jornada');
        }
        $horario = [];
        foreach (self::TRAMOS as $numero => [$dias, $inicio, $final]) {
            foreach ([$inicio, $final] as $clave) {
                $hora = self::texto($entrada['horario'][$clave] ?? '');
                $horario[$clave] = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) === 1 ? $hora : '';
                if ($numero <= $jornada && $horario[$clave] === '') {
                    throw new InvalidContrato("Escriba el horario de $dias.", 'horario');
                }
            }
        }
        $empleador = self::textos($entrada['empleador'] ?? []);
        $trabajador = self::textos($entrada['trabajador'] ?? []);
        if ($empleador === [] || $trabajador === []) {
            throw new InvalidContrato('Escriba al menos una obligación del empleador y una del trabajador.', 'obligaciones');
        }

        return new self($jornada, $horario, $empleador, $trabajador, self::clausulas($entrada['clausulas'] ?? []));
    }

    /** Lo guardado: `jornada` y `contrato`. */
    public static function fromJson(string $jornada, string $contrato): self
    {
        $jornada = json_decode($jornada, true) ?: [];
        $contrato = json_decode($contrato, true) ?: [];
        $horario = [];
        foreach (self::TRAMOS as [, $inicio, $final]) {
            $horario[$inicio] = self::texto($jornada['horario'][$inicio] ?? '');
            $horario[$final] = self::texto($jornada['horario'][$final] ?? '');
        }
        $obligaciones = array_filter((array) ($contrato['obligaciones'] ?? []), is_array(...));
        $de = static fn (int $parte): array => self::textos(array_column(array_filter($obligaciones, static fn (array $una): bool => (int) ($una['type'] ?? 0) === $parte), 'value'));

        return new self((int) ($jornada['jornada'] ?? 0) ?: 1, $horario, $de(self::EMPLEADOR), $de(self::TRABAJADOR), self::clausulas($contrato['clausulas'] ?? []));
    }

    /** Si no hay nada escrito: un contrato que no tenía documento. */
    public function estaVacio(): bool
    {
        return $this->empleador === [] && $this->trabajador === [] && $this->clausulas === [];
    }

    /** @return array{jornada: string, contrato: string} */
    public function toRow(): array
    {
        $obligacion = static fn (int $parte): callable => static fn (string $texto): array => ['type' => $parte, 'value' => $texto];

        return [
            'jornada' => json_encode(['jornada' => (string) $this->jornada, 'horario' => $this->horario], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'contrato' => json_encode([
                'obligaciones' => [...array_map($obligacion(self::EMPLEADOR), $this->empleador), ...array_map($obligacion(self::TRABAJADOR), $this->trabajador)],
                'clausulas' => $this->clausulas,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ];
    }

    /** @return array{jornada: int, horario: array<string, string>, empleador: list<string>, trabajador: list<string>, clausulas: list<array{clausula: string, paragrafo: string}>} para el formulario */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /** @return list<string>  "Sábado de 8:00 a. m. a 1:00 p. m.", uno por tramo de la jornada */
    public function horarios(): array
    {
        return array_values(array_map(
            fn (array $tramo): string => $tramo[0].' de '.self::hora($this->horario[$tramo[1]]).' a '.self::hora($this->horario[$tramo[2]]),
            array_filter(self::TRAMOS, fn (int $numero): bool => $numero <= $this->jornada, ARRAY_FILTER_USE_KEY),
        ));
    }

    private static function hora(string $hora): string
    {
        if ($hora === '') {
            return '____';
        }
        [$horas, $minutos] = explode(':', $hora);

        return ((int) $horas % 12 ?: 12).':'.$minutos.((int) $horas < 12 ? ' a. m.' : ' p. m.');
    }

    /** @return list<string> */
    private static function textos(mixed $valores): array
    {
        return array_values(array_filter(array_map(self::texto(...), is_array($valores) ? $valores : []), static fn (string $texto): bool => $texto !== ''));
    }

    /** @return list<array{clausula: string, paragrafo: string}> */
    private static function clausulas(mixed $filas): array
    {
        $clausulas = array_map(static fn (mixed $fila): array => ['clausula' => self::texto($fila['clausula'] ?? ''), 'paragrafo' => self::texto($fila['paragrafo'] ?? '')], array_filter(is_array($filas) ? $filas : [], is_array(...)));

        return array_values(array_filter($clausulas, static fn (array $fila): bool => $fila['clausula'] !== ''));
    }

    private static function texto(mixed $valor): string
    {
        return is_scalar($valor) ? trim((string) $valor) : '';
    }
}
