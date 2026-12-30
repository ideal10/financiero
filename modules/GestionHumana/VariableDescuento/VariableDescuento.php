<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariableDescuento;

use DateTimeImmutable;
use Modules\GestionHumana\Catalogo\EntradaNomina;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;

/**
 * Un descuento que se le hace al empleado para pagarle a un tercero: libranza,
 * embargo, sindicato (`humvariablesretenciones`), con las cuentas contables en que
 * se registra (`humvariablesretenciones_det`).
 */
final readonly class VariableDescuento
{
    public const array NATURALEZAS = ['D' => 'Débito', 'C' => 'Crédito'];

    /** Los títulos de cuentasTexto(). */
    public const array COLUMNAS = ['Desde', 'Cuenta', 'Tipo'];

    /** Lo que guardó la página anterior cuando no se escribía la fecha. */
    private const string SIN_FECHA = '0000-00-00';

    /**
     * @param  list<array{fecha: string, cuenta: string, naturaleza: string}>  $cuentas  la fecha va vacía si no se guardó
     */
    public function __construct(public string $nombre, public string $beneficiario, public array $cuentas, public bool $activa = true, public ClaseDescuento $clase = ClaseDescuento::SinDefinir)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre, clase, beneficiario y cuentas (JSON)
     *
     * @throws InvalidParametroNomina con el primer campo que falla
     */
    public static function fromInput(array $entrada): self
    {
        $nombre = EntradaNomina::nombre($entrada);
        $clase = ClaseDescuento::tryFrom(EntradaNomina::texto($entrada, 'clase')) ?? ClaseDescuento::SinDefinir;
        if ($clase === ClaseDescuento::SinDefinir) {
            throw new InvalidParametroNomina('Escoja si es una libranza, un embargo u otro descuento.', 'clase');
        }
        $beneficiario = EntradaNomina::texto($entrada, 'beneficiario');
        if ($beneficiario === '') {
            throw new InvalidParametroNomina('Escoja el tercero al que se le paga.', 'beneficiario');
        }

        $cuentas = [];
        foreach (EntradaNomina::lista($entrada, 'cuentas') as $linea) {
            $linea = is_array($linea) ? $linea : [];
            $cuenta = ['fecha' => EntradaNomina::texto($linea, 'fecha'), 'cuenta' => EntradaNomina::texto($linea, 'cuenta'), 'naturaleza' => EntradaNomina::texto($linea, 'naturaleza')];
            if ($cuenta['cuenta'] === '') {
                throw new InvalidParametroNomina('Escoja la cuenta contable de cada fila.', 'cuentas');
            }
            if (! isset(self::NATURALEZAS[$cuenta['naturaleza']])) {
                throw new InvalidParametroNomina("Cuenta {$cuenta['cuenta']}: escoja si es débito o crédito.", 'cuentas');
            }
            if ($cuenta['fecha'] !== '' && ! self::isFecha($cuenta['fecha'])) {
                throw new InvalidParametroNomina("Cuenta {$cuenta['cuenta']}: la fecha no es válida.", 'cuentas');
            }
            if (isset($cuentas[self::clave($cuenta)])) {
                throw new InvalidParametroNomina("La cuenta {$cuenta['cuenta']} está repetida con la misma fecha y el mismo tipo.", 'cuentas');
            }
            $cuentas[self::clave($cuenta)] = $cuenta;
        }
        if (! in_array('C', array_column($cuentas, 'naturaleza'), true)) {
            throw new InvalidParametroNomina('Agregue al menos una cuenta crédito: con ella se contabiliza el descuento.', 'cuentas');
        }

        return new self($nombre, $beneficiario, array_values($cuentas), clase: $clase);
    }

    /**
     * @param  object  $fila  de `humvariablesretenciones`
     * @param  iterable<object>  $detalle  de `humvariablesretenciones_det`
     */
    public static function fromRow(object $fila, iterable $detalle): self
    {
        $cuentas = [];
        foreach ($detalle as $linea) {
            $cuentas[] = self::cuentaFromRow($linea);
        }

        return new self(trim((string) $fila->nombre), trim((string) $fila->beneficiario), $cuentas, $fila->estado === 'S', ClaseDescuento::tryFrom((string) $fila->clase) ?? ClaseDescuento::SinDefinir);
    }

    /**
     * @return array{fecha: string, cuenta: string, naturaleza: string}
     */
    public static function cuentaFromRow(object $linea): array
    {
        return [
            'fecha' => (string) $linea->fechainicial === self::SIN_FECHA ? '' : (string) $linea->fechainicial,
            'cuenta' => trim((string) $linea->cuenta),
            'naturaleza' => $linea->credito === 'S' ? 'C' : 'D',
        ];
    }

    /**
     * Lo que distingue una fila de otra: la misma cuenta puede estar en dos fechas.
     *
     * @param  array{fecha: string, cuenta: string, naturaleza: string}  $cuenta
     */
    public static function clave(array $cuenta): string
    {
        return "{$cuenta['fecha']}|{$cuenta['cuenta']}|{$cuenta['naturaleza']}";
    }

    private static function isFecha(string $texto): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);

        return $fecha !== false && $fecha->format('Y-m-d') === $texto;
    }

    /**
     * @return list<string>  clave() de cada cuenta, ordenadas
     */
    public function claves(): array
    {
        $claves = array_map(self::clave(...), $this->cuentas);
        sort($claves);

        return $claves;
    }

    /**
     * @return array<string, string>  columna => valor, sin el estado, que se cambia aparte
     */
    public function toRow(): array
    {
        return ['nombre' => $this->nombre, 'clase' => $this->clase->value, 'beneficiario' => $this->beneficiario];
    }

    /**
     * @return array<string, string>  nombre => valor, para la auditoría
     */
    public function campos(): array
    {
        return ['Nombre' => $this->nombre, 'Clase' => $this->clase->nombre(), 'Tercero' => $this->beneficiario];
    }

    /**
     * @return list<list<string>>  las cuentas, para la auditoría
     */
    public function cuentasTexto(): array
    {
        return array_map(static fn (array $cuenta): array => [$cuenta['fecha'] ?: 'Sin fecha', $cuenta['cuenta'], self::NATURALEZAS[$cuenta['naturaleza']]], $this->cuentas);
    }
}
