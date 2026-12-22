<?php

declare(strict_types=1);

namespace Modules\Mipg\TiposTarea;

use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;
use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;

/**
 * A type of task as the form sends it. As in plan-tipotareasas.php, a type
 * that asks for no answer has no days to give one.
 */
final readonly class TipoTareaForm
{
    /** How the days count (`tdias`), code => label. */
    public const array DAY_TYPES = ['H' => 'Hábiles', 'C' => 'Calendario', 'N' => 'Sin límite'];

    private const int DESCRIPTION_LENGTH = 100;

    private const int MAX_DAYS = 3650;

    /**
     * @param  string  $dayType  a key of DAY_TYPES
     * @param  string  $classification  a key of RadicacionCatalog::CLASSIFICATIONS
     */
    private function __construct(
        public string $name,
        public string $description,
        public bool $needsAnswer,
        public int $days,
        public string $dayType,
        public bool $needsFile,
        public string $classification,
        public bool $active,
    ) {
    }

    /**
     * Reads nombre, descripcion, responde, dias, tipo_dias, adjunto, clase
     * and activo.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidParametroMipg
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        EscrituraParametro::assertName($text('nombre'));
        if ($text('descripcion') === '') {
            throw new InvalidParametroMipg('Falta la descripción.');
        }
        if (mb_strlen($text('descripcion')) > self::DESCRIPTION_LENGTH) {
            throw new InvalidParametroMipg('La descripción no puede tener más de '.self::DESCRIPTION_LENGTH.' caracteres.');
        }
        if (! isset(RadicacionCatalog::CLASSIFICATIONS[$text('clase')])) {
            throw new InvalidParametroMipg('La clase de PQRSDF no es válida.');
        }

        $needsAnswer = $text('responde') === '1';
        $dayType = $needsAnswer ? $text('tipo_dias') : 'N';
        if (! isset(self::DAY_TYPES[$dayType])) {
            throw new InvalidParametroMipg('Falta cómo se cuentan los días.');
        }
        $days = $dayType === 'N' ? '0' : $text('dias');
        if (! ctype_digit($days) || (int) $days > self::MAX_DAYS || ($dayType !== 'N' && (int) $days === 0)) {
            throw new InvalidParametroMipg('Los días para responder deben ser un número entre 1 y '.self::MAX_DAYS.'.');
        }

        return new self(
            $text('nombre'),
            $text('descripcion'),
            $needsAnswer,
            (int) $days,
            $dayType,
            $text('adjunto') === '1',
            $text('clase'),
            $text('activo') === '1',
        );
    }
}
