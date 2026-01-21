<?php
    class HelperPlaneacion{
        public static function getProyectoBpin($id,$ptto=false){
            $con = new Mysql();
            $sql = "SELECT 
            cab.id,
            cab.bpin,
            cab.sector,
            cab.objeto,
            cab.programa,
            cab.subprograma,  
            sec.nombre as nombre_seccion,
            dep.nombre as nombre_dependencia,
            pdt.nombre_pdt as nombre_plan,
            pro.nombre as nombre_programa,
            pro.nombre_subprograma,
            se.nombre as nombre_sector,
            cab.estado,
            cab.pdt_id as plan,
            cab.estado_proyecto,
            cab.dependencia,
            cab.seccion,
            cab.inscrito,
            DATE_FORMAT(cab.fecha_registro,'%d/%m/%Y') as fecha_registro,
            DATE_FORMAT(cab.fecha_registro,'%Y') as vigencia,
            DATE_FORMAT(cab.fecha_actualizacion,'%d/%m/%Y') as fecha_actualizacion,
            CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo,
            pg.vigencia_inicial,
            ar.nombrearea as responsable
            FROM plan_banco_proyectos cab 
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            LEFT JOIN pptouniejecu sec ON sec.id_cc = cab.seccion
            LEFT JOIN pptoseccion_presupuestal dep ON dep.id_seccion_presupuestal = cab.dependencia AND YEAR(cab.fecha_registro) = dep.vigencia
            LEFT JOIN planacareas ar ON ar.codarea = cab.responsable
            WHERE cab.id = $id";

            $data = $con->select($sql);
            $version = getVersionFuentesCcpet();

            $arrPeriodos = [];
            for ($i=$data['vigencia_inicial']; $i < $data['vigencia_inicial']+4; $i++) {  array_push($arrPeriodos,$i); }

            $totalFuentes = 0;
            $strBpin = $data['bpin'];
            $intVigencia = $data['vigencia'];
            $intId = $data['id'];
            $intPlan = $data['plan'];
            $strSector = $data['sector'];
            $strPrograma = $data['programa'];
            $strSubprograma = $data['subprograma'];
            $strDependencia = $data['dependencia'];
            $arrIndicadores = HelperPlaneacion::getIndicadores($strPrograma);
            $arrRubros = [];
            $arrEstadoPtto = [];

            if($ptto){
                $arrEstadoPtto = HelperPresupuesto::getEstadoRubro([
                    "tipo_presupuesto" => 3,
                    "bpin" => $strBpin,
                    "dependencia" => $strDependencia,
                    "vigencia" => $intVigencia,
                    "medio_pago"=>"CSF"
                ]);
            }


            $sql = "SELECT pe.id,pe.nombre 
            FROM plan_indicativo_cab cab
            INNER JOIN plan_indicativo_det_lineas li ON li.plan_id =  cab.id
            INNER JOIN plan_eje_estrategico pe ON cab.pdt_id = pe.pdt_id AND li.linea_id = pe.id 
            WHERE cab.pdt_id = $intPlan AND cab.programa = '$strPrograma' AND cab.sector = '$strSector'";
            $arrLineas = $con->select_all($sql); 

            foreach ($arrIndicadores as &$indicador) {
                $indicador['proyecto_id'] = $intId;
                $metas = $indicador['metas'];
                $sqlActividades = "SELECT id as codigo, descripcion,indicador FROM plan_banco_proyectos_det_actividades
                WHERE banco_proyecto_id = '$intId' AND indicador = '{$indicador['codigo']}'";

                $arrActividades = $con->select_all($sqlActividades);
                $strActividades ="";

                if(!empty($arrActividades)){
                    $strActividades = implode(",",array_column($arrActividades,"descripcion"));
                }

                foreach ($metas as &$meta) {
                    $sql = "SELECT det.fuente as codigo,f.nombre,det.valor,det.indicador,det.meta 
                    FROM plan_banco_proyectos_det det
                    INNER JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                    WHERE det.banco_proyecto_id = '$intId' AND f.version = $version 
                    AND det.indicador = '{$indicador['codigo']}' AND det.meta = '{$meta['codigo']}'";
                    $arrFuentes = $con->select_all($sql);
                    $total = 0;
                    
                    foreach ($arrFuentes as &$fuente) { 
                        $total+=$fuente['valor']; 
                        $fuente['proyecto_id'] = $intId;
                        array_push($arrRubros,[
                            "codigo"=>$fuente['codigo'],
                            "nombre"=>$fuente['nombre'],
                            "indicador"=>$indicador['codigo'],
                            "codigo_meta"=>$meta['codigo'],
                            "nombre_meta"=>$meta['nombre'],
                            "codigo_indicador"=>$indicador['codigo'],
                            "nombre_indicador"=>$indicador['nombre'],
                            "codigo_producto"=>$indicador['producto']['codigo'],
                            "nombre_producto"=>$indicador['producto']['nombre'],
                            "valor"=>$fuente['valor'],
                        ]);
                    }
                    unset($fuente);
                    $meta['fuentes'] = $arrFuentes;
                    $meta['valor_total'] = $total;
                    $meta['proyecto_id'] = $intId;
                    $totalFuentes +=$total;
                }
                
                $indicador['metas'] = $metas;
                $indicador['actividades'] = $arrActividades;
                unset($meta);
            }
            
            $data['indicadores'] = $arrIndicadores;
            $data['rubros']= $arrRubros;
            $data['lineas'] = $arrLineas;
            $data['estado_ptto'] = $arrEstadoPtto;
            $data['lineas_nombre'] = implode(",",array_column($arrLineas,"nombre"));
            $data['valor_proyecto'] = $totalFuentes;
            $data['periodos'] = $arrPeriodos;
            return $data;
        }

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
    }
?>