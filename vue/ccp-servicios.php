<?php
require_once __DIR__.'/../vendor/autoload.php';
App\Http\LoginRequired::check();

require '../comun.inc';
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");

$out = ['error' => false];

$action = "show";
$seccion = "";
$division = "";
$grupo = "";
$clase = "";
$subClase = "";

if(isset($_GET['action'])){
	$action=$_GET['action'];
}

if(isset($_GET['seccion'])){
	$seccion = $_GET['seccion'];
}

if(isset($_GET['division'])){
	$division = $_GET['division'];
}

if(isset($_GET['grupo'])){
	$grupo = $_GET['grupo'];
}

if(isset($_GET['clase'])){
	$clase = $_GET['clase'];
}

if(isset($_GET['subClase'])){
	$subClase = $_GET['subClase'];
}

if($action=='show'){ 
    $sql="SELECT grupo, titulo FROM ccpetservicios WHERE version=(SELECT MAX(version) FROM ccpetservicios ) AND padre=''";
    $res=mysqli_query($linkbd,$sql);
    $secciones = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($secciones, $row);
    }

	$out['secciones'] = $secciones;
}

if($action=='buscaNombre'){ 
    
    $_POST = json_decode(array_keys($_POST)[0], true);
    $nombreBuscar=$_POST['name'];
    $sql="SELECT titulo FROM ccpetservicios WHERE grupo='$nombreBuscar' AND version=(SELECT MAX(version) FROM ccpetservicios )";
    $res=mysqli_query($linkbd,$sql);
    $nombreCodigo = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        $nombreCodigo = $row[0];
    }

	$out['nombreCodigo'] = $nombreCodigo;
}

if($action=='searchSeccion'){
	$keyword=$_POST['keyword'];
	$sql="SELECT grupo, titulo FROM ccpetservicios WHERE concat_ws(' ', grupo, titulo) like '%$keyword%' AND version=(SELECT MAX(version) FROM ccpetservicios ) AND padre=''";
    $res=mysqli_query($linkbd,$sql);
    $secciones = [];

	while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($secciones, $row);
    }

	$out['secciones'] = $secciones;
}

if($action=='searchDivision'){
    $keyword=$_POST['keywordDivision'];
    $grupoSearch = $_GET['grupoSearch'];
	$sql="SELECT grupo, titulo FROM ccpetservicios WHERE concat_ws(' ', grupo, titulo) like '%$keyword%' AND version=(SELECT MAX(version) FROM ccpetservicios ) AND padre='$grupoSearch'";
    $res=mysqli_query($linkbd,$sql);
    $divisiones = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($divisiones, $row);
    }

	$out['divisiones'] = $divisiones;
}

if($action=='searchGrupo'){

    $keywordGrupo = $_POST['keywordGrupo'];
    $divisionSearch = $_GET['divisionSearch'];

    $sql="SELECT grupo, titulo FROM ccpetservicios WHERE concat_ws(' ', grupo, titulo) like '%$keywordGrupo%' AND version=(SELECT MAX(version) FROM ccpetservicios ) AND padre='$divisionSearch'";
    
    $res=mysqli_query($linkbd,$sql);
    $grupos = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($grupos, $row);
    }

	$out['grupos'] = $grupos;
}

if($action=='searchClase'){

    $keywordClase = $_POST['keywordClase'];
    $grupoSearch = $_GET['grupoSearch'];

    $sql="SELECT grupo, titulo FROM ccpetservicios WHERE concat_ws(' ', grupo, titulo) like '%$keywordClase%' AND version=(SELECT MAX(version) FROM ccpetservicios ) AND padre='$grupoSearch'";
    
    $res=mysqli_query($linkbd,$sql);
    $clases = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($clases, $row);
    }

	$out['clases'] = $clases;
}

if($action=='searchSubClase'){

    $keywordSubClase = $_POST['keywordSubClase'];
    $subClaseSearch = $_GET['subClaseSearch'];

    $sql="SELECT grupo, titulo, ciiu, cpc FROM ccpetservicios WHERE concat_ws(' ', grupo, titulo) like '%$keywordSubClase%' AND version=(SELECT MAX(version) FROM ccpetservicios ) AND padre='$subClaseSearch'";
    
    $res=mysqli_query($linkbd,$sql);
    $subClases = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($subClases, $row);
    }

	$out['subClases'] = $subClases;
}

