<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use DateTimeImmutable;

/** Una novedad de un contrato (`contratacion_novedades`). Las fechas van como aaaa-mm-dd, vacías si no hay. */
final readonly class Novedad
{
    private const int LARGO_TEXTO = 200;

    private const int LARGO_DESCRIPCION = 2000;

    /** El valor más grande que cabe en la columna, DECIMAL(18,2). */
    private const float VALOR_MAXIMO = 9999999999999.99;

    public function __construct(
        public TipoNovedad $tipo,
        public string $fecha,
        public string $descripcion = '',
        public string $numero = '',
        public string $hasta = '',
        public string $parte = '',
        public ?float $valor = null,
        public ?float $avance = null,
        public int $id = 0,
        public int $registro = 0,
        public string $archivo = '',
        public bool $vigente = true,
        public string $creadoPor = '',
        public string $creadoEn = '',
        public string $anuladoPor = '',
        public string $anuladoEn = '',
        public string $motivo = '',
    ) {
    }

    /**
     * Lo que envía el formulario. De los datos propios solo lee los de su tipo.
     *
     * @param  array<array-key, mixed>  $entrada
     *
     * @throws InvalidNovedad
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';
        $tipo = TipoNovedad::tryFrom($texto('tipo')) ?? throw new InvalidNovedad('Escoja el tipo de novedad.', 'tipo');
        if (! self::esFecha($texto('fecha'))) {
            throw new InvalidNovedad('Escriba la fecha.', 'fecha');
        }
        $datos = [];
        foreach ($tipo->campos() as $campo => ['nombre' => $nombre, 'obligatorio' => $obligatorio]) {
            $datos[$campo] = $texto($campo);
            if ($datos[$campo] === '' && $obligatorio) {
                throw new InvalidNovedad("Falta: {$nombre}.", $campo);
            }
            if ($campo === 'hasta' && $datos[$campo] !== '' && ! self::esFecha($datos[$campo])) {
                throw new InvalidNovedad("La fecha no es válida: {$nombre}.", $campo);
            }
            if (mb_strlen($datos[$campo]) > self::LARGO_TEXTO) {
                throw new InvalidNovedad($nombre.': no puede tener más de '.self::LARGO_TEXTO.' caracteres.', $campo);
            }
        }
        if ($texto('descripcion') === '' && $tipo === TipoNovedad::Observacion) {
            throw new InvalidNovedad('Escriba la observación.', 'descripcion');
        }
        if (mb_strlen($texto('descripcion')) > self::LARGO_DESCRIPCION) {
            throw new InvalidNovedad('La descripción no puede tener más de '.self::LARGO_DESCRIPCION.' caracteres.', 'descripcion');
        }

        return new self(
            $tipo,
            $texto('fecha'),
            $texto('descripcion'),
            $datos['numero'] ?? '',
            $datos['hasta'] ?? '',
            $datos['parte'] ?? '',
            self::numero($datos['valor'] ?? '', 'valor', self::VALOR_MAXIMO, 'El valor no es válido.'),
            self::numero($datos['avance'] ?? '', 'avance', 100.0, 'El avance va de 0 a 100.'),
        );
    }

    public static function fromRow(object $fila): self
    {
        return new self(
            TipoNovedad::from((string) $fila->tipo),
            (string) $fila->fecha,
            (string) $fila->descripcion,
            (string) $fila->numero,
            (string) $fila->hasta,
            (string) $fila->parte,
            $fila->valor === null ? null : (float) $fila->valor,
            $fila->avance === null ? null : (float) $fila->avance,
            (int) $fila->id,
            (int) $fila->registro_id,
            (string) $fila->archivo,
            $fila->estado === 'S',
            (string) $fila->creado_por,
            (string) $fila->creado_en,
            (string) $fila->anulado_por,
            (string) $fila->anulado_en,
            (string) $fila->motivo_anulacion,
        );
    }

    /**
     * Las columnas de la tabla, sin las que ponen el registro y la anulación.
     *
     * @return array<string, string|float|null>
     */
    public function columnas(): array
    {
        return [
            'tipo' => $this->tipo->value,
            'fecha' => $this->fecha,
            'descripcion' => $this->descripcion,
            'numero' => $this->numero,
            'hasta' => $this->hasta === '' ? null : $this->hasta,
            'parte' => $this->parte,
            'valor' => $this->valor,
            'avance' => $this->avance,
        ];
    }

    /**
     * Sus datos propios como se leen: "Aseguradora: X · Vigente hasta: 31/12/2026".
     *
     * @return array<string, string>  nombre => valor, sin los vacíos
     */
    public function datos(): array
    {
        $datos = [];
        foreach ($this->tipo->campos() as $campo => ['nombre' => $nombre]) {
            $valor = $this->{$campo};
            $datos[$nombre] = match (true) {
                $valor === null || $valor === '' => '',
                $campo === 'hasta' => Fecha::mostrar($valor),
                $campo === 'valor' => '$ '.number_format($valor, 2),
                $campo === 'avance' => str_replace('.', ',', (string) $valor).' %',
                default => $valor,
            };
        }

        return array_filter($datos, static fn (string $valor): bool => $valor !== '');
    }

    public function resumen(): string
    {
        $datos = $this->datos();

        return implode(' · ', array_filter([
            ...array_map(static fn (string $nombre, string $valor): string => "{$nombre}: {$valor}", array_keys($datos), $datos),
            $this->descripcion,
        ], static fn (string $parte): bool => $parte !== ''));
    }

    private static function numero(string $texto, string $campo, float $maximo, string $mensaje): ?float
    {
        $texto = str_replace(',', '', $texto);
        if ($texto === '') {
            return null;
        }
        if (preg_match('/^\d+(\.\d+)?$/', $texto) !== 1 || (float) $texto > $maximo) {
            throw new InvalidNovedad($mensaje, $campo);
        }

        return round((float) $texto, 2);
    }

    private static function esFecha(string $texto): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);

        return $fecha !== false && $fecha->format('Y-m-d') === $texto;
    }
}
