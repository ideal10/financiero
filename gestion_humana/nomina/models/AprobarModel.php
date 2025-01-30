<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
    class AprobarModel extends Mysql{
        private $intConsecutivo;
        private $intVigencia;
        private $strFecha;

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
            INNER JOIN ccpetcdp cdp ON cdprp.cdp = cdp.consvigencia
            INNER JOIN ccpetrp rp ON cdprp.rp = rp.consvigencia
            INNER JOIN ccpet_solicitudnomina_cdp_cab sol ON cdprp.solicitud = sol.id
            WHERE cdprp.estado = 'S' AND sol.estado = 'S' AND hum.estado = 'S'
            AND cdprp.vigencia = $this->intVigencia AND sol.vigencia = $this->intVigencia
            AND rp.vigencia = $this->intVigencia AND cdp.vigencia = $this->intVigencia
            AND cdp.tipo_mov = '201' AND rp.tipo_mov = '201'";
            $request = $this->select_all($sql);
            $total = count($request);
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $request[$i]['format_solicitud'] = formatNum($request[$i]['total_solicitud']);
                    $request[$i]['format_cdp'] = formatNum($request[$i]['total_cdp']);
                    $request[$i]['format_rp'] = formatNum($request[$i]['total_rp']);
                }
            }
            return $request;
        }
        public function insertData(array $arrTercero,array $arrLiquidacion,string $strFecha){
            $this->strFecha = $strFecha;
            $sql = "SELECT * FROM humnomina_aprobado
            WHERE estado = 'S' AND tipo_mov = '201' AND id_nom ={$arrLiquidacion['nomina']}";
            $request = $this->select_all($sql);
            $return = "";
            if(empty($request)){
                $sql = "INSERT INTO humnomina_aprobado (id_nom,fecha,id_rp,estado,tipo_mov,id_cdp,tercero,vigencia)
                VALUES (?,?,?,?,?,?,?,?)";
                $arrData = [
                    $arrLiquidacion['nomina'],
                    $this->strFecha,
                    $arrLiquidacion['rp'],
                    "S",
                    "201",
                    $arrLiquidacion['cdp'],
                    $arrTercero['codigo'],
                    $arrLiquidacion['vigencia'],
                ];
                $request = $this->insert($sql,$arrData);
                $return = $request;
            }else{
                $return = "existe";
            }
            return $return;
        }
    }
?>
