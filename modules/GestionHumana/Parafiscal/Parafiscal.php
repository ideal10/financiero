<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Parafiscal;

use Modules\GestionHumana\Catalogo\ConceptosContables;
use Modules\GestionHumana\Catalogo\EntradaNomina;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;

/**
 * Un aporte o descuento de ley (`humparafiscalesccpet`): su porcentaje y, por
 * sector, los conceptos contables a los que va (`humparafiscalesccpet_det`).
 */
final readonly class Parafiscal
{
    public const array TIPOS = ['A' => 'Aporte', 'D' => 'Descuento'];

    /** Como se guardan: los procesos los buscan por este texto. */
    public const array SECTORES = ['N/A' => 'No aplica', 'publico' => 'Público', 'privado' => 'Privado'];

    /** campo de ConceptosContables::TIPOS => [columna, si es obligatorio] */
    public const array CONCEPTOS = [
        'funcionamiento' => ['funcionamiento', true],
        'temp_funcionamiento' => ['funcionamientotemp', true],
        'inversion' => ['inversion', true],
        'temp_inversion' => ['inversiontemp', true],
        'comercio' => ['gastoscomerc', false],
        'temp_comercio' => ['gastoscomerctemp', false],
    ];

    /**
     * @param  string  $porcentaje  como número sin ceros sobrantes: 0.5222
     * @param  list<array<string, string>>  $lineas  sector y los campos de CONCEPTOS
     */
    public function __construct(public string $nombre, public string $tipo, public string $porcentaje, public array $lineas, public bool $activo = true)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre, tipo, porcentaje y lineas (JSON)
     *
     * @throws InvalidParametroNomina con el primer campo que falla
     */
    public static function fromInput(array $entrada): self
    {
        $nombre = EntradaNomina::nombre($entrada);
        $tipo = EntradaNomina::texto($entrada, 'tipo');
        if (! isset(self::TIPOS[$tipo])) {
            throw new InvalidParametroNomina('Escoja si es un aporte o un descuento.', 'tipo');
        }
        $porcentaje = EntradaNomina::texto($entrada, 'porcentaje');
        if (preg_match('/^\d{1,3}(\.\d{1,4})?$/D', $porcentaje) !== 1 || (float) $porcentaje > 100) {
            throw new InvalidParametroNomina('Escriba un porcentaje de 0 a 100, con cuatro decimales como máximo.', 'porcentaje');
        }

        $lineas = [];
        foreach (EntradaNomina::lista($entrada, 'lineas') as $linea) {
            $linea = is_array($linea) ? $linea : [];
            $sector = EntradaNomina::texto($linea, 'sector');
            if (! isset(self::SECTORES[$sector])) {
                throw new InvalidParametroNomina('Escoja el sector de cada fila.', 'lineas');
            }
            if (isset($lineas[$sector])) {
                throw new InvalidParametroNomina('El sector '.self::SECTORES[$sector].' está repetido: la nómina solo usa la primera fila de cada uno.', 'lineas');
            }
            $lineas[$sector] = ['sector' => $sector];
            foreach (self::CONCEPTOS as $campo => [, $obligatorio]) {
                $concepto = ConceptosContables::normalizar($linea[$campo] ?? '');
                if ($obligatorio && $concepto === '') {
                    throw new InvalidParametroNomina(self::SECTORES[$sector].': escoja el concepto de '.ConceptosContables::TIPOS[$campo][2].'.', 'lineas');
                }
                $lineas[$sector][$campo] = $concepto;
            }
        }
        if ($lineas === []) {
            throw new InvalidParametroNomina('Agregue al menos una fila de conceptos contables.', 'lineas');
        }

        return new self($nombre, $tipo, self::numero($porcentaje), array_values($lineas));
    }

    /**
     * @param  object  $fila  de `humparafiscalesccpet`
     * @param  iterable<object>  $detalle  de `humparafiscalesccpet_det`, por `id_det`
     */
    public static function fromRow(object $fila, iterable $detalle): self
    {
        $lineas = [];
        foreach ($detalle as $linea) {
            $lineas[] = ['sector' => (string) $linea->sector, ...array_map(static fn (array $concepto): string => ConceptosContables::normalizar($linea->{$concepto[0]}), self::CONCEPTOS)];
        }

        return new self(trim((string) $fila->nombre), (string) $fila->tipo, self::numero((string) $fila->porcentaje), $lineas, $fila->estado === 'S');
    }

    /**
     * @return array<string, string>  columna => valor, sin el estado, que se cambia aparte
     */
    public function toRow(): array
    {
        return ['nombre' => $this->nombre, 'tipo' => $this->tipo, 'porcentaje' => $this->porcentaje];
    }

    /**
     * @return list<array<string, string>>  columna => valor de cada fila del detalle
     */
    public function detalle(): array
    {
        return array_map(static function (array $linea): array {
            $fila = ['sector' => $linea['sector']];
            foreach (self::CONCEPTOS as $campo => [$columna]) {
                $fila[$columna] = $linea[$campo];
            }

            return $fila;
        }, $this->lineas);
    }

    /**
     * @return array<string, string>  nombre => valor, para la auditoría
     */
    public function campos(): array
    {
        return ['Nombre' => $this->nombre, 'Tipo' => self::TIPOS[$this->tipo] ?? $this->tipo, 'Porcentaje' => $this->porcentaje.' %'];
    }

    /**
     * @return list<string>  los títulos de lineasTexto()
     */
    public static function columnas(): array
    {
        return ['Sector', ...array_map(static fn (string $campo): string => ConceptosContables::TIPOS[$campo][2], array_keys(self::CONCEPTOS))];
    }

    /**
     * @return list<list<string>>  las filas, para la auditoría
     */
    public function lineasTexto(): array
    {
        return array_map(array_values(...), $this->lineas);
    }

    /**
     * @return array<string, mixed>  como lo lee el formulario
     */
    public function toArray(): array
    {
        return ['nombre' => $this->nombre, 'tipo' => $this->tipo, 'porcentaje' => $this->porcentaje, 'lineas' => $this->lineas, 'estado' => $this->activo ? 'S' : 'N'];
    }

    private static function numero(string $texto): string
    {
        return (string) (float) $texto;
    }
}
