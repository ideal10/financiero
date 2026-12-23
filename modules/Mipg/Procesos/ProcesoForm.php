<?php

declare(strict_types=1);

namespace Modules\Mipg\Procesos;

use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;

/**
 * A process as AMS sends it, already checked.
 */
final readonly class ProcesoForm
{
    /** What the screen of this application let users type. */
    public const int PREFIX_LENGTH = 3;

    /** `dominios` PROCESOS_CALIDAD; 5 and 6 are the inputs and outputs of the process map. */
    private const array CLASSIFICATIONS = ['1', '2', '3', '4', '5', '6'];

    private function __construct(
        public string $amsId,
        public string $name,
        public string $classification,
        public string $prefix,
        public bool $isActive,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  `ams_id`, `name`, `classification`, `prefix`, `is_active`
     *
     * @throws InvalidParametroMipg
     */
    public static function fromInput(array $input): self
    {
        $form = new self(
            self::text($input, 'ams_id'),
            (string) preg_replace('/\s+/u', ' ', self::text($input, 'name')),
            self::text($input, 'classification'),
            mb_strtoupper(self::text($input, 'prefix')),
            is_bool($input['is_active'] ?? null) ? $input['is_active'] : throw new InvalidParametroMipg('Falta el estado.'),
        );

        self::assertAmsId($form->amsId);
        EscrituraParametro::assertName($form->name);
        if (! mb_check_encoding($form->name, 'UTF-8') || mb_convert_encoding(mb_convert_encoding($form->name, 'Windows-1252', 'UTF-8'), 'UTF-8', 'Windows-1252') !== $form->name) {
            throw new InvalidParametroMipg('El nombre tiene caracteres que Ideal 10 no puede guardar.');
        }
        if (! in_array($form->classification, self::CLASSIFICATIONS, true)) {
            throw new InvalidParametroMipg('La clasificación no existe.');
        }
        if (preg_match('/^[A-Z0-9]+$/', $form->prefix) !== 1) {
            throw new InvalidParametroMipg('El prefijo solo lleva letras y números.');
        }

        return $form;
    }

    /**
     * @throws InvalidParametroMipg
     */
    public static function assertAmsId(string $amsId): void
    {
        if (preg_match('/^[0-9a-z]{26}$/i', $amsId) !== 1) {
            throw new InvalidParametroMipg('Falta el identificador del proceso en AMS.');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }
}
