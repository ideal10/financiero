<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class ActoImpuestoModel extends Mysql{
        private $intPaginas;
        private $intPaginaNow;
        private $intInicio;
        private $strFecha;
        private $intVigencia;
        private $intConsecutivo;
        private $intTotal;
        private $strConcepto;
        public function __construct(){
            parent::__construct();
        }

        public function insertData(int $intVigencia,string $strFecha,array $arrAuto,string $strConcepto,int $intTotal){
            $this->intVigencia = $intVigencia;
            $this->strFecha = $strFecha;
            $this->intTotal = $intTotal;
            $this->strConcepto = $strConcepto;
            $sql = "INSERT INTO trans_acto_impuesto (fecha,placa,propietario,concepto,vigencia,total)
            VALUES(?,?,?,?,?,?)";
            $arrData = [
                $this->strFecha,
                $arrAuto['placa'],
                $arrAuto['propietario'],
                $this->strConcepto,
                $this->intVigencia,
                $this->intTotal
            ];
            $request = $this->insert($sql,$arrData);
            return $request;
        }
        public function insertDataDet(int $intConsecutivo,int $intVigencia,string $strFecha,array $arrAuto, array $arrImpuestos){
            $this->strFecha = $strFecha;
            $this->intVigencia = $intVigencia;
            $this->intConsecutivo = $intConsecutivo;
            foreach ($arrImpuestos as $data) {
                $intTarifa = $data['tarifa']/100;
                $strTercero = ucfirst(strtolower($arrAuto['nombre_tercero']));
                $sql = "INSERT INTO trans_cartera(vigencia,periodo,documento,nombre,placa,valor_avaluo,
                tarifa,valor_sin_descuento,valor_descuento,valor_sancion,dias_interes,valor_interes,valor_pago,fecha_transaccion,acto_id,estado)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $arrData = [
                    $this->intVigencia,
                    $data['vigencia'],
                    $arrAuto['propietario'],
                    $strTercero,
                    $arrAuto['placa'],
                    $data['avaluo'],
                    $intTarifa,
                    $data['impuesto'],
                    $data['impuesto_descuento'],
                    $data['sancion'],
                    $data['dias_mora'],
                    $data['interes_mora'],
                    $data['total'],
                    $this->strFecha,
                    $this->intConsecutivo,
                    1
                ];
                $request = $this->insert($sql,$arrData);
            }
            return $request;
        }
        public function updateStatus(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $request = $this->update("UPDATE trans_acto_impuesto SET estado = ? WHERE id = $this->intConsecutivo",["N"]);
            $request = $this->update("UPDATE trans_cartera SET estado = ? WHERE acto_id = $this->intConsecutivo",[0]);
            return $request;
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
            cab.vigencia,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
            cab.placa,
            cab.propietario,
            cab.estado,
            cab.concepto,
            cab.total,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre
            FROM trans_acto_impuesto cab
            LEFT JOIN terceros t ON cab.propietario = t.cedulanit
            WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND cab.id LIKE '$strCodigo%' AND cab.placa LIKE '$strPlaca%' AND cab.propietario LIKE '$strDocumento%'
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
                FROM trans_acto_impuesto cab
                LEFT JOIN terceros t ON cab.propietario = t.cedulanit
                WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND cab.id LIKE '$strCodigo%' AND cab.placa LIKE '$strPlaca%' AND cab.propietario LIKE '$strDocumento%'
                ORDER BY cab.id DESC
            ";
            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$this->intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);
            return ["data"=>$request,"total"=>$totalPages];
        }
        public function selectVigencias(){
            $sql = "SELECT vigencia as nombre FROM trans_base_gravable GROUP BY vigencia ORDER BY vigencia DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectEdit($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT *,date_format(fecha,'%d/%m/%Y') as fecha_format FROM trans_acto_impuesto WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlDet = "SELECT
                periodo as vigencia,
                valor_avaluo as avaluo,
                tarifa,
                valor_sin_descuento as impuesto,
                valor_descuento as impuesto_descuento,
                valor_sancion as sancion,
                dias_interes as dias_mora,
                valor_interes as interes_mora,
                valor_pago as total
                FROM trans_cartera WHERE acto_id = $this->intConsecutivo ORDER BY periodo DESC";
                $arrDetalle = $this->select_all($sqlDet);
                $total = count(is_countable($arrDetalle) ? $arrDetalle : (array) $arrDetalle);
                for ($i=0; $i < $total; $i++) { $arrDetalle[$i]['selected'] = 1;$arrDetalle[$i]['tarifa'] *= 100;}
                $request['detalle'] = $arrDetalle;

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
    }
?>
