<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    session_start();
    //dep($_POST);exit;
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function getData(){
            if(!empty($_SESSION)){
                $fechaInicial = explode("/",$_POST['fecha_inicial']);
                $fechaInicial = $fechaInicial[2]."-".$fechaInicial[1]."-".$fechaInicial[0];
                $fechaFinal = explode("/",$_POST['fecha_final']);
                $fechaFinal = $fechaFinal[2]."-".$fechaFinal[1]."-".$fechaFinal[0];
                echo json_encode($this->selectData($fechaInicial,$fechaFinal),JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectData($fechaInicial,$fechaFinal){
            $arrData = [];
            $arrPttoRecibo = $this->selectPttoReciboCaja($fechaInicial,$fechaFinal);
            $arrPttoSinRecibo = $this->selectPttoSinReciboCaja($fechaInicial,$fechaFinal);
            $arrNotasBancarias = $this->selectNotasBancarias($fechaInicial,$fechaFinal);
            $arrTransferencias = $this->selectRecaudosTransferencia($fechaInicial,$fechaFinal);
            dep($arrTransferencias);exit;
            return $arrPttoRecibo;
        }
        public function selectPttoReciboCaja($fechaInicial,$fechaFinal){
            $sql = "SELECT
                prc.idrecibo,
                prc.vigencia_gasto as vigencia,
                prc.cuenta,
                trc.id_comp,
                rec.tercero as cedulanit,
                rec.concepto,
                cta.nombre as nombre_banco,
                trc.id_recaudo as numero_reconocimiento,
                bcta.ncuentaban as cuenta_banco,
                DATE_FORMAT(trc.fecha,'%Y-%m-%d') as fecha_csv,
                DATE_FORMAT(trc.fecha,'%d/%m/%Y') as fecha,
                trc.cuentabanco as cuenta_contable,
                CONCAT(t.razonsocial,' ',t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2) as nombre_tercero,
                SUM(prc.valor) as valor
            FROM pptorecibocajappto prc
            INNER JOIN tesoreciboscaja trc ON trc.id_recibos = prc.idrecibo
            INNER JOIN tesorecaudos rec ON rec.id_recaudo = trc.id_recaudo
            INNER JOIN terceros t ON rec.tercero = t.cedulanit
            INNER JOIN cuentasnicsp cta ON trc.cuentabanco = cta.cuenta
            INNER JOIN tesobancosctas bcta ON bcta.cuenta = trc.cuentabanco
            WHERE (trc.estado != 'N' OR trc.estado != 'R') AND prc.tipo != 'R' AND trc.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
            GROUP by prc.fuente, prc.seccion_presupuestal, prc.medio_pago, prc.vigencia_gasto, prc.productoservicio;";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectPttoSinReciboCaja($fechaInicial,$fechaFinal){
            $sql = "SELECT
                prc.idrecibo,
                prc.vigencia_gasto as vigencia,
                prc.cuenta,
                trc.id_comp,
                rec.tercero as cedulanit,
                rec.concepto,
                cta.nombre as nombre_banco,
                trc.id_recaudo as numero_reconocimiento,
                bcta.ncuentaban as cuenta_banco,
                DATE_FORMAT(trc.fecha,'%Y-%m-%d') as fecha_csv,
                DATE_FORMAT(trc.fecha,'%d/%m/%Y') as fecha,
                trc.cuentabanco as cuenta_contable,
                CONCAT(t.razonsocial,' ',t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2) as nombre_tercero,
                SUM(prc.valor) as valor
            FROM pptosinrecibocajappto prc
            INNER JOIN tesosinreciboscaja trc ON trc.id_recibos = prc.idrecibo
            INNER JOIN tesorecaudos rec ON rec.id_recaudo = trc.id_recaudo
            INNER JOIN terceros t ON rec.tercero = t.cedulanit
            INNER JOIN cuentasnicsp cta ON trc.cuentabanco = cta.cuenta
            INNER JOIN tesobancosctas bcta ON bcta.cuenta = trc.cuentabanco
            WHERE (trc.estado != 'N' OR trc.estado != 'R') AND trc.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
            GROUP by prc.fuente, prc.seccion_presupuestal, prc.medio_pago, prc.vigencia_gasto, prc.productoservicio;";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectNotasBancarias($fechaInicial,$fechaFinal){
            $sql = "SELECT
                prc.idrecibo,
                prc.vigencia_gasto as vigencia,
                prc.cuenta,
                SUM(prc.valor) as valor,
                nota.idrecibo as numero_reconocimiento,
                nota.concepto,
                DATE_FORMAT(nota.fecha,'%Y-%m-%d') as fecha_csv,
                DATE_FORMAT(nota.fecha,'%d/%m/%Y') as fecha,
                notadet.tercero as cedulanit,
                notadet.ncuentaban as cuenta_banco,
                ctas.cuenta as cuenta_contable,
                nic.nombre as nombre_banco
            FROM pptonotasbanppto prc
            INNER JOIN tesonotasbancarias_cab nota ON prc.idrecibo = nota.id_comp
            INNER JOIN tesonotasbancarias_det notadet ON nota.id_comp = notadet.id_notabancab
            INNER JOIN tesobancosctas ctas ON notadet.ncuentaban = ctas.ncuentaban
            INNER JOIN cuentasnicsp nic ON nic.cuenta = ctas.cuenta
            WHERE (nota.estado != 'N' OR nota.estado != 'R') AND nota.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
            GROUP BY prc.idrecibo,prc.cuenta_clasificadora,prc.fuente, prc.seccion_presupuestal, prc.medio_pago, prc.vigencia_gasto;";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);

            $total = count($request);
            for ($i=0; $i < $total ; $i++) {
                $sql_tercero = "SELECT CONCAT(razonsocial,' ',nombre1,' ',nombre2,' ',apellido1,' ',apellido2) as nombre
                FROM terceros WHERE cedulanit = {$request[$i]['cedulanit']}";
                $request[$i]['nombre_tercero'] = mysqli_query($this->linkbd,$sql_tercero)->fetch_assoc()['nombre'];
            }
            return $request;
        }
        public function selectRecaudosTransferencia($fechaInicial,$fechaFinal){
            $sql="SELECT
                pitp.cuenta,
                pitp.idrecibo,
                pitp.vigencia_gasto,
                SUM(pitp.valor) as valor,
                titp.concepto,
                titp.tercero as cedulanit,
                titp.ncuentaban as cuenta_banco,
                titp.idcomp as numero_reconocimiento,
                DATE_FORMAT(titp.fecha,'%Y-%m-%d') as fecha_csv,
                DATE_FORMAT(titp.fecha,'%d/%m/%Y') as fecha,
                CONCAT(t.razonsocial,' ',t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2) as nombre_tercero,
                cta.cuenta as cuenta_contable,
                cta.nombre as nombre_banco
            FROM pptoingtranppto pitp
            INNER JOIN tesorecaudotransferencia titp ON pitp.idrecibo = titp.id_recaudo
            INNER JOIN terceros t ON titp.tercero = t.cedulanit
            INNER JOIN tesobancosctas bcta ON bcta.ncuentaban = titp.ncuentaban
            INNER JOIN cuentasnicsp cta ON bcta.cuenta = cta.cuenta
            WHERE (titp.estado != 'N' OR titp.estado != 'R') AND titp.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
            GROUP BY pitp.fuente, pitp.seccion_presupuestal, pitp.medio_pago, pitp.vigencia_gasto, pitp.productoservicio
            ";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
    }
?>
