<?php
require_once 'comun.inc';
require 'funciones.inc';
require 'funcionesSP.inc.php';
session_start();
ini_set('max_execution_time',99999999);
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8"); 

$tipoComp = '39';
$cuentaACuerdo = "131802004";
$cuentaServicio = "131802001";
$cuentaCaja = "110501001";    

$sqlAcuerdo = "SELECT id, id_cliente, valor_inicial, valor_abono, YEAR(fecha) FROM srvacuerdos_pago WHERE estado != 'N' ORDER BY id ASC";
$resAcuerdo = mysqli_query($linkbd, $sqlAcuerdo);
while ($rowAcuerdo = mysqli_fetch_assoc($resAcuerdo)) {
    
    $consecutivo = $rowAcuerdo['id'];
    $documento = encuentraDocumentoTerceroConIdCliente($rowAcuerdo['id_cliente']);
    $valorAcuerdo = $rowAcuerdo['valor_inicial'];
    $valorAbono = $rowAcuerdo['valor_abono'];
    $vigencia = $rowAcuerdo['YEAR(fecha)'];

    $sqlDeb = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$tipoComp $consecutivo', '$cuentaACuerdo', '$documento', '02', 'Acuerdo de pago', $valorAcuerdo, 0, '1', '$vigencia')";
     mysqli_query($linkbd, $sqlDeb);

    $sqlCred = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$tipoComp $consecutivo', '$cuentaServicio', '$documento', '02', 'Acuerdo de pago', 0, $valorAcuerdo, '1', '$vigencia')";
    mysqli_query($linkbd, $sqlCred);

    if ($valorAbono > 0) {

        $sqlDeb2 = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$tipoComp $consecutivo', '$cuentaCaja', '$documento', '02', 'Acuerdo de pago abono inicial', $valorAbono, 0, '1', '$vigencia')";
        mysqli_query($linkbd, $sqlDeb2);
    
        $sqlCred2 = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$tipoComp $consecutivo', '$cuentaACuerdo', '$documento', '02', 'Acuerdo de pago abono inicial', 0, $valorAbono, '1', '$vigencia')";
        mysqli_query($linkbd, $sqlCred2);
    }
}

echo "Actualizado2";
?>