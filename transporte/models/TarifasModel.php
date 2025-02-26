<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class TarifasModel extends Mysql{
        private $intConsecutivo;
        private $intTipo;
        private $intPorcentaje;
        private $strNombre;
        private $intPaginas;
        private $intPaginaNow;
        private $intInicio;
        function __construct(){
            parent::__construct();
        }

        public function insertData(int $intTipo,float $intPorcentaje,string $strNombre,array $arrVehiculos){
            $this->intTipo = $intTipo;
            $this->intPorcentaje = $intPorcentaje;
            $this->strNombre = $strNombre;
            $strVehiculos = implode(",",$arrVehiculos);
            $return = "";
            $sql = "SELECT * FROM trans_tarifas_cab WHERE nombre = '$strNombre'";
            $request = $this->select_all($sql);
            if(empty($request)){
                $sql = "SELECT * FROM trans_tarifas_tipos WHERE tipo IN ($strVehiculos)";
                $request = $this->select_all($sql);
                if(empty($request)){
                    $sql = "INSERT INTO trans_tarifas_cab (nombre,tipo,porcentaje,estado) VALUES(?,?,?,?)";
                    $return = $this->insert($sql,[$this->strNombre,$this->intTipo,$this->intPorcentaje,"S"]);
                    $this->intConsecutivo = $return;
                    foreach ($arrVehiculos as $det) {
                        $sql = "INSERT INTO trans_tarifas_tipos (tarifa_id,tipo) VALUES(?,?)";
                        $this->insert($sql,[$this->intConsecutivo,$det]);
                    }
                }else{
                    $return ="existe_tipo";
                }
            }else{
                $return ="existe";
            }
            return $return;
        }
        public function insertDet(int $intConsecutivo,array $arrRangos){
            $this->intConsecutivo = $intConsecutivo;
            $this->delete("DELETE FROM trans_tarifas_det WHERE tarifa_id = $this->intConsecutivo");
            foreach ($arrRangos as $det) {
                $sql = "INSERT INTO trans_tarifas_det (tarifa_id,tipo,porcentaje,desde,hasta) VALUES(?,?,?,?,?)";
                $this->insert($sql,[$this->intConsecutivo,$det['limite'],$det['porcentaje'],$det['desde'],$det['hasta']]);
            }
        }
        public function updateData(int $intConsecutivo,int $intMes,int $intVigencia,float $floPorcentajeMoratorio,float $floPorcentajeCorriente){
            $this->intConsecutivo = $intConsecutivo;
            $this->intMes = $intMes;
            $this->intVigencia = $intVigencia;
            $this->floPorcentajeMoratorio = $floPorcentajeMoratorio;
            $this->floPorcentajeCorriente = $floPorcentajeCorriente;
            $sql = "SELECT * FROM interes WHERE vigencia = $this->intVigencia AND mes = $this->intMes AND id != $this->intConsecutivo";
            $request = $this->select($sql);
            $return = "";
            if(empty($request)){
                $sql = "UPDATE interes SET vigencia=?,mes=?,moratorio=?, corriente=? WHERE id = $this->intConsecutivo";
                $arrData = [$this->intVigencia,$this->intMes,$this->floPorcentajeMoratorio,$this->floPorcentajeCorriente];
                $return = $this->update($sql,$arrData);
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function selectEdit(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM interes WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }
        public function selectSearch(string $intPaginas,string $intPaginaNow,string $intVigencia){
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $this->intVigencia = $intVigencia;

            $limit ="";

            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            $sql = "SELECT * FROM interes WHERE vigencia LIKE '%$this->intVigencia' ORDER BY id DESC $limit";
            $sqlTotal = "SELECT count(*) as total FROM interes WHERE vigencia LIKE '%$this->intVigencia' ORDER BY id DESC";
            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$this->intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);
            $total =count($request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
                $request[$i]['mes'] = $this->arrMeses[$request[$i]['mes']];
            }
            return array("data"=>$request,"total"=>$totalPages);
        }
        public function selectTipos(){
            $sql = "SELECT * FROM trans_caracterizacion_tipo ORDER BY nombre ASC";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
