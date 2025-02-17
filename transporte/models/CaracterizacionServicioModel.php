<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class CaracterizacionServicioModel extends Mysql{
        private $intConsecutivo;
        private $strNombre;
        private $intVigencia;

        function __construct(){
            parent::__construct();
            $this->intVigencia = date_create(date("Y-m-d"))->format('Y');
        }
        public function selectData(){
            $sql = "SELECT * FROM trans_caracterizacion_servicio ORDER BY id DESC";
            $request = $this->select_all($sql);
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
            }
            return $request;
        }
        public function insertData(string $strNombre){
            $this->strNombre = $strNombre;
            $sql = "SELECT * FROM trans_caracterizacion_servicio WHERE nombre = '$this->strNombre'";
            $request = $this->select_all($sql);
            $return = "";
            if(empty($request)){
                $sql="INSERT INTO trans_caracterizacion_servicio(nombre,estado) VALUES(?,?)";
                $return = $this->insert($sql,[$this->strNombre,"S"]);
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function updateData(int $intConsecutivo,string $strNombre){
            $this->strNombre = $strNombre;
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM trans_caracterizacion_servicio WHERE nombre = '$this->strNombre' AND id != $this->intConsecutivo";
            $request = $this->select_all($sql);
            $return = "";
            if(empty($request)){
                $sql="UPDATE trans_caracterizacion_servicio SET nombre=? WHERE id = $this->intConsecutivo";
                $return = $this->update($sql,[$this->strNombre]);
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function selectEdit($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM trans_caracterizacion_servicio WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }
        public function updateStatus(int $intConsecutivo,string $estado){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE trans_caracterizacion_servicio SET estado = '$estado' WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,[$estado]);
            return $request;
        }
    }
?>
