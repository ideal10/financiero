<?php

declare(strict_types=1);

namespace Modules\Mipg\CargosAdministrativos;

use App\LegacyText;
use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;

/**
 * An administrative position as the form sends it. The name is cleaned as
 * mipg-cargosAdmCrear.php did (without accents).
 */
final readonly class CargoForm
{
    /** `planaccargos.tipo`, value => label. */
    public const array TYPES = [
        '0' => 'NINGUNO',
        '1.02' => '1.02 - DIRECTIVO',
        '1.08' => '1.08 - PROFESIONAL',
        '1.10' => '1.10 - TÉCNICO',
        '1.12' => '1.12 - ASISTENCIAL',
    ];

    /** `planaccargos.grado`: 0 is none. */
    public const int LAST_GRADE = 5;

    /**
     * @param  int  $boss  the position it reports to; 0 for none
     * @param  int  $level  the salary level (`humnivelsalarial`)
     * @param  list<int>  $requirements
     */
    public function __construct(
        public string $name,
        public int $boss,
        public int $dependency,
        public int $level,
        public string $type = '0',
        public int $grade = 0,
        public array $requirements = [],
    ) {
        EscrituraParametro::assertName($name);
        if ($dependency === 0) {
            throw new InvalidParametroMipg('Falta la dependencia.');
        }
        if ($level === 0) {
            throw new InvalidParametroMipg('Falta el nivel salarial.');
        }
        if (! isset(self::TYPES[$type])) {
            throw new InvalidParametroMipg('El tipo de cargo no es válido.');
        }
        if ($grade < 0 || $grade > self::LAST_GRADE) {
            throw new InvalidParametroMipg('El grado no es válido.');
        }
    }

    /**
     * Reads nombre, jefe, dependencia, nivel, tipo, grado and requisitos (a
     * JSON list of ids).
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidParametroMipg
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $requirements = json_decode($text('requisitos'), true);

        return new self(
            LegacyText::withoutAccents(LegacyText::clean($text('nombre'))),
            (int) $text('jefe'),
            (int) $text('dependencia'),
            (int) $text('nivel'),
            $text('tipo') === '' ? '0' : $text('tipo'),
            (int) $text('grado'),
            array_values(array_unique(array_map(intval(...), array_filter(is_array($requirements) ? $requirements : [], is_scalar(...))))),
        );
    }

    /**
     * @return array<int, string> value => label
     */
    public static function grades(): array
    {
        $grades = [0 => 'NINGUNO'];
        for ($grade = 1; $grade <= self::LAST_GRADE; $grade++) {
            $grades[$grade] = "GRADO {$grade}";
        }

        return $grades;
    }
}
