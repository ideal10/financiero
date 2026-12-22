<?php

declare(strict_types=1);

namespace Modules\Presupuesto\VigenciaRegalias;

/**
 * Una vigencia del presupuesto de regalías: un bienio que empieza en año impar
 * (2025 - 2026). Las guardadas antes pueden tener otros años.
 */
final readonly class VigenciaRegalias
{
    private const int PRIMER_ANO = 2013;

    private const int ULTIMO_ANO = 2099;

    public function __construct(
        public string $inicial,
        public string $final,
        public bool $activa,
    ) {
    }

    /**
     * El bienio que empieza en ese año, activo.
     *
     * @throws InvalidVigenciaRegalias
     */
    public static function bienio(mixed $inicial): self
    {
        $texto = is_scalar($inicial) ? trim((string) $inicial) : '';
        if (preg_match('/^\d{4}$/', $texto) !== 1 || (int) $texto < self::PRIMER_ANO || (int) $texto > self::ULTIMO_ANO) {
            throw new InvalidVigenciaRegalias('Escriba el año inicial, entre '.self::PRIMER_ANO.' y '.self::ULTIMO_ANO.'.');
        }
        if ((int) $texto % 2 === 0) {
            throw new InvalidVigenciaRegalias('El bienio de regalías empieza en un año impar.');
        }

        return new self($texto, (string) ((int) $texto + 1), true);
    }

    public static function fromRow(object $fila): self
    {
        return new self((string) $fila->valor_inicial, (string) $fila->valor_final, $fila->tipo === 'S');
    }

    public function nombre(): string
    {
        return $this->inicial.' - '.$this->final;
    }

    /** Si tienen algún año en común. */
    public function seCruza(self $otra): bool
    {
        return (int) $this->inicial <= (int) $otra->final && (int) $otra->inicial <= (int) $this->final;
    }

    /**
     * @return array{inicial: string, final: string, activa: bool}
     */
    public function toArray(): array
    {
        return ['inicial' => $this->inicial, 'final' => $this->final, 'activa' => $this->activa];
    }
}
