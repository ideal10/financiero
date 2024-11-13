<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class BalanceModel extends Mysql{
        private $strFechaInicial;
        private $strFechaFinal;

        function __construct(){
            parent::__construct();
        }
        public function selectNiveles(){
            $sql = "SELECT * FROM nivelesctas WHERE estado='S' ORDER BY id_nivel";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectCentros(){
            $sql = "SELECT id_cc as codigo,nombre FROM centrocosto WHERE estado='S' AND  entidad='S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectCuentas(){
            $sql ="SELECT cuenta as codigo,nombre FROM cuentasnicsp WHERE tipo = 'Auxiliar' AND LENGTH(cuenta) = 9 AND estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectCentroExterno(){
            $sql = "SELECT codigo, base, nombre, usuario FROM redglobal WHERE tipo = 'EX' ORDER BY id";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectCriterios(){
            $arrCriterio = [];
            $strCriterio ="";
            $sql = "SELECT id_cc FROM centrocosto WHERE entidad='N'";
            $request = $this->select_all($sql);
            foreach ($request as $r) {
                $strCriterio.="AND comprobante_det.centrocosto <> ".$r['id_cc'];
                array_push($arrCriterio,$r['id_cc']);
            }
            return array("data"=>$arrCriterio,"str_data"=>$strCriterio);
        }
    }
?>
