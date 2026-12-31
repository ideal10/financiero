<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

/**
 * Las opciones de Programación contable, en sus grupos. Las de personal salen
 * en Gestión Humana y en Presupuesto, como antes: son los mismos conceptos.
 */
final class MenuProgramacion
{
    public const string RUTA = 'parametrizacion/contabilidad/programacion-contable';

    /** Las que reemplazaron a "Concepto contable retención - tercero", con su propio permiso. */
    public const string DESCUENTOS_NOMINA = 'parametrizacion/nomina/descuentos/buscar';

    public const string SERVICIOS_PUBLICOS = 'serv-concecontables.php';

    private const array CONCEPTOS = [
        'Tesorería' => ['tesoreria-notas-bancarias', 'tesoreria-ingresos', 'tesoreria-predial', 'tesoreria-anticipos', 'tesoreria-retencion-causacion', 'tesoreria-retencion-ingresos', 'tesoreria-retencion-sgr', 'tesoreria-iva-descontable', 'tesoreria-iva-generado', 'tesoreria-legalizacion-comision'],
        'Gestión Humana' => ['funcionamiento-permanente', 'funcionamiento-temporal', 'inversion-permanente', 'inversion-temporal', 'comercializacion-permanente', 'comercializacion-temporal'],
        'Almacén' => ['almacen-entradas', 'almacen-donaciones', 'almacen-ajustes', 'almacen-traslados', 'almacen-salidas-gastos', 'almacen-salidas-costos', 'almacen-salidas-inversion', 'almacen-salidas-propiedad-planta'],
        'Activos fijos' => ['activos-transito'],
        'Tránsito y transporte' => ['transito-impuestos', 'transito-sanciones', 'transito-tramites'],
        'Presupuesto: funcionamiento' => ['funcionamiento-permanente', 'funcionamiento-temporal', 'funcionamiento-bienes-servicios', 'funcionamiento-transferencias-corrientes', 'funcionamiento-transferencias-capital', 'funcionamiento-comercializacion', 'funcionamiento-activos-financieros', 'funcionamiento-pasivos', 'funcionamiento-tributos-multas'],
        'Presupuesto: servicio de la deuda' => ['deuda-externa', 'deuda-interna'],
        'Presupuesto: inversión' => ['inversion-permanente', 'inversion-temporal', 'inversion-bienes-servicios', 'inversion-transferencias-corrientes', 'inversion-transferencias-capital', 'inversion-comercializacion', 'inversion-activos-financieros', 'inversion-pasivos', 'inversion-tributos-multas'],
        'Presupuesto: comercialización' => ['comercializacion-permanente', 'comercializacion-temporal', 'comercializacion-produccion'],
    ];

    /**
     * @param  bool  $conDescuentos  si el usuario puede abrir las variables de descuentos de nómina
     * @param  bool  $conServicios  si la entidad usa los conceptos de Servicios públicos
     * @return list<array{titulo: string, opciones: list<array{ruta: string, nombre: string}>}>
     */
    public static function grupos(bool $conDescuentos, bool $conServicios): array
    {
        $grupos = array_map(static fn (array $rutas): array => array_map(
            static fn (string $ruta): array => ['ruta' => self::RUTA."/conceptos/{$ruta}/buscar", 'nombre' => (string) TipoConcepto::fromRuta($ruta)?->nombre],
            $rutas,
        ), self::CONCEPTOS);
        $activos = array_map(static fn (TipoActivo $tipo): array => ['ruta' => self::RUTA."/activos/{$tipo->value}/buscar", 'nombre' => $tipo->nombre()], TipoActivo::cases());
        $grupos['Activos fijos'] = [...$activos, ...$grupos['Activos fijos']];
        if ($conDescuentos) {
            array_unshift($grupos['Gestión Humana'], ['ruta' => self::DESCUENTOS_NOMINA, 'nombre' => 'Retenciones de nómina a favor de terceros']);
        }
        $grupos = ['Presupuesto' => [
            ['ruta' => self::RUTA.'/ccpet', 'nombre' => 'Conceptos de cada cuenta CCPET'],
            ['ruta' => self::RUTA.'/sectores', 'nombre' => 'Cuentas de los sectores'],
        ]] + $grupos;
        if ($conServicios) {
            $grupos['Servicios públicos'] = [['ruta' => self::SERVICIOS_PUBLICOS, 'nombre' => 'Conceptos de servicios públicos']];
        }

        return array_map(static fn (string $titulo, array $opciones): array => ['titulo' => $titulo, 'opciones' => $opciones], array_keys($grupos), $grupos);
    }
}
