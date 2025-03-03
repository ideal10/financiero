<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class LiquidacionImpuestoModel extends Mysql{
        private $intConsecutivo;
        private $strFecha;
        private $intTipo;
        private $floPorcentaje;
        private $intPaginas;
        private $intPaginaNow;
        private $intInicio;
        private $strPlaca;
        function __construct(){
            parent::__construct();
        }

        public function insertData(string $strFecha,int $intTipo,float $floPorcentaje){
            $this->strFecha = $strFecha;
            $this->intTipo = $intTipo;
            $this->floPorcentaje = $floPorcentaje;
            $sql = "INSERT INTO trans_descuentos (tipo,fecha,porcentaje) VALUES(?,?,?)";
            $arrData = [$this->intTipo,$this->strFecha,$this->floPorcentaje];
            $request = $this->insert($sql,$arrData);
            return $request;
        }
        public function updateData(int $intConsecutivo,string $strFecha,int $intTipo,float $floPorcentaje){
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->intTipo = $intTipo;
            $this->floPorcentaje = $floPorcentaje;
            $sql = "UPDATE trans_descuentos SET tipo=?,fecha=?,porcentaje=? WHERE id = $this->intConsecutivo";
            $arrData = [$this->intTipo,$this->strFecha,$this->floPorcentaje];
            $request = $this->update($sql,$arrData);
            return $request;
        }
        public function selectPlaca(string $strPlaca){
            $this->strPlaca = $strPlaca;
            $sql = "SELECT * FROM trans_automotores WHERE placa = '$this->strPlaca'";
            $request = $this->select($sql);
            return $request;
        }
        public function selectAvaluo($intClase,$intMarca,$intLinea,$intModelo,$intCilindraje,$intVigencia){
            $sql = "SELECT valor FROM trans_base_gravable 
            WHERE clase_id = $intClase AND marca_id = $intMarca AND linea_id = $intLinea 
            AND modelo = $intModelo  AND vigencia = $intVigencia";
            $request = $this->select($sql)['valor'];
            return $request*1000;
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
            //$strFecha = date_format(date_create(),"Y-m-d");
            $sql="SELECT * FROM trans_descuentos WHERE estado = 'S' AND fecha >= '$strFecha'";
            $request = $this->select($sql);
            $intPorcentaje = 0;
            if(!empty($request)){
                $intPorcentaje = $request['porcentaje']/100;
            }
            return $intPorcentaje;
        }
        public function selectSearch(string $intPaginas,string $intPaginaNow,string $strTipo,string $strBuscar){
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $limit ="";

            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            if($strTipo == "placas"){
                $sql = "SELECT au.placa,
                au.id,
                au.clase_id,
                au.marca_id,
                au.linea_id,
                au.cilindraje_id,
                dpto.nombredpto as departamento,
                mpo.nom_mnpio as municipio,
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
                CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial END AS nombre_tercero,
                t.celular,
                dptot.nombredpto as departamento_tercero,
                mpot.nom_mnpio as municipio_tercero
                FROM trans_automotores au
                LEFT JOIN danedpto dpto ON dpto.danedpto = au.dpto
                LEFT JOIN danemnpio mpo ON mpo.danemnpio = au.mnpio
                LEFT JOIN trans_caracterizacion_clase cl ON cl.id = au.clase_id
                LEFT JOIN trans_caracterizacion_marca ma ON ma.id = au.marca_id
                LEFT JOIN trans_caracterizacion_linea li ON li.id = au.linea_id
                LEFT JOIN trans_caracterizacion_combustible co ON co.id = au.combustible_id
                LEFT JOIN trans_caracterizacion_cilindraje ci ON ci.id = au.cilindraje_id
                LEFT JOIN trans_caracterizacion_publico pu ON pu.id = au.publico_id
                LEFT JOIN trans_caracterizacion_carroceria ca ON ca.id = au.carroceria_id
                LEFT JOIN trans_caracterizacion_servicio se ON se.id = au.tipo_servicio_id
                LEFT JOIN terceros t ON t.cedulanit = au.propietario
                LEFT JOIN danedpto dptot ON dpto.danedpto = t.depto
                LEFT JOIN danemnpio mpot ON mpo.danemnpio = t.mnpio
                WHERE au.placa LIKE '$strBuscar%' OR au.propietario LIKE '$strBuscar%' AND au.estado = 'S' 
                GROUP BY au.id ORDER BY au.id DESC $limit";
                
                $sqlTotal = "SELECT DISTINCT count(*) as total
                FROM trans_automotores au
                LEFT JOIN danedpto dpto ON dpto.danedpto = au.dpto
                LEFT JOIN danemnpio mpo ON mpo.danemnpio = au.mnpio
                LEFT JOIN trans_caracterizacion_clase cl ON cl.id = au.clase_id
                LEFT JOIN trans_caracterizacion_marca ma ON ma.id = au.marca_id
                LEFT JOIN trans_caracterizacion_linea li ON li.id = au.linea_id
                LEFT JOIN trans_caracterizacion_combustible co ON co.id = au.combustible_id
                LEFT JOIN trans_caracterizacion_cilindraje ci ON ci.id = au.cilindraje_id
                LEFT JOIN trans_caracterizacion_publico pu ON pu.id = au.publico_id
                LEFT JOIN trans_caracterizacion_carroceria ca ON ca.id = au.carroceria_id
                LEFT JOIN trans_caracterizacion_servicio se ON se.id = au.tipo_servicio_id
                LEFT JOIN terceros t ON t.cedulanit = au.propietario
                WHERE au.placa LIKE '$strBuscar%' OR au.propietario LIKE '$strBuscar%' AND au.estado = 'S' GROUP BY au.id ORDER BY au.id DESC $limit";
            }
            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$this->intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);
            $total =count($request);
            /*
            for ($i=0; $i < $total; $i++) {
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
                $request[$i]['tipo'] = $this->arrTipos[$request[$i]['tipo']];
            }*/
            return array("data"=>$request,"total"=>$totalPages);
        }
        public function updateStatus(int $intConsecutivo,string $estado){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE trans_descuentos SET estado = '$estado' WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,[$estado]);
            return $request;
        }
        public function selectVigencias(){
            $sql = "SELECT vigencia as nombre FROM trans_base_gravable GROUP BY vigencia ORDER BY vigencia DESC";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
