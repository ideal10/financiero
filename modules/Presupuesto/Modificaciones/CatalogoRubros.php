<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;
use Throwable;

/**
 * El código y el nombre de un rubro y los nombres de sus clasificadores, como
 * los armaba la clase legacy `Rubros` (Librerias/services/Rubros.php) para el
 * detalle de las modificaciones. Lee los catálogos de la base propia, una vez.
 *
 * El código del rubro sigue la "Visualización de rubro" de
 * parametrizacion/presupuesto/parametros/rubro (`ccpet_parametros_rubro`, una
 * fila por funcionamiento, ingreso e inversión, o sus valores por defecto):
 * - funcionamiento e ingresos: cuenta (con su auxiliar, 2.1.1.01-01),
 *   fuente, dependencia, vigencia del gasto y medio de pago, las partes que
 *   estén prendidas: "2.1.1.01.01.001.01-1.2.1.0.00-16-1-CSF";
 * - inversión: el indicador con puntos (sector.programa[.subprograma].
 *   producto.indicador, "17.02.1100.010.00" con el subprograma prendido), el
 *   BPIN, la meta (si está prendida y la entidad maneja metas en
 *   `configbasica`), fuente, dependencia, vigencia del gasto y medio de pago.
 * Además cada rubro tiene su código sin formato, con todas las partes:
 * cuenta-fuente-dependencia-vigencia-medio o
 * indicador-bpin[-meta]-fuente-dependencia-vigencia-medio
 * ("170201000-202500000039031-1.2.4.3.03-16-1-CSF"); un rubro escrito se
 * reconoce por cualquiera de los dos (ver coincideCon()).
 *
 * Diferencias deliberadas con la clase `Rubros` en el detalle de las
 * modificaciones: la vigencia del gasto sí se pone (la legacy la buscaba en
 * una llave que el detalle no traía y quedaba "…-16--CSF") y los ingresos
 * usan su propia fila de parámetros (la legacy les aplicaba la de
 * funcionamiento).
 *
 * Particularidades que se conservan, cada una con su prueba:
 * - el nombre es "<cuenta o proyecto> <meta> -<fuente>-<nombre fuente>", con
 *   " / Sin situación de fondos" si el medio de pago es SSF;
 * - un rubro con BPIN usa el nombre del proyecto aunque no tenga indicador;
 * - con la meta apagada en `configbasica`, la meta de la línea queda vacía;
 *   prendida, si la línea no trae meta se toma la del proyecto (salvo con
 *   `$metaDelProyecto` en falso: la ejecución por dependencia agrupa por la
 *   meta de cada movimiento, y un rubro sin meta no la lleva).
 */
final class CatalogoRubros
{
    /** Las partes de cada clase de rubro mientras la entidad no las configure. */
    public const array PARAMETROS_POR_DEFECTO = [
        'funcionamiento' => ['bpin' => 0, 'meta' => 0, 'fuente' => 1, 'dependencia' => 0, 'vigencia' => 0, 'medio_pago' => 0, 'cuenta' => 1, 'indicador' => 0, 'subprograma' => 0],
        'inversion' => ['bpin' => 1, 'meta' => 1, 'fuente' => 1, 'dependencia' => 0, 'vigencia' => 0, 'medio_pago' => 0, 'cuenta' => 0, 'indicador' => 1, 'subprograma' => 1],
        'ingreso' => ['bpin' => 0, 'meta' => 0, 'fuente' => 1, 'dependencia' => 0, 'vigencia' => 0, 'medio_pago' => 0, 'cuenta' => 1, 'indicador' => 0, 'subprograma' => 0],
    ];

    /** Las partes de cada clase de rubro, en orden, para describir su formato. */
    private const array PARTES = [
        'funcionamiento' => ['cuenta' => 'cuenta', 'fuente' => 'fuente', 'dependencia' => 'dependencia', 'vigencia' => 'vigencia', 'medio_pago' => 'medio'],
        'ingreso' => ['cuenta' => 'cuenta', 'fuente' => 'fuente', 'dependencia' => 'dependencia', 'vigencia' => 'vigencia', 'medio_pago' => 'medio'],
        'inversion' => ['indicador' => 'indicador', 'bpin' => 'bpin', 'meta' => 'meta', 'fuente' => 'fuente', 'dependencia' => 'dependencia', 'vigencia' => 'vigencia', 'medio_pago' => 'medio'],
    ];

    /** @var array<string, array<string, mixed>>|null */
    private ?array $mapas = null;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $parametros = null;

    public function __construct(private readonly Connection $db)
    {
    }

