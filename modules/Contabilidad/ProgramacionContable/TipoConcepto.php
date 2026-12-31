<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

/**
 * Los tipos de concepto contable que se programan: a qué `modulo` y `tipo` de
 * `conceptoscontables` corresponde cada uno, su ruta y qué se le exige.
 */
final readonly class TipoConcepto
{
    /** Puede quedar sin cuentas, como siempre en Tesorería. */
    private const string LIBRE = 'libre';

    /** Necesita al menos una cuenta. */
    private const string CON_CUENTAS = 'con_cuentas';

    /** De nómina: el destino de compra y la cuenta asociada son opcionales, porque también se programaba sin ellos. */
    private const string NOMINA = 'nomina';

    /** De presupuesto: necesita débitos y créditos, y cada débito, su destino de compra y su crédito. */
    private const string PRESUPUESTO = 'presupuesto';

    /** ruta => [modulo, tipo, nombre, regla] */
    private const array TIPOS = [
        'tesoreria-notas-bancarias' => ['4', 'GB', 'Ingresos y gastos bancarios', self::LIBRE],
        'tesoreria-ingresos' => ['4', 'C', 'Ingresos', self::LIBRE],
        'tesoreria-predial' => ['4', 'PR', 'Gestión predial', self::LIBRE],
        'tesoreria-anticipos' => ['4', 'AN', 'Anticipos', self::LIBRE],
        'tesoreria-retencion-causacion' => ['4', 'RE', 'Retención, causación', self::LIBRE],
        'tesoreria-retencion-ingresos' => ['4', 'RI', 'Retención, ingresos', self::LIBRE],
        'tesoreria-retencion-sgr' => ['4', 'SR', 'Retención SGR', self::LIBRE],
        'tesoreria-iva-descontable' => ['4', 'IV', 'IVA descontable', self::LIBRE],
        'tesoreria-iva-generado' => ['4', 'IG', 'IVA generado', self::LIBRE],
        'tesoreria-legalizacion-comision' => ['4', 'LE', 'Legalización de comisión', self::LIBRE],

        'almacen-entradas' => ['5', 'AE', 'Entradas de almacén', self::CON_CUENTAS],
        'almacen-donaciones' => ['5', 'ED', 'Entradas por donación', self::CON_CUENTAS],
        'almacen-ajustes' => ['5', 'EA', 'Entradas por ajuste', self::CON_CUENTAS],
        'almacen-traslados' => ['5', 'AT', 'Salidas por traslado', self::CON_CUENTAS],
        'almacen-salidas-gastos' => ['5', 'AG', 'Salidas, gastos', self::CON_CUENTAS],
        'almacen-salidas-costos' => ['5', 'AC', 'Salidas, costos', self::CON_CUENTAS],
        'almacen-salidas-inversion' => ['5', 'AI', 'Salidas, inversión', self::CON_CUENTAS],
        'almacen-salidas-propiedad-planta' => ['5', 'AP', 'Salidas, propiedad, planta y equipo', self::CON_CUENTAS],
        'activos-transito' => ['5', 'CT', 'Activos en tránsito', self::CON_CUENTAS],

        'transito-impuestos' => ['14', 'TI', 'Tránsito, impuestos', self::CON_CUENTAS],
        'transito-sanciones' => ['14', 'TS', 'Tránsito, sanciones', self::CON_CUENTAS],
        'transito-tramites' => ['14', 'TT', 'Tránsito, trámites RUNT y servicios', self::CON_CUENTAS],

        'funcionamiento-permanente' => ['2', 'F', '2.1.1.01 Funcionamiento permanente', self::NOMINA],
        'funcionamiento-temporal' => ['2', 'FT', '2.1.1.02 Funcionamiento temporal', self::NOMINA],
        'funcionamiento-bienes-servicios' => ['3', 'F2', '2.1.2 Funcionamiento, adquisición de bienes y servicios', self::PRESUPUESTO],
        'funcionamiento-transferencias-corrientes' => ['3', 'F3', '2.1.3 Funcionamiento, transferencias corrientes', self::PRESUPUESTO],
        'funcionamiento-transferencias-capital' => ['3', 'F4', '2.1.4 Funcionamiento, transferencias de capital', self::PRESUPUESTO],
        'funcionamiento-comercializacion' => ['3', 'F5', '2.1.5 Funcionamiento, comercialización y producción', self::PRESUPUESTO],
        'funcionamiento-activos-financieros' => ['3', 'F6', '2.1.6 Funcionamiento, adquisición de activos financieros', self::PRESUPUESTO],
        'funcionamiento-pasivos' => ['3', 'F7', '2.1.7 Funcionamiento, disminución de pasivos', self::PRESUPUESTO],
        'funcionamiento-tributos-multas' => ['3', 'F8', '2.1.8 Funcionamiento, tributos, multas, sanciones e intereses de mora', self::PRESUPUESTO],

        'deuda-externa' => ['3', 'S1', '2.2.1 Servicio de la deuda pública externa', self::PRESUPUESTO],
        'deuda-interna' => ['3', 'S2', '2.2.2 Servicio de la deuda pública interna', self::PRESUPUESTO],

        'inversion-permanente' => ['2', 'IN', '2.3.1.01 Inversión permanente', self::NOMINA],
        'inversion-temporal' => ['2', 'IT', '2.3.1.02 Inversión temporal', self::NOMINA],
        'inversion-bienes-servicios' => ['3', 'I2', '2.3.2 Inversión, adquisición de bienes y servicios', self::PRESUPUESTO],
        'inversion-transferencias-corrientes' => ['3', 'I3', '2.3.3 Inversión, transferencias corrientes', self::PRESUPUESTO],
        'inversion-transferencias-capital' => ['3', 'I4', '2.3.4 Inversión, transferencias de capital', self::PRESUPUESTO],
        'inversion-comercializacion' => ['3', 'I5', '2.3.5 Inversión, comercialización y producción', self::PRESUPUESTO],
        'inversion-activos-financieros' => ['3', 'I6', '2.3.6 Inversión, adquisición de activos financieros', self::PRESUPUESTO],
        'inversion-pasivos' => ['3', 'I7', '2.3.7 Inversión, disminución de pasivos', self::PRESUPUESTO],
        'inversion-tributos-multas' => ['3', 'I8', '2.3.8 Inversión, tributos, multas, sanciones e intereses de mora', self::PRESUPUESTO],

        'comercializacion-permanente' => ['2', 'CP', '2.4.1.01 Comercialización, personal permanente', self::NOMINA],
        'comercializacion-temporal' => ['2', 'CT', '2.4.1.02 Comercialización, personal temporal', self::NOMINA],
        'comercializacion-produccion' => ['3', 'G1', '2.4.5 Comercialización y producción', self::PRESUPUESTO],
    ];

    private const array CON_PORCENTAJE = ['tesoreria-iva-descontable', 'tesoreria-iva-generado'];

    private function __construct(public string $ruta, public string $modulo, public string $tipo, public string $nombre, private string $regla)
    {
    }

    /** El de la ruta, que no distingue mayúsculas; null si no existe. */
    public static function fromRuta(string $ruta): ?self
    {
        $ruta = strtolower($ruta);

        return isset(self::TIPOS[$ruta]) ? new self($ruta, ...self::TIPOS[$ruta]) : null;
    }

    /** El de un `modulo` y un `tipo` de `conceptoscontables`; null si no se programa aquí. */
    public static function de(string $modulo, string $tipo): ?self
    {
        foreach (self::TIPOS as $ruta => $datos) {
            if ($datos[0] === $modulo && $datos[1] === strtoupper($tipo)) {
                return self::fromRuta($ruta);
            }
        }

        return null;
    }

    /**
     * El de un `tipo` de `ccpetcuentas_concepto_contable`, que solo lleva los de
     * gasto: CP y CT son los de nómina, no los de otros módulos.
     */
    public static function deGasto(string $tipo): ?self
    {
        return array_find([self::de('2', $tipo), self::de('3', $tipo)], static fn (?self $concepto): bool => $concepto !== null);
    }

    /**
     * @return list<string>
     */
    public static function rutas(): array
    {
        return array_keys(self::TIPOS);
    }

    /**
     * Lo que distingue sus filas en las dos tablas.
     *
     * @return array{modulo: string, tipo: string}
     */
    public function llave(): array
    {
        return ['modulo' => $this->modulo, 'tipo' => $this->tipo];
    }

    /** El de IVA lleva su tarifa. */
    public function conPorcentaje(): bool
    {
        return in_array($this->ruta, self::CON_PORCENTAJE, true);
    }

    /** Los débitos llevan el destino de compra y la cuenta crédito que les corresponde. */
    public function conDestino(): bool
    {
        return $this->regla === self::NOMINA || $this->isPresupuesto();
    }

    public function isPresupuesto(): bool
    {
        return $this->regla === self::PRESUPUESTO;
    }

    public function exigeCuentas(): bool
    {
        return $this->regla !== self::LIBRE;
    }

    /** Como se guarda: en mayúsculas, salvo los de presupuesto, como lo hacían las páginas anteriores. */
    public function normalizar(string $nombre): string
    {
        $nombre = trim((string) preg_replace('/\s+/u', ' ', $nombre));

        return $this->isPresupuesto() ? $nombre : mb_strtoupper($nombre);
    }
}
