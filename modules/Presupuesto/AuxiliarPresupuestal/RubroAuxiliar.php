<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarPresupuestal;

use Modules\Presupuesto\Modificaciones\LineaModificacion;

/**
 * El rubro del que se pide el auxiliar: de gastos de funcionamiento (o
 * servicio de la deuda), de inversión (proyecto BPIN con su indicador y
 * meta) o de ingresos, con su fuente, dependencia, vigencia del gasto y
 * medio de pago.
 */
final readonly class RubroAuxiliar
{
    public const string GASTO = 'gasto';

    public const string INVERSION = 'inversion';

    public const string INGRESO = 'ingreso';

    /** El `tipo` de los enlaces de los reportes de ejecución. */
    private const array TIPOS_ENLACE = [
        'rubro_gasto' => self::GASTO,
        'proyecto_bpin' => self::INVERSION,
        'rubro_ingreso' => self::INGRESO,
    ];

    public function __construct(
        public string $clase,
        public string $cuenta,
        public string $fuente,
        public string $dependencia,
        public string $vigenciaGasto,
        public string $medioPago,
        public string $bpin = '',
        public string $indicador = '',
        public string $meta = '',
    ) {
    }

    /**
     * El rubro de un enlace de los reportes de ejecución
     * (EjecucionCuentasFiltro): `rubro` es cuenta-fuente-dependencia-
     * vigencia-medio[-cpc] (la cuenta con `_` en lugar de `-`) o, en
     * inversión, indicador-bpin[-meta]-fuente-dependencia-vigencia-medio. Un
     * enlace que no se puede leer da null, como la legacy, que dejaba la
     * pantalla vacía.
     */
    public static function desdeEnlace(string $rubro, string $tipo): ?self
    {
        $clase = self::TIPOS_ENLACE[$tipo] ?? null;
        $partes = explode('-', trim($rubro));
        if ($clase === null || trim($rubro) === '') {
            return null;
        }
        if ($clase === self::INVERSION) {
            if (count($partes) === 7) {
                [$indicador, $bpin, $meta, $fuente, $dependencia, $vigencia, $medio] = $partes;
            } elseif (count($partes) === 6) {
                [$indicador, $bpin, $fuente, $dependencia, $vigencia, $medio] = $partes;
                $meta = '';
            } else {
                return null;
            }

            return new self($clase, '', $fuente, $dependencia, $vigencia, strtoupper($medio), $bpin, $indicador, $meta);
        }
        if (count($partes) < 5) {
            return null;
        }

        return new self($clase, str_replace('_', '-', $partes[0]), $partes[1], $partes[2], $partes[3], strtoupper($partes[4]));
    }

    /**
     * El rubro de la URL de ccp-auxiliarGastosCuenta.php, que abrían las
     * ejecuciones de gastos e inversión: `cuenta`, `fuente`, `sec`, `vig` y
     * `medio`; en inversión, `cuenta` es indicador-bpin-fuente-dependencia-
     * vigencia-medio. La legacy dejaba elegir "Todos" (0) en la dependencia,
     * la vigencia del gasto y el medio de pago; el auxiliar pide el rubro
     * completo, y entonces da null.
     *
     * @param  array<string, mixed>  $consulta
     */
    public static function desdeAuxiliarCuenta(array $consulta): ?self
    {
        $texto = static fn (string $clave): string => is_scalar($consulta[$clave] ?? null) ? trim((string) $consulta[$clave]) : '';
        $cuenta = $texto('cuenta');
        $rubro = count(explode('-', $cuenta)) >= 6
            ? self::desdeEnlace($cuenta, 'proyecto_bpin')
            : new self(self::GASTO, $cuenta, $texto('fuente'), $texto('sec'), $texto('vig'), strtoupper($texto('medio')));
        if ($rubro === null || $rubro->errores() !== [] || in_array('0', [$rubro->dependencia, $rubro->vigenciaGasto], true) || $rubro->dependencia === '' || $rubro->vigenciaGasto === '') {
            return null;
        }

        return $rubro;
    }

    /**
     * El enlace que lee desdeEnlace(): `rubro` y `tipo`.
     *
     * @return array{rubro: string, tipo: string}
     */
    public function enlace(): array
    {
        if ($this->esInversion()) {
            $partes = [$this->indicador, $this->bpin, ...($this->meta !== '' ? [$this->meta] : []), $this->fuente, $this->dependencia, $this->vigenciaGasto, $this->medioPago];

            return ['rubro' => implode('-', $partes), 'tipo' => 'proyecto_bpin'];
        }
        $rubro = implode('-', [str_replace('-', '_', $this->cuenta), $this->fuente, $this->dependencia, $this->vigenciaGasto, $this->medioPago]);

        return ['rubro' => $rubro, 'tipo' => $this->esIngreso() ? 'rubro_ingreso' : 'rubro_gasto'];
    }

    /**
     * El rubro como lo envía la pantalla (`clase`, `cuenta`, `fuente`,
     * `dependencia`, `vigencia_gasto`, `medio_pago`, `bpin`, `indicador`,
     * `meta`).
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidAuxiliar
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (string $clave): string => is_scalar($entrada[$clave] ?? null) ? trim((string) $entrada[$clave]) : '';
        $clase = $texto('clase');
        $rubro = new self(
            $clase,
            $clase === self::INVERSION ? '' : $texto('cuenta'),
            $texto('fuente'),
            $texto('dependencia'),
            $texto('vigencia_gasto'),
            strtoupper($texto('medio_pago')),
            $clase === self::INVERSION ? $texto('bpin') : '',
            $clase === self::INVERSION ? $texto('indicador') : '',
            $clase === self::INVERSION ? $texto('meta') : '',
        );
        $errores = $rubro->errores();
        if ($errores !== []) {
            throw new InvalidAuxiliar('Seleccione el rubro.', ['rubro' => $errores]);
        }

        return $rubro;
    }

    /**
     * Lo que le falta al rubro o no es válido.
     *
     * @return list<string>
     */
    public function errores(): array
    {
        if (! in_array($this->clase, [self::GASTO, self::INVERSION, self::INGRESO], true)) {
            return ['Seleccione el rubro.'];
        }
        $errores = [];
        $codigos = $this->esInversion()
            ? ['bpin' => $this->bpin, 'indicador' => $this->indicador, 'fuente' => $this->fuente]
            : ['cuenta' => $this->cuenta, 'fuente' => $this->fuente];
        foreach ($codigos as $campo => $valor) {
            if ($valor === '') {
                $errores[] = $campo === 'fuente' ? 'El rubro no tiene fuente.' : 'Seleccione el rubro.';
            }
        }
        foreach ([$this->cuenta, $this->fuente, $this->dependencia, $this->vigenciaGasto, $this->bpin, $this->indicador, $this->meta] as $valor) {
            if ($valor !== '' && preg_match('/^[\w.\-]{1,60}$/u', $valor) !== 1) {
                $errores[] = 'El rubro no es válido.';

                break;
            }
        }
        if (! in_array($this->medioPago, ['CSF', 'SSF'], true)) {
            $errores[] = 'El medio de pago es CSF o SSF.';
        }

        return array_values(array_unique($errores));
    }

    public function esInversion(): bool
    {
        return $this->clase === self::INVERSION;
    }

    public function esIngreso(): bool
    {
        return $this->clase === self::INGRESO;
    }

    /**
     * El rubro como línea de modificación, para que CatalogoRubros le ponga
     * el código según la parametrización y los nombres.
     */
    public function linea(): LineaModificacion
    {
        return new LineaModificacion(
            '',
            $this->esIngreso() ? LineaModificacion::INGRESO : LineaModificacion::GASTO,
            '',
            $this->dependencia,
            $this->vigenciaGasto,
            $this->medioPago,
            $this->cuenta,
            $this->fuente,
            $this->bpin,
            $this->indicador,
            $this->meta,
            0.0,
        );
    }

    /**
     * @return array{clase: string, cuenta: string, fuente: string, dependencia: string, vigencia_gasto: string, medio_pago: string, bpin: string, indicador: string, meta: string}
     */
    public function toArray(): array
    {
        return [
            'clase' => $this->clase,
            'cuenta' => $this->cuenta,
            'fuente' => $this->fuente,
            'dependencia' => $this->dependencia,
            'vigencia_gasto' => $this->vigenciaGasto,
            'medio_pago' => $this->medioPago,
            'bpin' => $this->bpin,
            'indicador' => $this->indicador,
            'meta' => $this->meta,
        ];
    }
}