    /** Si la entidad maneja metas en los rubros de inversión (`configbasica.meta`). */
    public function usaMeta(): bool
    {
        return (bool) $this->cargar()['usaMeta'];
    }

    /**
     * Si el código del rubro de inversión lleva el subprograma (parámetro
     * `subprograma` de la fila de inversión de `ccpet_parametros_rubro`).
     */
    public function usaSubprograma(): bool
    {
        return (bool) ($this->parametros()['inversion']['subprograma'] ?? false);
    }

    public function nombreFuente(string $codigo): string
    {
        return (string) ($this->cargar()['fuentes'][$codigo] ?? '');
    }

    public function nombreDependencia(string $codigo): string
    {
        return (string) ($this->cargar()['dependencias'][$codigo] ?? '');
    }

    public function nombreVigenciaGasto(string $codigo): string
    {
        return (string) ($this->cargar()['vigencias'][$codigo] ?? '');
    }

    public function nombreIndicador(string $codigo): string
    {
        return (string) ($this->cargar()['indicadores'][$codigo] ?? '');
    }

    public function nombreProyecto(string $bpin): string
    {
        return (string) ($this->cargar()['inversion'][$bpin] ?? '');
    }

    /**
     * La línea con su meta como la muestra el detalle y con sus nombres.
     * Con `$metaDelProyecto` en falso, una línea sin meta no toma la de su
     * proyecto: ni el código ni el nombre la llevan.
     */
    public function describir(LineaModificacion $linea, string $nombreSeccion = '', bool $metaDelProyecto = true): LineaModificacion
    {
        $mapas = $this->cargar();
        $meta = $linea->meta === '' && ! $metaDelProyecto ? ['codigo' => '', 'nombre' => ''] : $this->meta($linea);
        $esInversion = $linea->esInversion();
        $parametros = $this->parametrosDe($linea);

        $nombreRubro = $this->nombreRubro($linea, $meta);
        $metaMostrada = $mapas['usaMeta'] && $meta['codigo'] !== '' ? $meta['codigo'] : '';

        return new LineaModificacion(
            $linea->seccion,
            $linea->tipo,
            $linea->tipoGasto,
            $linea->dependencia,
            $linea->vigenciaGasto,
            $linea->medioPago,
            $linea->cuenta,
            $linea->fuente,
            $linea->bpin,
            $linea->bpin !== '' ? $linea->indicador : '',
            $metaMostrada,
            $linea->valor,
            [
                'rubro' => $this->codigoRubro($linea, $parametros, $meta['codigo'], $esInversion),
                'rubro_sin_formato' => $this->codigoSinFormato($linea, $meta['codigo']),
                'nombre_rubro' => $nombreRubro,
                'nombre_cuenta' => $linea->cuenta !== '' ? $nombreRubro : '',
                'nombre_fuente' => $this->nombreFuente($linea->fuente),
                'nombre_seccion' => $nombreSeccion,
                'nombre_dependencia' => $this->nombreDependencia($linea->dependencia),
                'nombre_vigencia' => $this->nombreVigenciaGasto($linea->vigenciaGasto),
                'nombre_bpin' => $linea->bpin !== '' ? $nombreRubro : '',
                'nombre_indicador' => $linea->bpin !== '' ? $this->nombreIndicador($linea->indicador) : '',
                'nombre_meta' => $metaMostrada !== '' ? $meta['nombre'] : '',
            ],
        );
    }

    /**
     * Solo el código de un rubro de cuenta (ingresos o funcionamiento), sin
     * leer los catálogos de nombres.
     */
    public function codigoCuenta(LineaModificacion $linea): string
    {
        return $this->codigoRubro($linea, $this->parametrosDe($linea), '', false);
    }

    /**
     * Solo el código de un rubro de gastos, el mismo de describir() sin tomar
     * la meta del proyecto. Uno de funcionamiento no lee los catálogos.
     */
    public function codigoGasto(LineaModificacion $linea): string
    {
        $meta = $linea->meta === '' ? '' : $this->meta($linea)['codigo'];

        return $this->codigoRubro($linea, $this->parametrosDe($linea), $meta, $linea->esInversion());
    }

    /**
     * El código de un rubro de ingresos como lo muestra la ejecución de
     * ingresos: `cuenta-fuente-dependencia-vigencia-medio`, con las partes que
     * la entidad haya configurado.
     */
    public function codigoIngreso(string $cuenta, string $fuente, string $dependencia, string $vigenciaGasto, string $medioPago): string
    {
        return $this->codigoCuenta(new LineaModificacion('', LineaModificacion::INGRESO, '', $dependencia, $vigenciaGasto, $medioPago, $cuenta, $fuente, '', '', '', 0.0));
    }

