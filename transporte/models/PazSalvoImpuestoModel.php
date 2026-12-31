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
    class PazSalvoImpuestoModel extends Mysql{
        private $intPaginas;
        private $intPaginaNow;
        private $intInicio;
        public function __construct(){
            parent::__construct();
        }

        public function insertData(string $strFecha,array $arrAuto){
            $this->strFecha = $strFecha;
            $sql = "INSERT INTO trans_paz_salvo (fecha,placa,propietario)
            VALUES(?,?,?)";
            $arrData = [
                $strFecha,
                $arrAuto['placa'],
                $arrAuto['propietario']
            ];
            $request = $this->insert($sql,$arrData);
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
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
            cab.placa,
            cab.propietario,
            cab.estado,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre
            FROM trans_paz_salvo cab
            LEFT JOIN terceros t ON cab.propietario = t.cedulanit
            WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND cab.id LIKE '$strCodigo%' AND cab.placa LIKE '$strPlaca%' AND cab.propietario LIKE '$strDocumento%'
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
                FROM trans_paz_salvo cab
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
    }
?>
