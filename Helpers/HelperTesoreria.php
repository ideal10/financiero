<?php
    class HelperTesoreria{
        public static function getParametrosIngresos(){
            $con = getConexion();
            $sql = "
                SELECT 
                    * 
                FROM 
                    tesoingresos 
                WHERE 
                    estado='S' 
                ORDER BY 
                    (codigo REGEXP '^[0-9]+$') ASC,
                CASE 
                    WHEN codigo REGEXP '^[0-9]+$' THEN CAST(codigo AS UNSIGNED) 
                    ELSE 0 
                END,
                codigo";
            $request = $con->select_all($sql);
            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total ; $i++) {
                    $isStatus = false;
                    $codigo = $request[$i]['codigo'];
                    $arrFuentes = [];
                    if($request[$i]['is_cuenta']==2 && $request[$i]['is_tercero'] == 2 || ($request[$i]['is_cuenta']==2 && $request[$i]['is_tercero'] == 1 && $request[$i]['tipo']=="C")){
                        if($request[$i]['tipo']=="S"){
                            $sqlTotalCuenta = "SELECT COALESCE(COUNT(cuentapres),0) as total FROM tesoingresos_det WHERE codigo = '$codigo'";
                            $sqlTotalFuente = "SELECT COALESCE(COUNT(*),0) as total FROM tesoingresos_fuentes WHERE codigo = '$codigo' AND estado = 'S'";
                            $sqlFuentes = "SELECT f.codigo_fuente as codigo, f.nombre
                            FROM tesoingresos_fuentes tf
                            INNER JOIN ccpet_fuentes_cuipo f ON tf.fuente = f.codigo_fuente
                            WHERE codigo = '$codigo' AND estado = 'S' ";
                        }else{
                            $sqlTotalCuenta = "SELECT COALESCE(COUNT(cuentapres),0) as total FROM tesoingresos_det WHERE codigo = '$codigo'";
                            $sqlTotalFuente = "SELECT COALESCE(COUNT(*),0) as total FROM tesoingresos_det WHERE codigo = '$codigo' AND estado = 'S'";
                            $sqlFuentes = "SELECT f.codigo_fuente as codigo, f.nombre,tf.porcentaje,
                            tf.seccion,
                            tf.concepto,
                            tf.cuentapres,
                            cuenta_clasificadora
                            FROM tesoingresos_det tf
                            LEFT JOIN ccpet_fuentes_cuipo f ON tf.fuente = f.codigo_fuente
                            WHERE codigo = '$codigo' AND estado = 'S' ";
                        }
                        $totalCuentas = $con->select($sqlTotalCuenta)['total'];
                        $totalFuentes = $con->select($sqlTotalFuente)['total'];

                        $arrFuentes = $con->select_all($sqlFuentes);
                        if($request[$i]['tipo']=="S"){
                            $sqlCuenta = "SELECT cuentapres,cuenta_clasificadora,porcentaje,seccion,concepto FROM tesoingresos_det WHERE codigo = '$codigo'";
                            $cuenta = $con->select($sqlCuenta);
                            $arrFuentes[0]['cuentapres'] = $cuenta['cuentapres'];
                            $arrFuentes[0]['porcentaje'] = $cuenta['porcentaje'];
                            $arrFuentes[0]['seccion'] = $cuenta['seccion'];
                            $arrFuentes[0]['concepto'] = $cuenta['concepto'];
                            $arrFuentes[0]['cuenta_clasificadora'] = $cuenta['cuenta_clasificadora'];
                        }
                        if($totalCuentas > 0 && $totalFuentes > 0){
                            $isStatus = true;

                        }
                    }else if($request[$i]['is_cuenta']==1 || $request[$i]['is_tercero'] == 1){
                        $isStatus = true;
                        $request[$i]['concepto'] = $con->select("SELECT concepto FROM tesoingresos_det WHERE codigo = '$codigo'")['concepto'];
                    }
                    $request[$i]['is_status'] = $isStatus;
                    $request[$i]['fuentes'] = $arrFuentes;
                }
            }
            return $request;
        }

        public static function getParametroIngreso($ingreso){
            $con = getConexion();
            $sql = "SELECT * FROM tesoingresos WHERE estado='S' AND codigo = '$ingreso'";
            $request = $con->select_all($sql);
            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total ; $i++) {
                    $isStatus = false;
                    $codigo = $request[$i]['codigo'];
                    $arrFuentes = [];
                    if($request[$i]['is_cuenta']==2 && $request[$i]['is_tercero'] == 2 || ($request[$i]['is_cuenta']==2 && $request[$i]['is_tercero'] == 1 && $request[$i]['tipo']=="C")){
                        if($request[$i]['tipo']=="S"){
                            $sqlTotalCuenta = "SELECT COALESCE(COUNT(cuentapres),0) as total FROM tesoingresos_det WHERE codigo = '$codigo'";
                            $sqlTotalFuente = "SELECT COALESCE(COUNT(*),0) as total FROM tesoingresos_fuentes WHERE codigo = '$codigo' AND estado = 'S'";
                            $sqlFuentes = "SELECT f.codigo_fuente as codigo, f.nombre
                            FROM tesoingresos_fuentes tf
                            INNER JOIN ccpet_fuentes_cuipo f ON tf.fuente = f.codigo_fuente
                            WHERE codigo = '$codigo' AND estado = 'S' ";
                        }else{
                            $sqlTotalCuenta = "SELECT COALESCE(COUNT(cuentapres),0) as total FROM tesoingresos_det WHERE codigo = '$codigo'";
                            $sqlTotalFuente = "SELECT COALESCE(COUNT(*),0) as total FROM tesoingresos_det WHERE codigo = '$codigo' AND estado = 'S'";
                            $sqlFuentes = "SELECT f.codigo_fuente as codigo, f.nombre,tf.porcentaje,
                            tf.seccion,
                            tf.concepto,
                            tf.cuentapres,
                            cuenta_clasificadora
                            FROM tesoingresos_det tf
                            LEFT JOIN ccpet_fuentes_cuipo f ON tf.fuente = f.codigo_fuente
                            WHERE codigo = '$codigo' AND estado = 'S' ";
                        }
                        $totalCuentas = $con->select($sqlTotalCuenta)['total'];
                        $totalFuentes = $con->select($sqlTotalFuente)['total'];

                        $arrFuentes = $con->select_all($sqlFuentes);
                        if($request[$i]['tipo']=="S"){
                            $sqlCuenta = "SELECT cuentapres,cuenta_clasificadora,porcentaje,seccion,concepto FROM tesoingresos_det WHERE codigo = '$codigo'";
                            $cuenta = $con->select($sqlCuenta);
                            $arrFuentes[0]['cuentapres'] = $cuenta['cuentapres'];
                            $arrFuentes[0]['porcentaje'] = $cuenta['porcentaje'];
                            $arrFuentes[0]['seccion'] = $cuenta['seccion'];
                            $arrFuentes[0]['concepto'] = $cuenta['concepto'];
                            $arrFuentes[0]['cuenta_clasificadora'] = $cuenta['cuenta_clasificadora'];
                        }
                        if($totalCuentas > 0 && $totalFuentes > 0){
                            $isStatus = true;

                        }
                    }else if($request[$i]['is_cuenta']==1 || $request[$i]['is_tercero'] == 1){
                        $isStatus = true;
                        $request[$i]['concepto'] = $con->select("SELECT concepto FROM tesoingresos_det WHERE codigo = '$codigo'")['concepto'];
                    }
                    $request[$i]['is_status'] = $isStatus;
                    $request[$i]['fuentes'] = $arrFuentes;
                }
            }
            return $request[0];
        }

        public static function getCuentaCaja(){
            $con = getConexion();
            $sql = "SELECT TB2.nombre as nombre,TB1.cuentacaja as cuenta
            FROM tesoparametros TB1
            INNER JOIN cuentasnicsp TB2
            ON TB1.cuentacaja = TB2.cuenta
            WHERE TB2.estado='S'";
            $request = $con->select($sql);
            return $request;
        }

        public static function getContabilizaPago(){
            $con = getConexion();
            $sql = "SELECT conta_pago FROM tesoparametros";
            $request = $con->select($sql)["conta_pago"];
            return $request == 2;
        }

        public static function getRetencionDet($id){
            $con = getConexion();

            $sql = "SELECT
                det.*,
                cab.terceros,
                cab.tipo
            FROM
                tesoretenciones cab
            INNER JOIN 
                tesoretenciones_det det ON det.codigo = cab.codigo
            WHERE cab.id =?";
            $request = $con->select_all($sql,[$id]);
            return $request;
        }
    }
?>