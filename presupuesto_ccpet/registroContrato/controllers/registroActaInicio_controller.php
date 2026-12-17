<?php

require_once '../../../Librerias/core/Helpers.php';
require_once '../../../Librerias/core/Mysql.php';
require_once '../../../conversor.php';
if (session_status() === PHP_SESSION_NONE) {
    /* require_once '../../../comun.inc'; */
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
$plantilla = Modules\Contratacion\PlantillaContratoLibrary::current()->localPath(Modules\Contratacion\PlantillaContrato::StartRecord);

if ($plantilla === null) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => false, 'msg' => Modules\Contratacion\PlantillaContrato::StartRecord->missingMessage()], JSON_UNESCAPED_UNICODE);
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
$expedida = $_POST['expedida'] ?? '';
$tipoDoc   = $_POST['tipoDoc'] ?? '';
$infoRubro = $_POST['info_rubro'] ?? '';
$fechaCdp = $_POST['fecha_cdp'] ?? '';
$codCdp = $_POST['cod_cdp'] ?? '';
$fecha_registro = $_POST['fecha_registro'] ?? '';
$supervisor = $_POST['supervisor'] ?? '';
$tipo_contrato = $_POST['tipo_contrato'] ?? '';
$fecha_termino = $_POST['fecha_termino'] ?? '';
$cod_area = $_POST['codArea'] ?? '';

// Formatear fecha CDP
$fechaCdpFormat = '';
$fechaRpFormat = '';
//echo getMeses($fechaCdp[1]);

if (!empty($fechaCdp)) {
    //del 17 de noviembre 2025
    $fechaCdp = explode('-', $fechaCdp);
    $fechaCdpFormat = ' del ' . $fechaCdp[2] . ' de ' . getMeses()[$fechaCdp[1]] . ' del ' . $fechaCdp[0];

    $sqlrRp = "SELECT consvigencia, fecha FROM ccpetrp WHERE idcdp = $codCdp and estado != 'N' and estado != 'R' and vigencia = '$fechaCdp[0]'";
    $con = new Mysql();
    $resRp = $con->select($sqlrRp);
    $codRp = $resRp['consvigencia'];
    $fechaRp = $resRp['fecha'];

    $fechaRpExploded = explode('-', $fechaRp);

    $fechaRpFormat = ' del ' . $fechaRpExploded[2] . ' de ' . getMeses()[$fechaRpExploded[1]] . ' del ' . $fechaRpExploded[0];
}

$fechaRegistroFromat = '';
$fechaRegistroExploded = explode('/', $fecha_registro);
if (count($fechaRegistroExploded) >= 1) {
    $fechaRegistroFromat = ' del ' . $fechaRegistroExploded[0] . ' de ' . getMeses()[$fechaRegistroExploded[1]] . ' del ' . $fechaRegistroExploded[2];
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

// Reemplazos
$template->setValue('CONTRATO_NUMERO', $contrato);
$template->setValue('CONTRATISTA', $contratista);
$template->setValue('CEDULA', $cedula);
$template->setValue('OBJETO', $objeto);
$template->setValue('VALOR', $valor_format);
$template->setValue('VALOR_LETRAS', strtoupper($valorEnLetras));
$template->setValue('PLAZO', $plazo);
$template->setValue('FECHA', $fecha);
$template->setValue('FORMA_PAGO', $forma_pago);
$template->setValue('EXPEDIDA', ' Expedida en ' . $expedida);
$template->setValue('IDENTIFICADO', $tipoDoc . ' No. ' . $cedula . ' expedida en ' . $expedida);
$template->setValue('INFO_RUBRO', $infoRubro);
$template->setValue('COD_CDP', $codCdp);
$template->setValue('FECHA_CDP', $fechaCdpFormat);
$template->setValue('COD_RP', $codRp);
$template->setValue('FECHA_RP', $fechaRpFormat);
$template->setValue('SE_FIRMA', $seFirma);
$template->setValue('FECHA_REGISTRO', $fechaRegistroFromat);
$template->setValue('SUPERVISOR', $supervisor);
$template->setValue('TIPO_CONTRATO', $tipo_contrato);
$template->setValue('FECHA_TERMINA', $fecha_termino);
$template->setValue('COD_AREA', $cod_area.' ');



// Actividades


// Archivo temporal
$nombreArchivo = 'ACTA_INICIO_' . preg_replace('/\s+/', '_', $contratista) . '.docx';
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