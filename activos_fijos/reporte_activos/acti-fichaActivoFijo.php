<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
	require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../conversor.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == "datosFormulario") {

        $placa = $_POST['placa'];

        $sqlActivos = "SELECT DET.placa, DET.nombre, CAB.fechareg, DET.fechacom, DET.fechact, DET.clasificacion, DET.grupo, DET.tipo, DET.referencia, DET.modelo, DET.serial, DET.prototipo, DET.area, DET.ubicacion, DET.cc, DET.dispoact, DET.estadoactivo, DET.foto FROM acticrearact_det AS DET INNER JOIN acticrearact AS CAB ON CAB.codigo = DET.codigo WHERE DET.placa = '$placa' AND DET.estado='S'";
        $rowActivos = ($legacyQueryResult = mysqli_query($linkbd, $sqlActivos)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

        $fechaRegistro = date("d/m/Y", strtotime($rowActivos['fechareg']));
        $fechaCompra = date("d/m/Y", strtotime($rowActivos['fechacom']));
        $fechaActivacion = date("d/m/Y", strtotime($rowActivos['fechact']));

        $sqlValorActi = "SELECT COALESCE(SUM(valdebito),0) FROM comprobante_det WHERE tipo_comp = '70' AND numacti = '$rowActivos[placa]'";
        $rowValorActi = ($legacyQueryResult = mysqli_query($linkbd, $sqlValorActi)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $valorActivo = $rowValorActi[0];

        $sqlDep = "SELECT COALESCE(SUM(valcredito),0) FROM comprobante_det WHERE (tipo_comp = '78' OR tipo_comp = '22') AND numacti = '$rowActivos[placa]'";
        $rowDep = ($legacyQueryResult = mysqli_query($linkbd, $sqlDep)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $valorDepreciado = $rowDep[0];

        $valorCorreccion = 0;

        $sqlClase = "SELECT nombre FROM actipo WHERE codigo = '$rowActivos[clasificacion]' AND niveluno = '0' AND estado = 'S'";
        $rowClase = ($legacyQueryResult = mysqli_query($linkbd, $sqlClase)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $clase = $rowActivos['clasificacion'] . " - " . $rowClase[0];

        $sqlGrupo = "SELECT nombre FROM actipo WHERE codigo = '$rowActivos[grupo]' AND niveluno='$rowActivos[clasificacion]' AND estado = 'S'";
        $rowGrupo = ($legacyQueryResult = mysqli_query($linkbd, $sqlGrupo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $grupo = $rowActivos['grupo'] . " - " . $rowGrupo[0];

        $sqlTipo = "SELECT nombre FROM actipo WHERE codigo = '$rowActivos[tipo]' AND niveluno = '$rowActivos[grupo]' AND niveldos = '$rowActivos[clasificacion]' AND estado = 'S'";
        $rowTipo = ($legacyQueryResult = mysqli_query($linkbd, $sqlTipo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $tipo = $rowActivos['tipo'] . " - " . $rowTipo[0];

        $prototipo = $rowActivos['prototipo'];

        $area = $rowActivos['area'];

        $sqlUbicacion = "SELECT nombre FROM actiubicacion WHERE estado = 'S' AND id_cc = '$rowActivos[ubicacion]'";
        $rowUbicacion = ($legacyQueryResult = mysqli_query($linkbd, $sqlUbicacion)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $ubicacion = $rowActivos['ubicacion'];

        $sqlCentroCosto = "SELECT nombre FROM centrocosto WHERE estado = 'S' AND id_cc = '$rowActivos[cc]'";
        $rowCentroCosto = ($legacyQueryResult = mysqli_query($linkbd, $sqlCentroCosto)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $cc = $rowActivos['cc'] . " - " . $rowCentroCosto[0];

        $sqlDisposicion = "SELECT nombre FROM acti_disposicionactivos WHERE estado = 'S' AND id = '$rowActivos[dispoact]'";
        $rowDisposicion = ($legacyQueryResult = mysqli_query($linkbd, $sqlDisposicion)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $disposicion = $rowActivos['dispoact'] . " - " . $rowDisposicion[0];

        $sqlTercero = "SELECT tercero FROM acticrearact_det_responsable WHERE placa = '$placa' AND estado = 'S'";
        $rowTercero = ($legacyQueryResult = mysqli_query($linkbd,$sqlTercero)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $responsable = buscatercero($rowTercero[0]);
        $responsable = $rowTercero[0] . " - " . $responsable;

        $out['nombre'] = $rowActivos['nombre'];
        $out['fechaRegistro'] = $fechaRegistro;
        $out['fechaCompra'] = $fechaCompra;
        $out['fechaActivacion'] = $fechaActivacion;
        $out['valorActivo'] = $valorActivo;
        $out['valorDepreciado'] = $valorDepreciado;
        $out['valorCorreccion'] = $valorCorreccion;
        $out['referencia'] = $rowActivos['referencia'];
        $out['modelo'] = $rowActivos['modelo'];
        $out['serial'] = $rowActivos['serial'];
        $out['clase'] = $clase;
        $out['grupo'] = $grupo;
        $out['tipo'] = $tipo;
        $out['prototipo'] = $prototipo;
        $out['area'] = $area;
        $out['ubicacion'] = $ubicacion;
        $out['cc'] = $cc;
        $out['disposicion'] = $disposicion;
        $out['estadoActivo'] = $rowActivos['estadoactivo'];
        $out['cedula'] = $rowTercero[0];
        $out['responsable'] = $responsable;
        $out['foto'] = $rowActivos['foto'];
    }

    if ($action == 'guardar') {

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fechaCompra"], $fecha);
        $fechaCompra = $fecha[3]."-".$fecha[2]."-".$fecha[1];
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fechaActivacion"], $fecha);
        $fechaActivacion = $fecha[3]."-".$fecha[2]."-".$fecha[1];
        $valorActivo = $_POST['valorActivo'];
        $responsable = $_POST['responsable'];
        $area = $_POST['area'];
        $prototipo = $_POST['prototipo'];
        $placa = $_POST['placa'];
        $referencia = $_POST['referencia'];
        $modelo = $_POST['modelo'];
        $serial = $_POST['serial'];
        $nombre = $_POST['nombre'];
        $ubicacion = $_POST['ubicacion'];

        $sqlActivosDet = "UPDATE acticrearact_det SET ubicacion = '$ubicacion', fechacom = '$fechaCompra', fechact = '$fechaActivacion', valor = '$valorActivo', area = '$area', prototipo = '$prototipo', referencia = '$referencia', modelo = '$modelo', serial = '$serial', nombre = '$nombre' WHERE placa = '$placa'";
        mysqli_query($linkbd, $sqlActivosDet);

        $sqlResponsable = "DELETE FROM acticrearact_det_responsable WHERE placa = '$placa'";
        mysqli_query($linkbd, $sqlResponsable);

        $sqlResponsable = "INSERT INTO acticrearact_det_responsable (tercero, placa, estado) VALUES ('$responsable', '$placa', 'S')"; 
        mysqli_query($linkbd, $sqlResponsable);
        
        $out['insertaBien'] = true;
    }

    if ($action == 'cargaImagen') {

        $placa = $_POST['placa'];
        try {
            $foto = basename(App\Storage::uploads()->storeUpload($_FILES['imagen'], "informacion/proyectos/temp/", overwrite: true));

            $query = "UPDATE acticrearact_det SET foto = '$foto' WHERE placa = '$placa'";
            mysqli_query($linkbd, $query);

            $out['insertaBien'] = true;
        } catch (App\Storage\StorageException) {
            $out['insertaBien'] = false;
        }
    }

    if ($action == 'cargaFicha') {

        $placa = $_POST['placa'];
        try {
            $foto = basename(App\Storage::uploads()->storeUpload($_FILES['imagen'], "informacion/proyectos/temp/", overwrite: true));

            $query = "UPDATE acticrearact_det SET ficha = '$foto' WHERE placa = '$placa'";
            mysqli_query($linkbd, $query);

            $out['insertaBien'] = true;
        } catch (App\Storage\StorageException) {
            $out['insertaBien'] = false;
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();