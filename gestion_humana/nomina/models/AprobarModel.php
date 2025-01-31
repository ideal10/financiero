<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class AprobarModel extends Mysql{
        private $intConsecutivo;
        private $intVigencia;
        private $strFecha;
        private $strFechaInicial;
        private $strFechaFinal;
        private $strCodigo;
        private $strLiquidacion;

        function __construct(){
            parent::__construct();
            $this->intVigencia = date_create(date("Y-m-d"))->format('Y');
        }

        public function selectLiquidaciones(){
            $sql = "SELECT
            cdprp.nomina,
            cdprp.cdp,
            cdprp.rp,
            cdprp.solicitud,
            sol.total as total_solicitud,
            cdp.valor as total_cdp,
            rp.valor as total_rp,
            hum.descripcion,
            cdprp.vigencia
            FROM hum_nom_cdp_rp cdprp
            INNER JOIN humnomina hum ON cdprp.nomina = hum.id_nom
            INNER JOIN ccpetcdp cdp ON cdprp.cdp = cdp.consvigencia AND cdprp.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
            INNER JOIN ccpetrp rp ON cdprp.rp = rp.consvigencia AND cdprp.vigencia = rp.vigencia AND rp.tipo_mov = '201'
            INNER JOIN ccpet_solicitudnomina_cdp_cab sol ON cdprp.solicitud = sol.id AND cdprp.vigencia = sol.vigencia
            WHERE cdprp.estado = 'S' AND sol.estado = 'S' AND hum.estado = 'S'";
            $request = $this->select_all($sql);
            $total = count($request);
            $arrData = [];
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $sql = "SELECT * FROM humnomina_aprobado WHERE id_nom = {$request[$i]['nomina']} AND  estado = 'S'";
                    $req = $this->select($sql);
                    $data = $request[$i];
                    if(empty($req)){
                        $data['format_solicitud'] = formatNum($data['total_solicitud']);
                        $data['format_cdp'] = formatNum($data['total_cdp']);
                        $data['format_rp'] = formatNum($data['total_rp']);
                        array_push($arrData,$data);
                    }
                }
            }
            return $arrData;
        }
        public function insertData(array $arrTercero,array $arrLiquidacion,string $strFecha){
            $this->strFecha = $strFecha;
            $sql = "SELECT * FROM humnomina_aprobado
            WHERE estado = 'S' AND tipo_mov = '201' AND id_nom ={$arrLiquidacion['nomina']}";
            $request = $this->select_all($sql);
            $return = "";
            if(empty($request)){
                $sql = "INSERT INTO humnomina_aprobado (id_nom,fecha,id_rp,estado,tipo_mov,id_cdp,tercero,vigencia,id_solicitud)
                VALUES (?,?,?,?,?,?,?,?,?)";
                $arrData = [
                    $arrLiquidacion['nomina'],
                    $this->strFecha,
                    $arrLiquidacion['rp'],
                    "S",
                    "201",
                    $arrLiquidacion['cdp'],
                    $arrTercero['codigo'],
                    $arrLiquidacion['vigencia'],
                    $arrLiquidacion['solicitud']
                ];
                $request = $this->insert($sql,$arrData);
                $return = $request;
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function updateStatus(int $intConsecutivo, int $intCodigo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM comprobante_cab WHERE tipo_comp = '4' AND numerotipo = $intCodigo";
            $request = $this->select($sql);
            $return = "";
            if(empty($request)){
                $sql = "UPDATE humnomina_aprobado SET estado = ? WHERE id_aprob = $this->intConsecutivo";
                $request = $this->update($sql,['N']);
                $return = $request;
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function selectEdit(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT
            cab.id_aprob as id,
            cab.id_nom as nomina,
            cab.id_cdp as cdp,
            cab.id_rp as rp,
            cab.id_solicitud as solicitud,
            coalesce(sol.total,0) as total_solicitud,
            coalesce(cdp.valor,0) as total_cdp,
            coalesce(rp.valor,0) as total_rp,
            hum.descripcion,
            cab.fecha,
            cab.vigencia,
            cab.estado,
            t.cedulanit as codigo,CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre
            FROM humnomina_aprobado cab
            LEFT JOIN humnomina hum ON cab.id_nom  = hum.id_nom
            LEFT JOIN ccpetcdp cdp ON cab.id_cdp = cdp.consvigencia AND cab.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
            LEFT JOIN ccpetrp rp ON cab.id_rp = rp.consvigencia AND cab.vigencia = rp.vigencia AND cdp.tipo_mov = '201'
            LEFT JOIN ccpet_solicitudnomina_cdp_cab sol ON cab.id_solicitud = sol.consecutivo AND cab.vigencia = sol.vigencia
            LEFT JOIN terceros t ON cab.tercero = t.cedulanit
            WHERE cab.id_aprob = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlComp = "SELECT * FROM comprobante_cab WHERE tipo_comp = '4' AND numerotipo = {$request['nomina']}";
                $comp = $this->select($sqlComp);
                $request['comprobante'] = empty($comp) ? 0 : 1;
                $request['format_solicitud'] = formatNum($request['total_solicitud']);
                $request['format_cdp'] = formatNum($request['total_cdp']);
                $request['format_rp'] = formatNum($request['total_rp']);
            }
            return $request;
        }
        public function selectSearch(string $strFechaInicial,string $strFechaFinal,string $strCodigo,string $strLiquidacion){
            $this->strCodigo = $strCodigo;
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strLiquidacion = $strLiquidacion;
            $sql = "SELECT
            cab.id_aprob as id,
            cab.id_nom as nomina,
            cab.id_cdp as cdp,
            cab.id_rp as rp,
            cab.id_solicitud as solicitud,
            coalesce(sol.total,0) as total_solicitud,
            coalesce(cdp.valor,0) as total_cdp,
            coalesce(rp.valor,0) as total_rp,
            hum.descripcion,
            cab.vigencia,
            cab.estado,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
            t.cedulanit as codigo,CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre
            FROM humnomina_aprobado cab
            LEFT JOIN humnomina hum ON cab.id_nom  = hum.id_nom
            LEFT JOIN ccpetcdp cdp ON cab.id_cdp = cdp.consvigencia AND cab.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
            LEFT JOIN ccpetrp rp ON cab.id_rp = rp.consvigencia AND cab.vigencia = rp.vigencia AND cdp.tipo_mov = '201'
            LEFT JOIN ccpet_solicitudnomina_cdp_cab sol ON cab.id_solicitud = sol.consecutivo AND cab.vigencia = sol.vigencia
            LEFT JOIN terceros t ON cab.tercero = t.cedulanit
            WHERE cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal' AND cab.id_nom LIKE '$this->strLiquidacion%'
            AND cab.id_aprob LIKE '$this->strCodigo%' ORDER BY cab.id_aprob DESC ";
            $request = $this->select_all($sql);
            $total = count($request);
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $sqlComp = "SELECT * FROM comprobante_cab WHERE tipo_comp = '4' AND numerotipo = {$request[$i]['nomina']}";
                    $comp = $this->select($sqlComp);
                    $request[$i]['comprobante'] = empty($comp) ? 0 : 1;
                    $request[$i]['format_solicitud'] = formatNum($request[$i]['total_solicitud']);
                    $request[$i]['format_cdp'] = formatNum($request[$i]['total_cdp']);
                    $request[$i]['format_rp'] = formatNum($request[$i]['total_rp']);
                }
            }
            return $request;
        }
    }
?>
