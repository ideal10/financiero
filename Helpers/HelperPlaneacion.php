<?php
    class HelperPlaneacion{

        public static function getIndicadores(string $programa){
            $con = new Mysql();
            $sql = "SELECT * FROM plan_indicativo_det_indicadores WHERE SUBSTRING(codigo,1,4) = '$programa'";
            $request = $con->select_all($sql);

            foreach ($request as &$indicador) {
                $intIdPlan = $indicador['plan_id'];
                $sql = "SELECT * FROM plan_indicativo_det_metas WHERE indicador = '{$indicador['codigo']}' AND plan_id = $intIdPlan";
                $metas = $con->select_all($sql);

                foreach ($metas as &$meta) { 
                    $meta['cuatrenio'] = json_decode($meta['cuatrenio'],true);
                    $meta['fuentes'] = [];
                    $meta['fuente'] = ["codigo"=>"","nombre"=>"","valor"=>0];
                    $meta['valor_total'] = 0;
                }

                $indicador['metas'] = $metas;
                $indicador['sector'] = $meta['sector'];
                $indicador['programa'] = $meta['programa'];
                $indicador['fuentes'] = [];
                $indicador['fuente'] = ["codigo"=>"","nombre"=>"","valor"=>0];
                $indicador['actividades'] = [];
                $indicador['actividad'] = "";
                $indicador['valor_total'] = 0;

                $strCodigoProducto = substr($indicador['codigo'],0,7);
                $producto = [
                    "codigo" =>$strCodigoProducto,
                    "nombre"=>getPaginacionProductos(1,1,$programa,$strCodigoProducto)['data'][0]['nombre']
                ];
                $indicador['producto'] = $producto;
            }
            unset($indicador);
            return $request;
        }

        public static function getNombreMeta($data){
            $con = new Mysql();
            $indicador = $data['indicador'];
            $meta = $data['meta'];
            $bpin = $data['bpin'];
            $vigencia = $data['vigencia'];
            $nombre="";

            $sql = "SELECT det.nombre
            FROM plan_inscripcion_proyectos cab
            INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
            INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
            INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id
            WHERE (pro.bpin = '$bpin' OR pro.id = $bpin) AND det.indicador = '$indicador'
            AND det.codigo = '$meta'";

            $request = $con->select($sql);
            if(!empty($request)){
                $nombre = $request['nombre'];
            }
            return $nombre;
        }

        public static function getMeta($data){
            $con = new Mysql();
            $indicador = $data['indicador'];
            $meta = $data['meta'];
            $bpin = $data['bpin'];
            $vigencia = $data['vigencia'];

            $sql = "SELECT det.*
            FROM plan_inscripcion_proyectos cab
            INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
            INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
            INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id
            WHERE (pro.bpin = '$bpin' OR pro.id = $bpin) AND det.indicador = '$indicador'
            AND det.codigo = '$meta'";
            

            $request = $con->select($sql);
            if(!empty($request)){
                $arrCuatrenio = json_decode($request['cuatrenio'],true);
                $arrPeriodo = array_values(array_filter($arrCuatrenio,function($e)use($vigencia){return $e['periodo'] == $vigencia; }))[0];
                $request['cantidad'] = $arrPeriodo['cantidad'];
                $request['periodo'] = $arrPeriodo['periodo'];
            }
            return $request;
        }
    }
?>