<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once 'comun.inc';
    require 'funciones.inc';
    require 'funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class Plantilla{
        private $linkbd;
        private $arrData;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function getData(){
            if(!empty($_SESSION)){
                $fechaInicial = explode("/",$_GET['fecha_inicial']);
                $fechaInicial = $fechaInicial[2]."-".$fechaInicial[1]."-".$fechaInicial[0];
                $fechaFinal = explode("/",$_GET['fecha_final']);
                $fechaFinal = $fechaFinal[2]."-".$fechaFinal[1]."-".$fechaFinal[0];
                return $this->selectData($fechaInicial,$fechaFinal);
            }
            die();
        }
        public function selectData($fechaInicial,$fechaFinal){
            $sql = "SELECT cab.consvigencia as id,cab.detalle,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
            cab.idcdp,
            det.codigo_vigenciag as vigencia,
            det.valor,
            t.cedulanit,
            det.tipo_gasto,
            CONCAT(t.razonsocial,' ',t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2) as nombre_tercero,
            CASE
                    WHEN SUBSTRING(det.cuenta, 1, 3) = '2.3' THEN CONCAT(det.indicador_producto,' - ',det.bpim)
                    ELSE det.cuenta
            END AS rubro,
            CASE
                WHEN SUBSTRING(det.cuenta, 1, 3) IN ('2.1', '2.2') THEN (
                    SELECT nombre
                    FROM cuentasccpet
                    WHERE cuentasccpet.codigo = det.cuenta
                    LIMIT 1
                )
                WHEN SUBSTRING(det.cuenta, 1, 3) = '2.3' THEN (
                    SELECT nombre
                    FROM ccpproyectospresupuesto
                    WHERE ccpproyectospresupuesto.codigo = det.bpim
                    LIMIT 1
                )
                ELSE NULL
            END AS nombre
            FROM ccpetrp_detalle det
            INNER JOIN ccpetrp cab
            ON cab.consvigencia = det.consvigencia
            INNER JOIN terceros t
            ON cab.tercero = t.cedulanit
            WHERE (SUBSTRING(det.cuenta, 1, 3) = '2.1' OR SUBSTRING(det.cuenta, 1, 3) = '2.2' OR SUBSTRING(det.cuenta, 1, 3) = '2.3')
            AND cab.estado = 'S' AND det.estado = 'S' AND cab.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
            GROUP BY det.id_cdpdetalle ORDER BY DATE(cab.fecha) DESC;";
            $arrData = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $arrData;
        }
    }

    if($_GET){
        $obj = new Plantilla();
        $request = $obj->getData();
        $delimiter = "|";
        $fileName = "RELACION_DE_COMPROMISOS_".date("Y-m-d").".csv";
        //Abro archivo en memoria para escritura
        $filePointer = fopen('php://memory',"w");
        //Agrego encabezados
        $headers = [
            "idCompromiso",
            "detalleCompromiso",
            "vigencia",
            "macroCampo",
            "codigoPresupuestal",
            "fechaCompromiso",
            "idCdp",
            "valorCompromiso",
            "nitTercero",
            "nombreTercero",
            "tipoCompromiso",
            "tipoGasto",
            "nombreRubro"
        ];
        fputcsv($filePointer,$headers,$delimiter, escape: '\\');

        //lleno las demas filas
        $totalRows = count(is_countable($request) ? $request : (array) $request);
        for ($i=0; $i < $totalRows; $i++) {
            $row = [
                $request[$i]['id'],
                replaceChar($request[$i]['detalle']),
                $request[$i]['vigencia'],
                2,
                $request[$i]['rubro'],
                $request[$i]['fecha'],
                $request[$i]['idcdp'],
                $request[$i]['valor'],
                $request[$i]['cedulanit'],
                $request[$i]['nombre_tercero'],
                2,
                2,
                replaceChar($request[$i]['nombre']),
            ];
            fwrite($filePointer, implode($delimiter, $row) . "\n");
        }
        //Reinicio el puntero que estaba usando para escribir un archivo
        fseek($filePointer, 0);

        //Encabezados para exportar a csv
        header("Content-type:text/csv");
        header('Content-Disposition:attachment;filename="'.$fileName.'"');

        //Agrego toda la información escrita al archivo que se acaba de abrir
        fpassthru($filePointer);

        //Cierro el archivo
        fclose($filePointer);
        die();
    }
?>
