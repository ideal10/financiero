<?php

require_once '../../../Librerias/core/Helpers.php';
require_once '../../../Librerias/core/Mysql.php';
require_once '../../../conversor.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(1);

use PhpOffice\PhpWord\TemplateProcessor;

// Validar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit;
}

// Cargar plantilla
$plantilla = Modules\Contratacion\PlantillaContratoLibrary::current()->localPath(Modules\Contratacion\PlantillaContrato::ServicesContract);

if ($plantilla === null) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => false, 'msg' => Modules\Contratacion\PlantillaContrato::ServicesContract->missingMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}

// Recibir datos
$contrato    = $_POST['contrato_numero'] ?? '';
$contratista = $_POST['contratista'] ?? 'SIN_NOMBRE';
$cedula      = $_POST['cedula'] ?? '';
$objeto      = $_POST['objeto'] ?? '';
$valor       = $_POST['valor'] ?? '';
$valor_format = $_POST['valor_format'] ?? '';
$plazo       = $_POST['plazo'] ?? '';
$fecha       = $_POST['fecha'] ?? '';
$forma_pago  = $_POST['forma_pago'] ?? '';
$expedida = $_POST['expedida'] ?? '';
$direccion   = $_POST['direccion'] ?? '';
$telefono    = $_POST['telefono'] ?? '';
$email       = $_POST['email'] ?? '';
$tipoDoc   = $_POST['tipoDoc'] ?? '';
$tipoCuentaBanco = $_POST['tipoCuentaBanco'] ?? '';
$numCuentaBanco = $_POST['cuentaBanco'] ?? '';
$infoRubro = $_POST['info_rubro'] ?? '';
$fechaCdp = $_POST['fecha_cdp'] ?? '';
$codCdp = $_POST['cod_cdp'] ?? '';
$tipo_contrato = $_POST['tipo_contrato'] ?? '';
$tipo_con_x = $_POST['tipo_con_x'] ?? '';
$cod_area = $_POST['codArea'] ?? '';

// Formatear fecha CDP
$fechaCdpFormat = '';
//echo getMeses($fechaCdp[1]);

if (!empty($fechaCdp)) {
    //del 17 de noviembre 2025
    $fechaCdp = explode('-', $fechaCdp);
    $fechaCdpFormat = ' del ' . $fechaCdp[2] . ' de ' . getMeses()[$fechaCdp[1]] . ' del ' . $fechaCdp[0];
}

//a los veintiún (21) días del mes de noviembre de 2025.

$seFirma = '';
if (isset($_POST['seFirma'])) {
    $seFirmaExploded = explode('-', $_POST['seFirma']);
    $seFirma = 'a los ' . $seFirmaExploded[2] . ' días del mes de ' . getMeses()[$seFirmaExploded[1]] . ' de ' . $seFirmaExploded[0]. '.';
}

$infoBanco = $tipoCuentaBanco . ' No. ' . $numCuentaBanco . ' del banco ' . $_POST['banco'] ?? '';

//actividades
$arrayItems = json_decode($_POST['items']) ?? [];

$actividadesTexto = '';
foreach ($arrayItems as $index => $item) {
    $actividadesTexto .= ($index + 1) . '. ' . $item->descripcion . ', ';
}


$template = new TemplateProcessor($plantilla);

$valorEnLetras = convertir($valor);

$pro = '';
$ges = '';
if($tipo_con_x == 'X'){
    $pro = 'X';
}else{
    $ges = 'X';
}

// Reemplazos
$template->setValue('CONTRATO_NUMERO', $contrato);
$template->setValue('CONTRATISTA', $contratista);
$template->setValue('CEDULA', $cedula);
$template->setValue('DIRECCION', $direccion);
$template->setValue('TELEFONO', $telefono);
$template->setValue('EMAIL', $email);
$template->setValue('OBJETO', $objeto);
$template->setValue('VALOR', '$' . $valor_format);
$template->setValue('VALOR_LETRAS', strtoupper($valorEnLetras));
$template->setValue('PLAZO', $plazo);
$template->setValue('FECHA', $fecha);
$template->setValue('FORMA_PAGO', $forma_pago);
$template->setValue('EXPEDIDA', ' Expedida en ' . $expedida);
$template->setValue('IDENTIFICADO', $tipoDoc . ' No. ' . $cedula . ' expedida en ' . $expedida);
$template->setValue('INFO_BANCO', $infoBanco);
$template->setValue('INFO_RUBRO', $infoRubro);
$template->setValue('COD_CDP', $codCdp);
$template->setValue('FECHA_CDP', $fechaCdpFormat); 
$template->setValue('SE_FIRMA', $seFirma);
$template->setValue('TIPO_CONTRATO', $tipo_contrato);
$template->setValue('PRO', $pro);
$template->setValue('GES', $ges);
$template->setValue('COD_AREA', $cod_area.' ');

// Actividades
$template->setValue('ACTIVIDADES', $actividadesTexto);


// Archivo temporal
$nombreArchivo = 'Contrato_CPS_' . preg_replace('/\s+/', '_', $contratista) . '.docx';
$rutaTemporal  = sys_get_temp_dir() . '/' . $nombreArchivo;

// Guardar
$template->saveAs($rutaTemporal);

// Descargar
header('Content-Description: File Transfer');
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Content-Length: ' . filesize($rutaTemporal));
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Expires: 0');

readfile($rutaTemporal);
unlink($rutaTemporal);
exit;