<?php
    class Rubros extends Mysql{
        private $rubrosGastos;
        private $rubrosIngresos;
        private $rubrosInversion;
        private $bancoProyectos;
        private $fuentes;
        private $metas;
        private $vigenciasGasto;
        private $dependencias;
        private $subprogramas;
        private $indicadores;
        private $productoServicios;
        private $parametros;
        private $estadoRubro;
        private $detalleSectorial;
        private $diviPolas;
        private $flagMeta;
        

        public function __construct($params=[]){
            $this->estadoRubro = isset($params["estado_rubro"]) ? $params["estado_rubro"] : false;
            parent::__construct();
            $this->parametros = $this->getParametroRubro();
            $this->setConfiguracion();
            $this->flagMeta = configBasica()["meta"];
        }

        public function getRubro($data){
            $partes = $this->setPartes($data);

            $rubro = $data;
            $rubro["partes"] = $partes;
            $tipoPtto = "";
            if($data['bpim'] != "" && $data['indicador'] != ""){
                $tipoPtto = 3;
                $rubro['subprograma'] = $this->getSubprograma(substr($data['indicador'],0,4))['partes'];
                $rubro['indicador_codigo'] = $data['indicador'];
                $rubro['indicador'] = $this->getIndicador($data['indicador'])['partes'];
                $parametros = $this->parametros["inversion"];
            }else{
                $parametros = $this->parametros["funcionamiento"];
            }

            $arrEstado = [];
            if($this->estadoRubro){
                $arrEstado = HelperPresupuesto::getEstadoRubro([
                    "tipo_presupuesto" => $tipoPtto,
                    "bpin" => $data['bpim'],
                    "dependencia" => $data['dependencia'],
                    "indicador"=>$data['indicador'],
                    "vigencia" => $data['vigencia'],
                    "medio_pago"=>$data['medio_pago'],
                    "fuente"=>$data['fuente'],
                    "meta"=>$rubro["partes"]["meta"]["codigo"],
                    "vig_gasto"=>$data['codigo_vigencia'],
                ]);
            }

            $rubroOrdenado = $this->ordenarRubro($parametros,$rubro);
            
            $rubro['rubro'] = $rubroOrdenado["rubro"];
            $rubro['indicador'] = $rubro['indicador_codigo'];
            $rubro['nombre_rubro'] = $this->getNombreRubro($rubro);
            $codigoRubro = $rubro['rubro'];
            $nombreRubro = $rubro['nombre_rubro'];
            
            $partes["codigo"] = $codigoRubro;
            $partes["nombre"] = $nombreRubro;
            $partes["estado"] = $arrEstado;
            $partes["rubro"] = $rubroOrdenado["rubro_sin_formato"];

            return $partes;
        }

        private function getNombreRubro($data){
            $nombre ="";
            $meta="";
            if($data['bpim'] != ""){
                $nombre = $this->rubrosInversion[$data["bpim"]];

                if($data["partes"]["meta"]["codigo"]!="" && $this->flagMeta){
                    $meta = $data["partes"]["meta"]["nombre"];
                    $meta = " Meta: $meta";
                }
            }else{
                $arrCuenta = explode("-",$data["cuenta"]);
                if(count($arrCuenta) > 1){
                    $data["cuenta"] = $data["cuenta"].$data["dependencia"];
                }
                
                $nombre = $this->rubrosGastos[$data["cuenta"]];
                if(isset($this->rubrosGastos[$data["cuenta"]])){
                    $nombre = $this->rubrosGastos[$data["cuenta"]];
                }else{
                    $nombre = $this->rubrosIngresos[$data["cuenta"]];
                }
            }

            $meta = $meta != "" ? "- $meta" : "";
            $fuente = $data['fuente']."-".$this->fuentes[$data['fuente']];
            $nombre = "$nombre $meta -$fuente";
            if($data['medio_pago']=="SSF"){
                $nombre.=" / Sin situación de fondos";
            }

            return $nombre;
        }

        private function setPartes($data){
            $nombre="";
            $codigoMeta = "";
            $nombreMeta = "";

            if($data["bpim"] ==""){
                
                if(isset($this->rubrosGastos[$data["cuenta"]])){
                    $nombre = $this->rubrosGastos[$data["cuenta"]];
                }else{
                    $nombre = $this->rubrosIngresos[$data["cuenta"]];
                }
            }else{
                $idBpin = $this->bancoProyectos[$data["bpim"]];
                $llaveMeta = $data["indicador"].$idBpin.$data["bpim"].$data["meta"];
                $arrMeta = $this->metas[$llaveMeta];

                if($data["cuenta"] != ""){
                    $nombre = $this->rubrosGastos[$data["cuenta"]];
                }

                if($this->flagMeta){
                    if($data["meta"] == ""){
                        $llaveMeta = $data["indicador"].$data["bpim"].$data["fuente"].$data["dependencia"].$data["medio_pago"];
                        $arrMeta = $this->metas[$llaveMeta];
                        if(empty($arrMeta)){
                            $llaveMeta = $data["indicador"].$data["bpim"].$data["dependencia"];
                            $arrMeta = $this->metas[$llaveMeta];
                        }
                    }

                    $codigoMeta = $arrMeta["codigo"];
                    $nombreMeta = $arrMeta["nombre"];
                }
            }

            return  [
                "dependencia"=>[
                    "codigo"=>$data["dependencia"],
                    "nombre"=>$this->dependencias[$data["dependencia"]]
                ],
                "vigencia_gasto"=>[
                    "codigo"=>$data["codigo_vigencia"],
                    "nombre"=>$this->vigenciasGasto[$data["codigo_vigencia"]]
                ],
                "indicador"=>[
                    "codigo"=>$data["indicador"],
                    "nombre"=>isset($this->indicadores[$data["indicador"]]) ? $this->indicadores[$data["indicador"]] : ""
                ],
                "fuente"=>[
                    "codigo"=>$data["fuente"],
                    "nombre"=>$this->fuentes[$data["fuente"]]
                ],
                "meta"=>[
                    "codigo"=>$codigoMeta,
                    "nombre"=>$nombreMeta
                ],
                "bpim"=>[
                    "codigo"=>$data["bpim"],
                    "nombre"=>isset($this->rubrosInversion[$data["bpim"]]) ? $this->rubrosInversion[$data["bpim"]] : ""
                ],
                "medio_pago"=>$data["medio_pago"],
                "cuenta"=>[
                    "codigo"=>$data["cuenta"],
                    "nombre"=>$nombre
                ],
                "producto_servicio"=>[
                    "codigo"=>$data["productoservicio"],
                    "nombre"=>isset($this->productoServicios[$data["productoservicio"]]) ? $this->productoServicios[$data["productoservicio"]] :""
                ],
                "detalle_sectorial"=>[
                    "codigo"=>$data["detalle_sectorial"],
                    "nombre"=>isset($this->detalleSectorial[$data["detalle_sectorial"]]) ? $this->detalleSectorial[$data["detalle_sectorial"]] :""
                ],
                "divipola"=>[
                    "codigo"=>$data["divipola"],
                    "nombre"=>isset($this->diviPolas[$data["divipola"]]) ? $this->diviPolas[$data["divipola"]] :""
                ]
            ];
            
        }

        private function ordenarRubro($parametros,$data){
            $rubro = [];
            $rubroSinFormato = [];

            if($parametros['tipo']=="inversion"){
                $arrIndicador = $data['indicador'];
                $arrSubprograma = $data['subprograma'];

                $rubroSinFormato[]=implode("",$arrIndicador);
                $rubroSinFormato[]=$data["bpim"];

                if($parametros['indicador']){
                    $indicador = "$arrSubprograma[0].$arrSubprograma[1].$arrIndicador[2].$arrIndicador[3]";
                    if($parametros['subprograma']){
                        $indicador = "$arrSubprograma[0].$arrSubprograma[1].$arrSubprograma[2].$arrIndicador[2].$arrIndicador[3]";
                    }
                    $rubro[] = $indicador;
                }
                

                if($parametros['bpin']){$rubro[] = $data['bpim'];}
                
                if($parametros['meta'] && $this->flagMeta){
                    if($data["partes"]["meta"] != 0 && $data["partes"]["meta"]!=""){
                        $rubro[] = $data["partes"]["meta"]['codigo'];
                        
                    }
                }
                if($parametros['fuente']){$rubro[] = $data['fuente'];}
                if($parametros['dependencia']){$rubro[] = $data['dependencia'];}
                if($parametros['vigencia']){$rubro[] = $data['vigencia_gasto'];}
                if($parametros['medio_pago']){$rubro[] = $data['medio_pago'];}

                if($this->flagMeta){
                    $rubroSinFormato[]=$data["partes"]["meta"]['codigo'];
                }

                $rubroSinFormato[]=$data["fuente"];
                $rubroSinFormato[]=$data["dependencia"];
                $rubroSinFormato[]=$data["vigencia_gasto"];
                $rubroSinFormato[]= $data["medio_pago"];

            }else if($parametros['tipo']=="funcionamiento" || $parametros['tipo']=="ingreso"){
                if($parametros['cuenta']){$rubro[] = $data['cuenta'];}
                if($parametros['fuente']){$rubro[] = $data['fuente'];}
                if($parametros['dependencia']){$rubro[] = $data['dependencia'];}
                if($parametros['vigencia']){$rubro[] = $data['vigencia_gasto'];}
                if($parametros['medio_pago']){$rubro[] = $data['medio_pago'];}

                $rubroSinFormato[]=$data["cuenta"];
                $rubroSinFormato[]=$data["fuente"];
                $rubroSinFormato[]=$data["dependencia"];
                $rubroSinFormato[]=$data["vigencia_gasto"];
                $rubroSinFormato[]= $data["medio_pago"];
            }

            $rubro = implode("-",$rubro);
            $rubroSinFormato = implode("-",$rubroSinFormato);

            return [
                "rubro"=>$rubro,
                "rubro_sin_formato"=>$rubroSinFormato
            ];
        }

        private function setConfiguracion(){
            $rubrosInversion = $this->select_all("SELECT 
                nombre,
                codigo as bpim 
                FROM 
                    ccpproyectospresupuesto"
            );

            $rubrosGastos = $this->select_all("SELECT 
                    codigo, 
                    codigo_auxiliar,
                    nombre,
                    nombre_auxiliar,
                    dependencia 
                FROM 
                    cuentasccpet
                WHERE
                    tipo = 'C'"
            );

            $rubrosIngresos = $this->select_all("SELECT 
                    codigo, 
                    codigo_auxiliar,
                    nombre,
                    nombre_auxiliar,
                    dependencia 
                FROM 
                    cuentasingresosccpet
                WHERE tipo = 'C'"
            );

            $bancoProyectos = $this->select_all("SELECT 
                    id,
                    bpin,
                    objeto as nombre 
                FROM 
                    plan_banco_proyectos"
            );

            $bienesTransportables = $this->select_all("SELECT 
                    titulo as nombre,
                    grupo as codigo
                FROM 
                    ccpetbienestransportables"
            );

            $servicios = $this->select_all("SELECT 
                    titulo as nombre,
                    grupo as codigo
                FROM 
                    ccpetservicios"
            );

            $diviPolas = $this->select_all("SELECT * FROM ccpet_divipolas");
            $detalleSectorial = $this->select_all("SELECT * FROM ppto_codigos_sectoriales");
            $fuentes = $this->select_all("SELECT nombre,codigo_fuente FROM ccpet_fuentes_cuipo");
            $vigenciasGasto = $this->select_all("SELECT * FROM ccpet_vigenciadelgasto");
            $dependencias = getSeccionesPresupuestales();

            $subprogramas = $this->select_all("SELECT 
                concat(codigo,codigo_subprograma) as indicador,
                codigo_subprograma,
                codigo 
                FROM 
                    ccpetprogramas"
            );

            $indicadores = $this->select_all("SELECT 
                codigo_indicador as cod_indicador,
                cod_producto,
                producto as nombre_producto,
                indicador_producto as nombre_indicador
                FROM 
                    ccpetproductos"
            );

            $metas = $this->select_all("SELECT
                pro.sector,
                pro.programa,
                pro.dependencia as seccion,
                pro.bpin,
                pro.id,
                prodet.fuente,
                prodet.medio_pago,
                det.nombre,
                det.indicador,
                det.codigo
                FROM
                plan_inscripcion_proyectos cab
                INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
                INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
                INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id
                INNER JOIN plan_banco_proyectos_det prodet ON pro.id = prodet.banco_proyecto_id AND det.codigo = prodet.meta

                GROUP BY
                pro.id,
                det.indicador,
                pro.dependencia,
                prodet.fuente,
                prodet.medio_pago,
                det.codigo"
            );
            
            $arrInversion = [];
            $arrBancos = [];
            $arrGastos = [];
            $arrIngresos = [];
            $arrVigencias = [];
            $arrFuentes = [];
            $arrMetas = [];
            $arrSubprogramas = [];
            $arrIndicadores = [];
            $arrDependencias = [];
            $arrProductoServicios = [];
            $arrDetalleSectorial = [];
            $arrDiviPolas = [];

            foreach($detalleSectorial as &$d){ $arrDetalleSectorial[$d["codigo"]] = $d["concepto"]; }
            foreach($diviPolas as &$d){ $arrDiviPolas[$d["codigo"]] = $d["nombre"]; }
            foreach($bienesTransportables as &$d){ $arrProductoServicios[$d["codigo"]] = $d["nombre"]; }
            foreach($servicios as &$d){ $arrProductoServicios[$d["codigo"]] = $d["nombre"]; }
            foreach($rubrosInversion as &$d){ $arrInversion[$d["bpim"]] = $d["nombre"]; }
            foreach($bancoProyectos as &$d){ $arrBancos[$d["bpin"]] = $d["id"]; $arrInversion[$d["bpin"]] = $d["nombre"];}
            
            foreach($rubrosGastos as &$d){ 
                $codigo = $d["codigo"];
                $nombre = $d["nombre"];

                if($d["codigo_auxiliar"] != ""){
                    $codigo = $codigo."-".$d["codigo_auxiliar"].$d["dependencia"];
                    $nombre = $nombre."-".$d["nombre_auxiliar"];
                }

                $arrGastos[$codigo] = $nombre; 
            }

            foreach($rubrosIngresos as &$d){ 
                $codigo = $d["codigo"];
                $nombre = $d["nombre"];

                if($d["codigo_auxiliar"] != ""){
                    $codigo = $codigo."-".$d["codigo_auxiliar"].$d["dependencia"];
                    $nombre = $nombre."-".$d["nombre_auxiliar"];
                }

                $arrIngresos[$codigo] = $nombre; 
            }

            foreach($vigenciasGasto as &$d){ $arrVigencias[$d["codigo"]] = $d["nombre"]; }
            foreach($dependencias as &$d){ $arrDependencias[$d["codigo"]] = $d["nombre"]; }
            foreach($indicadores as &$d){ $arrIndicadores[$d["cod_indicador"]] = $d["nombre_indicador"]; }

            foreach($fuentes as $fuente){
                $arrFuentes[$fuente["codigo_fuente"]] = $fuente["nombre"];
            }

            foreach($metas as $meta){
                $key=$meta["indicador"].$meta["id"].$meta["bpin"].$meta["codigo"];
                $key2 = $meta["indicador"].$meta["bpin"].$meta["fuente"].$meta["seccion"].$meta["medio_pago"];
                $key3 = $meta["indicador"].$meta["bpin"].$meta["seccion"];

                $arr = ["nombre"=>$meta["nombre"],"codigo"=>$meta["codigo"]];

                $arrMetas[$key] = $arr;
                $arrMetas[$key2] = $arr;
                $arrMetas[$key3] = $arr;
            }

            foreach($subprogramas as $subprograma){
                $key=$subprograma["codigo"];
                $arrSubprogramas[$key] = $subprograma["indicador"];
            }

            $this->rubrosGastos = $arrGastos;
            $this->rubrosIngresos = $arrIngresos;
            $this->rubrosInversion = $arrInversion;
            $this->bancoProyectos = $arrBancos;
            $this->fuentes = $arrFuentes;
            $this->metas = $arrMetas;
            $this->subprogramas = $arrSubprogramas;
            $this->vigenciasGasto = $arrVigencias;
            $this->dependencias = $arrDependencias;
            $this->indicadores = $arrIndicadores;
            $this->productoServicios = $arrProductoServicios;
            $this->detalleSectorial = $arrDetalleSectorial;
            $this->diviPolas = $arrDiviPolas;
        }

        private function getParametroRubro(){
            try {
                $sql = "SELECT * FROM ccpet_parametros_rubro";
                $request = $this->select_all($sql);

                $parametros = [];

                foreach($request as $param){ $parametros[$param["tipo"]] = $param; }

                $request = $parametros;
                if(empty($request)){ 
                    $request = [
                        "funcionamiento"=>[
                            'bpin'=>0,
                            'meta'=>0,
                            'fuente'=>1,
                            'dependencia'=>0,
                            'vigencia'=>0,
                            'medio_pago'=>0,
                            'cuenta'=>1,
                            'indicador'=>0,
                            'subprograma'=>0,
                            "tipo"=>"funcionamiento",
                        ],
                        "inversion"=>[
                            'bpin'=>1,
                            'meta'=>1,
                            'fuente'=>1,
                            'dependencia'=>0,
                            'vigencia'=>0,
                            'medio_pago'=>0,
                            'cuenta'=>0,
                            'indicador'=>1,
                            'subprograma'=>1,
                            "tipo"=>"inversion"
                        ]
                        
                    ]; 
                }
            } catch (\Throwable $th) {
                $request = [];
            }
            return $request;
        }

        private function getSubprograma($codigo){
            $codigo = $this->subprogramas[$codigo];
            $codigoFormato = formatCodigo($codigo,[2,2,4]);
            $data = ["codigo"=>$codigo,"formato"=>$codigoFormato,"partes"=>explode(".",$codigoFormato)];
            return $data;
        }

        private function getIndicador($codigo){
            $codigoFormato = formatCodigo($codigo,[2,2,3,3]);
            $data = ["codigo"=>$codigo,"formato"=>$codigoFormato,"partes"=>explode(".",$codigoFormato)];
            return $data; 
        }
    }
?>