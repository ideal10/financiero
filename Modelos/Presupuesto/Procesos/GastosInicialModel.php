<?php

class GastosInicialModel extends Mysql {
    private $dependencia;
    private $situacionFondo;
    private $vigenciaGasto;
    private $vigencia;
    private $cuenta;
    private $fuente;
    private $valorPresupuesto;
    private $detalleSectorial;
    private $destinacionEspecifica;
    private $tipoNorma;
    private $numeroNorma;
    private $fechaNorma;
    private $politicaPublica;
    private $idEntidad;

    public function __construct(){
        parent::__construct();
    }

    public function getValoresCuentas(array $arrCuentas, string $codigoDependencia, string $situacionFondo, string $codigoVigenciaGasto, string $vigencia) {
        foreach ($arrCuentas as $key => $cuenta) {
            $arrCuenta = explode("-",$cuenta['codigo']);
            $cuentaAuxiliar = count($arrCuenta) > 1 ? $arrCuenta[1] : "";
            $cuentaOriginal = $arrCuenta[0];
            $productoServicio ="";
            if($cuentaAuxiliar != ""){
                $sql = "SELECT cpc FROM cuentasccpet WHERE codigo = '$cuentaOriginal' AND codigo_auxiliar = '$cuentaAuxiliar'";
                $cpc = intval($this->select($sql)['cpc']);
                if($cpc){ 
                    $productoServicio = $cuentaAuxiliar;
                }else{
                    $cuentaOriginal = $cuenta['codigo'];
                }
            }

            $sql = "
                SELECT
                    SUM(valor) AS valor_total
                FROM
                    ccpetinicialgastosfun
                WHERE
                    cuenta LIKE '$cuentaOriginal%'
                    AND seccion_presupuestal = '$codigoDependencia'
                    AND vigencia_gasto = '$codigoVigenciaGasto'
                    AND medio_pago = '$situacionFondo'
                    AND vigencia = '$vigencia'
                    AND producto_servicio = '$productoServicio'
            ";
            $row = $this->select($sql);
            $arrCuentas[$key]['valor_total'] = $row['valor_total'] == null ? 0 : floatval($row['valor_total']);
        }
        return $arrCuentas;
    }

    public function getValorFuenteByCuenta(array $fuentes, string $cuenta, array $parametros) {
        $codigoDependencia = $parametros['codigo_dependencia'];
        $situacionFondo = $parametros['situacion_fondo'];
        $codigoVigenciaGasto = $parametros['codigo_vigencia_gasto'];
        $vigencia = $parametros['vigencia'];

        $arrCuenta = explode("-",$cuenta);
        $cuentaAuxiliar = count($arrCuenta) > 1 ? $arrCuenta[1] : "";
        $cuentaOriginal = $arrCuenta[0];
        $productoServicio ="";
        if($cuentaAuxiliar != ""){
            $sql = "SELECT cpc FROM cuentasccpet WHERE codigo = '$cuentaOriginal' AND codigo_auxiliar = '$cuentaAuxiliar'";
            $cpc = intval($this->select($sql)['cpc']);
            if($cpc){ 
                $productoServicio = $cuentaAuxiliar;
                $cuenta = $cuentaOriginal;
            }
        }

        foreach ($fuentes as $key => $fuente) {
            $sql = "
                SELECT
                    valor
                FROM
                    ccpetinicialgastosfun
                WHERE
                    cuenta = '$cuenta'
                    AND fuente = '$fuente[codigo]'
                    AND seccion_presupuestal = '$codigoDependencia'
                    AND vigencia_gasto = '$codigoVigenciaGasto'
                    AND medio_pago = '$situacionFondo'
                    AND vigencia = '$vigencia'
                    AND producto_servicio = '$productoServicio'
            ";
            $row = $this->select($sql);

            $valorFuente = $row['valor'] == null ? 0 : floatval($row['valor']);
            $detalleSectorial = $row['detalle_sectorial'] == null ? 0 : $row['detalle_sectorial'];

            $fuentes[$key]['valor_fuente'] = $valorFuente;
            $fuentes[$key]['detalle_sectorial'] = $detalleSectorial;
        }

        return $fuentes;
    }

    public function inserGastosInicial (array $data) {
        $cuentaOriginal = $data['cuenta_original'];
        $auxiliar = $data['auxiliar'];
        $productoServicio="";
        $this->cuenta = $data['cuenta'];
        $this->fuente = $data['fuente'];
        $this->dependencia = $data['dependencia'];
        $this->vigenciaGasto = $data['vigencia_gasto'];
        $this->vigencia = $data['vigencia'];
        $this->situacionFondo = $data['situacion_fondo'];
        $this->valorPresupuesto = $data['valor_presupuesto'];

        if($auxiliar != ""){
            $sql = "SELECT cpc FROM cuentasccpet WHERE codigo = '$cuentaOriginal' AND codigo_auxiliar = '$auxiliar'";
            $cpc = intval($this->select($sql)['cpc']);
            if($cpc){ 
                $productoServicio = $auxiliar;
                $this->cuenta = $cuentaOriginal;
            }
        }

        $sqlDelete = "
            DELETE FROM 
                ccpetinicialgastosfun 
            WHERE 
                cuenta = '$this->cuenta' 
                AND fuente = '$this->fuente' 
                AND seccion_presupuestal = '$this->dependencia'
                AND vigencia_gasto = '$this->vigenciaGasto'
                AND medio_pago = '$this->situacionFondo'
                AND vigencia = '$this->vigencia' 
                AND producto_servicio = '$productoServicio'
        ";
        $this->delete($sqlDelete);

        $sql = "
            INSERT INTO 
                ccpetinicialgastosfun (
                    cuenta,
                    fuente,
                    seccion_presupuestal,
                    vigencia_gasto,
                    medio_pago,
                    vigencia,
                    producto_servicio,
                    valor
                )
            VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $request = $this->insert($sql, [
            $this->cuenta,
            $this->fuente,
            $this->dependencia,
            $this->vigenciaGasto,
            $this->situacionFondo,
            $this->vigencia,
            $productoServicio,
            $this->valorPresupuesto
        ]);
        return $request;
    }
    
