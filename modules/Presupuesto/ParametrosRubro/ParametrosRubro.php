<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ParametrosRubro;

/**
 * La configuración de rubros de la entidad: si maneja los proyectos hasta la
 * meta (`configbasica.meta`) y qué partes lleva el código de cada clase de
 * rubro (`ccpet_parametros_rubro`), en el orden en que
 * Modules\Presupuesto\Modificaciones\CatalogoRubros las escribe.
 */
final readonly class ParametrosRubro
{
    /** Las clases de rubro (`ccpet_parametros_rubro.tipo`) y su título. */
    public const array CLASES = ['ingreso' => 'Ingresos', 'funcionamiento' => 'Funcionamiento', 'inversion' => 'Inversión'];

    /** Las partes que puede llevar el código de cada clase, en orden. */
    public const array PARTES = [
        'ingreso' => self::PARTES_CUENTA,
        'funcionamiento' => self::PARTES_CUENTA,
        'inversion' => [
            'indicador' => 'Indicador',
            'subprograma' => 'Subprograma',
            'bpin' => 'BPIN',
            'meta' => 'Meta',
            'fuente' => 'Fuente',
            'dependencia' => 'Dependencia',
            'vigencia' => 'Vigencia del gasto',
            'medio_pago' => 'Medio de pago',
        ],
    ];

    /** Todas las columnas de partes de `ccpet_parametros_rubro`. */
    public const array COLUMNAS = ['cuenta', 'fuente', 'dependencia', 'vigencia', 'medio_pago', 'indicador', 'bpin', 'meta', 'subprograma'];

    private const array PARTES_CUENTA = [
        'cuenta' => 'Cuenta presupuestal',
        'fuente' => 'Fuente',
        'dependencia' => 'Dependencia',
        'vigencia' => 'Vigencia del gasto',
        'medio_pago' => 'Medio de pago',
    ];

    /**
     * @param  array<string, array<string, bool>>  $clases  clase => parte => si la lleva, con las partes de PARTES
     */
    public function __construct(public bool $usaMeta, public array $clases)
    {
    }

    /**
     * Lo que envía la pantalla: `usa_meta` y `clases[clase][parte]`, cada uno
     * 0 o 1. Todos son obligatorios: uno que falte apagaría la parte sin que
     * nadie lo pidiera.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidParametrosRubro
     */
    public static function fromInput(array $input): self
    {
        $clases = [];
        foreach (self::PARTES as $clase => $partes) {
            foreach (array_keys($partes) as $parte) {
                $clases[$clase][$parte] = self::marcado($input['clases'][$clase][$parte] ?? null);
            }
        }
        $parametros = new self(self::marcado($input['usa_meta'] ?? null), $clases);
        $parametros->validar();

        return $parametros;
    }

    /**
     * Para la pantalla.
     *
     * @return array{usa_meta: bool, clases: array<string, array<string, bool>>}
     */
    public function toArray(): array
    {
        return ['usa_meta' => $this->usaMeta, 'clases' => $this->clases];
    }

    /**
     * Para la auditoría: etiqueta => Sí / No.
     *
     * @return array<string, string>
     */
    public function campos(): array
    {
        $campos = ['Proyectos hasta la meta' => $this->usaMeta ? 'Sí' : 'No'];
        foreach (self::PARTES as $clase => $partes) {
            foreach ($partes as $parte => $titulo) {
                $campos[self::CLASES[$clase].': '.$titulo] = $this->clases[$clase][$parte] ? 'Sí' : 'No';
            }
        }

        return $campos;
    }

    /**
     * Un código que no dice de qué cuenta o de qué proyecto es no identifica
     * el rubro, y el subprograma se escribe dentro del indicador.
     *
     * @throws InvalidParametrosRubro
     */
    private function validar(): void
    {
        foreach (['ingreso', 'funcionamiento'] as $clase) {
            if (! $this->clases[$clase]['cuenta']) {
                throw new InvalidParametrosRubro('El rubro de '.mb_strtolower(self::CLASES[$clase]).' debe llevar la cuenta presupuestal.');
            }
        }
        $inversion = $this->clases['inversion'];
        if (! $inversion['indicador'] && ! $inversion['bpin']) {
            throw new InvalidParametrosRubro('El rubro de inversión debe llevar el indicador o el BPIN.');
        }
        if ($inversion['subprograma'] && ! $inversion['indicador']) {
            throw new InvalidParametrosRubro('El subprograma va dentro del indicador: active el indicador o quite el subprograma.');
        }
    }

    /**
     * @throws InvalidParametrosRubro
     */
    private static function marcado(mixed $valor): bool
    {
        return match ($valor) {
            '1', 1, true => true,
            '0', 0, false => false,
            default => throw new InvalidParametrosRubro('La configuración llegó incompleta. Recargue la página e inténtelo de nuevo.'),
        };
    }
}
