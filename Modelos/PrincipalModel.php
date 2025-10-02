<?php
    class PrincipalModel extends Mysql{
        private $vigencia;
        function __construct(){
            parent::__construct();
            $this->vigencia = date("Y");
        }
        public function selectTareas(){
            $sql="SELECT DATE_FORMAT(tb1.fechasig,'%d/%m/%Y') as fecha,tb2.descripcionr as tarea,
            tb1.codigo,tb1.codradicacion,tb1.proceso,tb1.tipot,tb1.estado
            FROM planacresponsables tb1
            INNER JOIN planacradicacion tb2 ON tb2.numeror = tb1.codradicacion
            WHERE tb1.estado='AN' AND tb1.usuariocon = '$_SESSION[cedulausu]' AND YEAR(tb1.fechasig) = '$this->vigencia'
            AND tb2.usuarior = '$_SESSION[cedulausu]'
            ORDER BY tb1.codigo ASC;";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectPublicaciones(){
            $sql = "SELECT *,DATE_FORMAT(fecha_inicio,'%d/%m/%Y') as fecha FROM infor_interes ORDER BY DATE(fecha_inicio) DESC";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
