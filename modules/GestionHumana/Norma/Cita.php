<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

/**
 * Dónde se lee una norma: su nombre, el artículo, la página oficial que la
 * publica y qué dice. Con vigencia, solo rige ese año.
 */
final readonly class Cita
{
    public function __construct(
        public string $norma,
        public string $articulo,
        public string $enlace,
        public string $dice,
        public ?int $vigencia = null,
    ) {
    }

    /**
     * @return array{norma: string, articulo: string, enlace: string, dice: string, vigencia: int|null}
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