    /**
     * @return array{codigo: string, nombre: string}
     */
    private function meta(LineaModificacion $linea): array
    {
        $mapas = $this->cargar();
        if ($linea->bpin === '' || ! $mapas['usaMeta']) {
            return ['codigo' => '', 'nombre' => ''];
        }
        $metas = $mapas['metas'];
        $idProyecto = (string) ($mapas['bancoProyectos'][$linea->bpin] ?? '');
        $meta = $metas[$linea->indicador.$idProyecto.$linea->bpin.$linea->meta] ?? null;
        if ($linea->meta === '') {
            $meta = $metas[$linea->indicador.$linea->bpin.$linea->fuente.$linea->dependencia.$linea->medioPago]
                ?? $metas[$linea->indicador.$linea->bpin.$linea->dependencia] ?? null;
        }

        return ['codigo' => (string) ($meta['codigo'] ?? ''), 'nombre' => (string) ($meta['nombre'] ?? '')];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function nombreRubro(LineaModificacion $linea, array $meta): string
    {
        $mapas = $this->cargar();
        $sufijoMeta = '';
        if ($linea->bpin !== '') {
            $nombre = $this->nombreProyecto($linea->bpin);
            if ($meta['codigo'] !== '' && $mapas['usaMeta']) {
                $sufijoMeta = '-  Meta: '.$meta['nombre'];
            }
        } else {
            $cuenta = str_contains($linea->cuenta, '-') ? $linea->cuenta.$linea->dependencia : $linea->cuenta;
            $nombre = (string) ($mapas['gastos'][$cuenta] ?? $mapas['ingresos'][$cuenta] ?? '');
        }

        $nombre = $nombre.' '.$sufijoMeta.' -'.$linea->fuente.'-'.$this->nombreFuente($linea->fuente);

        return $linea->medioPago === 'SSF' ? $nombre.' / Sin situación de fondos' : $nombre;
    }

    /**
     * @param  array<string, mixed>  $parametros
     */
    private function codigoRubro(LineaModificacion $linea, array $parametros, string $meta, bool $esInversion): string
    {
        $activo = fn (string $parte): bool => (bool) ($parametros[$parte] ?? false);
        $partes = [];
        if ($esInversion) {
            $indicador = explode('.', self::formato($linea->indicador, [2, 2, 3, 3]));
            $codigoSubprograma = (string) ($this->cargar()['subprogramas'][substr($linea->indicador, 0, 4)] ?? '');
            $subprograma = explode('.', self::formato($codigoSubprograma, [2, 2, 4]));
            if ($activo('indicador')) {
                $partes[] = $activo('subprograma')
                    ? "{$subprograma[0]}.{$subprograma[1]}.{$subprograma[2]}.{$indicador[2]}.{$indicador[3]}"
                    : "{$subprograma[0]}.{$subprograma[1]}.{$indicador[2]}.{$indicador[3]}";
            }
            if ($activo('bpin')) {
                $partes[] = $linea->bpin;
            }
            if ($activo('meta') && $this->usaMeta() && $meta !== '') {
                $partes[] = $meta;
            }
        } elseif ($activo('cuenta')) {
            $partes[] = $linea->cuenta;
        }
        if ($activo('fuente')) {
            $partes[] = $linea->fuente;
        }
        if ($activo('dependencia')) {
            $partes[] = $linea->dependencia;
        }
        if ($activo('vigencia')) {
            $partes[] = $linea->vigenciaGasto;
        }
        if ($activo('medio_pago')) {
            $partes[] = $linea->medioPago;
        }

        return implode('-', $partes);
    }

    /**
     * Todas las partes del rubro sin puntos ni parámetros, como el
     * "rubro_sin_formato" de `Rubros`: cuenta-fuente-dependencia-vigencia-
     * medio o indicador-bpin[-meta]-fuente-dependencia-vigencia-medio (la
     * meta solo si la entidad maneja metas).
     */
    private function codigoSinFormato(LineaModificacion $linea, string $meta): string
    {
        $inicio = $linea->esInversion()
            ? [$linea->indicador, $linea->bpin, ...($this->usaMeta() ? [$meta] : [])]
            : [$linea->cuenta];

        return implode('-', [...$inicio, $linea->fuente, $linea->dependencia, $linea->vigenciaGasto, $linea->medioPago]);
    }

    /**
     * Si un código escrito es el de este rubro, con el formato de la
     * parametrización o sin formato, sin importar mayúsculas ni espacios.
     */
    public static function coincideCon(LineaModificacion $rubro, string $codigo): bool
    {
        $normal = static fn (string $texto): string => mb_strtoupper(self::sinEspacios($texto));
        $codigo = $normal($codigo);

        return $codigo !== '' && in_array($codigo, [$normal($rubro->nombre('rubro')), $normal($rubro->nombre('rubro_sin_formato'))], true);
    }

    /**
     * Si un código de rubro tiene lo escrito en cualquier parte, sin importar
     * mayúsculas ni espacios.
     */
    public static function contiene(string $rubro, string $texto): bool
    {
        $texto = self::sinEspacios($texto);

        return $texto !== '' && mb_stripos(self::sinEspacios($rubro), $texto) !== false;
    }

    /** Un código copiado de un reporte puede traer espacios o saltos de línea. */
    public static function sinEspacios(string $texto): string
    {
        return preg_replace('/\s+/u', '', $texto) ?? $texto;
    }

    /**
     * El código de un rubro de ingresos como expresiones de SQL, para buscar
     * por una parte: con todas sus partes y, si la entidad apagó alguna, también
     * como se muestra.
     *
     * @param  string  $tabla  el alias que tiene cuenta, fuente, seccion_presupuestal, vigencia_gasto y medio_pago
     * @return list<string>
     */
    public function codigosIngresoSql(string $tabla): array
    {
        $columnas = ['cuenta' => 'cuenta', 'fuente' => 'fuente', 'dependencia' => 'seccion_presupuestal', 'vigencia' => 'vigencia_gasto', 'medio_pago' => 'medio_pago'];
        $parametros = $this->parametrosDe(new LineaModificacion('', LineaModificacion::INGRESO, '', '', '', '', '', '', '', '', '', 0.0));
        $visibles = array_filter($columnas, static fn (string $parte): bool => (bool) ($parametros[$parte] ?? false), ARRAY_FILTER_USE_KEY);
        $codigo = static fn (array $partes): string => "CONCAT_WS('-', ".implode(', ', array_map(static fn (string $columna): string => "{$tabla}.{$columna}", $partes)).')';

        return array_values(array_unique([$codigo($columnas), ...($visibles === [] ? [] : [$codigo($visibles)])]));
    }

    /**
     * Cómo se escribe el código de cada clase de rubro según la
     * parametrización, para la ayuda del campo: "cuenta-fuente-dependencia-
     * vigencia-medio".
     *
     * @return array{gasto: string, ingreso: string, inversion: string}
     */
    public function formatos(): array
    {
        $todos = $this->parametros();
        $usaMeta = $this->mapas['usaMeta'] ?? (string) ($this->db->table('configbasica')->value('meta') ?? '0') === '1';
        $formato = function (string $clase) use ($todos, $usaMeta): string {
            $parametros = $todos[$clase] ?? $todos['funcionamiento'] ?? self::PARAMETROS_POR_DEFECTO[$clase];
            $partes = [];
            foreach (self::PARTES[$clase] as $parte => $nombre) {
                if ((bool) ($parametros[$parte] ?? false) && ($parte !== 'meta' || $usaMeta)) {
                    $partes[] = $nombre;
                }
            }

            return implode('-', $partes);
        };

        return ['gasto' => $formato('funcionamiento'), 'ingreso' => $formato('ingreso'), 'inversion' => $formato('inversion')];
    }

    /**
     * Los parámetros de la clase del rubro; un ingreso sin fila propia usa
     * los de funcionamiento.
     *
     * @return array<string, mixed>
     */
    private function parametrosDe(LineaModificacion $linea): array
    {
        $parametros = $this->parametros();
        if ($linea->esInversion()) {
            return $parametros['inversion'] ?? self::PARAMETROS_POR_DEFECTO['inversion'];
        }
        if ($linea->tipo === LineaModificacion::INGRESO) {
            return $parametros['ingreso'] ?? $parametros['funcionamiento'] ?? self::PARAMETROS_POR_DEFECTO['ingreso'];
        }

        return $parametros['funcionamiento'] ?? self::PARAMETROS_POR_DEFECTO['funcionamiento'];
    }

    /**
     * Parte un código en tramos de las longitudes dadas, unidos por punto,
     * como formatCodigo().
     *
     * @param  list<int>  $longitudes
     */
    public static function formato(string $codigo, array $longitudes): string
    {
        $tramos = [];
        $posicion = 0;
        foreach ($longitudes as $longitud) {
            $tramos[] = substr($codigo, $posicion, $longitud);
            $posicion += $longitud;
        }

        return implode('.', $tramos);
    }

    /**
     * @return array<string, mixed>
     */
    private function cargar(): array
    {
        if ($this->mapas !== null) {
            return $this->mapas;
        }

        $pares = function (string $sql, string $llave, string $valor): array {
            $mapa = [];
            foreach ($this->db->select($sql) as $fila) {
                $fila = (array) $fila;
                $mapa[(string) $fila[$llave]] = (string) $fila[$valor];
            }

            return $mapa;
        };
        $cuentas = function (string $tabla): array {
            $mapa = [];
            foreach ($this->db->select("SELECT codigo, codigo_auxiliar, nombre, nombre_auxiliar, dependencia FROM {$tabla} WHERE tipo = 'C'") as $fila) {
                $codigo = (string) $fila->codigo;
                $nombre = (string) $fila->nombre;
                if ((string) $fila->codigo_auxiliar !== '') {
                    $codigo .= '-'.$fila->codigo_auxiliar.$fila->dependencia;
                    $nombre .= '-'.$fila->nombre_auxiliar;
                }
                $mapa[$codigo] = $nombre;
            }

            return $mapa;
        };

        $usaMeta = (string) ($this->db->table('configbasica')->value('meta') ?? '0') === '1';
        $inversion = $pares('SELECT nombre, codigo FROM ccpproyectospresupuesto', 'codigo', 'nombre');
        $bancoProyectos = [];
        foreach ($this->db->select('SELECT id, bpin, objeto FROM plan_banco_proyectos') as $fila) {
            $bancoProyectos[(string) $fila->bpin] = (string) $fila->id;
            $inversion[(string) $fila->bpin] = (string) $fila->objeto;
        }

        $metas = [];
        if ($usaMeta) {
            foreach ($this->db->select('SELECT pro.dependencia AS seccion, pro.bpin, pro.id, prodet.fuente, prodet.medio_pago, det.nombre, det.indicador, det.codigo
                FROM plan_inscripcion_proyectos cab
                INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
                INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
                INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id
                INNER JOIN plan_banco_proyectos_det prodet ON pro.id = prodet.banco_proyecto_id AND det.codigo = prodet.meta
                GROUP BY pro.id, det.indicador, pro.dependencia, prodet.fuente, prodet.medio_pago, det.codigo') as $fila) {
                $meta = ['nombre' => (string) $fila->nombre, 'codigo' => (string) $fila->codigo];
                $metas[$fila->indicador.$fila->id.$fila->bpin.$fila->codigo] = $meta;
                $metas[$fila->indicador.$fila->bpin.$fila->fuente.$fila->seccion.$fila->medio_pago] = $meta;
                $metas[$fila->indicador.$fila->bpin.$fila->seccion] = $meta;
            }
        }

        $subprogramas = [];
        foreach ($this->db->select('SELECT codigo, CONCAT(codigo, codigo_subprograma) AS indicador FROM ccpetprogramas') as $fila) {
            $subprogramas[(string) $fila->codigo] = (string) $fila->indicador;
        }

        return $this->mapas = [
            'usaMeta' => $usaMeta,
            'gastos' => $cuentas('cuentasccpet'),
            'ingresos' => $cuentas('cuentasingresosccpet'),
            'inversion' => $inversion,
            'bancoProyectos' => $bancoProyectos,
            'metas' => $metas,
            'subprogramas' => $subprogramas,
            'fuentes' => $pares('SELECT nombre, codigo_fuente FROM ccpet_fuentes_cuipo', 'codigo_fuente', 'nombre'),
            'vigencias' => $pares('SELECT codigo, nombre FROM ccpet_vigenciadelgasto', 'codigo', 'nombre'),
            'dependencias' => array_column((new CatalogoDependencias($this->db))->activas(), 'nombre', 'codigo'),
            'indicadores' => $pares('SELECT codigo_indicador, indicador_producto FROM ccpetproductos', 'codigo_indicador', 'indicador_producto'),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function parametros(): array
    {
        if ($this->parametros !== null) {
            return $this->parametros;
        }
        try {
            $parametros = [];
            foreach ($this->db->select('SELECT * FROM ccpet_parametros_rubro') as $fila) {
                $parametros[(string) $fila->tipo] = (array) $fila;
            }
        } catch (Throwable) {
            $parametros = [];
        }

        return $this->parametros = $parametros === [] ? self::PARAMETROS_POR_DEFECTO : $parametros;
    }
}
