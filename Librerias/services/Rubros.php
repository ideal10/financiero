<?php
    class Rubros extends Mysql{
        private $rubrosGastos;
        private $rubrosInversion;
        private $fuentes;
        private $metas;
        private $parametros;
        private $subprogramas;
        private $estadoRubro;

        public function __construct($params=[]){
            $this->estadoRubro = isset($params["estado_rubro"]) ? $params["estado_rubro"] : false;
            parent::__construct();
            $this->parametros = $this->getParametroRubro();
            $this->setConfiguracion();
        }

        public function getRubro($data){
            $rubro = $data;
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
                    "fuente"=>$data['medio_pago'],
                    "meta"=>$data['meta'],
                    "vig_gasto"=>$data['codigo_vigencia'],
                ]);
            }
            
            $rubro['rubro'] = $this->ordenarRubro($parametros,$rubro);
            $rubro['indicador'] = $rubro['indicador_codigo'];
            $rubro['nombre_rubro'] = $this->getNombreRubro($rubro);
            $codigoRubro = $rubro['rubro'];
            $nombreRubro = $rubro['nombre_rubro'];
            
            

            return [
                "codigo"=>$codigoRubro,
                "nombre"=>$nombreRubro,
                "partes"=>$rubro,
                "estado"=>$arrEstado
            ];
        }

        private function getNombreRubro($data){
            $nombre ="";
            $meta="";
            if($data['bpim'] != ""){
                $nombre = $this->rubrosInversion[$data["bpim"]];

                if($data['meta']!=""){
                    $meta = $this->metas[$data["meta"]];
                    $meta = " - Meta: $meta";
                }
            }else{
                $nombre = $this->rubrosGastos[$data["cuenta"]];
            }

            $fuente = $data['fuente']."-".$this->fuentes[$data['fuente']];
            $nombre = "$nombre - $fuente$meta";
            if($data['medio_pago']=="SSF"){
                $nombre.=" / Sin situación de fondos";
            }

            return $nombre;
        }

        private function ordenarRubro($parametros,$data){
            $rubro = [];
            if($parametros['tipo']=="inversion"){
                if($parametros['indicador']){
                    $arrIndicador = $data['indicador'];
                    $arrSubprograma = $data['subprograma'];
                    $indicador = "$arrSubprograma[0].$arrSubprograma[1].$arrIndicador[2].$arrIndicador[3]";
                    if($parametros['subprograma']){
                        $indicador = "$arrSubprograma[0].$arrSubprograma[1].$arrSubprograma[2].$arrIndicador[2].$arrIndicador[3]";
                    }
                    $rubro[] = $indicador;
                }
                if($parametros['bpin']){$rubro[] = $data['bpim'];}
                if($parametros['meta']){if($data['meta'] != 0){$rubro[] = $data['meta'];}}
                if($parametros['fuente']){$rubro[] = $data['fuente'];}
                if($parametros['dependencia']){$rubro[] = $data['dependencia'];}
                if($parametros['vigencia']){$rubro[] = $data['vigencia_gasto'];}
                if($parametros['medio_pago']){$rubro[] = $data['medio_pago'];}
            }else if($parametros['tipo']=="funcionamiento"){
                if($parametros['cuenta']){$rubro[] = $data['cuenta'];}
                if($parametros['fuente']){$rubro[] = $data['fuente'];}
                if($parametros['dependencia']){$rubro[] = $data['dependencia'];}
                if($parametros['vigencia']){$rubro[] = $data['vigencia_gasto'];}
                if($parametros['medio_pago']){$rubro[] = $data['medio_pago'];}
            }
            $rubro = implode("-",$rubro);
            return $rubro;
        }

        private function setConfiguracion(){
            $rubrosInversion = $this->select_all("SELECT nombre,codigo as bpim FROM ccpproyectospresupuesto");
            $rubrosGastos = $this->select_all("SELECT codigo, codigo_auxiliar,nombre FROM cuentasccpet");
            $fuentes = $this->select_all("SELECT nombre,codigo_fuente FROM ccpet_fuentes_cuipo");
            $subprogramas = $this->select_all("SELECT 
                concat(codigo,codigo_subprograma) as indicador,
                codigo_subprograma,
                codigo 
                FROM ccpetprogramas"
            );

            $metas = $this->select_all("SELECT det.nombre,
                pro.bpin,pro.id,
                det.indicador,
                codigo
                FROM plan_inscripcion_proyectos cab
                INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
                INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
                INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id"
            );
            
            $arrInversion = [];
            $arrGastos = [];
            $arrFuentes = [];
            $arrMetas = [];
            $arrSubprogramas = [];

            foreach($rubrosInversion as &$d){ $arrInversion[$d["bpim"]] = $d["nombre"]; }
            
            foreach($rubrosGastos as &$d){ 
                $codigo = $d["codigo"];

                if($d["codigo_auxiliar"] != ""){
                    $codigo = $codigo."-".$d["codigo_auxiliar"];
                }

                $arrGastos[$codigo] = $d["nombre"]; 
            }

            foreach($fuentes as $fuente){
                $arrFuentes[$fuente["codigo_fuente"]] = $fuente["nombre"];
            }

            foreach($metas as $meta){
                $key=$meta["indicador"].$meta["id"].$meta["bpin"].$meta["codigo"];
                $arrMetas[$key] = $meta["nombre"];
            }

            foreach($subprogramas as $subprograma){
                $key=$subprograma["codigo"];
                $arrSubprogramas[$key] = $subprograma["indicador"];
            }

            $this->rubrosGastos = $arrGastos;
            $this->rubrosInversion = $arrInversion;
            $this->fuentes = $arrFuentes;
            $this->metas = $arrMetas;
            $this->subprogramas = $arrSubprogramas;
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