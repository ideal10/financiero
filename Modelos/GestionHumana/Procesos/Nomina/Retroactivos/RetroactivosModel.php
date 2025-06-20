<?php
    class RetroactivosModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function selectNovedades(){
            $sql = "SELECT
            cab.id,
            cab.vigencia,
            cab.mes,
            cab.descripcion,
            mon.nombre
            FROM hum_novedadespagos_cab cab
            INNER JOIN meses mon ON mon.id = cab.mes
            WHERE cab.prenomina !=0 ORDER BY cab.id DESC";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
