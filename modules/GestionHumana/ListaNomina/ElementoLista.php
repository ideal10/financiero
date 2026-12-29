<?php

declare(strict_types=1);

namespace Modules\GestionHumana\ListaNomina;

use Modules\GestionHumana\Catalogo\EntradaNomina;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;

/**
 * Un renglón de una ListaNomina: 190 horas, o "Quincenal", 15 días.
 */
final readonly class ElementoLista
{
    /** `humperiodos.nombre` */
    private const int LARGO_NOMBRE = 30;

    private function __construct(private ListaNomina $lista, public string $nombre, public int $numero, public bool $activo)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  numero y, si la lista lo tiene, nombre
     *
     * @throws InvalidParametroNomina
     */
    public static function fromInput(ListaNomina $lista, array $entrada): self
    {
        $nombre = $lista->tieneNombre() ? EntradaNomina::nombre($entrada, self::LARGO_NOMBRE) : '';
        $numero = EntradaNomina::texto($entrada, 'numero');
        if (preg_match('/^\d{1,3}$/', $numero) !== 1 || (int) $numero < 1 || (int) $numero > $lista->maximo()) {
            throw new InvalidParametroNomina($lista->etiqueta().': escriba un número entero de 1 a '.$lista->maximo().'.', 'numero');
        }

        return new self($lista, $nombre, (int) $numero, true);
    }

    public static function fromRow(ListaNomina $lista, object $fila): self
    {
        return new self($lista, $lista->tieneNombre() ? (string) $fila->nombre : '', (int) $fila->{$lista->columna()}, $fila->estado === 'S');
    }

    /** Lo que lo identifica, que no se repite: el nombre o, si no tiene, el número. */
    public function titulo(): string
    {
        return $this->lista->tieneNombre() ? $this->nombre : (string) $this->numero;
    }

    /**
     * @return array<string, int|string>  por columna
     */
    public function toRow(): array
    {
        return ($this->lista->tieneNombre() ? ['nombre' => $this->nombre] : []) + [$this->lista->columna() => $this->numero];
    }

    /**
     * @return array<string, string>  por nombre, para la auditoría
     */
    public function campos(): array
    {
        return ($this->lista->tieneNombre() ? ['Nombre' => $this->nombre] : []) + [$this->lista->etiqueta() => (string) $this->numero];
    }

    /**
     * @return array{nombre: string, numero: string, estado: string}
     */
    public function toArray(): array
    {
        return ['nombre' => $this->nombre, 'numero' => (string) $this->numero, 'estado' => $this->activo ? 'S' : 'N'];
    }
}
