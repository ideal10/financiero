<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

/**
 * Por qué existe un parámetro o un cálculo de nómina, y las normas que lo dicen.
 */
final readonly class Norma
{
    /**
     * @param  bool  $cambiaCadaAnio  si cada vigencia tiene su propia norma: en las que falta, la ventana lo dice
     * @param  list<Cita>  $citas
     */
    public function __construct(
        public string $titulo,
        public string $porque,
        public bool $cambiaCadaAnio,
        public array $citas,
    ) {
    }

    /**
     * Como la lee assets/js/Components/norma_consulta.js.
     *
     * @return array{titulo: string, porque: string, cambia_cada_anio: bool, citas: list<array{norma: string, articulo: string, enlace: string, dice: string, vigencia: int|null}>}
     */
    public function toArray(): array
    {
        return [
            'titulo' => $this->titulo,
            'porque' => $this->porque,
            'cambia_cada_anio' => $this->cambiaCadaAnio,
            'citas' => array_map(static fn (Cita $cita): array => $cita->toArray(), $this->citas),
        ];
    }
}
