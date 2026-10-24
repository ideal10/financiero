<?php
    class TesoImprimirLegalizacionesModel extends Mysql {
        public function __construct(){
            parent::__construct();
        }

        public function getLegalizaciones($params) {
            if (!empty($params["fechaIni"]) && !empty($params["fechaFin"])) {
                $searchFecha = " AND l.fecha BETWEEN '$params[fechaIni]' AND '$params[fechaFin]' ";
            }

            if (!empty($params["conseIni"]) && !empty($params["conseFin"])) {
                $searchConsec = " AND l.consecutivo BETWEEN '$params[conseIni]' AND '$params[conseFin]' ";
            }

            if (!empty($params["search"])) {
                $search = " AND l.detalle LIKE '%$params[search]%'";
            }
            
            $sql = "SELECT l.id, l.consecutivo, l.fecha, l.cod_obligacion, l.valor_obligacion, l.valor_legalizacion, l.detalle, l.estado, orden.tercero, orden.conceptorden AS objeto_obligacion
            FROM teso_legalizacion AS l
            INNER JOIN tesoordenpago AS orden
            
            ON l.cod_obligacion = orden.id_orden AND orden.tipo_mov = '201'
            WHERE l.id > 0 $searchFecha $searchConsec $search
            ORDER BY l.consecutivo DESC";
            $data = $this->select_all($sql);
            foreach ($data as $key => $value) {
                $data[$key]["nomTercero"] = getNombreTercero($value["tercero"]);
            }
            return $data;
        }
    }
?>