if($action=='searchSubClase1'){

    $keywordSubClase = $_POST['keywordSubClase'];
    //$subClaseSearch = $_GET['subClaseSearch'];
    $ultimoD = '';

    if(isset($_GET['ultimoDigito'])){
        $ultimoD = $_GET['ultimoDigito'];
    }

    $sql="SELECT grupo, titulo, ciiu, cpc FROM ccpetservicios WHERE concat_ws(' ', grupo, titulo) like '%$keywordSubClase%' AND version=(SELECT MAX(version) FROM ccpetservicios ) AND grupo LIKE '$ultimoD%' AND (LENGTH(grupo) = 7 OR LENGTH(grupo) = 5)";
    
    $res=mysqli_query($linkbd,$sql);
    $subClases = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($subClases, $row);
    }

	$out['subClases'] = $subClases;
}

if($action=='searchGeneral')
{
	$keywordGeneral = $_POST['keywordGeneralServicio'];
    $ultimoD = '';

    if(isset($_GET['ultimoDigito'])){
        $ultimoD = $_GET['ultimoDigito'];
    }

	$sql = "SELECT MAX(version) FROM ccpetservicios";
	$res = mysqli_query($linkbd,$sql);
	$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
	$maxversion=$row[0];
	$sql = "SELECT grupo, titulo, ciiu, cpc FROM ccpetservicios WHERE concat_ws(' ', grupo, titulo) like '%$keywordGeneral%' AND version='$maxversion' AND grupo LIKE '$ultimoD%' AND (LENGTH(grupo) = 7 OR LENGTH(grupo) = 5)";
	$res = mysqli_query($linkbd,$sql);
	$subClasesGeneral = [];
	while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
	{
		array_push($subClasesGeneral, $row);
	}
	$out['subClasesGeneral'] = $subClasesGeneral;
}

if($action=='searchGeneral1')
{
	$keywordGeneral = $_POST['keywordGeneral'];
    $ultimoD = '';

    if(isset($_GET['ultimoDigito'])){
        $ultimoD = $_GET['ultimoDigito'];
    }

	$sql = "SELECT MAX(version) FROM ccpetservicios";
	$res = mysqli_query($linkbd,$sql);
	$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
	$maxversion=$row[0];
	$sql = "SELECT grupo, titulo, ciiu, cpc FROM ccpetservicios WHERE concat_ws(' ', grupo, titulo) like '%$keywordGeneral%' AND version='$maxversion' AND grupo LIKE '$ultimoD%' AND (LENGTH(grupo) = 7 OR LENGTH(grupo) = 5)";
	$res = mysqli_query($linkbd,$sql);
	$subClasesGeneral = [];
	while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
	{
		array_push($subClasesGeneral, $row);
	}
	$out['subClasesGeneral'] = $subClasesGeneral;
}

if($seccion != "")
{
    $sqlr = "SELECT grupo, titulo FROM ccpetservicios WHERE padre = '$seccion'";
    //var_dump($sector); 
    $res=mysqli_query($linkbd,$sqlr);
    $divisiones = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($divisiones, $row);
    }

	$out['divisiones'] = $divisiones;
}

if($division != "")
{
    $sqlr = "SELECT grupo, titulo FROM ccpetservicios WHERE padre = '$division'";
    //var_dump($sector); 
    $res=mysqli_query($linkbd,$sqlr);
    $grupos = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($grupos, $row);
    }

	$out['grupos'] = $grupos;
}

if($grupo != "")
{
    $sqlr = "SELECT grupo, titulo FROM ccpetservicios WHERE padre = '$grupo'";
    //var_dump($sector); 
    $res=mysqli_query($linkbd,$sqlr);
    $clases = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($clases, $row);
    }

	$out['clases'] = $clases;
}

if($clase != "")
{
    $sqlr = "SELECT grupo, titulo, ciiu, cpc FROM ccpetservicios WHERE padre = '$clase'";
    //var_dump($sector); 
    $res=mysqli_query($linkbd,$sqlr);
    $subClases = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($subClases, $row);
    }

	$out['subClases'] = $subClases;
}

if($subClase != "")
{
    $sqlr = "SELECT grupo, titulo FROM ccpetservicios WHERE padre = '$subClase'";
    //var_dump($sector); 
    $res=mysqli_query($linkbd,$sqlr);
    $subClases_captura = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($subClases_captura, $row);
    }

	$out['subClases_captura'] = $subClases_captura;
}

header("Content-type: application/json");
echo json_encode($out);
die();