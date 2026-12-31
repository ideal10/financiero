<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

use Modules\Contabilidad\EntradaParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * Un concepto contable (`conceptoscontables`) con sus cuentas.
 */
final readonly class Concepto
{
    private const int LARGO_NOMBRE = 200;

    /**
     * @param  int  $porcentaje  la tarifa, en los de IVA
     * @param  list<LineaConcepto>  $lineas
     */
    public function __construct(public string $nombre, public int $porcentaje, public array $lineas)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre, porcentaje y filas, una lista en JSON de {linea, fecha, lado, cuenta, centro, destino, asociada}
     *
     * @throws InvalidParametro
     */
    public static function fromInput(array $entrada, TipoConcepto $tipo): self
    {
        $campos = new EntradaParametro($entrada);
        $nombre = $tipo->normalizar($campos->nombre(self::LARGO_NOMBRE));
        $porcentaje = $tipo->conPorcentaje() ? $campos->texto('porcentaje') : '0';
        if (! ctype_digit($porcentaje) || (int) $porcentaje > 100) {
            throw new InvalidParametro('El porcentaje es un número entero de 0 a 100.', 'porcentaje');
        }

        return new self($nombre, (int) $porcentaje, array_map(LineaConcepto::fromInput(...), $campos->filas('filas')));
    }

    /**
     * Para la auditoría.
     *
     * @return array<string, string>
     */
    public function datos(TipoConcepto $tipo): array
    {
        return ['Nombre' => $this->nombre] + ($tipo->conPorcentaje() ? ['Porcentaje' => (string) $this->porcentaje] : []);
    }

    /**
     * @return list<list<string>>
     */
    public function celdas(): array
    {
        return array_map(static fn (LineaConcepto $linea): array => $linea->celdas(), $this->lineas);
    }

    /**
     * Las cuentas que van al crédito.
     *
     * @return list<string>
     */
    public function creditos(): array
    {
        return $this->cuentasDe(LineaConcepto::CREDITO);
    }

    /**
     * @return list<string>
     */
    public function debitos(): array
    {
        return $this->cuentasDe(LineaConcepto::DEBITO);
    }

    /**
     * @return list<string>
     */
    private function cuentasDe(string $lado): array
    {
        return array_values(array_map(static fn (LineaConcepto $linea): string => $linea->cuenta, array_filter($this->lineas, static fn (LineaConcepto $linea): bool => $linea->lado === $lado)));
    }
}
