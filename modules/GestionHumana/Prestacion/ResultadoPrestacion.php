<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

/** Lo que el sistema propone pagar por una prestación y la cuenta, en palabras. */
final readonly class ResultadoPrestacion
{
    /**
     * @param  float|null  $valor  null si no se calcula: se escribe a mano, sin motivo. En cero, hoy no se debe
     * @param  int  $dias  los que se pagan, de 360
     * @param  string  $aviso  lo que conviene revisar antes de guardar
     */
    private function __construct(public ?float $valor, public int $dias, public string $cuenta, public string $aviso = '')
    {
    }

    public static function calculado(float $valor, int $dias, string $cuenta, string $aviso = ''): self
    {
        return new self(round($valor), $dias, $cuenta, $aviso);
    }

    public static function noSeDebe(string $porque): self
    {
        return new self(0.0, 0, $porque);
    }

    public static function manual(string $porque): self
    {
        return new self(null, 0, $porque);
    }

    /** @return array{valor: float|null, dias: int, cuenta: string, aviso: string} */
    public function toArray(): array
    {
        return ['valor' => $this->valor, 'dias' => $this->dias, 'cuenta' => $this->cuenta, 'aviso' => $this->aviso];
    }
}