    public function getDetallePdf(string $codigoDependencia, string $codigoVigenciaGasto, string $vigencia){
        $sql = "SELECT i.cuenta,
        i.fuente,
        f.nombre AS fuente_nombre,
        i.medio_pago,
        i.vigencia_gasto,
        SUM(i.valor) AS valor
        FROM ccpetinicialgastosfun i
        LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = i.fuente
        WHERE i.seccion_presupuestal = '$codigoDependencia'
        AND i.vigencia_gasto = '$codigoVigenciaGasto'
        AND i.vigencia = '$vigencia'
        GROUP BY i.cuenta,
        i.fuente,
        f.nombre,
        i.medio_pago,
        i.vigencia_gasto
        HAVING SUM(i.valor) <> 0
        ORDER BY i.cuenta ASC,
        i.fuente ASC
        ";
        return $this ->select_all($sql);
        
    }

    public function getDatosPdf(string $codigoVigenciaGasto, string $vigencia) {

        $arrDependencias = getSeccionesPresupuestales("", $vigencia);

        usort($arrDependencias, function($a, $b) {
            return (int)$a['codigo'] <=> (int)$b['codigo'];
        });

        $objRubro = new Rubros();
        $arrData = [];

        foreach ($arrDependencias as $dependencia) {

            $codigoDependencia = $dependencia['codigo'];
            $codigoUnidad = $dependencia['unidad'];

            $arrMayores = getCuentasMayores('Gastos');
            $arrAuxiliares = getCuentasAuxiliaresSeleccionadas('Gastos', $codigoDependencia);
            $arrDetalle = $this->getDetallePdf($codigoDependencia, $codigoVigenciaGasto, $vigencia);

            if (empty($arrDetalle)) {
                continue;
            }

            $arrCatalogo = array_merge($arrMayores, $arrAuxiliares);

            usort($arrCatalogo, function($a, $b) {
                return strcmp($a['codigo'], $b['codigo']);
            });

            $arrCuentas = [];

            foreach ($arrCatalogo as $cuenta) {

                if ($cuenta['tipo'] == 'A') {

                    $tieneValores = false;

                    foreach ($arrDetalle as $detalle) {
                        if (strpos($detalle['cuenta'], $cuenta['codigo']) === 0) {
                            $tieneValores = true;
                            break;
                        }
                    }

                    if ($tieneValores) {
                        $arrCuentas[] = [
                            'codigo' => $cuenta['codigo'],
                            'nombre' => $cuenta['nombre'],
                            'tipo' => 'A'
                        ];
                    }

                } else if ($cuenta['tipo'] == 'C') {

                    foreach ($arrDetalle as $detalle) {

                        if ($detalle['cuenta'] != $cuenta['codigo']) {
                            continue;
                        }

                        $arrRubro = [
                            'cuenta' => $detalle['cuenta'],
                            'fuente' => $detalle['fuente'],
                            'dependencia' => $codigoDependencia,
                            'codigo_vigencia' => $detalle['vigencia_gasto'],
                            'vigencia_gasto' => $detalle['vigencia_gasto'],
                            'medio_pago' => $detalle['medio_pago'],
                            'bpim' => '',
                            'indicador' => '',
                            'meta' => ''
                        ];

                        $rubro = $objRubro->getRubro($arrRubro);

                        $arrCuentas[] = [
                            'codigo' => $cuenta['codigo'],
                            'nombre' => $cuenta['nombre'],
                            'tipo' => 'C',
                            'rubro' => $rubro['codigo'] ?? '',
                            'nombre_rubro' => $rubro['nombre'] ?? '',
                            'fuente' => $detalle['fuente'],
                            'nombre_fuente' => $detalle['nombre_fuente'],
                            'valor' => $detalle['valor']
                        ];
                    }
                }
            }

            foreach ($arrCuentas as &$cuenta) {

                if ($cuenta['tipo'] == 'A') {

                    $total = 0;

                    foreach ($arrCuentas as $hija) {
                        if (
                            $hija['tipo'] == 'C' &&
                            strpos($hija['codigo'], $cuenta['codigo'].'.') === 0
                        ) {
                            $total += (float)$hija['valor'];
                        }
                    }

                    $cuenta['valor'] = $total;
                }
            }

            unset($cuenta);

            if (!empty($arrCuentas)) {

                $totalDependencia = 0;

                foreach ($arrCuentas as $cuenta) {
                    if ($cuenta['tipo'] == 'C') {
                        $totalDependencia += (float)$cuenta['valor'];
                    }
                }

                if (!isset($arrData[$codigoUnidad])) {
                    $arrData[$codigoUnidad] = [
                        'codigo' => $codigoUnidad,
                        'nombre' => $dependencia['nombre'],
                        'dependencias' => [],
                        'total' => 0
                    ];
                }

                $arrData[$codigoUnidad]['dependencias'][] = [
                    'codigo' => $codigoDependencia,
                    'nombre' => $dependencia['nombre'],
                    'cuentas' => $arrCuentas,
                    'total' => $totalDependencia
                ];

                $arrData[$codigoUnidad]['total'] += $totalDependencia;
            }
        }

        return array_values($arrData);
    }
}