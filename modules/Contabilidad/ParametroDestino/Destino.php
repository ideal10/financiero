<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ParametroDestino;

/**
 * Un destino de compra, o de salida de almacén, y las cuentas contables que
 * se ofrecen al escogerlo.
 */
final readonly class Destino
{
    /**
     * @param  list<RangoCuentas>  $rangos
     */
    private function __construct(public string $nombre, public array $rangos, public bool $activo)
    {
    }

    /**
     * Sin cuentas también se guarda, como antes: se pueden agregar después.
     *
     * @param  array<string, mixed>  $entrada  nombre y rangos, una lista en JSON de {desde, hasta, fecha}
     *
     * @throws InvalidDestino
     */
    public static function fromInput(array $entrada, ListaDestinos $lista): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';

        $nombre = (string) preg_replace('/\s+/u', ' ', $texto('nombre'));
        if ($nombre === '') {
            throw new InvalidDestino('Escriba el nombre.', 'nombre');
        }
        if (mb_strlen($nombre) > $lista->largoNombre()) {
            throw new InvalidDestino("El nombre tiene más de {$lista->largoNombre()} letras.", 'nombre');
        }

        $lineas = json_decode($texto('rangos'), true);
        $rangos = [];
        foreach (is_array($lineas) ? $lineas : [] as $linea) {
            $rango = RangoCuentas::fromInput($linea, $lista->conFecha());
            if (isset($rangos[$rango->clave()])) {
                throw new InvalidDestino("Las cuentas {$rango->desde} a {$rango->hasta} están repetidas.", 'rangos');
            }
            $rangos[$rango->clave()] = $rango;
        }

        return new self($nombre, array_values($rangos), true);
    }

    /**
     * @param  iterable<object>  $rangos  sus filas de ListaDestinos::tablaRangos()
     */
    public static function fromRow(object $fila, iterable $rangos, ListaDestinos $lista): self
    {
        $leidos = [];
        foreach ($rangos as $rango) {
            $leidos[] = RangoCuentas::fromRow($rango, $lista->conFecha());
        }

        return new self(trim((string) $fila->nombre), $leidos, $fila->estado === 'S');
    }

    /**
     * @return list<string>
     */
    public function claves(): array
    {
        return array_map(static fn (RangoCuentas $rango): string => $rango->clave(), $this->rangos);
    }
}
