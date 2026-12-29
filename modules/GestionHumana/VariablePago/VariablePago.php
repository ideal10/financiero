<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariablePago;

use Modules\GestionHumana\Catalogo\ConceptosContables;
use Modules\GestionHumana\Catalogo\EntradaNomina;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;

/**
 * Un pago de la nómina (`ccpethumvariables`): sobre cuáles aportes cotiza, a qué
 * concepto contable va según el tipo de gasto y cuáles variables provisiona.
 */
final readonly class VariablePago
{
    /** campo => [columna, nombre] de cada marca S/N. */
    public const array MARCAS = [
        'salud' => ['psalud', 'Paga salud'],
        'pension' => ['ppension', 'Paga pensión'],
        'arl' => ['parl', 'Paga ARL'],
        'parafiscales' => ['pparafiscal', 'Paga parafiscales'],
        'provisiona' => ['provision', 'Provisiona'],
    ];

    /** campo de ConceptosContables::TIPOS => columna */
    public const array CONCEPTOS = [
        'funcionamiento' => 'funcionamiento',
        'temp_funcionamiento' => 'funtemporal',
        'inversion' => 'inversion',
        'temp_inversion' => 'invtemporal',
        'comercio' => 'gastoscomerc',
        'temp_comercio' => 'gastoscomerctemporal',
        'servicios' => 'servicios',
    ];

    /**
     * @param  array<string, bool>  $marcas  por campo de MARCAS
     * @param  array<string, string>  $conceptos  el código, por campo de CONCEPTOS; vacío si no tiene
     * @param  list<string>  $provisiones  los códigos de las variables que provisiona, en orden
     */
    public function __construct(public string $nombre, public array $marcas, public array $conceptos, public array $provisiones, public bool $activa = true)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre, las marcas en 1 o 0, los conceptos y provisiones (JSON de códigos)
     *
     * @throws InvalidParametroNomina con el primer campo que falla
     */
    public static function fromInput(array $entrada): self
    {
        $marcas = [];
        foreach (array_keys(self::MARCAS) as $campo) {
            $marcas[$campo] = EntradaNomina::texto($entrada, $campo) === '1';
        }
        $conceptos = [];
        foreach (array_keys(self::CONCEPTOS) as $campo) {
            $conceptos[$campo] = ConceptosContables::normalizar($entrada[$campo] ?? '');
        }

        $provisiones = [];
        if ($marcas['provisiona']) {
            $provisiones = array_values(array_unique(array_map(strval(...), array_filter(EntradaNomina::lista($entrada, 'provisiones'), is_scalar(...)))));
            sort($provisiones, SORT_STRING);
        }

        return new self(EntradaNomina::nombre($entrada), $marcas, $conceptos, $provisiones);
    }

    /**
     * @param  object  $fila  de `ccpethumvariables`
     * @param  list<string>  $provisiones
     */
    public static function fromRow(object $fila, array $provisiones): self
    {
        $provisiones = array_values(array_unique($provisiones));
        sort($provisiones, SORT_STRING);

        return new self(
            trim((string) $fila->nombre),
            array_map(static fn (array $marca): bool => $fila->{$marca[0]} === 'S', self::MARCAS),
            array_map(static fn (string $columna): string => ConceptosContables::normalizar($fila->{$columna}), self::CONCEPTOS),
            $provisiones,
            $fila->estado === 'S',
        );
    }

    /**
     * Sin las provisiones, que van en su tabla, ni el estado, que se cambia aparte.
     *
     * @return array<string, string>  columna => valor; un concepto vacío va en 0, como antes
     */
    public function toRow(): array
    {
        $fila = ['nombre' => $this->nombre];
        foreach (self::MARCAS as $campo => [$columna]) {
            $fila[$columna] = $this->marcas[$campo] ? 'S' : 'N';
        }
        foreach (self::CONCEPTOS as $campo => $columna) {
            $fila[$columna] = $this->conceptos[$campo] === '' ? '0' : $this->conceptos[$campo];
        }

        return $fila;
    }

    /**
     * @return array<string, string>  nombre => valor, para la auditoría
     */
    public function campos(): array
    {
        $campos = ['Nombre' => $this->nombre];
        foreach (self::MARCAS as $campo => [, $nombre]) {
            $campos[$nombre] = $this->marcas[$campo] ? 'Sí' : 'No';
        }
        foreach (array_keys(self::CONCEPTOS) as $campo) {
            $campos[ConceptosContables::TIPOS[$campo][2]] = $this->conceptos[$campo];
        }
        $campos['Variables que provisiona'] = implode(', ', $this->provisiones);

        return $campos;
    }

    /**
     * @return array<string, mixed>  como lo lee el formulario
     */
    public function toArray(): array
    {
        return ['nombre' => $this->nombre, ...$this->marcas, ...$this->conceptos, 'provisiones' => $this->provisiones, 'estado' => $this->activa ? 'S' : 'N'];
    }
}
