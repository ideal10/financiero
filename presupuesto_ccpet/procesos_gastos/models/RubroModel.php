<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class RubroModel extends Mysql{
        private $intVigencia;

        public function __construct($vigencia=""){
            parent::__construct();
            $this->intVigencia = $vigencia == "" ? getVigenciaActual() : $vigencia;
        }

        /* public function selectBpim(){
            $sql = "SELECT DISTINCT
            cp.id,
            cp.codigo,
            cp.vigencia as vigencia_proyecto,
            cp.nombre,
            pro.indicador,
            pro.sector,
            pro.programa,
            pro.producto,
            sec.nombre as nombre_sector,
            cpro.nombre as nombre_programa,
            p.producto as nombre_producto,
            cpp.id_fuente as fuente,
            secp.id_seccion_presupuestal as seccion,
            secp.nombre as nombre_seccion,
            cpp.vigencia_gasto as vigencia,
            cpp.medio_pago as pago
            FROM ccpproyectospresupuesto cp
            LEFT JOIN ccpproyectospresupuesto_presupuesto cpp ON cpp.codproyecto = cp.id
            INNER JOIN ccpproyectospresupuesto_productos pro ON pro.codproyecto = cp.id
            INNER JOIN ccpetsectores sec ON pro.sector = sec.codigo
            INNER JOIN ccpetprogramas cpro ON cpro.codigo = pro.programa
            INNER JOIN ccpetproductos p ON p.cod_producto = pro.producto AND pro.indicador = p.codigo_indicador
            INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = cp.idunidadej
            WHERE cp.estado = 'S' AND cp.vigencia =$this->intVigencia ORDER BY cpp.id DESC";
            $request = $this->select_all($sql);
            // Proyectos inversion con traslados
            $total = count($request);
            for ($i=0; $i < $total ; $i++) {
                $element = $request[$i];
                $sql="SELECT bpim,programatico,fuente,codigo_vigenciag,medio_pago FROM ccpet_traslados WHERE bpim = '$element[codigo]' AND programatico = '$element[indicador]' AND vigencia = $this->intVigencia";
                $arrTraslado = $this->select_all($sql);
                foreach ($arrTraslado as $det) {
                    if($element['codigo']==$det['bpim'] && $element['indicador']==$det['programatico']){
                        $arrExiste = array_filter($request,function($e) use($det){
                            return $det['bpim']==$e['codigo'] && $det['programatico'] == $e['indicador'] && $det['fuente'] == $e['fuente'];
                        });
                        if(empty($arrExiste)){
                            $arrNuevoRubro = $element;
                            $arrNuevoRubro['fuente'] = $det['fuente'];
                            $arrNuevoRubro['vigencia'] = $det['codigo_vigenciag'];
                            $arrNuevoRubro['pago'] = $det['medio_pago'];
                            array_push($request,$arrNuevoRubro);
                        }
                    }
                }
            }
            // Proyectos inversion con adición
            $total = count($request);
            for ($i=0; $i < $total ; $i++) {
                $element = $request[$i];
                $sql="SELECT bpim,programatico,fuente,codigo_vigenciag,medio_pago FROM ccpet_adiciones WHERE bpim = '$element[codigo]' AND programatico = '$element[indicador]' AND vigencia = $this->intVigencia";
                $arrTraslado = $this->select_all($sql);
                foreach ($arrTraslado as $det) {
                    if($element['codigo']==$det['bpim'] && $element['indicador']==$det['programatico']){
                        $arrExiste = array_filter($request,function($e) use($det){
                            return $det['bpim']==$e['codigo'] && $det['programatico'] == $e['indicador'] && $det['fuente'] == $e['fuente'];
                        });
                        if(empty($arrExiste)){
                            $arrNuevoRubro = $element;
                            $arrNuevoRubro['fuente'] = $det['fuente'];
                            $arrNuevoRubro['vigencia'] = $det['codigo_vigenciag'];
                            $arrNuevoRubro['pago'] = $det['medio_pago'];
                            array_push($request,$arrNuevoRubro);
                        }
                    }
                }
            }
            return $request;
        } */

        public function selectBpim(){
            $sql = "SELECT DISTINCT
                        cp.id,
                        cp.codigo,
                        cp.vigencia AS vigencia_proyecto,
                        cp.nombre,
                        COALESCE(cpp.indicador_producto, 0) AS indicador,
                        COALESCE(cpp.id_fuente, 0) AS fuente,
                        secp.id_seccion_presupuestal AS seccion,
                        secp.nombre AS nombre_seccion,
                        COALESCE(cpp.vigencia_gasto, '01') AS vigencia,
                        COALESCE(cpp.medio_pago, '') AS pago,
                        COALESCE(cpp.metas, 0) AS meta
                    FROM ccpproyectospresupuesto cp
                    LEFT JOIN ccpproyectospresupuesto_presupuesto cpp
                        ON cpp.codproyecto = cp.id
                    INNER JOIN ".\Modules\Presupuesto\Dependencias\CatalogoDependencias::UNA_POR_CODIGO." secp
                        ON secp.id_seccion_presupuestal = cp.idunidadej
                    WHERE cp.estado = 'S'
                    AND cp.vigencia = $this->intVigencia
                    ORDER BY cp.id DESC";

            $request = $this->select_all($sql);
            foreach ($request as &$pro) {
                $strBpin = $pro['codigo'];
                $strDependencia = $pro['seccion'];
                $strMedioPago = $pro['pago'];
                $strFuente = $pro['fuente'] == "NULL" ? "" : $pro['fuente'];
                $strMeta = $pro['meta'] != "" && $pro['meta'] != 0 ? $pro['meta'] : "";
                $strIndicador = $pro['indicador'];
                $saldo = 0;
                $arrIndicador = explode(".",formatCodigo($strIndicador,[2,2,3,2]));
                $strSector = $arrIndicador[0];
                $strPrograma = $arrIndicador[0].$arrIndicador[1];
                $strProducto = $arrIndicador[0].$arrIndicador[1].$arrIndicador[2];

                $arrPtto = getPttoEstadoRubro([
                    "tipo_presupuesto" => 3,
                    "bpin" => $strBpin,
                    "dependencia" => $strDependencia,
                    "indicador"=>$strIndicador,
                    "vigencia" => $this->intVigencia,
                    "medio_pago"=>$strMedioPago,
                    "fuente"=>$strFuente,
                    "meta"=>$strMeta
                ]);

                if(!empty($arrPtto)){
                    $saldo = $arrPtto['saldo'];
                }


                $pro['sector'] = $strSector;
                $pro['programa'] = $strPrograma;
                $pro['producto'] = $strProducto;
                $pro['nombre_sector'] = getPaginacionSectores(1,1,$strSector)['data'][0]['nombre'];
                $pro['nombre_programa'] = getPaginacionProgramas(1,1,$strSector,$strPrograma)['data'][0]['nombre'];
                $pro['nombre_producto'] = getPaginacionProductos(1,1,$strPrograma,$strProducto)['data'][0]['nombre'];
                $pro['nombre_indicador'] = getPaginacionIndicadores(1,1,$strProducto,$pro['indicador'])['data'][0]['nombre'];
                $pro['programa_format'] = formatCodigo($pro['programa'],[2,2]);
                $pro['producto_format'] = formatCodigo($pro['producto'],[2,2,3]);
                $pro['indicador_format'] = formatCodigo($pro['indicador'],[2,2,3,2]);
                $pro['saldo'] = $saldo;
                $pro['saldo_format'] = formatNum($pro['saldo']);
                $pro['meta'] = $strMeta;
                $pro['nombre_meta'] = getPlanNombreMeta([
                    "bpin"=>$strBpin,
                    "meta"=>$strMeta,
                    "indicador"=>$strIndicador,
                    "vigencia"=>$this->intVigencia
                ]);
            }
            return $request;
        }

        public function selectSectores(){
            $sql = "SELECT codigo, nombre FROM ccpetsectores";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectVigencias(){
            $sql = "SELECT codigo,nombre FROM ccpet_vigenciadelgasto WHERE version = (SELECT MAX(version) FROM ccpet_vigenciadelgasto)";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectFuentes(){
            $sql="SELECT codigo_fuente as codigo, nombre
            FROM ccpet_fuentes_cuipo
            WHERE version = '1' ORDER BY codigo_fuente";
            $request = $this->select_all($sql);
            return $request;
        }

        public function insertData(array $data){
            $return = 0;
            foreach ($data as $d) {
                if(!$d['is_saved']){
                    $id = searchConsec("ccpproyectospresupuesto_presupuesto", "id");
                    $sql = "INSERT INTO ccpproyectospresupuesto_presupuesto(id,codproyecto,id_fuente,medio_pago,valorcsf,valorssf,estado,indicador_producto,
                    metas,politicas_publicas,vigencia_gasto) VALUES(?,?,?,?,?,?,?,?,?,?,?)";
                    $arrValues = [$id,$d['id'],$d['fuente'],$d['pago'],0,0,"S",$d['indicador'],0,1000,$d['vigencia']];
                    $this->insert($sql,$arrValues);
                    $return = $id;
                    insertAuditoria("ccpet_auditoria","ccpet_funciones_id",1,"Crear",$id);
                }
            }
            return $return;
        }

        private function selectVigenciaActual(){
            $sql="SELECT anio FROM admbloqueoanio WHERE bloqueado='N' ORDER BY anio DESC";
            return $this->select($sql)['anio'];
        }
    }
?>
