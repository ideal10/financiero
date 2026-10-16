<?php 
    class EjecucionCuentasUtiles{
        private $bases;
        protected $arbolInversion;
        protected $arbolGastos;
        protected $arbolIngresos;
        protected $rubro;
        
        public function __construct(){
            $this->bases = getBases();
            $this->rubro = new Rubros();
        }

        public function setArbolIngresos(){
            $this->arbolIngresos = getPttoCuentasIngresos();
        }

        public function setArbolGastos(){
            $this->arbolGastos = getPttoCuentasGastosCcpet();
        }

        public function setArbolInversion(){
            $this->arbolInversion = getCuentasGastosInversion();
        }

        public function basesPreparadas($arrFiltros){
            $arrDependenciasLoop = $this->getSeccionesPresupuestales();
            $arrBases = $this->bases;
            $arrBasesTemp = [];
            $arrDependencias = $arrFiltros['dependencias'];
            $arrSecciones = $arrFiltros['secciones'];
            if(!empty($arrSecciones)){
                foreach ($arrSecciones as $seccion) {
                    $base = array_values(array_filter($arrBases,function($e)use($seccion){ return $seccion == "'$e[codigo]'"; }))[0];
                    $con = connectBase($base['base'], $base['usuario']);
                    $base['conexion'] = $con;
                    array_push($arrBasesTemp,$base);
                }
                $arrBases = $arrBasesTemp;
            }else{
                foreach($arrBases as $base){
                    $con = connectBase($base['base'], $base['usuario']);
                    $base['conexion'] = $con;
                    array_push($arrBasesTemp,$base);
                }
                $arrBases = $arrBasesTemp;
            }

            if(!empty($arrDependencias)){
                $arrTemp = [];
                foreach ($arrDependenciasLoop as $data) { 
                    if(in_array("'$data[codigo]'",$arrDependencias)){$arrTemp[] = $data;}
                }
                $arrDependenciasLoop = $arrTemp;
            }

            return [
                "bases"=>$arrBases,
                "dependencias"=>$arrDependenciasLoop
            ];
        }

        public function getSeccionesPresupuestales(){
            $arrBases = $this->bases;
            $arrDependencias = [];
            foreach ($arrBases as $base) {
                $con = connectBase($base['base'], $base['usuario']);
                $sql = "SELECT 
                    id_seccion_presupuestal as codigo, 
                    nombre,
                    id_unidad_ejecutora as seccion 
                FROM 
                    pptoseccion_presupuestal 
                WHERE 
                    estado='S'";

                $dependencias = $con->select_all($sql);
                foreach ($dependencias as $dependencia) {
                    $dependencia['unidad'] = $base['codigo']; 
                    $arrDependencias[] = $dependencia;
                }
            }

            return $arrDependencias;
        }

        public function getClasificadores($modo="cab",$clasificadores=[],$tipo=""){
            $rubros = [];
            $con = getConexion();
            
            if($modo=="cab"){
                $sql = "SELECT id,nombre FROM ccpet_clasificadorgastos_cab WHERE estado = 1";
                if($tipo=="ingresos"){
                     $sql = "SELECT id,nombre FROM ccpet_clasificadoringresos_cab WHERE estado = 1";
                }
                $rubros = $con->select_all($sql);
            }else{
                if(!empty($clasificadores)){
                    $clasificadores = implode(",",$clasificadores);
                    $sql = "SELECT rubros FROM ccpet_clasificadorgastos_det WHERE id_clasificador IN ($clasificadores) AND tipo ='C'";
                    if($tipo=="ingresos"){
                        $sql = "SELECT rubros FROM ccpet_clasificadoringresos_det WHERE id_clasificador IN ($clasificadores) AND tipo ='C'";
                    }

                    $request = $con->select_all($sql);
                    foreach ($request as $data) {
                        $rubros[] = $data['rubros'];
                    }
                }
            }
            return $rubros;
        }

        public function validarPresupuesto($definitivo,$disponibilidad,$compromiso,$obligacion,$egreso,$saldo){
            
            $flag=false;
            if($definitivo < 0){
                $flag = true;
            }if($saldo < 0 ){
                $flag = true;
            }if(round($compromiso) > round($disponibilidad)){
                $flag = true;
            }if($obligacion > $compromiso){
                $flag = true;
            }if($egreso > $obligacion){
                $flag = true;
            }
            return $flag;
        }

        public function getDatosIniciales($tipo="gastos"){
            if($tipo == "gastos"){
                $arrData = [
                    "dependencias"=>$this->getSeccionesPresupuestales(),
                    "tipos"=>getTiposGastosCcpet(),
                    "fuentes"=>getFuentesCcpet(),
                    "areas"=>getAreasPlaneacion(),
                    "secciones"=>$this->bases,
                    "sectores"=>HelperPlaneacion::getSectoresBancoProyectos(),
                    "programas"=>HelperPlaneacion::getProgramasBancoProyectos(),
                    "productos"=>HelperPlaneacion::getProductosBancoProyectos(),
                    "indicadores"=>HelperPlaneacion::getIndicadoresBancoProyectos(),
                    "metas"=>HelperPlaneacion::getMetasBancoProyectos(),
                    "clasificadores"=>$this->getClasificadores("cab",[],$tipo)
                ];
            }else{
                $arrData = [
                    "dependencias"=>$this->getSeccionesPresupuestales(),
                    "fuentes"=>getFuentesCcpet(),
                    "secciones"=>$this->bases,
                    "clasificadores"=>$this->getClasificadores("cab",[],$tipo)
                ];
            }
            
            return $arrData;
        }
    }
?>