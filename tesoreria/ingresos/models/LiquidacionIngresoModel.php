<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class LiquidacionIngresoModel extends Mysql{

        function __construct(){
            parent::__construct();
        }

        public function selectTerceros(){
            $sql="SELECT cedulanit as codigo,
            CASE WHEN razonsocial IS NULL OR razonsocial = ''
            THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
            ELSE razonsocial END AS nombre FROM terceros ORDER BY id_tercero";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectCentroCostos(){
            $sql = "SELECT id_cc as codigo, nombre FROM centrocosto WHERE estado='S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectIngresos(){
            $sql = "SELECT * FROM tesoingresos WHERE estado='S'";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $isStatus = false;
                    $codigo = $request[$i]['codigo'];
                    if($request[$i]['is_cuenta']==2 && $request[$i]['is_tercero'] == 2){
                        $sqlCuenta = "SELECT COALESCE(COUNT(cuentapres),0) as total FROM tesoingresos_det WHERE codigo = '$codigo'";
                        $sqlFuente = "SELECT COALESCE(COUNT(*),0) as total FROM tesoingresos_fuentes WHERE codigo = '$codigo' AND estado = 'S'";
                        $cuentas = $this->select($sqlCuenta)['total'];
                        $fuentes = $this->select($sqlFuente)['total'];
                        if($cuentas > 0 && $fuentes > 0){
                            $isStatus = true;
                        }
                    }else if($request[$i]['is_cuenta']==1 || $request[$i]['is_tercero'] == 1){
                        $isStatus = true;
                    }
                    $request[$i]['is_status'] = $isStatus;
                }
            }
            return $request;
        }
    }
?>
