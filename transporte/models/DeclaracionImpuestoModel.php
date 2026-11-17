<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class DeclaracionImpuestoModel extends Mysql{
        private $intConsecutivo;
        private $strFecha;
        private $intPaginas;
        private $intPaginaNow;
        private $intInicio;
        private $strPlaca;
        public function __construct(){
            parent::__construct();
        }

        public function insertData(string $strFecha,array $arrAuto,array $arrTotales){
            $this->strFecha = $strFecha;
            $intTotalMunicipio = $arrTotales['total']*0.2;
            $intTotalDepartamento = $arrTotales['total']*0.8;
            $sql = "INSERT INTO trans_impuesto_cab (fecha,id_placa,placa,propietario,total_avaluo,total_impuesto,total_descuento,total_sancion,total_interes_mora,total_pago,total_municipio,total_departamento)
            VALUES(?,?,?,?,?,?,?,?,?,?,?,?)";
            $arrData = [
                $strFecha,
                $arrAuto['id'],
                $arrAuto['placa'],
                $arrAuto['propietario'],
                $arrTotales['avaluo'],
                $arrTotales['impuesto'],
                $arrTotales['impuesto_descuento'],
                $arrTotales['sancion'],
                $arrTotales['interes_mora'],
                $arrTotales['total'],
                $intTotalMunicipio,
                $intTotalDepartamento
            ];
            $request = $this->insert($sql,$arrData);
            return $request;
        }
        public function insertDet(int $intConsecutivo,array $arrImpuestos,array $arrAuto,string $strVigencia){
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strVigencia;
            $strTercero = $arrAuto['propietario'];
            $request = 0;
            foreach ($arrImpuestos as $data) {
                $arrIngresos = $data['ingresos'];
                foreach ($arrIngresos as $ingreso) {
                    $intValor = 0;
                    $strTabla = "trans_servicios_det";
                    if($ingreso == 1){
                        $intValor = $data['impuesto'];
                        $strDetalle = "Causación impuesto vehicular vigencia actual ".$data['vigencia']." placa ".$arrAuto['placa'];
                    }else if($ingreso == 2){
                        $intValor = $data['impuesto'];
                        $strDetalle = "Causación impuesto vehicular vigencia anterior ".$data['vigencia']." placa ".$arrAuto['placa'];
                    }else if($ingreso == 3){
                        $intValor = $data['interes_mora'];
                        $strDetalle = "Causación intereses sobre impuesto vehicular ".$data['vigencia']." placa ".$arrAuto['placa'];
                    }else if($ingreso == 4){
                        $intValor = $data['impuesto_descuento'];
                        $strDetalle = "Causación descuentos sobre impuesto vehicular ".$data['vigencia']." placa ".$arrAuto['placa'];
                    }else if($ingreso == 5){
                        $intValor = $data['sancion'];
                        $strDetalle = "Causación sanción por extemporeanidad ".$data['vigencia']." placa ".$arrAuto['placa'];
                        $ingreso = 1;
                        $strTabla = "trans_sanciones_det";
                    }
                    $arrIngresosDet = getIngresosDet($ingreso,$strTabla);
                    foreach ($arrIngresosDet as $ingresoDet) {
                        $strCentroCosto = getCentroCosto($ingresoDet['seccion'])['id_cc'];
                        $strSeccion = $ingreso == 4 ? "01" : $ingresoDet['seccion'];
                        if($strSeccion =="01"){
                            $intPorcentaje = $ingresoDet['porcentaje'] == 20 ? 0.2 : 0.8;
                            $idConcepto = $ingresoDet['concepto'];
                            if($ingreso== 4){
                                $arrIngresoImpuesto = getIngresosDet(1,$strTabla)[0];
                                //Cuenta descuento
                                $idConcepto = $ingresoDet['concepto'];
                                $arrConceptos = getConceptoDet($idConcepto,14,"TI",$strCentroCosto);
                                //Cuenta impuesto vigencia actual
                                $idConcepto = $arrIngresoImpuesto['concepto'];
                                $arrConceptoVigencia = array_first(is_array($legacyCountable = getConceptoDet($idConcepto,14,"TI",$strCentroCosto)) ? array_filter(
                                    $legacyCountable,fn($concepto) => $concepto['debito'] == "S"
                                ) : []);
                                $arrConceptoVigencia['debito'] = "N";
                                $arrConceptoVigencia['credito'] = "S";
                                array_push($arrConceptos,$arrConceptoVigencia);
                                setComprobanteDet($idConcepto,$strCentroCosto,87,$this->intConsecutivo,$intValor,$strTercero,$strDetalle,$this->strFecha,14,"TI",1,$arrConceptos);
                            }else{
                                //dep("Ingreso: ".$ingreso." - ".$intPorcentaje." * ".$intValor." = ".round($intValor * $intPorcentaje));
                                $valor = round($intValor * $intPorcentaje);
                                setComprobanteDet($idConcepto,$strCentroCosto,87,$this->intConsecutivo,$valor,$strTercero,$strDetalle,$this->strFecha,14,"TI");
                            }

                        }
                    }
                }
                $sql = "INSERT INTO trans_impuesto_det (impuesto_id,vigencia,avaluo,tarifa,sancion,impuesto,impuesto_descuento,semaforizacion,interes_mora,dias_mora,total)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                $arrData = [
                    $this->intConsecutivo,
                    $data['vigencia'],
                    $data['avaluo'],
                    $data['tarifa'],
                    $data['sancion'],
                    $data['impuesto'],
                    $data['impuesto_descuento'],
                    $data['semaforizacion'],
                    $data['interes_mora'],
                    $data['dias_mora'],
                    $data['total'],
                ];
                $request = $this->insert($sql,$arrData);
                if($request == 0){
                    break;
                }
            }
            return $request;
        }
        public function insertComprobanteDet(int $intConsecutivo,array $arrImpuestos,array $arrAuto,string $strVigencia){
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strVigencia;
            $strTercero = $arrAuto['propietario'];
            $request = 0;
            foreach ($arrImpuestos as $data) {
                $arrIngresos = $data['ingresos'];
                foreach ($arrIngresos as $ingreso) {
                    $intValor = 0;
                    $strTabla = "trans_servicios_det";
                    if($ingreso == 1){
                        $intValor = $data['impuesto'];
                        $strDetalle = "Causación impuesto vehicular vigencia actual ".$data['vigencia']." placa ".$arrAuto['placa'];
                    }else if($ingreso == 2){
                        $intValor = $data['impuesto'];
                        $strDetalle = "Causación impuesto vehicular vigencia anterior ".$data['vigencia']." placa ".$arrAuto['placa'];
                    }else if($ingreso == 3){
                        $intValor = $data['interes_mora'];
                        $strDetalle = "Causación intereses sobre impuesto vehicular ".$data['vigencia']." placa ".$arrAuto['placa'];
                    }else if($ingreso == 4){
                        $intValor = $data['impuesto_descuento'];
                        $strDetalle = "Causación descuentos sobre impuesto vehicular ".$data['vigencia']." placa ".$arrAuto['placa'];
                    }else if($ingreso == 5){
                        $intValor = $data['sancion'];
                        $strDetalle = "Causación sanción por extemporeanidad ".$data['vigencia']." placa ".$arrAuto['placa'];
                        $ingreso = 1;
                        $strTabla = "trans_sanciones_det";
                    }
                    $arrIngresosDet = getIngresosDet($ingreso,$strTabla);
                    foreach ($arrIngresosDet as $ingresoDet) {
                        $strCentroCosto = "01";
                        $strSeccion = $ingreso == 4 ? "01" : $ingresoDet['seccion'];
                        if($strSeccion =="01"){
                            $intPorcentaje = $ingresoDet['porcentaje'] == 20 ? 0.2 : 0.8;
                            $valor = round($intValor * $intPorcentaje);
                            $idConcepto = $ingresoDet['concepto'];
                            if($ingreso== 4){
                                $arrIngresoImpuesto = getIngresosDet(1,$strTabla)[0];
                                //Cuenta descuento
                                $idConcepto = $ingresoDet['concepto'];
                                $arrConceptos = getConceptoDet($idConcepto,14,"TI",$strCentroCosto);
                                //Cuenta impuesto vigencia actual
                                $idConcepto = $arrIngresoImpuesto['concepto'];
                                $arrConceptoVigencia = array_first(is_array($legacyCountable = getConceptoDet($idConcepto,14,"TI",$strCentroCosto)) ? array_filter(
                                    $legacyCountable,fn($concepto) => $concepto['debito'] == "S"
                                ) : []);
                                $arrConceptoVigencia['debito'] = "N";
                                $arrConceptoVigencia['credito'] = "S";
                                //Se agrega
                                array_push($arrConceptos,$arrConceptoVigencia);
                                $request = setComprobanteDet($idConcepto,$strCentroCosto,87,$this->intConsecutivo,$valor,$strTercero,$strDetalle,$this->strFecha,14,"TI",1,$arrConceptos);

                                $request = setComprobanteDet($idConcepto,$strCentroCosto,87,$this->intConsecutivo,round($intValor * 0.20),$strTercero,$strDetalle,$this->strFecha,14,"TI",1,getConceptoDet(2,14,"TI",$strCentroCosto,"","",true));
                            }else{
                                $request = setComprobanteDet($idConcepto,$strCentroCosto,87,$this->intConsecutivo,$valor,$strTercero,$strDetalle,$this->strFecha,14,"TI");
                            }

                        }
                    }
                }
            }
            return $request;
        }
        public function selectEdit($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT *,date_format(fecha,'%d/%m/%Y') as fecha_format FROM trans_impuesto_cab WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlDet = "SELECT * FROM trans_impuesto_det WHERE impuesto_id = $this->intConsecutivo ORDER BY vigencia DESC";
                $request['detalle'] = $this->select_all($sqlDet);
                $sqlAutomotor = "SELECT au.placa,
                au.fecha_tramite as fecha,
                date_format(au.fecha_tramite,'%d/%m/%Y') as fecha_format,
                au.id,
                au.clase_id,
                au.marca_id,
                au.linea_id,
                au.cilindraje_id,
                au.propietario,
                cl.nombre as clase,
                cl.tipo_id,
                ma.nombre as marca,
                li.nombre as linea,
                au.color,
                au.modelo,
                ci.nombre as cilindraje,
                au.capacidad_carga as carga,
                au.cantidad_pasajeros as pasajeros,
                co.nombre as combustible,
                au.potencia_hp as potencia,
                pu.nombre as publico,
                ca.nombre as carroceria,
                au.vehiculo_antiguo as antiguo,
                au.blindaje,
                se.nombre as servicio,
                au.dpto,
                au.mnpio
                FROM trans_automotores au
                LEFT JOIN trans_caracterizacion_clase cl ON cl.id = au.clase_id
                LEFT JOIN trans_caracterizacion_marca ma ON ma.id = au.marca_id
                LEFT JOIN trans_caracterizacion_linea li ON li.id = au.linea_id
                LEFT JOIN trans_caracterizacion_combustible co ON co.id = au.combustible_id
                LEFT JOIN trans_caracterizacion_cilindraje ci ON ci.id = au.cilindraje_id
                LEFT JOIN trans_caracterizacion_publico pu ON pu.id = au.publico_id
                LEFT JOIN trans_caracterizacion_carroceria ca ON ca.id = au.carroceria_id
                LEFT JOIN trans_caracterizacion_servicio se ON se.id = au.tipo_servicio_id
                WHERE au.placa = '{$request['placa']}'";
                $arrAutomotor = $this->select($sqlAutomotor);
                $tercero = getTercero($request['propietario']);
                $arrAutomotor['departamento'] = $this->select("SELECT nombredpto as nombre FROM danedpto WHERE danedpto = '{$arrAutomotor['dpto']}'")['nombre'];
                $arrAutomotor['municipio'] = $this->select("SELECT nom_mnpio as nombre FROM danemnpio WHERE danemnpio = '{$arrAutomotor['mnpio']}' and danedpto = '{$arrAutomotor['dpto']}'")['nombre'];
                $arrAutomotor['departamento_tercero'] = $this->select("SELECT nombredpto as nombre FROM danedpto WHERE danedpto = '{$tercero['depto']}'")['nombre'];
                $arrAutomotor['municipio_tercero'] = $this->select("SELECT nom_mnpio as nombre FROM danemnpio WHERE danemnpio = '{$tercero['mnpio']}' and danedpto = '{$tercero['depto']}'")['nombre'];
                $arrAutomotor['nombre_tercero'] = $tercero['nombre'];
                $arrAutomotor['celular'] = $tercero['celular'];
                $request['automotor'] = $arrAutomotor;
            }
            return $request;
        }
        public function selectPlaca(string $strPlaca){
            $this->strPlaca = $strPlaca;
            $sql = "SELECT aut.*, ci.nombre as cilindraje FROM trans_automotores aut
            INNER JOIN trans_caracterizacion_cilindraje ci ON aut.cilindraje_id = ci.id
            WHERE aut.placa = '$this->strPlaca'";
            $request = $this->select($sql);
            $fecha = substr($request['fecha_tramite'],0,4);
            if($fecha == "0000"){
                $request['fecha_tramite'] ="";
            }
            return $request;
        }
        public function selectAvaluo($intClase,$intMarca,$intLinea,$intModelo,$intCilindraje,$intVigencia,$intAvaluo,$intVigenciaMinima,$intAvaluoActual,$intValorCilindraje,$intTipo){
            //Vigencia mínima, si no se encuentra la base gravable de la vigencia correspondiente, se utiliza la más cercana.
            $intVigencia = $intVigencia < $intVigenciaMinima ? $intVigenciaMinima : $intVigencia;

            //Modelo mínimo, si no se encuentra en la base gravable se utiliza el modelo más antiguo de la vigencia.
            $sql = "SELECT modelo FROM trans_base_gravable WHERE vigencia = $intVigencia ORDER BY modelo ASC limit 1";
            $intModeloMinimo = $this->select($sql)['modelo'];
            if($intModelo<=$intModeloMinimo){
                $intModelo = $intModeloMinimo;
            }

            $sql = "SELECT valor FROM trans_base_gravable ga
            WHERE tipo = $intTipo AND clase_id = $intClase AND marca_id = $intMarca AND linea_id = $intLinea
            AND modelo = $intModelo  AND vigencia = $intVigencia ORDER BY valor DESC";
            $request = $this->select($sql);
            if(empty($request)){
                $vigencia =$intVigencia+1;
                $sql = "SELECT valor FROM trans_base_gravable
                WHERE tipo = $intTipo AND clase_id = $intClase AND marca_id = $intMarca AND linea_id = $intLinea
                AND modelo = $intModelo  AND vigencia = $vigencia";
                $request = $this->select($sql);
                if(empty($request)){
                    if($intAvaluo == 0){
                        $sql = "SELECT valor FROM trans_base_gravable
                        WHERE tipo = $intTipo AND clase_id = $intClase AND marca_id = $intMarca AND linea_id = $intLinea
                        AND modelo = $intModelo  AND vigencia >= $intVigencia ORDER BY vigencia";
                        $request = $this->select($sql);
                    }else{
                        $request['valor'] = $intAvaluo/1000;
                    }
                }
            }
            if($request['valor']==0){
                $intAvaluoActual = $intAvaluoActual/1000;
                $sql = "SELECT valor FROM trans_base_gravable
                WHERE tipo = $intTipo AND clase_id = $intClase AND marca_id = $intMarca AND modelo = $intModelo
                AND vigencia = $intVigencia AND cilindraje_id = $intCilindraje AND valor <= $intAvaluoActual ORDER BY valor DESC";
                $request = $this->select($sql);
                if(empty($request)){
                    $sql = "SELECT ga.valor FROM trans_base_gravable ga
                    INNER JOIN trans_caracterizacion_cilindraje ci ON ga.cilindraje_id = ci.id
                    WHERE ga.tipo = $intTipo AND ga.clase_id = $intClase AND ga.marca_id = $intMarca AND ga.modelo = $intModelo
                    AND ga.vigencia = $intVigencia AND ci.nombre <= $intValorCilindraje ORDER BY CAST(ci.nombre AS UNSIGNED) DESC";
                    $request = $this->select($sql);
                }
            }
            return $request['valor']*1000;
        }
        public function selectTarifa($intTipo,$intAvaluo){
            $sql = "SELECT tarifa_id FROM trans_tarifas_tipos WHERE tipo = $intTipo";
            $request = $this->select($sql);
            $intPorcentaje =0;
            if(!empty($request)){
                $sql = "SELECT * FROM trans_tarifas_cab WHERE id = {$request['tarifa_id']}";
                $request = $this->select($sql);
                if($request['tipo'] == "2"){
                    $sql = "SELECT * FROM trans_tarifas_det WHERE tarifa_id = {$request['id']}";
                    $arrRangos = $this->select_all($sql);
                    foreach ($arrRangos as $rango) {
                        if($intAvaluo >= $rango['desde'] && $intAvaluo <=$rango['hasta'] && $rango['tipo'] == 1){
                            $intPorcentaje = $rango['porcentaje'];
                            break;
                        }else if($intAvaluo >=$rango['desde'] && $rango['tipo'] == 2){
                            $intPorcentaje = $rango['porcentaje'];
                            break;
                        }
                    }
                }else{
                    $intPorcentaje = $request['porcentaje'];
                }
            }
            return $intPorcentaje;
        }
        public function selectDescuento($strFecha){
            $arrFecha = explode("-",$strFecha);
            $sql="SELECT * FROM trans_descuentos WHERE estado = 'S' AND fecha >= '$strFecha' AND YEAR(fecha) = $arrFecha[0]";
            $request = $this->select($sql);
            $valor = 0;
            if(!empty($request)){
                $valor = $request['porcentaje']/100;
            }
            return $valor;
        }

        public function updateStatus(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $this->update("UPDATE comprobante_cab SET estado=? WHERE numerotipo = $intConsecutivo AND tipo_comp = 87",[0]);
            $this->update("UPDATE comprobante_det SET estado=? WHERE numerotipo = $intConsecutivo AND tipo_comp = 87",[0]);
            $sql = "UPDATE trans_impuesto_cab SET estado = ? WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,["N"]);
            return $request;
        }
        public function selectVigencias(){
            $sql = "SELECT vigencia as nombre FROM trans_base_gravable GROUP BY vigencia ORDER BY vigencia DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectSalarioVigencias(){
            $sql = "SELECT vigencia FROM admfiscales WHERE salario != '' ORDER BY vigencia DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectSancion($intVigencia,$intImpuesto,$intVigenciaMinima){
            $intVigencia = $intVigenciaMinima > $intVigencia ? $intVigenciaMinima : $intVigencia;
            $sql = "SELECT salario FROM admfiscales WHERE vigencia = $intVigencia";
            $request = $this->select($sql)['salario'];
            $sancion = round(($request/30)*8);
            if($intImpuesto < $request){
                $sancion = $intImpuesto;
            }
            return $sancion;
        }
        public function selectInteres($intMesActual,$intVigencia,$intDiasMora,$intImpuesto){
            $sql = "SELECT moratorio FROM interes WHERE mes = $intMesActual AND vigencia = $intVigencia";
            $request = $this->select($sql);
            $interes = 0;
            if(!empty($request)){
                $interesDiario = ($request['moratorio']/365)/100;
                $interes = $interesDiario*$intImpuesto;
                $interes = ceil($interes*$intDiasMora);
            }
            return $interes;
        }
        public function selectCartera($placa){
            $sql = "SELECT periodo FROM trans_cartera WHERE placa ='$placa' AND estado = 1";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $sqlLiquidado = "SELECT det.vigencia FROM trans_impuesto_det det
                INNER JOIN trans_impuesto_cab cab ON det.impuesto_id = cab.id  WHERE cab.placa ='$placa' AND det.estado = 'P'";
                $arrLiquidado = $this->select_all($sqlLiquidado);
                $request = array_values(array_column($request,"periodo"));
                foreach ($arrLiquidado as $data) {
                    array_push($request,$data['vigencia']);
                }
            }else{
                $sql = "SELECT det.vigencia FROM trans_impuesto_det det
                INNER JOIN trans_impuesto_cab cab ON det.impuesto_id = cab.id  WHERE cab.placa ='$placa' AND det.estado = 'P'";
                $request = $this->select_all($sql);
                $request = array_values(array_column($request,"vigencia"));
            }
            return $request;
        }
        /**************************************TIPOS DE BUSQUEDA******************************************/
        public function selectPlacas(string $intPaginas,string $intPaginaNow,string $strBuscar){
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $limit ="";

            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }

                $sql = "SELECT au.placa,
                au.fecha_tramite as fecha,
                date_format(au.fecha_tramite,'%d/%m/%Y') as fecha_format,
                au.id,
                au.clase_id,
                au.marca_id,
                au.linea_id,
                au.cilindraje_id,
                au.propietario,
                cl.nombre as clase,
                cl.tipo_id,
                ma.nombre as marca,
                li.nombre as linea,
                au.color,
                au.modelo,
                ci.nombre as cilindraje,
                au.capacidad_carga as carga,
                au.cantidad_pasajeros as pasajeros,
                co.nombre as combustible,
                au.potencia_hp as potencia,
                pu.nombre as publico,
                ca.nombre as carroceria,
                au.vehiculo_antiguo as antiguo,
                au.blindaje,
                se.nombre as servicio,
                au.dpto,
                au.mnpio
                FROM trans_automotores au
                LEFT JOIN trans_caracterizacion_clase cl ON cl.id = au.clase_id
                LEFT JOIN trans_caracterizacion_marca ma ON ma.id = au.marca_id
                LEFT JOIN trans_caracterizacion_linea li ON li.id = au.linea_id
                LEFT JOIN trans_caracterizacion_combustible co ON co.id = au.combustible_id
                LEFT JOIN trans_caracterizacion_cilindraje ci ON ci.id = au.cilindraje_id
                LEFT JOIN trans_caracterizacion_publico pu ON pu.id = au.publico_id
                LEFT JOIN trans_caracterizacion_carroceria ca ON ca.id = au.carroceria_id
                LEFT JOIN trans_caracterizacion_servicio se ON se.id = au.tipo_servicio_id
                WHERE au.placa LIKE '$strBuscar%' OR au.propietario LIKE '$strBuscar%' AND au.estado = 'S'
                ORDER BY au.id $limit";

                $sqlTotal = "SELECT count(*) as total
                FROM trans_automotores au
                LEFT JOIN trans_caracterizacion_clase cl ON cl.id = au.clase_id
                LEFT JOIN trans_caracterizacion_marca ma ON ma.id = au.marca_id
                LEFT JOIN trans_caracterizacion_linea li ON li.id = au.linea_id
                LEFT JOIN trans_caracterizacion_combustible co ON co.id = au.combustible_id
                LEFT JOIN trans_caracterizacion_cilindraje ci ON ci.id = au.cilindraje_id
                LEFT JOIN trans_caracterizacion_publico pu ON pu.id = au.publico_id
                LEFT JOIN trans_caracterizacion_carroceria ca ON ca.id = au.carroceria_id
                LEFT JOIN trans_caracterizacion_servicio se ON se.id = au.tipo_servicio_id
                WHERE au.placa LIKE '$strBuscar%' OR au.propietario LIKE '$strBuscar%' AND au.estado = 'S'
                ORDER BY au.id";


            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$this->intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total ; $i++) {
                $data = $request[$i];
                $fecha = substr($data['fecha'],0,4);
                if($fecha == "0000"){
                    $request[$i]['fecha'] ="";
                }
                $tercero = getTercero($data['propietario']);
                $request[$i]['departamento'] = $this->select("SELECT nombredpto as nombre FROM danedpto WHERE danedpto = '{$data['dpto']}'")['nombre'];
                $request[$i]['municipio'] = $this->select("SELECT nom_mnpio as nombre FROM danemnpio WHERE danemnpio = '{$data['mnpio']}' AND danedpto = '{$data['dpto']}'")['nombre'];
                $request[$i]['departamento_tercero'] = $this->select("SELECT nombredpto as nombre FROM danedpto WHERE danedpto = '{$tercero['depto']}'")['nombre'];
                $request[$i]['municipio_tercero'] = $this->select("SELECT nom_mnpio as nombre FROM danemnpio WHERE danemnpio = '{$tercero['mnpio']}' AND danedpto = '{$tercero['depto']}'")['nombre'];
                $request[$i]['nombre_tercero'] = $tercero['nombre'];
                $request[$i]['celular'] = $tercero['celular'];
            }
            return ["data"=>$request,"total"=>$totalPages];
        }
        public function selectSearch(string $intPaginas,string $intPaginaNow,string $strFechaInicial,string $strFechaFinal,string $strCodigo,string $strPlaca,string $strDocumento){
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $limit ="";

            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            $sql = "SELECT cab.id,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
            cab.placa,
            cab.total_pago as total,
            cab.propietario,
            cab.estado,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre
            FROM trans_impuesto_cab cab
            LEFT JOIN terceros t ON cab.propietario = t.cedulanit
            WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND cab.id LIKE '$strCodigo%' AND cab.placa LIKE '$strPlaca%' AND cab.propietario LIKE '$strDocumento%'
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT cab.id,
                cab.fecha,
                cab.placa,
                cab.total_pago as total,
                cab.propietario,
                cab.estado
                FROM trans_impuesto_cab cab
                LEFT JOIN terceros t ON cab.propietario = t.cedulanit
                WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND cab.id LIKE '$strCodigo%' AND cab.placa LIKE '$strPlaca%' AND cab.propietario LIKE '$strDocumento%'
                ORDER BY cab.id DESC
            ";
            $requestTotal = $this->select_all($sqlTotal);
            $totalRecords = count(is_countable($requestTotal) ? $requestTotal : (array) $requestTotal);
            if($totalRecords > 0){
                for ($i=0; $i < $totalRecords ; $i++) {
                    $this->intConsecutivo = $requestTotal[$i]['id'];
                    $sqlDet = "SELECT * FROM trans_impuesto_det WHERE impuesto_id = $this->intConsecutivo ORDER BY vigencia DESC";
                    $requestTotal[$i]['detalle'] = $this->select_all($sqlDet);
                }
            }
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$this->intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);
            return ["data"=>$request,"total"=>$totalPages,"full_data"=>$requestTotal];
        }
    }
?>
