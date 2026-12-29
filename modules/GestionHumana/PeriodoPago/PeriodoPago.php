<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PeriodoPago;

use Modules\GestionHumana\Catalogo\EntradaNomina;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;

/**
 * Cada cuántos días se paga un contrato (`humperiodos`): "Quincenal", 15 días.
 */
final readonly class PeriodoPago
{
    /** Los del mes de nómina. */
    public const int MAXIMO_DIAS = 30;

    /** `humperiodos.nombre` */
    private const int LARGO_NOMBRE = 30;

    private function __construct(public string $nombre, public int $dias, public bool $activo)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre y dias
     *
     * @throws InvalidParametroNomina
     */
    public static function fromInput(array $entrada): self
    {
        $nombre = EntradaNomina::nombre($entrada, self::LARGO_NOMBRE);
        $dias = EntradaNomina::texto($entrada, 'dias');
        if (preg_match('/^\d{1,2}$/D', $dias) !== 1 || (int) $dias < 1 || (int) $dias > self::MAXIMO_DIAS) {
            throw new InvalidParametroNomina('Días: escriba un número entero de 1 a '.self::MAXIMO_DIAS.'.', 'dias');
        }

        return new self($nombre, (int) $dias, true);
    }

    public static function fromRow(object $fila): self
    {
        return new self((string) $fila->nombre, (int) $fila->dias, $fila->estado === 'S');
    }

    /**
     * @return array{nombre: string, dias: int}  por columna
     */
    public function toRow(): array
    {
        return ['nombre' => $this->nombre, 'dias' => $this->dias];
    }

    /**
     * @return array<string, string>  por nombre, para la auditoría
     */
    public function campos(): array
    {
        return ['Nombre' => $this->nombre, 'Días' => (string) $this->dias];
    }

    /**
     * @return array{nombre: string, dias: string, estado: string}
     */
    public function toArray(): array
    {
        return ['nombre' => $this->nombre, 'dias' => (string) $this->dias, 'estado' => $this->activo ? 'S' : 'N'];
    }
}
