<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use DateTimeImmutable;

/**
 * El tipo de contrato y la fecha de terminación que corresponden a un tipo de
 * vinculación: solo el trabajador oficial escoge entre indefinido y fijo.
 */
final readonly class DuracionContrato
{
    private function __construct(public TipoContrato $tipo, public ?string $terminacion)
    {
    }

    /**
     * @param  int  $tipo  el que se escogió; solo cuenta si la vinculación deja escoger
     * @param  string  $ingreso  AAAA-MM-DD
     * @param  string  $terminacion  AAAA-MM-DD, o vacía
     * @param  int|null  $guardado  hum_contratos.tipo de un contrato que ya existe. Sin contrato
     *                              de trabajo se deja como está, para no perder el dato anterior
     *
     * @throws InvalidContrato
     */
    public static function leer(TipoVinculacion $vinculacion, int $tipo, string $ingreso, string $terminacion, ?int $guardado = null): self
    {
        if ($vinculacion === TipoVinculacion::PorDefinir) {
            throw new InvalidContrato('Escoja el tipo de vinculación.');
        }
        $posibles = $vinculacion->contratos();
        if ($posibles === [TipoContrato::NoAplica]) {
            $anterior = TipoContrato::tryFrom($guardado ?? 0) ?? TipoContrato::NoAplica;

            return new self($anterior === TipoContrato::Aprendizaje ? TipoContrato::NoAplica : $anterior, self::fecha($ingreso, $terminacion));
        }

        $contrato = count($posibles) === 1 ? $posibles[0] : TipoContrato::tryFrom($tipo);
        if (! in_array($contrato, $posibles, true)) {
            throw new InvalidContrato('Un trabajador oficial tiene contrato de trabajo: abra el contrato y escoja si es indefinido o fijo.');
        }
        $maximo = $contrato->maximoAnios();
        if ($maximo === null) {
            return new self($contrato, null);
        }
        $fecha = self::fecha($ingreso, $terminacion) ?? throw new InvalidContrato('El contrato es a término fijo: abra el contrato y escriba la fecha de terminación.');
        if (new DateTimeImmutable($fecha) > (new DateTimeImmutable($ingreso))->modify("+$maximo years")) {
            throw new InvalidContrato("El contrato no puede durar más de $maximo años.");
        }

        return new self($contrato, $fecha);
    }

    private static function fecha(string $ingreso, string $terminacion): ?string
    {
        if ($terminacion === '' || str_starts_with($terminacion, '0000')) {
            return null;
        }
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $terminacion);
        if ($fecha === false || $fecha->format('Y-m-d') !== $terminacion) {
            throw new InvalidContrato('La fecha de terminación no es válida.');
        }
        if ($terminacion < $ingreso) {
            throw new InvalidContrato('La fecha de terminación no puede ser menor a la de ingreso.');
        }

        return $terminacion;
    }
}
