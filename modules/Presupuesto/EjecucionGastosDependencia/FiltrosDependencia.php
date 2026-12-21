<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

use DateTimeImmutable;

/**
 * Los filtros de la ejecución de gastos por dependencia, los mismos de la
 * pantalla legacy (EjecucionGastosPttoController): el rango de fechas, las
 * secciones presupuestales de la red (bases), las dependencias, las
 * vigencias del gasto, el medio de pago (CSF o SSF), los tipos de gasto (el
 * inicio de la cuenta: 2.1, 2.2, 2.3, 2.4), los niveles del programático
 * (solo con inversión), las fuentes, los clasificadores y el rango de
 * rubros. Una lista vacía es "todos".
 */
final readonly class FiltrosDependencia
{
    public const string INVERSION = '2.3';

    private const array LISTAS = [
        'secciones' => '/^[\w.\-]{1,20}$/u',
        'dependencias' => '/^[\w.\-]{1,20}$/u',
        'vigencias_gasto' => '/^[\w.\-]{1,20}$/u',
        'tipos' => '/^\d+(\.\d+)*$/',
        'sectores' => '/^\d{1,2}$/',
        'programas' => '/^\d{1,4}$/',
        'productos' => '/^\d{1,7}$/',
        'indicadores' => '/^\d{1,20}$/',
        'metas' => '/^[\w.\-]{1,30}$/u',
        'fuentes' => '/^[\w.\-]{1,30}$/u',
        'clasificadores' => '/^\d{1,10}$/',
    ];

    /**
     * @param  list<string>  $secciones  las bases de la red (`redglobal`), por código
     * @param  list<string>  $dependencias  las secciones presupuestales (`pptoseccion_presupuestal`)
     * @param  list<string>  $vigenciasGasto
     * @param  list<string>  $tipos
     * @param  list<string>  $sectores
     * @param  list<string>  $programas
     * @param  list<string>  $productos
     * @param  list<string>  $indicadores
     * @param  list<string>  $metas
     * @param  list<string>  $fuentes
     * @param  list<string>  $clasificadores
     */
    public function __construct(
        public string $fechaInicial,
        public string $fechaFinal,
        public array $secciones = [],
        public array $dependencias = [],
        public array $vigenciasGasto = [],
        public string $medioPago = '',
        public array $tipos = [],
        public array $sectores = [],
        public array $programas = [],
        public array $productos = [],
        public array $indicadores = [],
        public array $metas = [],
        public array $fuentes = [],
        public array $clasificadores = [],
        public string $cuentaInicial = '',
        public string $cuentaFinal = '',
    ) {
    }

    /**
     * Los filtros del formulario (fechas `dd/mm/aaaa` o `aaaa-mm-dd`, listas
     * como arreglos). La legacy los recibía en JSON con cada código entre
     * comillas simples (`'16'`) y los pegaba al SQL; aquí llegan sin
     * comillas y se validan.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidEjecucionDependencia
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (string $clave): string => is_scalar($entrada[$clave] ?? null) ? trim((string) $entrada[$clave]) : '';
        $errores = [];
        $fechaInicial = self::fecha($texto('fecha_inicial'));
        $fechaFinal = self::fecha($texto('fecha_final'));
        if ($fechaInicial === null) {
            $errores['fecha_inicial'][] = 'Escriba la fecha inicial.';
        }
        if ($fechaFinal === null) {
            $errores['fecha_final'][] = 'Escriba la fecha final.';
        }
        if ($fechaInicial !== null && $fechaFinal !== null && $fechaInicial > $fechaFinal) {
            $errores['fecha_final'][] = 'La fecha final no puede ser anterior a la inicial.';
        }
        $medioPago = strtoupper($texto('medio_pago'));
        if (! in_array($medioPago, ['', 'CSF', 'SSF'], true)) {
            $errores['medio_pago'][] = 'El medio de pago es CSF o SSF.';
        }
        $rango = ['cuenta_inicial' => $texto('cuenta_inicial'), 'cuenta_final' => $texto('cuenta_final')];
        foreach ($rango as $campo => $valor) {
            if ($valor !== '' && preg_match('/^[\w.\-]{1,60}$/u', $valor) !== 1) {
                $errores[$campo][] = 'El rubro no es válido.';
            }
        }
        $listas = [];
        foreach (self::LISTAS as $campo => $patron) {
            $listas[$campo] = [];
            foreach (is_array($entrada[$campo] ?? null) ? $entrada[$campo] : [] as $valor) {
                $valor = is_scalar($valor) ? trim((string) $valor) : '';
                if ($valor === '') {
                    continue;
                }
                if (preg_match($patron, $valor) !== 1) {
                    $errores[$campo] = ['Uno de los valores elegidos no es válido.'];

                    continue;
                }
                $listas[$campo][] = $valor;
            }
            $listas[$campo] = array_values(array_unique($listas[$campo]));
        }
        if ($errores !== []) {
            throw new InvalidEjecucionDependencia('Revise los filtros.', $errores);
        }

        return new self(
            (string) $fechaInicial,
            (string) $fechaFinal,
            $listas['secciones'],
            $listas['dependencias'],
            $listas['vigencias_gasto'],
            $medioPago,
            $listas['tipos'],
            $listas['sectores'],
            $listas['programas'],
            $listas['productos'],
            $listas['indicadores'],
            $listas['metas'],
            $listas['fuentes'],
            $listas['clasificadores'],
            $rango['cuenta_inicial'],
            $rango['cuenta_final'],
        );
    }

    /**
     * Las vigencias del presupuesto inicial: los años de las dos fechas.
     *
     * @return list<string>
     */
    public function vigencias(): array
    {
        return array_values(array_unique([substr($this->fechaInicial, 0, 4), substr($this->fechaFinal, 0, 4)]));
    }

    /**
     * El periodo "anterior" del Excel detallado: del 1 de enero del año de
     * la fecha inicial al día antes de ella. Null si la fecha inicial es el
     * 1 de enero (la legacy leía un rango vacío).
     *
     * @return array{0: string, 1: string}|null
     */
    public function anterior(): ?array
    {
        $desde = substr($this->fechaInicial, 0, 4).'-01-01';
        $hasta = (new DateTimeImmutable($this->fechaInicial))->modify('-1 day')->format('Y-m-d');

        return $hasta < $desde ? null : [$desde, $hasta];
    }

    /**
     * Como filtrarCuentas() de la legacy: sin tipos, o con alguno distinto
     * de 2.3, se lee funcionamiento.
     */
    public function leeFuncionamiento(): bool
    {
        return $this->tipos === [] || $this->tiposFuncionamiento() !== [];
    }

    /**
     * Sin tipos, o con el 2.3 entre ellos, se lee inversión.
     */
    public function leeInversion(): bool
    {
        return $this->tipos === [] || in_array(self::INVERSION, $this->tipos, true);
    }

    /**
     * Los tipos que filtran funcionamiento (`SUBSTRING(cuenta, 1, 3) IN`):
     * los elegidos sin el 2.3.
     *
     * @return list<string>
     */
    public function tiposFuncionamiento(): array
    {
        return array_values(array_filter($this->tipos, fn (string $tipo): bool => $tipo !== self::INVERSION));
    }

    /**
     * El rango de rubros de la legacy (setCuentaDatos): con los dos rubros
     * escritos, entra el código que empieza por el inicial o por el final
     * (no lo que queda entre ellos); con uno solo vacío no se filtra, porque
     * la legacy comparaba un prefijo vacío y todo pasaba.
     */
    public function enRango(string $codigo): bool
    {
        if ($this->cuentaInicial === '' || $this->cuentaFinal === '') {
            return true;
        }

        return str_starts_with($codigo, $this->cuentaInicial) || str_starts_with($codigo, $this->cuentaFinal);
    }

    /**
     * @return array{fecha_inicial: string, fecha_final: string, secciones: list<string>, dependencias: list<string>, vigencias_gasto: list<string>, medio_pago: string, tipos: list<string>, sectores: list<string>, programas: list<string>, productos: list<string>, indicadores: list<string>, metas: list<string>, fuentes: list<string>, clasificadores: list<string>, cuenta_inicial: string, cuenta_final: string}
     */
    public function toArray(): array
    {
        return [
            'fecha_inicial' => $this->fechaInicial,
            'fecha_final' => $this->fechaFinal,
            'secciones' => $this->secciones,
            'dependencias' => $this->dependencias,
            'vigencias_gasto' => $this->vigenciasGasto,
            'medio_pago' => $this->medioPago,
            'tipos' => $this->tipos,
            'sectores' => $this->sectores,
            'programas' => $this->programas,
            'productos' => $this->productos,
            'indicadores' => $this->indicadores,
            'metas' => $this->metas,
            'fuentes' => $this->fuentes,
            'clasificadores' => $this->clasificadores,
            'cuenta_inicial' => $this->cuentaInicial,
            'cuenta_final' => $this->cuentaFinal,
        ];
    }

    private static function fecha(string $valor): ?string
    {
        foreach (['!d/m/Y', '!Y-m-d'] as $formato) {
            $fecha = DateTimeImmutable::createFromFormat($formato, $valor);
            if ($fecha !== false && $fecha->format(substr($formato, 1)) === $valor) {
                return $fecha->format('Y-m-d');
            }
        }

        return null;
    }
}
