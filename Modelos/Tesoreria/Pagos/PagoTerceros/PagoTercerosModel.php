<?php
    class PagoTercerosModel extends Mysql {
        function __construct(){
            parent::__construct();
        }

        public function selectRetenciones(){
            $sql = "SELECT cab.id,det.codigo,cab.nombre,cab.tipo,det.destino 
            FROM tesoretenciones cab
            INNER JOIN tesoretenciones_det det ON cab.codigo = det.codigo
            WHERE cab.estado = 'S' GROUP BY cab.codigo ORDER BY cab.codigo";
            $request = $this->select_all($sql);
            $total = count($request);
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $request[$i]['opcion_nombre'] = "Retención";
                    $request[$i]['sigla'] = "R";
                    $request[$i]['todo'] = "T";
                }
            }
            return $request;
        }

        public function selectIngresos(){
            $sql = "SELECT codigo,nombre,tipo,terceros as destino FROM tesoingresos WHERE estado = 'S' ORDER BY codigo";
            $request = $this->select_all($sql);
            $total = count($request);
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $request[$i]['opcion_nombre'] = "Ingreso";
                    $request[$i]['sigla'] = "I";
                    $request[$i]['todo'] = "T";
                }
            }
            return $request;
        }
    }
?>
