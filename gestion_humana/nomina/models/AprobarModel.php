<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class AprobarModel extends Mysql{
        private $intConsecutivo;
        private $intValor;
        private $intVigencia;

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
            hum.descripcion
            FROM hum_nom_cdp_rp cdprp
            INNER JOIN humnomina hum ON cdprp.nomina = hum.id_nom
            INNER JOIN ccpetcdp cdp ON cdprp.cdp = cdp.consvigencia
            INNER JOIN ccpetrp rp ON cdprp.rp = rp.consvigencia
            INNER JOIN ccpet_solicitudnomina_cdp_cab sol ON cdprp.solicitud = sol.id
            WHERE cdprp.estado = 'S' AND sol.estado = 'S' AND hum.estado = 'S'
            AND cdprp.vigencia = $this->intVigencia AND sol.vigencia = $this->intVigencia
            AND rp.vigencia = $this->intVigencia AND cdp.vigencia = $this->intVigencia";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
