<?php
    define("ESTADOS", [
        "S"=>['nombre'=>"Activo","clase"=>"badge badge-success","caracter"=>"S","texto_color"=>"text-success fw-bold"],
        "P"=>['nombre'=>"Pagado","clase"=>"badge badge-primary","caracter"=>"P","texto_color"=>"text-primary fw-bold"],
        "R"=>['nombre'=>"Reversado","clase"=>"badge badge-danger","caracter"=>"R","texto_color"=>"text-danger fw-bold"],
        "N"=>['nombre'=>"Anulado","clase"=>"badge badge-danger","caracter"=>"N","texto_color"=>"text-danger fw-bold"],
    ]);
    define("BASE_URL",dirname(__DIR__,2));
    define("CANT_BTNS",8);
    $protocol = (isset($_SERVER['HTTPS']) || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) ? 'https' : 'http';
    define('URL', rtrim($protocol . '://' . $_SERVER['HTTP_HOST'] . str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));

    require_once BASE_URL."/vendor/autoload.php";

    session_start();
    require_once BASE_URL."/Librerias/core/Errores.php";
    require_once BASE_URL."/Librerias/core/Mysql.php";

    function getConexion() {
        static $conexion = null;

        if ($conexion === null) {
            $conexion = new Mysql();
        }

        return $conexion;
    }
    require_once BASE_URL."/Librerias/core/Paginacion.php";
    require_once BASE_URL."/Librerias/core/HelperServiciosPublicos.php";
    require_once BASE_URL."/Librerias/core/HelperPresupuesto.php";
    require_once BASE_URL."/Librerias/services/Validator.php";
    require_once BASE_URL."/Helpers/HelperVarios.php";
    require_once BASE_URL."/conversor.php";

    function obtenerCodigoDominioAux($dominio) {
		$archivo = 'inizxy.txt';
		$codigo = null;

		if (file_exists($archivo)) {
			$lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

			foreach ($lineas as $linea) {
				$partes = explode('<->', $linea);
				if (count($partes) === 2 && trim($partes[0]) === $dominio) {
					$codigo = trim($partes[1]);
					break;
				}
			}
		}
		$_SESSION['codigo_dominio'] = $codigo;
		return $codigo;
	}

	if($_SESSION['codigo_dominio']){
		$codigo_dominio = $_SESSION['codigo_dominio'];
	} else {
		$dominio_actual = $_SERVER['HTTP_HOST'];
		$codigo_dominio = obtenerCodigoDominioAux($dominio_actual);
	}

	if ($codigo_dominio) {
        $rutaZxy = __DIR__ . "/bases/zxy" . $codigo_dominio . ".inc.php";

        if (file_exists($rutaZxy)) {
            require_once $rutaZxy;
        } else {
            require_once __DIR__ . "/../../zxy.inc.php"; // ajusta esta ruta si zxy.inc.php no está dos niveles arriba
        }
    } else {
        require_once BASE_URL."/zxy.inc.php";
    }

    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/

    function baseDatos(){
        $zxy = funcion_empalme();
        $arrData['base'] = base64_decode($zxy[0]);
        $arrData['host'] = base64_decode($zxy[1]);
        $arrData['user'] = base64_decode($zxy[2]);
        $arrData['password'] = base64_decode($zxy[3]);
        return $arrData;
    }
    function dep($array) {
        print "<pre>";
        print_r($array);
        print"</pre>";
    }
    function uploadFile(array $data, string $nombre,$ruta="/informacion/proyectos/temp/"){
        $url_temp = $data['tmp_name'];
        $directorio = BASE_URL.$ruta;
        $ruta = $directorio.$nombre;
        if(!file_exists($directorio)){
            mkdir($directorio);
        }
        move_uploaded_file($url_temp, $ruta);
    }
    function deleteFile(string $nombre,$ruta="/informacion/proyectos/temp/"){
        $ruta = BASE_URL.$ruta.$nombre;
        if(file_exists($ruta)){ unlink($ruta); }
    }
    function getRealIP(){
        if (isset($_SERVER["HTTP_CLIENT_IP"])){
            return $_SERVER["HTTP_CLIENT_IP"];
        }elseif (isset($_SERVER["HTTP_X_FORWARDED_FOR"])){
            return $_SERVER["HTTP_X_FORWARDED_FOR"];
        }elseif (isset($_SERVER["HTTP_X_FORWARDED"])){
            return $_SERVER["HTTP_X_FORWARDED"];
        }elseif (isset($_SERVER["HTTP_FORWARDED_FOR"])){
            return $_SERVER["HTTP_FORWARDED_FOR"];
        }elseif (isset($_SERVER["HTTP_FORWARDED"])){
            return $_SERVER["HTTP_FORWARDED"];
        }else{
            return $_SERVER["REMOTE_ADDR"];
        }
    }
    function strClean($strCadena){
        $string = preg_replace(['/\s+/','/^\s|\s$/'],[' ',''], $strCadena);
        $string = trim($string); //Elimina espacios en blanco al inicio y al final
        $string = stripslashes($string); // Elimina las \ invertidas
        //Elimina sentencias SQL y scripts
        $string = str_ireplace("<script>","",$string);
        $string = str_ireplace("</script>","",$string);
        $string = str_ireplace("<script src>","",$string);
        $string = str_ireplace("<script type=>","",$string);
        $string = str_ireplace("SELECT * FROM","",$string);
        $string = str_ireplace("DELETE FROM","",$string);
        $string = str_ireplace("INSERT INTO","",$string);
        $string = str_ireplace("SELECT COUNT(*) FROM","",$string);
        $string = str_ireplace("DROP TABLE","",$string);
        $string = str_ireplace("OR '1'='1","",$string);
        $string = str_ireplace('OR "1"="1"',"",$string);
        $string = str_ireplace('OR ´1´=´1´',"",$string);
        $string = str_ireplace("is NULL; --","",$string);
        $string = str_ireplace("is NULL; --","",$string);
        $string = str_ireplace("LIKE '","",$string);
        $string = str_ireplace('LIKE "',"",$string);
        $string = str_ireplace("LIKE ´","",$string);
        $string = str_ireplace("OR 'a'='a","",$string);
        $string = str_ireplace('OR "a"="a',"",$string);
        $string = str_ireplace("OR ´a´=´a","",$string);
        $string = str_ireplace("OR ´a´=´a","",$string);
        $string = str_ireplace("--","",$string);
        $string = str_ireplace("´","",$string);
        $string = str_ireplace("'","",$string);
        $string = str_ireplace("^","",$string);
        $string = str_ireplace("[","",$string);
        $string = str_ireplace("]","",$string);
        $string = str_ireplace("==","",$string);
        $string = str_ireplace("#","",$string);
        $string = str_ireplace("°","",$string);
        return $string;
    }
    function replaceChar(string $cadena){
        //Reemplazamos la A y a
        $cadena = str_replace(
        array('Á', 'À', 'Â', 'Ä', 'á', 'à', 'ä', 'â', 'ª'),
        array('A', 'A', 'A', 'A', 'a', 'a', 'a', 'a', 'a'),
        $cadena
        );

        //Reemplazamos la E y e
        $cadena = str_replace(
        array('É', 'È', 'Ê', 'Ë', 'é', 'è', 'ë', 'ê'),
        array('E', 'E', 'E', 'E', 'e', 'e', 'e', 'e'),
        $cadena );

        //Reemplazamos la I y i
        $cadena = str_replace(
        array('Í', 'Ì', 'Ï', 'Î', 'í', 'ì', 'ï', 'î'),
        array('I', 'I', 'I', 'I', 'i', 'i', 'i', 'i'),
        $cadena );

        //Reemplazamos la O y o
        $cadena = str_replace(
        array('Ó', 'Ò', 'Ö', 'Ô', 'ó', 'ò', 'ö', 'ô'),
        array('O', 'O', 'O', 'O', 'o', 'o', 'o', 'o'),
        $cadena );

        //Reemplazamos la U y u
        $cadena = str_replace(
        array('Ú', 'Ù', 'Û', 'Ü', 'ú', 'ù', 'ü', 'û'),
        array('U', 'U', 'U', 'U', 'u', 'u', 'u', 'u'),
        $cadena );

        //Reemplazamos la N, n, C y c
        $cadena = str_replace(
        array('Ñ', 'ñ', 'Ç', 'ç',',',';'),
        array('N', 'n', 'C', 'c','',''),
        $cadena
        );
        return $cadena;
    }

    /**
     * Funcion que captura un texto y le aplica las funciones strClean, replaceChar y estandariza
     * su texto para que la primera sea mayuscula y el resto del texto minuscula.
     */
    function setNormalizarTexto(string $texto) {
        $textoNormalizado = strClean($texto);
        $textoNormalizado = replaceChar($textoNormalizado);
        return ucfirst(strtolower($textoNormalizado));
    }

    function insertFuncionesAuditoria($tabla,$funciones){
        $con = getConexion();
        $sql = "SELECT nombre FROM $tabla";
        $arrFunciones = $con->select_all($sql);
        $total = count($arrFunciones);
        $totalNew = count($funciones);
        if($totalNew > 0){
            if($total > 0){
                $arrFunciones = array_column($arrFunciones,"nombre");
                for ($j=0; $j < $totalNew ; $j++) {
                    $strFuncion = ucwords(strtolower($funciones[$j]));
                    if(!in_array($strFuncion,$arrFunciones)){
                        $sql = "INSERT INTO $tabla(nombre) VALUES(?)";
                        $con->insert($sql,array($strFuncion));
                    }
                }
            }else{
                $strFuncion = ucwords(strtolower($funciones[0]));
                $sql = "INSERT INTO $tabla(nombre) VALUES(?)";
                $con->insert($sql,array($strFuncion));
            }
        }
    }
    function insertAuditoria(string $tabla,string $nombreIdFuncion,int $intFuncion,string $strAccion,string $strConsecutivo, string $nombreFuncion = '',string $tablaFuncion=""){
        HelperVarios::auditoria($strConsecutivo,$strAccion,$nombreFuncion);

        $con = getConexion();
        $strAccion = strClean(ucwords(strtolower($strAccion)));
        $strUsuario = $_SESSION['usuario'];
        $strCedula = $_SESSION['cedulausu'];
        $nombreFuncion = ucwords(strtolower($nombreFuncion));
        if($nombreFuncion != "" && $tablaFuncion != ""){
            $intFuncion = verificaNombreFuncion($nombreFuncion,$tablaFuncion);
        }
        $strIp = getRealIP();
        $sql = "INSERT INTO $tabla($nombreIdFuncion,accion,cedula,usuario,ip,consecutivo)VALUES(?,?,?,?,?,?)";
        $arrData = array($intFuncion,$strAccion,$strCedula,$strUsuario,$strIp,$strConsecutivo);
        $con->insert($sql,$arrData);
    }

    function getIdFuncionAuditoria(string $tabla, string $nombreFuncion) {
        $con = getConexion();
        $sqlFuncion = "
            SELECT
                id
            FROM
                $tabla
            WHERE
                nombre = '$nombreFuncion'
        ";
        $idFuncion = $con->select($sqlFuncion)['id'];
        return $idFuncion;
    }

    function getCedulaAuditoria(string $tabla, string $nombreIdFuncion, int $intFuncion, string $strAccion, string $strConsecutivo)
    {
        $con = getConexion();
        $sql = "
            SELECT
                cedula,
                usuario
            FROM
                $tabla
            WHERE
                $nombreIdFuncion = $intFuncion
                AND accion = '$strAccion'
                AND consecutivo = '$strConsecutivo'
        ";
        $row = $con->select($sql);
        return $row;
    }

    function verificaNombreFuncion($nombreFuncion,$tablaFuncion){
        $con = getConexion();
        $sql = "SELECT * FROM $tablaFuncion WHERE nombre = '$nombreFuncion'";
        $request = $con->select($sql);
        if(empty($request)){
            $sqlrInsert = "INSERT INTO $tablaFuncion(nombre) VALUES(?)";
            $request = $con->insert($sqlrInsert,array($nombreFuncion));
        }else{
            $request = $request['id'];
        }
        return $request;
    }

    function error(string $msg, $errores = [], $status = false) {
        echo json_encode(["status" => false, "msg" => $msg, "errores" => $errores, "status" => $status], JSON_UNESCAPED_UNICODE);
        die();
    }

    function formatNum($num,$decimales=0,$separador_decimal=".",$separador_millar=",",$divisa=false){
        $num = "$".number_format($num,$decimales,$separador_decimal,$separador_millar);
        return $num;
    }
    function configBasica(){
        $con = getConexion();
        $sql = "SELECT * FROM configbasica";
        $request = $con->select($sql);
        $request['sena_nombre'] = $request['sena_doc'] != "" ? getNombreTercero($request['sena_doc']): "";
        $request['cajac_nombre'] = $request['cajac_doc'] != "" ? getNombreTercero($request['cajac_doc']) : "";
        $request['icbf_nombre'] = $request['icbf_doc'] != "" ? getNombreTercero($request['icbf_doc']) : "";
        $request['istec_nombre'] = $request['istec_doc'] != "" ? getNombreTercero($request['istec_doc']) : "";
        $request['esap_nombre'] = $request['esap_cod'] != "" ? getNombreTercero($request['esap_cod']) : "";
        $request['arl_nombre'] = $request['arl_doc'] != "" ? getNombreTercero($request['arl_doc']) : "";
        $sql = "SELECT nom_mnpio as nombre FROM danemnpio WHERE danemnpio = '{$request['mnpio']}' AND danedpto = '{$request['depto']}'";
        $request['nombre_municipio'] = $con->select($sql)['nombre'];
        return $request;
    }
    function searchUser(string $cedula){
        $con = getConexion();
        $sql = "SELECT * FROM usuarios WHERE cc_usu = '$cedula'";
        $request = $con->select($sql);
        return $request;
    }
    function getNombreTercero(string $data){
        $con = getConexion();
        $sql = "SELECT *,CASE WHEN razonsocial IS NULL OR razonsocial = ''
        THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
        ELSE razonsocial END AS nombre
        FROM terceros WHERE cedulanit LIKE '$data%'";
        $request = $con->select($sql);
        $strNombre ="";
        if(!empty($request)){
            $strNombre = preg_replace("/\s+/", " ", trim($request['nombre']));
        }
        return $strNombre;
    }
    function getTercero(string $cedula){
        $con = getConexion();
        $sql = "SELECT *,CASE WHEN razonsocial IS NULL OR razonsocial = ''
        THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
        ELSE razonsocial END AS nombre
        FROM terceros WHERE cedulanit = '$cedula'";
        $request = $con->select($sql);
        if(!empty($request)){
            $request['nombre'] = preg_replace("/\s+/", " ", trim($request['nombre']));
        }
        return $request;
    }
    function getTerceros(){
        $con = getConexion();
        $sql = "SELECT *,cedulanit as codigo,CASE WHEN razonsocial IS NULL OR razonsocial = ''
        THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
        ELSE razonsocial END AS nombre
        FROM terceros";
        $request = $con->select_all($sql);
        if(!empty($request)){
            $total = count($request);
            for ($i=0; $i < $total ; $i++) {
                $sql = "SELECT ban.codigo, ban.nombre,te.numero_cuenta as cuenta
                FROM teso_cuentas_terceros te
                LEFT JOIN hum_bancosfun ban ON ban.codigo =te.codigo_banco
                WHERE id_tercero = {$request[$i]['id_tercero']}";
                $request[$i]['cuentas']= $con->select_all($sql);
                $request[$i]['nombre'] = preg_replace("/\s+/", " ", trim($request[$i]['nombre']));
            }
        }
        return $request;
    }
    // La funcion getAllTerceros
    function getAllTerceros(string $txt_search) {
        $con = getConexion();
        $sql_terceros = "SELECT *,CASE WHEN razonsocial IS NULL OR razonsocial = ''
        THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
        ELSE razonsocial END AS nombre
        FROM terceros WHERE cedulanit LIKE '$txt_search%'
        OR CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial) LIKE '%$txt_search%'";
        $row_terceros = $con->select_all($sql_terceros);
        return $row_terceros;
    }
    function getNombreIngreso(string $id){
        $con = getConexion();
        $sql = "SELECT * FROM tesoingresos WHERE codigo='$id' AND estado = 'S'";
        $request = $con->select($sql);
        $strNombre ="";
        if(!empty($request)){
            $strNombre = $request['nombre'];
        }
        return $strNombre;
    }
    function getNombreRetencion(string $id){
        $con = getConexion();
        $sql = "SELECT * FROM tesoretenciones WHERE id='$id' AND estado = 'S'";
        $request = $con->select($sql);
        $strNombre ="";
        if(!empty($request)){
            $strNombre = $request['nombre'];
        }
        return $strNombre;
    }
    function checkBlock (string $cedula, string $fecha) {
        $con = getConexion();
        $sql_bloqueo = "SELECT COUNT(*) AS valor FROM dominios dom WHERE dom.nombre_dominio = 'PERMISO_MODIFICA_DOC' AND dom.valor_final <= '$fecha' AND dom.valor_inicial = '$cedula'";
        $request = $con->select($sql_bloqueo);
        if ($request["valor"] >= 1) {$resp = true;} else {$resp = false;}
        return $resp;
    }
    function searchConsec(string $tabla, string $campo) {
        $con = getConexion();
        $sql_consecutivo = "SELECT MAX(CONVERT($campo, INT)) AS consecutivo FROM $tabla";
        $request = $con->select($sql_consecutivo);
        $consecutivo = $request["consecutivo"] + 1;
        return $consecutivo;
    }
    function searchConsecVigencia(string $tabla, string $campo,string $campoVigencia) {
        $con = getConexion();
        $vigencia = date_format(date_create("now"),"Y");
        $sql_consecutivo = "SELECT MAX(CONVERT($campo, INT)) AS consecutivo FROM $tabla WHERE $campoVigencia = $vigencia";
        $request = $con->select($sql_consecutivo);
        $consecutivo = $request["consecutivo"] + 1;
        return $consecutivo;
    }
    function getConsecutivos(string $tabla, string $campo,string $campoMov="",string $mov = ""){
        $mov= $campoMov !="" && $mov !="" ? " WHERE $campoMov = '$mov'" : "";
        $con = getConexion();
        $sql = "SELECT $campo AS id FROM $tabla $mov";
        $request = $con->select_all($sql);
        sort($request);
        return $request;
    }
    function validRoutePermits(string $shortcut,int $idUser,bool $flag = false){
        $strShortcut = !$flag ? strtoupper(strClean(replaceChar($shortcut))) : strClean($shortcut);
        $condition = !$flag ? "comando = '$strShortcut'" : "ruta_opcion = '$strShortcut'";
        $con = getConexion();
        $sql = "SELECT ruta_opcion, modulo FROM opciones WHERE $condition";
        $request = $con->select($sql);
        $route = $request['ruta_opcion'];

        $sqlRoutes = "SELECT op.ruta_opcion,rol.id_rol as rol
        FROM usuarios usu
        INNER JOIN rol_priv rol ON usu.id_rol = rol.id_rol
        INNER JOIN opciones op ON rol.id_opcion = op.id_opcion
        WHERE usu.id_usu = $idUser";
        $requestRoutes = $con->select_all($sqlRoutes);
        if(!empty($requestRoutes) && $route != ""){
            $arrRoutes = array_column($requestRoutes,"ruta_opcion");
            if(!in_array($route,$arrRoutes)){
                $route ="";
            }else{
                $intModule = $request['modulo'];
                $intRol = $requestRoutes[0]['rol'];
                $sqlOptions = "SELECT DISTINCT T2.nom_opcion,T2.ruta_opcion,T2.niv_opcion,T2.comando
                FROM rol_priv AS T1
                INNER JOIN opciones AS T2 ON T2.id_opcion = T1.id_opcion
                WHERE T1.id_rol = $intRol AND T2.modulo = $intModule
                GROUP BY (T2.nom_opcion),T2.ruta_opcion,T2.niv_opcion,T2.comando ORDER BY T2.orden;";
                $requestOptions = $con->select_all($sqlOptions);
                if(!empty($requestOptions)){
                    if($intModule == 0){
                        $strNameSession = "linksetad";
                    }else if($intModule == 1){
                        $strNameSession = "linksetco";
                    }else if($intModule == 2){
                        $strNameSession = "linksethu";
                    }else if($intModule == 3){
                        $strNameSession = "linksetpr";
                    }else if($intModule == 4){
                        $strNameSession = "linksette";
                    }else if($intModule == 5){
                        $strNameSession = "linksetin";
                    }else if($intModule == 6){
                        $strNameSession = "linksetac";
                    }else if($intModule == 7){
                        $strNameSession = "linkset";
                    }else if($intModule == 8){
                        $strNameSession = "linksetct";
                    }else if($intModule == 9){
                        $strNameSession = "linksetpl";
                    }else if($intModule == 10){
                        $strNameSession = "linksetser";
                    }else if($intModule == 11){
                        $strNameSession = "linksetccp";
                    }
                    unset($_SESSION[$strNameSession]);
                    foreach ($requestOptions as $e) {
                        $_SESSION[$strNameSession][$e['niv_opcion']] .='
                        <li>
                            <a onClick="location.href=\''.$e['ruta_opcion'].'\'" style="cursor:pointer;">
                                '.$e['nom_opcion'].'   <span style="float:right">'.$e['comando'].'</span>
                            </a>
                        </li>';
                    }
                }
            }
        }else{
            $route ="";
        }
        return $route;
    }
    function getRouteModules(){
        $con = getConexion();
        $sql = "SELECT libre FROM modulos";
        $request = $con->select_all($sql);
        $request = array_column($request,"libre");
        array_push($request,"principal.php");
        return $request;
    }
    function getRouteOptions(){
        $con = getConexion();
        $sql = "SELECT ruta_opcion FROM opciones";
        $request = $con->select_all($sql);
        $request = array_column($request,"ruta_opcion");
        return $request;
    }
    function getIngresosDet($code,$tabla="tesoingresos_det"){
        $con = getConexion();
        $sql="SELECT 
            cab.*,
            d.gravado as contabiliza
        FROM 
            $tabla cab 
        INNER JOIN 
            tesoingresos d ON cab.codigo = d.codigo
        WHERE 
            cab.codigo='$code'AND 
            cab.estado='S'";
        $request = $con->select_all($sql);
        return $request;
    }

    function getCentroCosto($code){
        $con = getConexion();
        $sql= "SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE id_sp = '$code'";
        $request = $con->select($sql);
        if(empty($request)){
            $request['id_cc'] = "01";
        }
        return $request;
    }
    function getConceptoDet($concepto,$modulo,$tipo,$centroCosto,$fecha="",$cuentaSector="",$volcar=false,$tipoCuenta=""){
        $cuentaSector = $cuentaSector != "" ? "AND cuenta LIKE '$cuentaSector%'" : "";
        $fecha = $fecha == "" ? date("Y-m-d") : $fecha;
        $tipo = strtoupper($tipo);
        $con = getConexion();
        $sql="(SELECT * FROM conceptoscontables_det
        WHERE estado='S' AND modulo='$modulo' AND codigo='$concepto' AND tipo='$tipo' AND cc='$centroCosto'
        AND fechainicial = fechainicial <= '$fecha'
        AND debito = 'S' $cuentaSector
        ORDER BY fechainicial DESC
        LIMIT 1)
        UNION ALL
        (SELECT * FROM conceptoscontables_det
        WHERE estado='S' AND modulo='$modulo' AND codigo='$concepto' AND tipo='$tipo' AND cc='$centroCosto'
        AND fechainicial = fechainicial <= '$fecha'
        AND credito = 'S' $cuentaSector
        ORDER BY fechainicial DESC
        LIMIT 1)
        ";

        $request = $con->select_all($sql);
        if($volcar){
            $total = count($request);
            for ($i=0; $i < $total ; $i++) {
                if($request[$i]['debito'] == "S"){
                    $request[$i]['debito'] = "N";
                    $request[$i]['credito'] = "S";
                }else if($request[$i]['debito'] == "N"){
                    $request[$i]['debito'] = "S";
                    $request[$i]['credito'] = "N";
                }
            }
        }
        if($tipoCuenta!=""){
            $request = array_values(array_filter($request,function($e)use($tipoCuenta){
                if($tipoCuenta=="debito"){return $e['debito'] == "S";}
                else if($tipoCuenta=="credito"){return $e['credito'] == "S";}
            }));
        }
        return $request;
    }
    function getCuentasBancos(){
        $con = getConexion();
        $sql = "SELECT TB2.razonsocial as nombre,
        TB1.cuenta,
        TB1.ncuentaban as cuenta_banco,
        TB1.tipo,
        TB1.tercero,
        TB3.nombre as nombre_cuenta
        FROM tesobancosctas TB1
        INNER JOIN terceros TB2 ON TB1.tercero = TB2.cedulanit
        INNER JOIN cuentasnicsp TB3 ON TB1.cuenta=TB3.cuenta
        WHERE TB1.estado='S'";
        $request = $con->select_all($sql);
        return $request;
    }

    function getCuentasCaja(){
        $con = getConexion();
        $sql = "SELECT TB2.nombre as nombre,TB1.cuentacaja as cuenta_caja
        FROM tesoparametros TB1
        INNER JOIN cuentasnicsp TB2
        ON TB1.cuentacaja = TB2.cuenta
        WHERE TB2.estado='S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getNombreBanco($busqueda=""){
        $con = getConexion();
        $sql = "SELECT TB2.razonsocial as nombre,TB1.cuenta,TB1.ncuentaban as cuenta_banco,TB1.tipo, TB1.tercero
        FROM tesobancosctas TB1
        INNER JOIN terceros TB2
        ON TB1.tercero = TB2.cedulanit
        INNER JOIN cuentasnicsp TB3
        ON TB1.cuenta=TB3.cuenta
        WHERE TB1.estado='S' AND (TB1.tercero LIKE '$busqueda%' OR TB1.ncuentaban LIKE '$busqueda' OR TB1.cuenta LIKE '$busqueda')";
        $request = $con->select($sql)['nombre'];
        return $request;
    }
    function getMediosDePago(){
        $con = getConexion();
        $sql = "SELECT nombre, cuentacontable as cuenta, tercero as cuenta_banco, id as medio_pago FROM tesomediodepago WHERE estado='S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getTesoParametros(){
        $con = getConexion();
        $sql = "SELECT * FROM tesoparametros";
        $request = $con->select($sql);
        return $request;
    }
    function getSeccionPresupuestoCentro($id){
        $con = getConexion();
        $sql = "SELECT id_sp FROM centrocostos_seccionpresupuestal WHERE id_cc = $id";
        $request = $con->select($sql);
        if(empty($request)){
            $request['id_sp'] = 16;
        }
        return $request;
    }
    function getSeccionesPresupuestales($intUnidad="",$intVigencia="",$con=""){
        $vigencia = $intVigencia !="" ?  " AND vigencia = $intVigencia" : "";
        $unidad = $intUnidad !="" ?  " AND id_unidad_ejecutora = '$intUnidad'" : "";

        $con = $con != "" ? $con : getConexion();
        $sql = "SELECT id_seccion_presupuestal as codigo, nombre,id_unidad_ejecutora as unidad,vigencia
        FROM pptoseccion_presupuestal WHERE estado='S' $vigencia $unidad";
        $request = $con->select_all($sql);
        return $request;
    }
    function getTiposGastosCcpet(){
        $con = getConexion();
        $sql = "SELECT nombre,inicio_cuenta as codigo FROM ccpettipo_gasto WHERE estado = 'S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getAreasPlaneacion(){
        $con = getConexion();
        $sql = "SELECT nombrearea as nombre,codarea as codigo FROM planacareas WHERE estado = 'S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getMeses($default=true){
        if($default){
            return array(
                "01"=>"Enero",
                "02"=> "Febrero",
                "03"=> "Marzo",
                "04"=>"Abril",
                "05"=>"Mayo",
                "06"=> "Junio",
                "07"=> "Julio",
                "08"=>"Agosto",
                "09"=>"Septiembre",
                "10"=>"Octubre",
                "11"=>"Noviembre",
                "12"=>"Diciembre"
            );
        }else{
            $con = getConexion();
            $sql = "SELECT * FROM meses";
            $request = $con->select_all($sql);
            return $request;
        }
    }
    function getValorLetras($valor,$extra="",$upper=true){
        $f = new NumberFormatter("es",NumberFormatter::SPELLOUT);
        $result = $f->format($valor);
        $result = replaceChar($result);
        $result = $upper ? strtoupper($result." ".$extra) : $result;
        return $result;
    }
    function getDuracionTiempo($fechaInicial,$fechaFinal,$mostrarValor = false){
        $fechaInicio = new DateTime($fechaInicial);
        $fechaFinal = new DateTime($fechaFinal);
        $intervalo = $fechaInicio->diff($fechaFinal);
        $duracion = '';
        if ($intervalo->y > 0) {
            $duracion .= $intervalo->y . ' año' . ($intervalo->y > 1 ? 's ' : ' ');
        }
        if ($intervalo->m > 0) {
            $duracion .= $intervalo->m . ' mes' . ($intervalo->m > 1 ? 'es ' : ' ');
        }
        if ($intervalo->d > 0) {
            $duracion .= $intervalo->d . ' dia' . ($intervalo->d > 1 ? 's' : '');
        }
        if($mostrarValor){

            return array("y"=>$intervalo->y,"m"=>$intervalo->m,"d"=>$intervalo->d);
        }
        return $duracion;
    }
    function connectBase($base,$usuario){
        $connect = new Mysql($base,$usuario);
        return $connect;
    }
    function getBases(){
        $con = getConexion();
        $sql = "SELECT codigo,base, usuario,nombre FROM redglobal WHERE cuipo = 'S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getNombreCuentaNicsp($cuenta){
        $con = getConexion();
        $sql = "SELECT nombre FROM cuentasnicsp WHERE cuenta='$cuenta'";
        $request = $con->select($sql);
        return $request;
    }
    function getNombresCuentaNicsp(){
        $con = getConexion();
        $sql = "SELECT nombre,cuenta FROM cuentasnicsp";
        $request = $con->select_all($sql);
        return $request;
    }
    function getVigenciaUsuario($cedula) {
        $con = getConexion();
        $sql = "SELECT dom.tipo AS vigencia FROM dominios dom WHERE dom.nombre_dominio = 'PERMISO_MODIFICA_DOC' AND dom.valor_inicial = '$cedula' ORDER BY dom.valor_final DESC";
        $request = $con->select($sql);
        return $request["vigencia"];
    }
    function getVersionGastosCcpet() {
        $con = getConexion();
        $sql = "SELECT MAX(version) AS version FROM cuentasccpet";
        $request = $con->select($sql);
        return $request["version"];
    }
    function getNombreCuentaGastosCcpet($cuenta,$version="") {
        $con = getConexion();
        $sql = "SELECT nombre  FROM cuentasccpet WHERE codigo = '$cuenta' AND version = $version";
        $request = $con->select($sql);
        return $request["nombre"];
    }
    function getCuentasGastosCcpet(){
        $version = getVersionGastosCcpet();
        $con = getConexion();
        $sql = "SELECT codigo,nombre,padre,nivel,tipo FROM cuentasccpet WHERE version = $version";
        $request = $con->select_all($sql);
        return $request;
    }
    function getVersionIngresosCcpet(){
        $con = getConexion();
        $sql = "SELECT MAX(version) AS version FROM cuentasingresosccpet";
        $request = $con->select($sql);
        return $request["version"];
    }
    function getVersionFuentesCcpet() {
        $con = getConexion();
        $sql = "SELECT MAX(version) AS version FROM ccpet_fuentes_cuipo";
        $request = $con->select($sql);
        return $request["version"];
    }
    function getFuentesCcpet(){
        $version = getVersionFuentesCcpet();
        $con = getConexion();
        $sql = "SELECT codigo_fuente as codigo, nombre FROM ccpet_fuentes_cuipo WHERE version = $version";
        $request = $con->select_all($sql);
        return $request;
    }
    function search_id_bpin($bpin, $vigencia) {
        $con = getConexion();
        $sql = "SELECT id FROM ccpproyectospresupuesto WHERE codigo = '$bpin' AND vigencia = '$vigencia'";
        $request = $con->select($sql);
        return $request["id"];
    }

    function toogleArea(){
        $con = getConexion();
        $sqlr = "SELECT area FROM configbasica WHERE estado = 'S'";
        $request = $con->select($sqlr);
        return $request["area"];
    }
    function getConceptoContable($modulo, $tipo) {
        $con = getConexion();
        $sql = "SELECT codigo, nombre FROM conceptoscontables WHERE modulo = $modulo AND tipo = '$tipo' ORDER BY codigo ASC";
        $row = $con->select_all($sql);
        return $row;
    }
    function valorSolicitudesCdpPendientes($parametros, $con = null) {
        $con = $con ? $con : (isset($parametros['con']) ? $parametros['con'] : getConexion());
        $vigencia = $parametros['vigencia'] ?? '';
        $fuente = $parametros['fuente'] ?? '';
        $dependencia = $parametros['dependencia'] ?? '';
        $medioPago = $parametros['medio_pago'] ?? '';
        $vigGasto = $parametros['vig_gasto'] ?? '';
        $tipoPresupuesto = $parametros['tipo_presupuesto'] ?? '';

        $filtroSinCdpActivo = "AND cab.estado = 'S'
            AND NOT EXISTS (
                SELECT 1
                FROM ccpet_solicitud_cdp cs
                INNER JOIN ccpetcdp cdp
                    ON cdp.consvigencia = cs.consecutivo
                    AND cdp.vigencia = cs.vigencia
                    AND cdp.tipo_mov = '201'
                WHERE cs.id_solicitud_cdp = cab.id
                  AND cs.vigencia = cab.vigencia
                  AND cdp.estado NOT IN ('N')
            )";

        if ($tipoPresupuesto == 3) {
            $bpin = $parametros['bpin'] ?? '';
            $indicador = $parametros['indicador'] ?? '';
            $meta = isset($parametros['meta']) ? trim((string)$parametros['meta']) : '';
            $metaNorm = ($meta === '' || $meta === '0') ? '' : $meta;

            $sql = "SELECT COALESCE(SUM(det.valor), 0) AS valor_total_solicitud
                FROM plan_solicitud_cdp_det AS det
                INNER JOIN plan_solicitud_cdp AS cab ON det.id_solicitud_cdp = cab.id
                INNER JOIN ccpproyectospresupuesto AS bp ON det.id_bpin = bp.id
                WHERE bp.codigo = '$bpin'
                AND bp.vigencia = '$vigencia'
                AND det.fuente = '$fuente'
                AND det.indicador = '$indicador'
                AND cab.vigencia = '$vigencia'
                AND det.id_vig_gasto = '$vigGasto'
                AND det.medio_pago = '$medioPago'
                AND det.dependencia = '$dependencia'
                AND IF(det.meta IS NULL OR TRIM(det.meta) = '' OR TRIM(det.meta) = '0', '', TRIM(det.meta)) = '$metaNorm'
                $filtroSinCdpActivo";
        } else {
            $cuenta = $parametros['cuenta'] ?? '';
            $cpc = isset($parametros['cpc']) ? trim((string)$parametros['cpc']) : '';
            $critCpc = ($cpc !== '' && $cpc !== '%') ? " AND det.cpc LIKE '$cpc'" : '';

            $sql = "SELECT COALESCE(SUM(det.valor), 0) AS valor_total_solicitud
                FROM plan_solicitud_cdp_det AS det
                INNER JOIN plan_solicitud_cdp AS cab ON det.id_solicitud_cdp = cab.id
                WHERE det.cuenta = '$cuenta'
                AND det.fuente = '$fuente'
                AND cab.vigencia = '$vigencia'
                AND det.dependencia = '$dependencia'
                AND det.medio_pago = '$medioPago'
                AND det.id_vig_gasto = '$vigGasto'
                $critCpc
                $filtroSinCdpActivo";
        }

        $data = $con->select($sql);
        return floatval($data['valor_total_solicitud'] ?? 0);
    }

    function saldoRubroGastoCcpet($parametros) {
        /* Parametros para esta función sera los siguientes:
        cuenta => cuentas ccpet
        fuente => fuente presupuestal
        tipo_presupuesto => 1.Funcionamiento, 2.Servicio a la deuda, 3.Inversión
        dependencia => antigua sección presupuestal,
        medio_pago => medio de pago CSF o SSF
        vig_gasto => vigencia del gasto
        bpin => bpin o codigo de proyecto
        indicador => indicador que se obtiene de sector, programa y producto
        vigencia => año de consulta
        area => area, nuevo parametro.
        incluir_solicitudes => bool, true únicamente desde Solicitud de CDP para descontar solicitudes activas sin CDP
        */

        $con = isset($parametros['con']) ? $parametros['con'] : getConexion();
        $inicial = 0;
        $adicion = 0;
        $reduccion = 0;
        $credito = 0;
        $contracredito = 0;
        $saldoCdp = 0;
        $saldoFinal = 0;
        $incluirSolicitudes = !empty($parametros['incluir_solicitudes']);

        $parametros["area"] = toogleArea() == "S" ? $parametros["area"] : '';

        $parametros["cpc"] = toogleArea() == "S" ? $parametros["cpc"] : '%';

        $bpinId = search_id_bpin($parametros["bpin"], $parametros["vigencia"]); /* se busca el id para realizar busqueda en tabla de solicitud de cdp */
        $critAreaInv = $parametros["area"] == "" ? "" : " AND TB2.area LIKE '%$parametros[area]%'";

        $critAreaFun = $parametros["area"] == "" ? "" : " AND area LIKE '%$parametros[area]%'";

        $critCpc = '';
        $critCpc_cdp = '';
        $critCpc_sol_cdp = '';
        $critCpc_ad = '';

        $critCpc = $parametros["cpc"] == "" ? "" : " AND producto_servicio LIKE '$parametros[cpc]'";
        $critCpc_cdp = $parametros["cpc"] == "" ? "" : " AND productoservicio LIKE '$parametros[cpc]'";
        $critCpc_sol_cdp = $parametros["cpc"] == "" ? "" : " AND det.cpc LIKE '$parametros[cpc]'";
        $critCpc_ad = $parametros["cpc"] == "" ? "" : " AND clasificador LIKE '$parametros[cpc]'";

        /* saldo inicial */
        if ($parametros["tipo_presupuesto"] == 3) {
            $sql_proyectos = "SELECT SUM(TB2.valorcsf) AS valorCSF, SUM(TB2.valorssf) AS valorSSF FROM ccpproyectospresupuesto AS TB1, ccpproyectospresupuesto_presupuesto AS TB2 WHERE TB1.codigo = '$parametros[bpin]' AND TB2.id_fuente = '$parametros[fuente]' AND TB2.indicador_producto = '$parametros[indicador]' AND TB1.id = TB2.codproyecto AND TB1.vigencia = '$parametros[vigencia]' AND TB2.vigencia_gasto = '$parametros[vig_gasto]' AND TB1.idunidadej = '$parametros[dependencia]' AND TB2.metas LIKE '$parametros[meta]%'";
            $data_proyectos = $con->select($sql_proyectos);

            if ($parametros['medio_pago'] == 'CSF') {
                $inicial += $data_proyectos["valorCSF"];
            } else {
                $inicial += $data_proyectos["valorSSF"];
            }

            /* saldo del cdp de inversion */
            $sql_cdp = "SELECT SUM(valor) AS valor_total_cdp FROM ccpetcdp_detalle WHERE bpim = '$parametros[bpin]' AND fuente = '$parametros[fuente]' AND indicador_producto = '$parametros[indicador]' AND vigencia = '$parametros[vigencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND tipo_mov = '201' AND seccion_presupuestal = '$parametros[dependencia]' AND meta LIKE '$parametros[meta]%'";

            $sql_cdp_rev = "SELECT SUM(valor) AS valor_total_cdp_rev FROM ccpetcdp_detalle WHERE bpim = '$parametros[bpin]' AND fuente = '$parametros[fuente]' AND indicador_producto = '$parametros[indicador]' AND vigencia = '$parametros[vigencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND tipo_mov LIKE '4%' AND seccion_presupuestal = '$parametros[dependencia]' AND meta LIKE '$parametros[meta]%'";

            $data_cdp = $con->select($sql_cdp);
            $data_cdp_rev = $con->select($sql_cdp_rev);
            $valorSolicitudes = $incluirSolicitudes ? valorSolicitudesCdpPendientes($parametros, $con) : 0;
            $saldoCdp = $data_cdp["valor_total_cdp"] - $data_cdp_rev["valor_total_cdp_rev"] + $valorSolicitudes;

            $cuentaValida = '';
        }
        else {
            $sql_inicial = "SELECT SUM(valor) AS valor_total_inicial FROM ccpetinicialgastosfun WHERE cuenta = '$parametros[cuenta]' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND medio_pago = '$parametros[medio_pago]' AND vigencia_gasto = '$parametros[vig_gasto]' $critCpc";
            $data_inicial = $con->select($sql_inicial);

            $inicial += $data_inicial["valor_total_inicial"];

            $sql_cdp = "SELECT SUM(valor) AS valor_total_cdp FROM ccpetcdp_detalle WHERE cuenta = '$parametros[cuenta]' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND medio_pago = '$parametros[medio_pago]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND tipo_mov = '201' $critCpc_cdp";

            $sql_cdp_rev = "SELECT SUM(valor) AS valor_total_cdp_rev FROM ccpetcdp_detalle WHERE cuenta = '$parametros[cuenta]' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND medio_pago = '$parametros[medio_pago]' AND codigo_vigenciag = '$parametros[vig_gasto]' $critCpc_cdp AND tipo_mov LIKE '4%'";

            $data_cdp = $con->select($sql_cdp);
            $data_cdp_rev = $con->select($sql_cdp_rev);
            $valorSolicitudes = $incluirSolicitudes ? valorSolicitudesCdpPendientes($parametros, $con) : 0;
            $saldoCdp = $data_cdp["valor_total_cdp"] - $data_cdp_rev["valor_total_cdp_rev"] + $valorSolicitudes;

            $cuentaValida = $parametros['cuenta'];
        }

        /* adición a presupuesto */
        $sql_adicion = "SELECT SUM(valor) AS valot_total_adicion FROM ccpet_adiciones WHERE cuenta = '$cuentaValida' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND programatico = '$parametros[indicador]' AND bpim = '$parametros[bpin]' AND meta = '$parametros[meta]' $critCpc_ad";
        $data_adicion = $con->select($sql_adicion);
        $adicion = $data_adicion["valot_total_adicion"];

        /* reduccion a presupuesto */
        $sql_reduccion = "SELECT SUM(valor) AS valor_total_reduccion FROM ccpet_reducciones WHERE cuenta = '$cuentaValida' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND programatico = '$parametros[indicador]' AND bpim = '$parametros[bpin]' AND meta = '$parametros[meta]' $critCpc";
        $data_reduccion = $con->select($sql_reduccion);
        $reduccion = $data_reduccion["valor_total_reduccion"];

        /* traslado credito */
        $sql_credito = "SELECT SUM(valor) AS valor_total_credito FROM ccpet_traslados WHERE cuenta = '$cuentaValida' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND programatico = '$parametros[indicador]' AND bpim = '$parametros[bpin]' AND tipo = 'C' AND meta = '$parametros[meta]' $critCpc";
        $data_credito = $con->select($sql_credito);
        $credito = $data_credito["valor_total_credito"];

        /* traslado contracredito */
        $sql_contracredito = "SELECT SUM(valor) AS valor_total_contracredito FROM ccpet_traslados WHERE cuenta = '$cuentaValida' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND programatico = '$parametros[indicador]' AND bpim = '$parametros[bpin]' AND tipo = 'R' AND meta = '$parametros[meta]' $critCpc ";
        $data_contracredito = $con->select($sql_contracredito);
        $contracredito = $data_contracredito["valor_total_contracredito"];

        /* Calculo del saldo final sumando y restando la progrmacion presupuestal menos saldo del cdp. */
        $saldoFinal = round($inicial, 2) +  round($adicion, 2) - round($reduccion, 2) + round($credito, 2) - round($contracredito, 2) - round($saldoCdp, 2);
        return round($saldoFinal, 2);
    }

    function getFechaBlock (string $cedula) {
        $con = getConexion();
        $sql_bloqueo = "SELECT valor_final AS fecha_bloqueo FROM dominios WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC' AND valor_inicial = '$cedula'";
        $request = $con->select($sql_bloqueo);
        return $request["fecha_bloqueo"];
    }

    function selectNotas_all($cuenta, $fechai = '', $fechaf = ''){
        $con = getConexion();
        //$sql = "SELECT fecha, num_comprobante, nom_comprobante, nota, tiponota, debito, credito, fechaaux FROM conciliacion_registros WHERE cuenta = '$cuenta' AND fecha BETWEEN '$fechai' AND '$fechaf' ORDER BY tiponota DESC";
        $sql = "SELECT fecha, num_comprobante, nom_comprobante, nota, tiponota, debito, credito, fechaaux FROM conciliacion_registros WHERE cuenta = '$cuenta' ORDER BY tiponota DESC";
        $request = $con->select_all($sql);
        return $request;
    }
    function headerAdmin($data=""){
        $view=BASE_URL."/Vistas/Templates/headerAdmin.php";
        require_once $view;
    }
    function footerAdmin($data=""){
        $view=BASE_URL."/Vistas/Templates/footerAdmin.php";
        require_once $view;
    }
    function media(){
        return URL."/assets";
    }
    function getTemplate(string $name,$data=""){
        require_once BASE_URL."/Vistas/Templates/{$name}.php";
    }
    function getModal(string $name,$data=""){
        require_once BASE_URL."/Vistas/Templates/Modal/{$name}.php";
    }
    function getComponent(string $name,$data=""){
        require BASE_URL."/Vistas/Templates/Components/{$name}.php";
    }
    function getEstado($strEstado){
        return ESTADOS[$strEstado];
    }
    function getFiltroEstados($tabla,$columnaEstado="estado"){
        $con = getConexion();
        $sql = "SELECT $columnaEstado as estado FROM $tabla GROUP BY $columnaEstado";
        $request = $con->select_all($sql);
        $total = count($request);
        if($total > 0){
            for ($i=0; $i < $total ; $i++) {
                $request[$i]['estado'] = ESTADOS[$request[$i]['estado']];
            }
        }
        return $request;
    }
    function menuOpciones($arrModulo=""){
        $htmlNav =  '<td colspan="3"> <nav class="d-flex p-1 justify-between bg-blue-light">
        <div class="d-flex gap-3 h-100"><button type="button" onClick="location.href=\''.URL.'/principal/inicio\'" class="btn btn-dropdown">Inicio</button>';

        foreach ($arrModulo['niveles']['data'] as $nivel) {
            $htmlOpciones ="";
            if($nivel['r']){
                foreach ($nivel['opciones']['data'] as $opcion) {
                    if($opcion['r']){
                        $ruta = $opcion['ruta'] !="" ? $opcion['ruta'] : "inicio";
                        $htmlOpciones.='
                            <li class="dropdown-item d-flex justify-between gap-2" onclick="location.href='."'".URL."/".$ruta."'".'"><span>'.$opcion['nombre'].'</span><span>'.$opcion['comando'].'</span></li>
                        ';
                    }
                }

                foreach ($nivel['secciones']['data'] as $seccion) {
                    if($seccion['r']){
                        $htmlSeccionOpciones ="";
                        foreach ($seccion['opciones']['data'] as $opcion) {
                            if($opcion['r']){
                                $ruta = $opcion['ruta'] !="" ? $opcion['ruta'] : "inicio";
                                $htmlSeccionOpciones.='
                                    <li class="dropdown-item d-flex justify-between gap-2" onclick="location.href='."'".URL."/".$ruta."'".'"><span>'.$opcion['nombre'].'</span><span>'.$opcion['comando'].'</span></li>
                                ';
                            }
                        }
                        $htmlOpciones .= '
                            <div class="dropdown-container">
                                <button type="button" onclick="showDropdown(this)" class="dropdown-item hover-primary d-flex align-items-center justify-between w-100">
                                    <span>' . htmlspecialchars($seccion['nombre']) . '</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                                        <path d="M480-360 280-560h400L480-360Z"/>
                                    </svg>
                                </button>
                                <div class="dropdown-content-submenu d-none w-100">
                                    <ul class="border-none">'.$htmlSeccionOpciones.'</ul>
                                </div>
                            </div>
                        ';
                    }

                }

                $htmlNav .= '
                    <div class="dropdown-container d-flex">
                        <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                            <span class="text-nowrap">' . htmlspecialchars($nivel['nombre']) . '</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                                <path d="M480-360 280-560h400L480-360Z"/>
                            </svg>
                        </button>
                        <div class="dropdown-content d-none">
                            <ul>'.$htmlOpciones.'</ul>
                        </div>
                    </div>
                ';
            }

        }

        $htmlNav.='<button type="button" onClick="window.open(\''.URL.'/principal/ayuda\', \'_blank\')" class="btn btn-dropdown">Ayuda</button>
        </div>
        <div class="d-flex">
            <div class="form-control m-0 p-0">
                <div class="d-flex">
                    <input type="search" placeholder="Digite atajo" onkeypress="shortcut(event)" id="strShortcut" class="h-100">
                    <button type="button" class="btn btn-dropdown" onclick="shortcut(event)">
                        <svg class="m-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="15px"><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>
                    </button>
                </div>
            </div>
        </div>
        </nav></td>
        ';
        echo $htmlNav;
	}
    function infoPerfil(){
		$hora=time();
		$con = getConexion();
		$sql="SELECT razonsocial,nit FROM configbasica";
		$row = $con->select($sql);
		$ttentidad=$row['razonsocial'];
        $nit = $row['nit'];
        $infoUser = '
        <p class="text-white fw-normal m-0">
            '.ucwords((strtolower($_SESSION['usuario']))).' |
            '.ucwords((strtolower($_SESSION["perfil"]))).'
        </p>';

        if($_SESSION["id"]==1){
            $htmlSuperAdmin.='
                <div class="dropdown-container">
                    <button type="button" onclick="showDropdown(this)" class="dropdown-item hover-primary d-flex align-items-center justify-between w-100">
                        <span class="text-nowrap">Navegación</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                            <path d="M480-360 280-560h400L480-360Z"/>
                        </svg>
                    </button>
                    <div class="dropdown-content-submenu d-none w-100">
                        <ul class="border-none">
                            <li class="dropdown-item" onclick="location.href='."'".URL."/administracion/sistema/modulos/buscar'".'">Módulos</li>
                            <li class="dropdown-item" onclick="location.href='."'".URL."/administracion/sistema/menu/buscar'".'">Menú</li>
                            <li class="dropdown-item" onclick="location.href='."'".URL."/administracion/sistema/seccion/buscar'".'">Secciones</li>
                            <li class="dropdown-item" onclick="location.href='."'".URL."/administracion/sistema/opcion/buscar'".'">Opciones</li>
                        </ul>
                    </div>
                </div>
            ';
        }

        $htmlBtn = '
            <div onclick="showDropdown(this)" class="me-3 cursor-pointer">
                <img class="img-contain border-rounded" src="'.media()."/img/".$_SESSION['info']['foto'].'" height="40">
            </div>
            <div class="d-none dropdown-content border border-radius bg-white">
                <ul>
                    <li class="dropdown-item" >Fecha ingreso: '.' '.$fec=date("d/m/Y").'</li>
                    <li class="dropdown-item" >Hora ingreso: '.' '.date ( "h:i:s" , $hora ).'</li>
                    <hr>
                    '.$htmlSuperAdmin.'
                    <li class="dropdown-item d-flex align-items-center">
                        <a href="'.URL.'/administracion/sistema/usuarios/perfil">Mi perfil</a>
                        <svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M480-480q-66 0-113-47t-47-113q0-66 47-113t113-47q66 0 113 47t47 113q0 66-47 113t-113 47ZM160-160v-112q0-34 17.5-62.5T224-378q62-31 126-46.5T480-440q66 0 130 15.5T736-378q29 15 46.5 43.5T800-272v112H160Zm80-80h480v-32q0-11-5.5-20T700-306q-54-27-109-40.5T480-360q-56 0-111 13.5T260-306q-9 5-14.5 14t-5.5 20v32Zm240-320q33 0 56.5-23.5T560-640q0-33-23.5-56.5T480-720q-33 0-56.5 23.5T400-640q0 33 23.5 56.5T480-560Zm0-80Zm0 400Z"/></svg>
                    </li>
                    <li class="dropdown-item d-flex align-items-center">
                        <a href="'.URL.'/auth/logout"> Cerrar sesion</a>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M200-120q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h280v80H200v560h280v80H200Zm440-160-55-58 102-102H360v-80h327L585-622l55-58 200 200-200 200Z"/></svg>
                    </li>

                </ul>
            </div>
        ';

        if(empty($_SESSION)){

            $infoUser ='<p class="text-danger m-0 fw-normal">Se ha cerrado la sesion</p>';
            $htmlBtn = '
            <button type="button" onclick="window.location.href='.URL."'/auth/login'".'" class="btn btn-white d-flex justify-between align-items-center">
                <span class="group-hover:text-white">Iniciar sesion</span>
            </button>
        ';
        }

        $html = '
            <td class="header-content">
                <div class="me-3 ms-3">
                    <div class="d-flex align-items-center justify-end pt-2 pb-2 w-100">
                        <div class="d-flex flex-column justify-between text-right me-3">
                            <h3 class="fs-3 fw-bold text-white m-0 ">'.strtoupper($ttentidad).'</h3>
                            <p class="text-white m-0 ">NIT '.$nit.'</p>
                            '.$infoUser.'
                        </div>
                        <div class="dropdown-container">'.$htmlBtn.'</div>
                    </div>
                </div>
            </td>
        ';
		echo $html;
	}
    function setComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$intTotal,$intIdComp,$estado = 1,$reflejar=false,$con=""){
        $con = $con != "" ? $con : getConexion();
        if($reflejar){
            $con->delete("DELETE FROM comprobante_cab WHERE numerotipo = $intConsecutivo AND tipo_comp = $intIdComp");
            $con->delete("DELETE FROM comprobante_det WHERE numerotipo = $intConsecutivo AND tipo_comp = $intIdComp");
        }
        $sql = "INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado)
        VALUES(?,?,?,?,?,?,?,?,?)";
        $arrData = [$intConsecutivo,$intIdComp,$strFecha,$strConcepto,0,$intTotal,$intTotal,0,$estado];
        $request = $con->insert($sql,$arrData);
        return $request;
    }
    function setComprobanteDet($intIdConcepto,$strCentroCosto,$intIdComp,$intConsecutivo,$intValor,$strTercero,$strConcepto,$strVigencia,$intModulo,$strTipo,$intEstado = 1,$arrConcepto=[],$con=""){
        $con = $con != "" ? $con : getConexion();
        $arrConcepto = empty($arrConcepto) ? getConceptoDet($intIdConcepto,$intModulo,$strTipo,$strCentroCosto) : $arrConcepto;
        $request = 0;
        foreach($arrConcepto as $concepto){

            $debito = $concepto['debito'] == "S" ? $intValor : 0 ;
            $credito = $concepto['debito'] != "S" ? $intValor : 0 ;
            $sql="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)";
            $strIdComp = $intIdComp.' '.$intConsecutivo;
            $arrValuesDet = [
                $strIdComp,
                $concepto['cuenta'],
                $strTercero,
                $strCentroCosto,
                $strConcepto,
                $debito,
                $credito,
                $intEstado,
                $strVigencia,
                $intIdComp,
                $intConsecutivo
            ];

            $request = $con->insert($sql,$arrValuesDet);
        }
        return $request;
    }
    function setPtto($tabla,$cuenta,$consecutivo,$valor,$vigencia,$fuente,$producto,$seccion,$medioPago,$vigenciaGasto){
        $con = getConexion();
        $sqlPtto = "INSERT INTO $tabla (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto)
        VALUES(?,?,?,?,?,?,?,?,?)";
        $arrValuesPtto = [
            $cuenta,
            $consecutivo,
            $valor,
            $vigencia,
            $fuente,
            $producto,
            $seccion,
            $medioPago,
            $vigenciaGasto
        ];
        $request = $con->insert($sqlPtto,$arrValuesPtto);
        return $request;
    }
    function firmasPdf($intTipo,$strFecha){
		$con = getConexion();
		$sql="SELECT funcionario as nombre, nomcargo as cargo, documento, titulo
        FROM firmaspdf_det
        WHERE idfirmas = '$intTipo' AND estado = 'S' ORDER BY orden";
		$request = $con->select_all($sql);
		return $request;
	}
    function firmaCargo($cargo){
        $con = getConexion();
        $sql="SELECT cedulanit as documento,(SELECT nombrecargo FROM planaccargos WHERE codcargo='$cargo') as cargo
        FROM planestructura_terceros WHERE codcargo='$cargo' AND estado='S'";
        $request = $con->select($sql);
        $request['nombre'] = $request['documento'] != "" ? getNombreTercero($request['documento']) : "";
        return $request;
    }
    function getError($codigo){
        throw new Exception(ERRORES[$codigo]);
    }
    function getVariablesParafiscales(){
        $con = getConexion();
        $sql = "SELECT codigo,funcionamiento,inversion,gastoscomerc as comercial,sector
        FROM humparafiscalesccpet_det WHERE estado = 'S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getParametrosNomina(){
        $con = getConexion();
        $sql = "SELECT * FROM humparametrosliquida";
        $request = $con->select($sql);
        return $request;
    }
    function getTraits(string $modulo,array $traits){
        foreach ($traits as $trait ) {
            if(file_exists(BASE_URL."/Controladores/{$modulo}/Traits/{$trait}.php")){
                require_once BASE_URL."/Controladores/{$modulo}/Traits/{$trait}.php";
            }else{
                getError(5);
            }
        }
    }
    function formatCodigo(string $codigo,array $patron,string $separador="."){
        $posicion = 0;
        $resultado = [];
        foreach ($patron as $longitud) {
            $resultado[] = substr($codigo,$posicion,$longitud);
            $posicion+=$longitud;
        }
        $resultado = implode($separador,$resultado);
        return $resultado;
    }
    function getArbolCuentasGastos($tipo = ""){
        if($tipo == "funcionamiento"){
            $arrCuentas = getCuentasGastosCcpet();
        }else if($tipo == "inversion"){
            $arrCuentas = getCuentasGastosInversion();
        }else{
            $arrCuentas = getCuentasGastosCcpet();
            $arrInversion = getCuentasGastosInversion();
            foreach ($arrInversion as $data) {
                array_push($arrCuentas,$data);
            }
        }
        return $arrCuentas;
    }
    function getCuentasGastosInversion(){
        $con = getConexion();
        $sql = "SELECT codigo, nombre FROM ccpetsectores WHERE version = (SELECT MAX(version) FROM ccpetsectores)";
        $arrSectores = $con->select_all($sql);

        $sql = "SELECT codigo, nombre,codigo_subprograma,nombre_subprograma FROM ccpetprogramas WHERE version = (SELECT MAX(version) FROM ccpetprogramas)";
        $arrProgramas = $con->select_all($sql);

        $sql = "SELECT cod_producto as codigo, producto as nombre FROM ccpetproductos WHERE version = (SELECT MAX(version) FROM ccpetproductos) GROUP BY cod_producto";
        $arrProductos = $con->select_all($sql);

        $sql = "SELECT cod_producto,codigo_indicador as codigo, indicador_producto as nombre FROM ccpetproductos WHERE version = (SELECT MAX(version) FROM ccpetproductos) GROUP BY codigo_indicador";
        $arrProgramatico = $con->select_all($sql);

        $arrCuentas = [];
        foreach ($arrSectores as $sector) {
            $arrCuentas[]= ["codigo"=>$sector['codigo'],"cuenta"=>$sector['codigo'],"nombre"=>$sector['nombre'],"tipo_inversion"=>"sector","tipo"=>"A"];
            $totalSector = strlen($sector['codigo']);
            $programas = array_filter($arrProgramas,function($e) use($sector,$totalSector){return $sector['codigo'] == substr($e['codigo'],0,$totalSector);});
            foreach ($programas as $programa) {
                $codPrograma = formatCodigo($programa['codigo'],[2,2]);
                $codSubprograma = formatCodigo($programa['codigo'].$programa['codigo_subprograma'],[2,2,4]);
                $arrCuentas[] = ["codigo"=>$programa['codigo'],"cuenta"=>$codPrograma,"nombre"=>$programa['nombre'],"tipo_inversion"=>"programa","tipo"=>"A"];
                $arrCuentas[] = ["codigo"=>$programa['codigo'].$programa['codigo_subprograma'],"cuenta"=>$codSubprograma,"nombre"=>$programa['nombre_subprograma'],"tipo_inversion"=>"subprograma","tipo"=>"A"];

                $totalPrograma = strlen($programa['codigo']);
                $productos = array_filter($arrProductos,function($e) use($programa,$totalPrograma){return $programa['codigo'] == substr($e['codigo'],0,$totalPrograma);});
                foreach ($productos as $producto) {
                    $codProducto = formatCodigo($programa['codigo'].$programa['codigo_subprograma'].substr($producto['codigo'],4,3),[2,2,4,3]);
                    $arrCuentas[] = ["codigo"=>$producto['codigo'],"cuenta"=>$codProducto,"nombre"=>$producto['nombre'],"tipo_inversion"=>"producto","tipo"=>"A"];
                    $totalProducto = strlen($producto['codigo']);
                    $programaticos = array_filter($arrProgramatico,function($e) use($producto,$totalProducto){return $producto['codigo'] == substr($e['codigo'],0,$totalProducto);});
                    foreach ($programaticos as $programatico) {
                        $codProgramatico = formatCodigo(
                            $programa['codigo'].$programa['codigo_subprograma'].substr($producto['codigo'],4,3).substr($programatico['codigo'],7,2),
                            [2,2,4,3,2]
                        );
                        $arrCuentas[] = [
                            "codigo"=>$programatico['codigo'],
                            "nombre"=>$programatico['nombre'],
                            "cuenta"=>$codProgramatico,
                            "tipo_inversion"=>"programatico",
                            "sector"=>$sector['codigo'],
                            "programa"=>$programa['codigo'],
                            "subprograma"=>$programa['codigo'].$programa['codigo_subprograma'],
                            "producto"=>$producto['codigo'],
                            "tipo"=>"A",
                        ];
                    }
                }
            }
        }
        return $arrCuentas;
    }
    function validator(){
        return new Validator();
    }

    function getAllTipoComprobantes($modulo = '', $fijo = '') {
        $con = getConexion();
        $searchModulo = $searchFijo = "";

        if ($modulo != '') {
            $searchModulo = " AND id_cat = '$modulo'";
        }

        if ($fijo != '') {
            $searchFijo = " AND fijo = '$fijo'";
        }

        $sql = "SELECT codigo, nombre, fijo FROM tipo_comprobante WHERE estado = 'S' $searchModulo $searchFijo ORDER BY CONVERT(codigo, SIGNED) ASC";

        $row = $con->select_all($sql);
        return $row;
    }

    function getAllCentroCostos() {
        $con = getConexion();
        $sql = "SELECT id_cc, nombre FROM centrocosto WHERE estado = 'S'";
        $row = $con->select_all($sql);
        return $row;
    }
    function getContratoLaboral($documento="",$contrato=""){
        /* if($documento !=""){
            $documento =" t.cedulanit = '$documento'";
        } */
        $con = getConexion();
        $sql = "SELECT
        cab.id,
        cab.tercero,
        cab.tipo,
        cab.periodo,
        DATE_FORMAT(cab.fecha_inicial,'%d/%m/%Y') as fecha_inicial,
        DATE_FORMAT(cab.fecha_final,'%d/%m/%Y') as fecha_final,
        cab.fecha_inicial as fecha_ingreso,
        cab.banco,
        cab.cuenta,
        cab.cargo_id,
        cab.estado,
        cab.automatico,
        c.nombrecargo as nombre_cargo,
        s.valor as salario,
        s.id_nivel as escala,
        s.nombre as nivel_salarial,
        CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
        THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
        ELSE t.razonsocial END AS nombre_tercero,
        b.nombre as nombre_banco,
        p.nombre as nombre_periodo,
        t.direccion,
        t.tipodoc
        FROM hum_contratos cab
        LEFT JOIN terceros t ON cab.tercero = t.cedulanit
        LEFT JOIN planaccargos c ON cab.cargo_id = c.codcargo
        LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
        LEFT JOIN humperiodos p ON cab.periodo = p.id_periodo
        LEFT JOIN hum_bancosfun b ON cab.banco = b.codigo
        WHERE t.cedulanit = '$documento' OR cab.id = '$contrato'";
        $request = $con->select($sql);
        if(!empty($request)){
            if($request['estado'] =="RENOVADO"){
                $id = $request['id'];
                $sql = "SELECT
                cab.id,
                cab.tercero,
                cab.tipo,
                cab.periodo,
                DATE_FORMAT(cab.fecha_inicial,'%d/%m/%Y') as fecha_inicial,
                DATE_FORMAT(cab.fecha_final,'%d/%m/%Y') as fecha_final,
                cab.fecha_inicial as fecha_ingreso,
                cab.banco,
                cab.cuenta,
                cab.cargo_id,
                cab.novedad_id,
                cab.jornada,
                cab.contrato,
                c.nombrecargo as nombre_cargo,
                s.valor as salario,
                s.id_nivel as escala,
                s.nombre as nivel_salarial,
                CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial END AS nombre_tercero,
                b.nombre as nombre_banco,
                p.nombre as nombre_periodo,
                t.direccion,
                t.tipodoc
                FROM hum_contratos_renovacion cab
                LEFT JOIN terceros t ON cab.tercero = t.cedulanit
                LEFT JOIN planaccargos c ON cab.cargo_id = c.codcargo
                LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
                LEFT JOIN humperiodos p ON cab.periodo = p.id_periodo
                LEFT JOIN hum_bancosfun b ON cab.banco = b.codigo
                LEFT JOIN hum_contratos_novedades nov ON nov.id = cab.novedad_id
                WHERE nov.contrato_id = $id
                AND cab.fecha_inicial = (SELECT max(re.fecha_inicial) FROM hum_contratos_renovacion re WHERE re.novedad_id = cab.novedad_id)
                ORDER BY nov.id DESC";
                $request = $con->select($sql);
            }
        }
        return $request;
    }
    function getProvisionesNomina($fechaIngreso,$tipo,$provisiones,$pagos,$generales,$salario){
        $arrDoceava = ["06","07","15","16","02"];
        $transporte = $generales['transporte'];
        $alimentacion = $generales['alimentacion'];
        $data = [];
        $base = 0;
        $resultado = 0;
        foreach ($provisiones as $pro) {
            $valor = array_values(array_filter($pagos,function($e)use($pro){return $e['tipo_pago'] == $pro;}))[0]['total'];
            if(in_array($pro,$arrDoceava)){
                $valor = $valor/12;
            }
            $base +=$valor;
        }
        $base=$base+$salario+$transporte+$alimentacion;
        $base = round($base);
        //echo("$tipo = $base <br>");
        $vigencia = date("Y");
        $fechaIngreso = new DateTime($fechaIngreso);
        $fechaActual = new DateTime("now");
        $mesActual = date_format($fechaActual,"m");
        $mesesLaborados = $fechaActual->diff($fechaIngreso)->m;

        //Prima de servicios
        if($tipo=="06"){
            if($mesesLaborados >= 6){
                $fechaInicial = new DateTime("$vigencia-07-01");
                $fechaFinal = new DateTime("$vigencia-07-31");
                if($mesActual > 7){
                    $diferencia = $fechaInicial->diff($fechaFinal)->days;
                }else{
                    $diferencia = $fechaInicial->diff($fechaActual)->days;
                }
                $factor = (15/360)*$diferencia;
                $resultado = ($base/30)*$factor;
            }
        }
        //Prima navidad y cesantías
        if($tipo == "27" || $tipo =="15"){
            $fechaInicial = new DateTime("$vigencia-01-01");
            if($mesesLaborados >=12){
                $diferencia = $fechaInicial->diff($fechaActual)->days;
            }else{
                $diferencia = $fechaIngreso->diff($fechaActual)->days;
            }
            $factor = (30/360)*$diferencia;
            $resultado = ($base/30)*$factor;
        }
        //Prima vacaciones y vacaciones
        if($tipo=="16" || $tipo=="40"){
            $fechaInicial = new DateTime("$vigencia-01-01");
            if($mesesLaborados >=12){
                $diferencia = $fechaInicial->diff($fechaActual)->days;
            }else{
                $diferencia = $fechaIngreso->diff($fechaActual)->days;
            }
            $factor = (15/360)*$diferencia;
            $resultado = ($base/30)*$factor;
        }
        $resultado = round($resultado);
        return $resultado;
    }

    /*  Crea un archivo .log para revisar
    los parametros son la descripción, luego el conjunto de variables a revisar(las variables pueden ser un array igual se muestra el contenido del array), mas un nombre de archivo.
    logContabilidad("Parámetros de facturación", [
        'ptto_para' => $det['ptto_para'],
        'codigo_para' => $det['cod_para'],
        'codCredito' => $codCredito,
    ], 'facturacion'); ; */

    function logContabilidad($mensaje, $data = null, $nombreArchivo = 'contabilidad') {
		//$logFile = 'C:/xampp/htdocs/logs/' . $nombreArchivo . '_' . date('Y-m-d_H-i') . '.log';
        $logFile = 'logs/error/' . $nombreArchivo . '_' . date('Y-m-d_H-i') . '.log';

		if (!is_dir(dirname($logFile))) {
			mkdir(dirname($logFile), 0777, true);
		}

		$timestamp = date('Y-m-d H:i:s');
		$linea = "[$timestamp] $mensaje";

		if ($data !== null) {
			if (is_array($data)) {
				$linea .= " - " . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
			} else {
				$linea .= " - " . $data;
			}
		}

		file_put_contents($logFile, $linea . PHP_EOL, FILE_APPEND | LOCK_EX);

		return $logFile;
	}
    function getUnidadesPresupuestales(){
        $con = getConexion();
        $sql = "SELECT id_cc as codigo, nombre FROM pptouniejecu WHERE estado = 'S' ORDER BY id_cc ASC";
        $request = $con->select_all($sql);
        return $request;
    }
    function getVigenciasGasto(){
        $con = getConexion();
        $sql = "SELECT codigo,nombre FROM ccpet_vigenciadelgasto WHERE version = (SELECT MAX(version) FROM ccpet_vigenciadelgasto)";
        $request = $con->select_all($sql);
        return $request;
    }
    function setLog($usuario,$modulo,$tipo,$accion,$origen){
		$hora=str_pad(date("H:i:s"),10," ");
		$usuario=strtoupper(str_pad($usuario,15," "));
		$accion=strtoupper(str_pad($accion,50," "));
		$cadena="$hora<->$modulo<->$tipo<->$usuario<->$accion<->$origen";
		$pre="log";
		$directory = BASE_URL."/logs";
		$date=date("ymd");
		$fileName=str_replace (' ','',"$pre$usuario$date");
		if(!file_exists($directory)) mkdir($directory, 0700);

		$f = fopen("$directory/$fileName.TXT","a");
		fputs($f,$cadena."\r\n") or die("no se pudo crear o insertar el fichero");
		fclose($f);
	}
    function updateExcel(){
        try{

            $base = baseDatos()['base'];
            $con = getConexion();
            $archivo = BASE_URL."/informacion/listacamposnuevos.xlsx";
            $inputFileType = PHPExcel_IOFactory::identify($archivo);
            $objReader = PHPExcel_IOFactory::createReader($inputFileType);
            $objPHPExcel = $objReader->load($archivo);
            $sheet = $objPHPExcel->getSheet(0);
            $highestRow = $sheet->getHighestRow();
            $highestColumn = $sheet->getHighestColumn();
            $archivo = '.env';
            $contenido = file_get_contents($archivo);
            $contenido = explode("\n",$contenido);
            //actualizar tablas
            $num = 0;
            for ($row = 1; $row <= $highestRow; $row++){
                $num++;
                $tipo = $sheet->getCell("A".$row)->getValue();
                $nomtabla = $sheet->getCell("B".$row)->getValue();
                $nomcampo = $sheet->getCell("C".$row)->getValue();
                $instruccion = $sheet->getCell("D".$row)->getValue();
                $nomcampo2 = $sheet->getCell("E".$row)->getValue();
                $instruccion2 = $sheet->getCell("F".$row)->getValue();
                switch ($tipo){
                    //******Crear campos en la tabla si no existen
                    case "1":{
                        if($nomtabla != '' && $nomcampo != ''){
                            $sql = "SELECT COUNT(*) as total FROM information_schema.tables
                            WHERE table_schema = '$base'
                            AND table_name = '$nomtabla'";
                            $request = $con->select($sql)['total'];
                            if($request > 0){
                                $sql = "SHOW COLUMNS FROM $nomtabla LIKE '$nomcampo'";
                                $request = $con->select($sql);
                                if($instruccion != '' && empty($request)){
                                    $sql = $instruccion;
                                    $con->select($sql);
                                }
                            }
                        }
                    }break;
                    //******Crear la tabla si no existen
                    case "2":{
                        if($nomtabla != ''){
                            $sql = "SHOW TABLES LIKE '$nomtabla'";
                            $request = $con->select($sql);
                            if($instruccion != '' && empty($request)){
                                $partestablas = explode('<->', $instruccion); ///dividir
                                $numpartes = count($partestablas);
                                for($x=0;$x<$numpartes;$x++){
                                    $sql = $partestablas[$x];
                                    $con->select($sql);
                                }
                            }
                        }
                    }break;
                    //******modificar nombre campo o Crear campo en la tabla si no existen
                    case "3":{
                        if($nomtabla != '' && $nomcampo != ''){
                            $sql = "SELECT COUNT(*) as total FROM information_schema.tables
                            WHERE table_schema = '$base'
                            AND table_name = '$nomtabla'";
                            $request = $con->select($sql)['total'];
                            if($request > 0){
                                $sql = "SHOW COLUMNS FROM $nomtabla LIKE '$nomcampo'";
                                $request = $con->select($sql);
                                if ( !empty($request) ){
                                    if($instruccion != '' && empty($request)){
                                        $sql = $instruccion;
                                        $con->select($sql);
                                    }
                                }else{
                                    if($nomcampo2 != ''){
                                        $sql = "SHOW COLUMNS FROM $nomtabla LIKE '$nomcampo2'";
                                        $request = $con->select($sql);
                                        if($instruccion2 != ''){
                                            $sql = $instruccion2;
                                            $con->select($sql);
                                        }
                                    }
                                }
                            }
                        }
                    }break;
                    //******modificar el tipo de campo en una tabla
                    case "4":{
                        if($nomtabla != '' && $nomcampo != ''){
                            $sql = "SELECT COLUMN_TYPE FROM information_schema.columns where TABLE_SCHEMA='$base' and TABLE_NAME='$nomtabla' AND COLUMN_NAME='$nomcampo'";
                            $request = $con->select($sql);
                            if ( !empty($request)){
                                if($request['COLUMN_TYPE'] != $nomcampo2){
                                    $sql = $instruccion;
                                    $con->select($sql);
                                }
                            }
                        }
                    }break;
                    //******guardar en informacion en una tabla si no existe
                    case "5":{
                        if($nomtabla != '' && $nomcampo != ''){
                            $sql = "SELECT 1 FROM $nomtabla where $nomcampo";
                            $request = $con->select($sql);
                            if($instruccion != '' && empty($request)){
                                $sql = $instruccion;
                                $con->select($sql);
                            }
                        }
                    }break;
                    //******Crear funcion MySQL si no existen
                    case "6":{
                        if($nomtabla != ''){
                            $sql = "SHOW CREATE FUNCTION $nomtabla";
                            $request = $con->select($sql);
                            if($instruccion != '' && empty($request)){
                                //$sqlrat=$instruccion;
                                //mysqli_query($linkbd,$sqlrat);
                                $dbname = $datin[0];
                                $dbhost = $datin[1];
                                $dbuser = $datin[2];
                                $dbpass = $datin[3];
                                $backupFile1 = "funcionesmysql/$instruccion";
                                $mysqldumppath1 = '"../../mysql/bin/mysql.exe"';
                                //$command1 = "$mysqldumppath1 -h $dbhost -u$dbuser -p$dbpass $dbname < $backupFile1";
                                //system($command1);
                            }
                        }
                    }break;
                    //******Crear campos en la tabla si no existen y rellenar campos si es necesario
                    case "7":{
                        if($nomtabla != '' && $nomcampo != ''){
                            $sql = "SHOW COLUMNS FROM $nomtabla LIKE '$nomcampo'";
                            $request = $con->select($sql);
                            if($instruccion != '' && empty($request)){
                                $partestablas= explode('<->', $instruccion); ///dividir
                                $numpartes=count($partestablas);
                                for($x=0;$x<$numpartes;$x++){
                                    $sql=$partestablas[$x];
                                    $con->select($sql);
                                }
                            }
                        }
                    }break;
                    //******modificar el archivo del vinculo en opciones
                    case "8":{
                        if($nomtabla != '' && $nomcampo != ''){
                            $sql= "UPDATE opciones SET ruta_opcion = ? WHERE nom_opcion = '$nomtabla' AND modulo = '$nomcampo'";
                            $con->update($sql,[$instruccion]);
                        }
                    }break;
                    //******modificar el archivo del vinculo en opciones buscando nombre de Link
                    case "9":{
                        if($nomtabla != '' && $nomcampo != ''){
                            $sql= "UPDATE opciones SET ruta_opcion = ? WHERE ruta_opcion = '$nomtabla' ";
                            $con->update($sql,[$nomcampo]);
                        }
                    }break;
                    case "10":{
                        if($nomtabla != '' && $instruccion != '' && empty($request)){
                            $sql= "DELETE FROM $nomtabla WHERE $instruccion";
                            $con->delete($sql);
                        }
                    }break;
                }
            }
        }catch(Exception $e){
            echo $e->getMessage();
        }

    }
    function getPermisos(){
        if(isset($_SESSION['info'])){
            $intConsecutivo = $_SESSION['info']['id_rol'];
            $idUsuario = $_SESSION['id'];
            $con = getConexion();
            $sql = "SELECT id_modulo as id,nombre,img,descripcion, libre as ruta_temp FROM modulos WHERE estado = 1 ORDER BY nombre";
            $arrModulos = $con->select_all($sql);
            $arrSesionOpciones = [];
            $arrOpcionesPermisos = [];
            $arrUrlPermisos=[];

            foreach ($arrModulos as &$modulo) {
                $modulo['etiqueta'] = str_replace(" ","",$modulo['nombre']);
                $modulo['ruta'] = str_replace(" ","-",strtolower(replaceChar($modulo['nombre'])));
                $modulo['full_ruta'] = URL."/principal/modulo/".$modulo['ruta'];
                $sql = "SELECT r,w,u,d FROM modulo_rol WHERE id_modulo = $modulo[id] AND id_rol = $intConsecutivo AND usuario_id = $idUsuario";
                $request = $con->select($sql);

                if(empty($request)){
                    $sql = "SELECT r,w,u,d FROM modulo_rol WHERE id_modulo = $modulo[id] AND id_rol = $intConsecutivo";
                    $request = $con->select($sql);
                }

                if(!empty($request)){
                    $modulo["r"] = boolval($request["r"]);
                    $modulo["w"] = boolval($request["w"]);
                    $modulo["u"] = boolval($request["u"]);
                    $modulo["d"] = boolval($request["d"]);
                }

                $sql = "SELECT id_nivel as id,id_modulo,nombre,orden FROM niveles WHERE id_modulo = $modulo[id] AND (estado = 1 OR estado = 'S') ORDER BY orden";
                $arrNiveles = $con->select_all($sql);

                foreach ($arrNiveles as &$nivel) {
                    $sql = "SELECT r,w,u,d FROM modulos_niveles_permisos WHERE nivel_id = $nivel[id] AND rol_id = $intConsecutivo AND usuario_id = $idUsuario";
                    $request = $con->select($sql);
                    $nivel['etiqueta'] = str_replace(" ","",$nivel['nombre']);

                    if(empty($request)){
                        $sql = "SELECT r,w,u,d FROM modulos_niveles_permisos WHERE nivel_id = $nivel[id] AND rol_id = $intConsecutivo";
                        $request = $con->select($sql);
                    }

                    if(!empty($request)){
                        $nivel["r"] = $_SESSION["id"]==1 ? true : boolval($request["r"]);
                        $nivel["w"] = $_SESSION["id"]==1 ? true : boolval($request["w"]);
                        $nivel["u"] = $_SESSION["id"]==1 ? true : boolval($request["u"]);
                        $nivel["d"] = $_SESSION["id"]==1 ? true : boolval($request["d"]);
                    }else{
                        $nivel["r"] = $_SESSION["id"]==1 ? true : false;
                        $nivel["w"] = $_SESSION["id"]==1 ? true : false;
                        $nivel["u"] = $_SESSION["id"]==1 ? true : false;
                        $nivel["d"] = $_SESSION["id"]==1 ? true : false;
                    }

                    $sql = "SELECT id_opcion as id, nom_opcion as nombre
                    FROM opciones
                    WHERE menu_principal = $nivel[id] AND modulo = $modulo[id]  AND estado = 1 AND tipo = 2 ORDER BY nom_opcion";

                    $arrSecciones = $con->select_all($sql);

                    foreach ($arrSecciones as &$seccion) {
                        $sql = "SELECT r,w,u,d FROM modulos_secciones_permisos WHERE seccion_id = $seccion[id] AND rol_id = $intConsecutivo AND usuario_id = $idUsuario";
                        $request = $con->select($sql);
                        $seccion['etiqueta'] = str_replace(" ","",$seccion['nombre']);

                        if(empty($request)){
                            $sql = "SELECT r,w,u,d FROM modulos_secciones_permisos WHERE seccion_id = $seccion[id] AND rol_id = $intConsecutivo";
                            $request = $con->select($sql);
                        }

                        if(!empty($request)){
                            $seccion["r"] = $_SESSION["id"]==1 ? true : boolval($request["r"]);
                            $seccion["w"] = $_SESSION["id"]==1 ? true : boolval($request["w"]);
                            $seccion["u"] = $_SESSION["id"]==1 ? true : boolval($request["u"]);
                            $seccion["d"] = $_SESSION["id"]==1 ? true : boolval($request["d"]);
                        }else{
                            $seccion["r"] = $_SESSION["id"]==1 ? true : false;
                            $seccion["w"] = $_SESSION["id"]==1 ? true : false;
                            $seccion["u"] = $_SESSION["id"]==1 ? true : false;
                            $seccion["d"] = $_SESSION["id"]==1 ? true : false;
                        }

                        $sql = "SELECT *,nom_opcion as nombre,ruta_opcion as ruta, id_opcion as id
                        FROM opciones
                        WHERE orden_sub_menu = $seccion[id] AND estado = 1 AND tipo = 1 AND modulo = $modulo[id] ORDER BY nom_opcion";
                        $arrOpciones = $con->select_all($sql);

                        foreach ($arrOpciones as &$opcion) {
                            $sql = "SELECT r,w,u,d FROM rol_priv WHERE id_opcion = $opcion[id] AND id_rol = $intConsecutivo AND usuario_id = $idUsuario";
                            $request = $con->select($sql);
                            $opcion['ruta'] = str_replace(" ","",$opcion['ruta']);
                            $opcion['etiqueta'] = str_replace(" ","",$opcion['nombre']);
                            $opcion["modulo"] = $modulo["id"];

                            if(empty($request)){
                                $sql = "SELECT r,w,u,d FROM rol_priv WHERE id_opcion = $opcion[id] AND id_rol = $intConsecutivo";
                                $request = $con->select($sql);
                            }

                            if(!empty($request)){
                                $opcion["r"] = $_SESSION["id"]==1 ? true : boolval($request["r"]);
                                $opcion["w"] = $_SESSION["id"]==1 ? true : boolval($request["w"]);
                                $opcion["u"] = $_SESSION["id"]==1 ? true : boolval($request["u"]);
                                $opcion["d"] = $_SESSION["id"]==1 ? true : boolval($request["d"]);
                            }else{
                                $opcion["r"] = $_SESSION["id"]==1 ? true : false;
                                $opcion["w"] = $_SESSION["id"]==1 ? true : false;
                                $opcion["u"] = $_SESSION["id"]==1 ? true : false;
                                $opcion["d"] = $_SESSION["id"]==1 ? true : false;
                            }

                            $opcion['url'] = URL."/".$opcion['ruta'];
                            $opcion['ruta_modulo'] = $modulo['full_ruta'];
                            $opcion['ruta'] = str_replace(".php","",$opcion['ruta']);
                            $arrOpcionesPermisos[$opcion['ruta']] = $opcion;
                            $arrUrlPermisos[$opcion['url']] = $opcion;
                            array_push($arrSesionOpciones,$opcion);
                        }

                        unset($opcion);
                        $seccion['opciones']['data'] = $arrOpciones;
                        $seccion["r"]=array_any($arrOpciones,function($e){return $e['r'];});
                        $seccion["w"]=array_any($arrOpciones,function($e){return $e['w'];});
                        $seccion["u"]=array_any($arrOpciones,function($e){return $e['u'];});
                        $seccion["d"]=array_any($arrOpciones,function($e){return $e['d'];});
                    }

                    $sql = "SELECT *,nom_opcion as nombre,ruta_opcion as ruta, id_opcion as id
                    FROM opciones
                    WHERE niv_opcion = $nivel[id] AND modulo = $modulo[id] AND estado = 1
                    AND orden_sub_menu = 0 AND tipo = 1
                    ORDER BY nom_opcion";
                    $arrOpciones = $con->select_all($sql);
                    foreach ($arrOpciones as &$opcion) {
                        $sql = "SELECT r,w,u,d FROM rol_priv WHERE id_opcion = $opcion[id] AND id_rol = $intConsecutivo AND usuario_id = $idUsuario";
                        $request = $con->select($sql);
                        $opcion['ruta'] = str_replace(" ","",$opcion['ruta']);
                        $opcion['etiqueta'] = str_replace(" ","",$opcion['nombre']);
                        $opcion["modulo"] = $modulo["id"];

                        if(empty($request)){
                            $sql = "SELECT r,w,u,d FROM rol_priv WHERE id_opcion = $opcion[id] AND id_rol = $intConsecutivo";
                            $request = $con->select($sql);
                        }

                        if(!empty($request)){
                            $opcion["r"] = $_SESSION["id"]==1 ? true : boolval($request["r"]);
                            $opcion["w"] = $_SESSION["id"]==1 ? true : boolval($request["w"]);
                            $opcion["u"] = $_SESSION["id"]==1 ? true : boolval($request["u"]);
                            $opcion["d"] = $_SESSION["id"]==1 ? true : boolval($request["d"]);
                        }else{
                            $opcion["r"] = $_SESSION["id"]==1 ? true : false;
                            $opcion["w"] = $_SESSION["id"]==1 ? true : false;
                            $opcion["u"] = $_SESSION["id"]==1 ? true : false;
                            $opcion["d"] = $_SESSION["id"]==1 ? true : false;
                        }
                        $opcion['url'] = URL."/".$opcion['ruta'];
                        $opcion['ruta_modulo'] = $modulo['full_ruta'];
                        $opcion['ruta'] = str_replace(".php","",$opcion['ruta']);
                        $arrOpcionesPermisos[$opcion['ruta']] = $opcion;
                        $arrUrlPermisos[$opcion['url']] = $opcion;
                        array_push($arrSesionOpciones,$opcion);
                    }

                    unset($opcion);

                    $nivel['secciones']['data'] = $arrSecciones;
                    $nivel['secciones']["r"]=array_any($arrSecciones,function($e){return $e['r'];});
                    $nivel['secciones']["w"]=array_any($arrSecciones,function($e){return $e['w'];});
                    $nivel['secciones']["u"]=array_any($arrSecciones,function($e){return $e['u'];});
                    $nivel['secciones']["d"]=array_any($arrSecciones,function($e){return $e['d'];});

                    $nivel['opciones']['data'] = $arrOpciones;
                    $nivel['opciones']["r"]=array_any($arrOpciones,function($e){return $e['r'];});
                    $nivel['opciones']["w"]=array_any($arrOpciones,function($e){return $e['w'];});
                    $nivel['opciones']["u"]=array_any($arrOpciones,function($e){return $e['u'];});
                    $nivel['opciones']["d"]=array_any($arrOpciones,function($e){return $e['d'];});

                    if(!empty($arrSecciones)){
                        $nivel["r"]=array_any($arrSecciones,function($e){return $e['r'];});
                        $nivel["w"]=array_any($arrSecciones,function($e){return $e['w'];});
                        $nivel["u"]=array_any($arrSecciones,function($e){return $e['u'];});
                        $nivel["d"]=array_any($arrSecciones,function($e){return $e['d'];});
                    }else{
                        $nivel["r"]=array_any($arrOpciones,function($e){return $e['r'];});
                        $nivel["w"]=array_any($arrOpciones,function($e){return $e['w'];});
                        $nivel["u"]=array_any($arrOpciones,function($e){return $e['u'];});
                        $nivel["d"]=array_any($arrOpciones,function($e){return $e['d'];});
                    }

                }
                $modulo['niveles']['data'] = $arrNiveles;
                $modulo['niveles']["r"]=array_any($arrNiveles,function($e){return $e['r'];});
                $modulo['niveles']["w"]=array_any($arrNiveles,function($e){return $e['w'];});
                $modulo['niveles']["u"]=array_any($arrNiveles,function($e){return $e['u'];});
                $modulo['niveles']["d"]=array_any($arrNiveles,function($e){return $e['d'];});
                $modulo["r"] = $modulo['niveles']["r"];
                $modulo["w"] = $modulo['niveles']["w"];
                $modulo["u"] = $modulo['niveles']["u"];
                $modulo["d"] = $modulo['niveles']["d"];

                $modulo['ruta_temp'] = str_replace(".php","",$modulo['ruta_temp']);
                $modulo['url'] = URL."/modulo/".$modulo['ruta'];
                $modulo['url_temp'] = URL."/".$modulo['ruta_temp'];
                $arrUrlPermisos[$modulo['url']] = $modulo;
                $arrUrlPermisos[$modulo['url_temp']] = $modulo;
                $arrUrlPermisos[$modulo['full_ruta']] = $modulo;

            }

            $_SESSION['navegacion'] = $arrModulos;
            $_SESSION['opciones'] = $arrSesionOpciones;
            $_SESSION['opciones_permisos'] = $arrOpcionesPermisos;
            $_SESSION['url_permisos'] = $arrUrlPermisos;
        }
        return $arrModulos;
    }
    function array_every(array $arr, callable $callback){
        foreach ($arr as $e) {
            if(!$callback($e)){
                return false;
            }
        }
        return true;
    }

    function array_any(array $arr, callable $callback){
        foreach ($arr as $e) {
            if($callback($e)){
                return true;
            }
        }
        return false;
    }

    function checkPermiso($permiso,$ruta=""){
        getPermisos();
        $ruta = str_replace(".php","",$ruta);
        if($ruta != ""){
            $_SESSION['permisos'] = $_SESSION['opciones_permisos'][$ruta];
        }
        return $_SESSION['permisos'][$permiso];
    }

    function getSectoresBancoProyectos(){
        $con = getConexion();
        $sql = "SELECT
        cab.sector as codigo,
        se.nombre
        FROM plan_banco_proyectos cab
        INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
        INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
        INNER JOIN ccpetsectores se ON cab.sector = se.codigo
        GROUP BY cab.sector ORDER BY cab.sector";
        $request = $con->select_all($sql);
        return $request;
    }

    function getProgramasBancoProyectos($sector=""){
        if($sector != ""){
            $sector = "WHERE cab.sector = '$sector'";
        }
        $con = getConexion();
        $sql = "SELECT
        cab.sector,
        cab.programa as codigo,
        pro.nombre
        FROM plan_banco_proyectos cab
        INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
        INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
        $sector GROUP BY cab.programa ORDER BY cab.sector";
        $request = $con->select_all($sql);
        return $request;
    }

    function getProductosBancoProyectos($programa=""){
        if($programa != ""){
            $programa = "WHERE cab.programa = '$programa'";
        }
        $con = getConexion();
        $sql = "SELECT
        cab.programa,
        SUBSTR(det.indicador,1,7) as codigo,
        cpro.producto as nombre
        FROM plan_banco_proyectos cab
        INNER JOIN plan_banco_proyectos_det det ON det.banco_proyecto_id = cab.id
        INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
        INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
        INNER JOIN ccpetsectores se ON cab.sector = se.codigo
        INNER JOIN ccpetproductos cpro ON cpro.cod_producto = SUBSTR(det.indicador,1,7)
        $programa GROUP BY SUBSTR(det.indicador,1,7) ORDER BY cab.sector";
        $request = $con->select_all($sql);
        return $request;
    }

    function getIndicadores(string $programa){
        $con = getConexion();
        $sql = "SELECT * FROM plan_indicativo_det_indicadores WHERE SUBSTRING(codigo,1,4) = '$programa'";
        $request = $con->select_all($sql);

        foreach ($request as &$indicador) {
            $intIdPlan = $indicador['plan_id'];
            $sql = "SELECT * FROM plan_indicativo_det_metas WHERE indicador = '{$indicador['codigo']}' AND plan_id = $intIdPlan";
            $metas = $con->select_all($sql);

            foreach ($metas as &$meta) {
                $meta['cuatrenio'] = json_decode($meta['cuatrenio'],true);
                $meta['fuentes'] = [];
                $meta['fuente'] = ["codigo"=>"","nombre"=>"","valor"=>0,"valor_formato"=>formatNum(0)];
                $meta["vigencia"] = HelperVarios::setFecha(["formato"=>"Y"]);
                $meta['valor_total'] = 0;
            }

            $indicador['metas'] = $metas;
            $indicador['sector'] = $meta['sector'];
            $indicador['programa'] = $meta['programa'];
            $indicador['actividades'] = [];
            $indicador['actividad'] = "";
            $indicador['valor_total'] = 0;

            $strCodigoProducto = substr($indicador['codigo'],0,7);
            $producto = [
                "codigo" =>$strCodigoProducto,
                "nombre"=>getPaginacionProductos(1,1,$programa,$strCodigoProducto)['data'][0]['nombre']
            ];
            $indicador['producto'] = $producto;
        }
        unset($indicador);
        return $request;
    }

    function getColores(){
        return [
            "primary"=>["hex"=>"004aad","rgb"=>["r"=>0, "g"=>74, "b"=>173]],
            "secondary"=>["hex"=>"99ddff","rgb"=>["r"=>153,"g"=> 221,"b"=> 255]],
            "danger"=>["hex"=>"dc3545","rgb"=>["r"=>220,"g"=> 53,"b"=> 69]],
            "success"=>["hex"=>"198754","rgb"=>["r"=>25, "g"=>135, "b"=>84]],
            "warning"=>["hex"=>"f8ba00","rgb"=>["r"=>248, "g"=>186, "b"=>0]],
            "blue_light"=>["hex"=>"dbeafe","rgb"=>["r"=>219, "g"=>234, "b"=>254]],
            "blue_water"=>["hex"=>"d1f0ff","rgb"=>["r"=>209, "g"=>240, "b"=>255]],
            "black"=>["hex"=>"000000","rgb"=>["r"=>0, "g"=>0, "b"=>0]],
            "white"=>["hex"=>"ffffff","rgb"=>["r"=>255, "g"=>255, "b"=>255]],
            "gray_light"=>["hex"=>"eeeeee","rgb"=>["r"=>238, "g"=>238, "b"=>238]],
            "gray"=>["hex"=>"cccccc","rgb"=>["r"=>204, "g"=>204, "b"=>204]],
        ];
    }

    function getRutaLogo(){
        $codigoDominio = $_SESSION['codigo_dominio'];
        $ruta = URL."/imagenes/escudo.jpg";
        if ($codigoDominio) {
            $ruta = media()."/img/logos/escudo".$codigoDominio.".jpg";
        }
        return $ruta;
    }

    function getVigenciaActual(){
        $vigencia = date_format(date_create("now"),"Y");
        return $vigencia;
    }

    function getPlanNombreMeta($data){
        $con = getConexion();
        $indicador = $data['indicador'];
        $meta = $data['meta'];
        $bpin = $data['bpin'];
        $vigencia = $data['vigencia'];
        $nombre="";

        $sql = "SELECT det.nombre
        FROM plan_inscripcion_proyectos cab
        INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
        INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
        INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id
        WHERE pro.bpin = '$bpin' AND det.indicador = '$indicador'
        AND det.codigo = '$meta'";

        $request = $con->select($sql);
        if(!empty($request)){
            $nombre = $request['nombre'];
        }
        return $nombre;
    }

    function getConsecutivoVigencia(string $tabla, string $campo,$campoVigencia="vigencia"){
        $vigencia = getVigenciaActual();
        $con = getConexion();
        $sql = "SELECT $campo AS id FROM $tabla WHERE $campoVigencia = $vigencia ORDER BY $campo DESC";
        $request = $con->select($sql);
        $consecutivo = 1;
        if(!empty($request)){
            $consecutivo = $request['id']+1;
        }
        return $consecutivo;
    }

    function getConsecutivosVigencia(string $tabla, string $campo,$campoVigencia="vigencia",$vigencia=""){
        $vigencia = $vigencia == "" ? getVigenciaActual() :$vigencia;
        $con = getConexion();
        $sql = "SELECT $campo AS id FROM $tabla WHERE $campoVigencia = $vigencia";
        $request = $con->select_all($sql);
        return $request;
    }

    function getEntidadModulo($id){
        $con = getConexion();
        $sql = "SELECT correo FROM configbasica_modulos WHERE modulo_id = $id";
        $request = $con->select($sql);
        return $request;
    }

    function setFirmaPdf($data){
        $firma = $data['firma']; // debe ser en formato Y-m-d
        $consecutivo = $data['consecutivo'];
        $fecha = $data['fecha'];
        $modulo = $_SESSION['permisos']['modulo'];

        $con = getConexion();
        $sql = "SELECT det.usuario as id,
        det.cargo,
        u.nom_usu as nombre_usuario,
        u.cc_usu as cedula,
        cab.nombre as documento,
        det.fecha_inicial,
        det.fecha_final,
        det.orden
        FROM adm_firma_det det
        INNER JOIN adm_firma cab ON cab.id = det.firma_id
        INNER JOIN usuarios u ON det.usuario = u.id_usu
        WHERE det.firma_id = $firma AND ('$fecha' BETWEEN det.fecha_inicial  AND det.fecha_final) AND estado = 1";
        $arrFirmas = $con->select_all($sql);

        if(!empty($arrFirmas)){
            $token = hash("SHA256",$firma.$consecutivo.$fecha.$modulo);
            $request = $con->select("SELECT id FROM adm_documentos_firmados WHERE token = '$token'");
            if(empty($request)){
                $sql = "INSERT INTO adm_documentos_firmados(firma_id,modulo_id,token,fecha,consecutivo,documento) VALUES (?,?,?,?,?,?)";
                $idFirmado = $con->insert($sql,[$firma,$modulo,$token,$fecha,$consecutivo,$arrFirmas[0]['documento']]);
            }else{
                $idFirmado = $request['id'];
            }

            $con->delete("DELETE FROM adm_documentos_firmados_det WHERE firmados_id = $idFirmado");
            foreach($arrFirmas as $det){
                $sql = "INSERT INTO adm_documentos_firmados_det(firmados_id,usuario_id,cedula,nombre,cargo,fecha_inicial,fecha_final,orden)
                VALUES(?,?,?,?,?,?,?,?)";

                $con->insert($sql,[
                    $idFirmado,
                    $det['id'],
                    $det['cedula'],
                    $det['nombre_usuario'],
                    $det['cargo'],
                    $det['fecha_inicial'],
                    $det['fecha_final'],
                    $det['orden']
                ]);
            }
        }

    }

    function getFirmaPdf($data){
        $firma = $data['firma'];
        $consecutivo = $data['consecutivo'];
        $fecha = $data['fecha'];
        $modulo = $_SESSION['permisos']['modulo'];
        $token = hash("SHA256",$firma.$consecutivo.$fecha.$modulo);
        $con = getConexion();
        $sql = "SELECT id FROM adm_documentos_firmados WHERE token = '$token'";
        $request = $con->select($sql);
        if(!empty($request)){
            $sql = "SELECT nombre,cargo
            FROM adm_documentos_firmados_det
            WHERE firmados_id = $request[id] AND ('$fecha' BETWEEN fecha_inicial AND fecha_final)
            ORDER BY orden ASC";
            $request = $con->select_all($sql);
        }
        return $request;
    }

    function runMigrations($action = 'up', $includeRedGlobal = true){
        require_once BASE_URL . '/Librerias/core/Migrator.php';
        $migrator = new Migrator();
        switch ($action) {
            case 'up':
            case 'migrate':
                $principalResult = $migrator->migrate(false);
                $executed = $principalResult['executed'];
                $databases = ['principal' => $principalResult];

                if ($includeRedGlobal) {
                    try {
                        $conMain = getConexion();
                        $bases = $conMain->select_all("SELECT DISTINCT base, usuario FROM redglobal WHERE base IS NOT NULL AND base <> ''");
                        $baseCfg = baseDatos();
                        $baseActual = $baseCfg['base'] ?? '';

                        foreach ($bases as $b) {
                            if (empty($b['base']) || $b['base'] === $baseActual) {
                                continue;
                            }
                            try {
                                ob_start();
                                $conExt = connectBase($b['base'], $b['usuario'] ?? '');
                                if (!($conExt->getPdo() instanceof PDO)) {
                                    $conExt = new Mysql($b['base'], $baseCfg['user'] ?? '', $baseCfg['password'] ?? '');
                                }
                                ob_end_clean();

                                if (!($conExt->getPdo() instanceof PDO)) {
                                    $databases[$b['base']] = [
                                        'executed' => [],
                                        'skipped_locked' => false,
                                        'failed' => ['migration' => null, 'error' => 'No se pudo conectar a la base de datos.'],
                                    ];
                                    continue;
                                }

                                $extMigrator = new Migrator($conExt, $b['base']);
                                $databases[$b['base']] = $extMigrator->migrate(false);
                            } catch (\Throwable $e) {
                                if (ob_get_level() > 0) {
                                    ob_end_clean();
                                }
                                error_log("[Migrator][{$b['base']}] " . $e->getMessage());
                                $databases[$b['base']] = [
                                    'executed' => [],
                                    'skipped_locked' => false,
                                    'failed' => ['migration' => null, 'error' => $e->getMessage()],
                                ];
                            }
                        }
                    } catch (\Throwable $e) {
                        error_log('[Migrator][redglobal] ' . $e->getMessage());
                    }
                }

                return [
                    'executed' => $executed,
                    'count' => count($executed),
                    'databases' => $databases,
                ];
            case 'rollback':
                $rolledBack = $migrator->rollbackLastBatch();
                return ['rolled_back' => $rolledBack, 'count' => count($rolledBack)];
            case 'refresh':
                $result = $migrator->refresh();
                return [
                    'rolled_back' => $result['rolled_back'],
                    'migrated' => $result['migrated'],
                    'count_rolled' => count($result['rolled_back']),
                    'count_migrated' => count($result['migrated'])
                ];
            case 'status':
                return ['status' => $migrator->status()];
            default:
                return ['error' => 'Acción no válida. Use: up, rollback, refresh, status.'];
        }
    }

    /* trae la seccion que esta activa
    ejemplo:
    $this->strSeccion = getBasesActiva();
    $codigo = $this->strSeccion['codigo'];
    $nombre = $this->strSeccion['nombre']; */
    function getBasesActiva(){
        $con = getConexion();
        $sql = "SELECT codigo, base, usuario,nombre FROM redglobal WHERE tipo = 'IN'";
        $request = $con->select($sql);
        return $request;
    }

    // Grupo de funciones para convertir numeros en texto
    function valorEnLetrasDecimal(float $numero, string $div){
		$numeros = explode($div, $numero);
		$pesos= valorEnLetras((int)$numeros[0]);
		$centa= valorEnLetras((int)$numeros[1]);
		if($numeros[1]!=0 && $numeros[1]!="00"){$total="$pesos PESOS CON $centa CENTAVOS M/CTE";}
		else{$total="$pesos PESOS M/CTE";}
		return $total;
	}

    function valorEnLetras(int $numero) {
		if (!is_numeric($numero)) {
			return "No es un número válido";
		}
		
		$partes = explode('.', (string)$numero);
		$entero = $partes[0];
		$decimal = isset($partes[1]) ? $partes[1] : '00';
		
		if ($entero == '0') {
			return 'cero';
		}
		
		$texto = valorEnLetrasEntero($entero);
		
		if ($decimal != '00' && $decimal != '0') {
			$decimal = substr($decimal, 0, 2);
			$texto .= ' con ' . valorEnLetrasEntero($decimal) . ' centavos';
		}
		
		return trim($texto);
	}

    function valorEnLetrasEntero(int $numero) {
		$numero = ltrim($numero, '0');
		
		if ($numero == '') return 'cero';
		
		$texto = '';
		$tieneMillones = false;
		
		// Verificar si el número tiene millones o más
		if (strlen($numero) > 6) {
			$tieneMillones = true;
		}
		
		// Miles de millones (billones cortos)
		if (strlen($numero) > 9) {
			$parteMilesMillones = substr($numero, 0, -9);
			$resto = substr($numero, -9);
			
			if ($parteMilesMillones != '0') {
				$texto .= valorEnLetrasGrupo($parteMilesMillones) . ' mil';
			}
			
			$numero = $resto;
		}
		
		// Millones
		if (strlen($numero) > 6) {
			$parteMillones = substr($numero, 0, -6);
			$resto = substr($numero, -6);
			
			if ($parteMillones != '0') {
				if ($texto != '') $texto .= ' ';
				$texto .= valorEnLetrasGrupo($parteMillones);
				if ($parteMillones == '1') {
					$texto .= ' millón';
				} else {
					$texto .= ' millones';
				}
			} else if ($tieneMillones && $texto != '') {
				// Si ya tenemos "dos mil" y el grupo de millones es cero, agregamos "millones"
				$texto .= ' millones';
			}
			
			$numero = $resto;
		}
		
		// Miles
		if (strlen($numero) > 3) {
			$parteMiles = substr($numero, 0, -3);
			$resto = substr($numero, -3);
			
			if ($parteMiles != '0') {
				if ($texto != '') $texto .= ' ';
				if ($parteMiles == '1') {
					$texto .= 'mil';
				} else {
					$texto .= valorEnLetrasGrupo($parteMiles) . ' mil';
				}
			}
			
			$numero = $resto;
		}
		
		// Unidades
		if ($numero != '0') {
			if ($texto != '') $texto .= ' ';
			$texto .= valorEnLetrasGrupo($numero);
		}
		
		return $texto;
	}

    function valorEnLetrasGrupo(int $numero){
		$unidades = array('', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve');
		$decenas = array('', 'diez', 'veinte', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa');
		$especiales = array(10 => 'diez', 11 => 'once', 12 => 'doce', 13 => 'trece', 14 => 'catorce', 15 => 'quince', 16 => 'dieciséis', 17 => 'diecisiete', 18 => 'dieciocho', 19 => 'diecinueve');
		$veintes = array(20 => 'veinte', 21 => 'veintiuno', 22 => 'veintidós', 23 => 'veintitrés', 24 => 'veinticuatro', 25 => 'veinticinco', 26 => 'veintiséis', 27 => 'veintisiete', 28 => 'veintiocho', 29 => 'veintinueve');
		
		$numero = (int)$numero;
		if ($numero == 0) return '';
		
		$texto = '';
		$centenas = floor($numero / 100);
		$residuo = $numero % 100;
		
		// Centenas
		if ($centenas > 0) {
			switch ($centenas) {
				case 1:
					$texto .= ($residuo == 0) ? 'cien' : 'ciento';
					break;
				case 5:
					$texto .= 'quinientos';
					break;
				case 7:
					$texto .= 'setecientos';
					break;
				case 9:
					$texto .= 'novecientos';
					break;
				default:
					$texto .= $unidades[$centenas] . 'cientos';
					break;
			}
			
			if ($residuo > 0) {
				$texto .= ' ';
			}
		}
		
		// Decenas y unidades
		if ($residuo > 0) {
			if ($residuo < 10) {
				$texto .= $unidades[$residuo];
			} elseif ($residuo < 20) {
				$texto .= $especiales[$residuo];
			} elseif ($residuo < 30) {
				$texto .= $veintes[$residuo];
			} else {
				$decena = floor($residuo / 10);
				$unidad = $residuo % 10;
				
				$texto .= $decenas[$decena];
				if ($unidad > 0) {
					$texto .= ' y ' . $unidades[$unidad];
				}
			}
		}
		
		return $texto;
	}

?>
