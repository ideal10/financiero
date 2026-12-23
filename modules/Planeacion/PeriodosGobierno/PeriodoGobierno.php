<?php

declare(strict_types=1);

namespace Modules\Planeacion\PeriodosGobierno;

/**
 * Un periodo de gobierno (`para_periodos_gobierno`): cuatro años seguidos. Las
 * metas del plan indicativo se programan en esos años.
 */
final readonly class PeriodoGobierno
{
    public const int PRIMER_ANIO = 2000;

    public const int ULTIMO_ANIO = 2099;

    public const int ANIOS = 4;

    public function __construct(
        public int $vigenciaInicial,
        public int $vigenciaFinal,
        public bool $activo = true,
    ) {
    }

    /**
     * El estado no viene del formulario: se cambia aparte.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidPeriodoGobierno
     */
    public static function fromInput(array $entrada): self
    {
        $inicial = self::anio($entrada['vigencia_inicial'] ?? null);
        $final = self::anio($entrada['vigencia_final'] ?? null);

        $ultimoInicio = self::ULTIMO_ANIO - self::ANIOS + 1;
        if ($inicial < self::PRIMER_ANIO || $inicial > $ultimoInicio) {
            throw new InvalidPeriodoGobierno('La vigencia inicial debe estar entre '.self::PRIMER_ANIO." y {$ultimoInicio}.", 'vigencia_inicial');
        }
        if ($final !== $inicial + self::ANIOS - 1) {
            throw new InvalidPeriodoGobierno("Un periodo de gobierno tiene exactamente 4 años: {$inicial} - ".($inicial + self::ANIOS - 1).'.', 'vigencia_final');
        }

        return new self($inicial, $final);
    }

    public static function fromRow(object $fila): self
    {
        return new self((int) $fila->vigencia_inicial, (int) $fila->vigencia_final, $fila->estado === 'S');
    }

    private static function anio(mixed $valor): int
    {
        return is_scalar($valor) && preg_match('/^\d{4}$/', trim((string) $valor)) === 1 ? (int) $valor : 0;
    }

    public function etiqueta(): string
    {
        return $this->vigenciaInicial.' - '.$this->vigenciaFinal;
    }

    public function mismosAnios(self $otro): bool
    {
        return $this->vigenciaInicial === $otro->vigenciaInicial && $this->vigenciaFinal === $otro->vigenciaFinal;
    }

    /**
     * Para la auditoría: etiqueta => valor.
     *
     * @return array<string, string>
     */
    public function campos(): array
    {
        return [
            'Vigencia inicial' => (string) $this->vigenciaInicial,
            'Vigencia final' => (string) $this->vigenciaFinal,
            'Estado' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }

    /**
     * @return array{vigencia_inicial: int, vigencia_final: int, estado: string}
     */
    public function toArray(): array
    {
        return ['vigencia_inicial' => $this->vigenciaInicial, 'vigencia_final' => $this->vigenciaFinal, 'estado' => $this->activo ? 'S' : 'N'];
    }
}
