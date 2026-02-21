<?php
    class ModificacionesModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function selectActosAdministrativos(){
            $vigencia = getVigenciaActual();
            $sql = "SELECT id_acuerdo as id,
            consecutivo, 
            numero_acuerdo as descripcion,
            valoradicion as adicion,
            valorreduccion as reduccion,
            valortraslado as traslado,
            valorinicial as inicial,
            tipo
            FROM ccpetacuerdos 
            WHERE estado='S' AND vigencia = $vigencia AND tipo != 'I' ORDER BY id_acuerdo DESC";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
