<?php
    class PeriodosModel extends Mysql{
        private $intConsecutivo;
        private $intValor;
        private $strNombre;

        function __construct(){
            parent::__construct();
        }

        public function insertData(int $intValor,string $strNombre){
            $this->strNombre = $strNombre;
            $this->intValor = $intValor;
            $sql = "SELECT * FROM humperiodos WHERE nombre = '$this->strNombre'";
            $request = $this->select_all($sql);
            $return = "";
            if(empty($request)){
                $sql="INSERT INTO humperiodos(dias,nombre,estado) VALUES(?,?,?)";
                $return = $this->insert($sql,[$this->intValor,$this->strNombre,"S"]);
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function updateData(int $intConsecutivo,int $intValor,string $strNombre){
            $this->intValor = $intValor;
            $this->intConsecutivo = $intConsecutivo;
            $this->strNombre = $strNombre;
            $sql = "SELECT * FROM humperiodos WHERE nombre = '$this->strNombre' AND id_periodo != $this->intConsecutivo";
            $request = $this->select_all($sql);
            $return = "";
            if(empty($request)){
                $sql="UPDATE humperiodos SET dias=?, nombre =?  WHERE id_periodo = $this->intConsecutivo";
                $return = $this->update($sql,[$this->intValor,$this->strNombre]);
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function updateStatus(int $intConsecutivo,string $estado){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE humperiodos SET estado = '$estado' WHERE id_periodo = $this->intConsecutivo";
            $request = $this->update($sql,[$estado]);
            return $request;
        }
        public function selectEdit($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM humperiodos WHERE id_periodo = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }
        public function selectSearch(){
            $sql = "SELECT * FROM humperiodos ORDER BY id_periodo DESC";
            $request = $this->select_all($sql);
            $total = count(is_array($request ?? null) ? $request : []);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
            }
            return $request;
        }
    }
?>
