<?php
    class HelperPlaneacion{

        public static function getIndicadores(string $programa){
            $con = getConexion();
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
            $con = getConexion();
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
            $con = getConexion();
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
                $arrPeriodo = array_values(array_filter(is_array($arrCuatrenio ?? null) ? $arrCuatrenio : [],function($e)use($vigencia){return $e['periodo'] == $vigencia; }))[0];
                $request['cantidad'] = $arrPeriodo['cantidad'];
                $request['periodo'] = $arrPeriodo['periodo'];
            }
            return $request;
        }

        public static function getSectoresBancoProyectos(){
            $con = getConexion();
            $sql = "SELECT 
            cab.sector as codigo,
            se.nombre
            FROM plan_banco_proyectos cab 
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            GROUP BY cab.sector ORDER BY cab.sector";
            $request = $con->select_all($sql);
            return $request;
        }

        public static function getProgramasBancoProyectos(){
            $con = getConexion();
            $sql = "SELECT 
            cab.sector,
            cab.programa as codigo,
            pro.nombre
            FROM plan_banco_proyectos cab 
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            $sector GROUP BY cab.programa ORDER BY cab.sector";
            $request = $con->select_all($sql);
            return $request;
        }

        public static function getProductosBancoProyectos($programa=""){
            $con = getConexion();
            $sql = "SELECT 
            cab.programa,
            SUBSTR(det.indicador,1,7) as codigo,
            cpro.producto as nombre
            FROM plan_banco_proyectos cab 
            INNER JOIN plan_banco_proyectos_det det ON det.banco_proyecto_id = cab.id
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetproductos cpro ON cpro.cod_producto = SUBSTR(det.indicador,1,7)
            GROUP BY SUBSTR(det.indicador,1,7) ORDER BY cab.sector";
            $request = $con->select_all($sql);
            return $request;
        }

        public static function getIndicadoresBancoProyectos($producto=""){
            $con = getConexion();
            $sql = "SELECT 
            cpro.cod_producto as producto,
            det.indicador as codigo,
            cpro.indicador_producto as nombre
            FROM plan_banco_proyectos cab 
            INNER JOIN plan_banco_proyectos_det det ON det.banco_proyecto_id = cab.id
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetproductos cpro ON cpro.codigo_indicador = det.indicador
            GROUP BY det.indicador ORDER BY cab.sector";
            $request = $con->select_all($sql);
            return $request;
        }

        public static function getMetasBancoProyectos($indicador=""){
            $con = getConexion();
            $sql = "SELECT 
            det.indicador,
            cab.bpin,
            det.meta as codigo
            FROM plan_banco_proyectos cab 
            INNER JOIN plan_banco_proyectos_det det ON det.banco_proyecto_id = cab.id
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            GROUP BY det.meta ORDER BY det.indicador";
            $request = $con->select_all($sql);
            foreach ($request as &$det) {
                $det['nombre'] = HelperPlaneacion::getNombreMeta([
                    "indicador"=>$det['indicador'],
                    "bpin"=>$det['bpin'],
                    "meta"=>$det['codigo'],
                ]);
            }
            unset($det);
            return $request;
        }

        public static function getCuatrenio($id) {
            $con = getConexion();
            $sql = "SELECT 
                PG.vigencia_inicial,
                PG.vigencia_final
            FROM 
                plan_pdt AS P 
            INNER JOIN 
                plan_indicativo_cab plan ON plan.pdt_id = P.id 
            INNER JOIN 
                para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id 
            WHERE 
                P.estado = 'S' AND plan.id = ?
            ORDER BY 
                P.id";
            $request = $con->select($sql,[$id]);
            $vigencias = [];
            $vigenciaInicial = $request["vigencia_inicial"];
            $vigenciaFinal = $request["vigencia_final"];

            for($i = $vigenciaInicial;$i <= $vigenciaFinal;$i++){
                array_push($vigencias,$i);
            }
            
            return $vigencias;
        }
    }
?>