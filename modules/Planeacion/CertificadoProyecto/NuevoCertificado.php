<?php

declare(strict_types=1);

namespace Modules\Planeacion\CertificadoProyecto;

use DateTimeImmutable;

/**
 * Lo que se escribió para certificar una solicitud. Los recursos y sus valores
 * son los de la solicitud: aquí solo van la fecha, el objeto y la cantidad de
 * cada meta.
 */
final readonly class NuevoCertificado
{
    /** Lo que cabe en `observaciones`. */
    public const int MAXIMO_OBJETO = 900;

    /**
     * @param  array<string, float>  $cantidades  por Renglon::llaveMeta()
     *
     * @throws InvalidCertificadoProyecto
     */
    public function __construct(
        public int $solicitud,
        public string $fecha,
        public string $objeto,
        public array $cantidades = [],
    ) {
        if ($solicitud <= 0) {
            throw new InvalidCertificadoProyecto('Elija la solicitud de proyecto.', 'solicitud');
        }
        self::revisarFechaYObjeto($fecha, $objeto);
    }

    /**
     * @param  array<array-key, mixed>  $input  solicitud, fecha, objeto y cantidades (llave => cantidad)
     *
     * @throws InvalidCertificadoProyecto
     */
    public static function fromInput(array $input): self
    {
        $texto = static fn (string $campo): string => is_scalar($input[$campo] ?? null) ? trim((string) $input[$campo]) : '';
        $cantidades = [];
        foreach (is_array($input['cantidades'] ?? null) ? $input['cantidades'] : [] as $llave => $cantidad) {
            $cantidad = is_scalar($cantidad) ? str_replace(',', '', trim((string) $cantidad)) : '';
            $cantidades[(string) $llave] = is_numeric($cantidad) ? (float) $cantidad : 0.0;
        }

        return new self((int) $texto('solicitud'), $texto('fecha'), $texto('objeto'), $cantidades);
    }

    /**
     * @throws InvalidCertificadoProyecto
     */
    public static function revisarFechaYObjeto(string $fecha, string $objeto): void
    {
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($dia === false || $dia->format('Y-m-d') !== $fecha) {
            throw new InvalidCertificadoProyecto('Escriba la fecha del certificado.', 'fecha');
        }
        if ($objeto === '') {
            throw new InvalidCertificadoProyecto('Escriba el objeto.', 'objeto');
        }
        if (mb_strlen($objeto) > self::MAXIMO_OBJETO) {
            throw new InvalidCertificadoProyecto('El objeto no puede pasar de '.self::MAXIMO_OBJETO.' caracteres.', 'objeto');
        }
    }

    public function vigencia(): string
    {
        return substr($this->fecha, 0, 4);
    }
}
