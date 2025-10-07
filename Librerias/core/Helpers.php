<?php
    define("ESTADOS", [
        "S"=>['nombre'=>"Activo","clase"=>"badge badge-success","caracter"=>"S","texto_color"=>"text-success fw-bold"],
        "P"=>['nombre'=>"Pagado","clase"=>"badge badge-primary","caracter"=>"P","texto_color"=>"text-primary fw-bold"],
        "R"=>['nombre'=>"Reversado","clase"=>"badge badge-danger","caracter"=>"R","texto_color"=>"text-danger fw-bold"],
        "N"=>['nombre'=>"Anulado","clase"=>"badge badge-danger","caracter"=>"N","texto_color"=>"text-danger fw-bold"],
    ]);
    define("BASE_URL",dirname(__DIR__,2));
    define("CANT_BTNS",8);
    define('URL', (isset($_SERVER['HTTPS']) ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']));

    require_once BASE_URL."/vendor/autoload.php";

    use Laravel\Route;
    use Laravel\DB;

    require_once BASE_URL."/Librerias/core/Errores.php";
    require_once BASE_URL."/Librerias/core/Mysql.php";
    require_once BASE_URL."/Librerias/core/Paginacion.php";
    require_once BASE_URL."/Librerias/core/HelperServiciosPublicos.php";
    require_once BASE_URL."/Librerias/core/Validator.php";
    require_once BASE_URL."/zxy.inc.php";
    require_once BASE_URL."/conversor.php";
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    $flagSession = !empty($_SESSION);
    if($flagSession){
        if($_POST['shortcut']){
            $request = validRoutePermits($_POST['shortcut'],$_SESSION['idusuario']);
            if(!empty($request)){
                $arrResponse = array("login"=>$flagSession,"status"=>true,"route"=>$request);
            }else{
                $arrResponse = array("login"=>$flagSession,"status"=>false,"msg"=>"Ruta no encontrada");
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        if($_POST['action'] =="valid"){
            $arrMainRoutes = getRouteModules();
            $arrOptionsRoutes = getRouteOptions();
            $currentUrl = explode("/",$_SERVER['HTTP_REFERER']);
            $currentPage = $currentUrl[count($currentUrl)-1];
            if(!in_array($currentPage,$arrMainRoutes) && in_array($currentPage,$arrOptionsRoutes)){
                $request = validRoutePermits($currentPage,$_SESSION['idusuario'],true);
                if(!empty($request)){
                    $arrResponse = array("login"=>$flagSession,"status"=>true,"route"=>$request);
                }else{
                    $arrResponse = array("login"=>$flagSession,"status"=>false,"msg"=>"Ruta no encontrada");
                }
            }
        }
    }else{
        //echo json_encode(array("login"=>$flagSession,"status"=>false,"msg"=>"no ha iniciado sesion"),JSON_UNESCAPED_UNICODE);
    }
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
        $ruta = BASE_URL.$ruta.$nombre;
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
    function insertFuncionesAuditoria($tabla,$funciones){
        $con = new Mysql();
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
        $con = new Mysql();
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

    function verificaNombreFuncion($nombreFuncion,$tablaFuncion){
        $con = new Mysql();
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

    function formatNum($num,$decimales=0,$separador_decimal=".",$separador_millar=",",$divisa=false){
        $num = "$".number_format($num,$decimales,$separador_decimal,$separador_millar);
        return $num;
    }
    function configBasica(){
        $con = new Mysql();
        $sql = "SELECT * FROM configbasica WHERE estado='S'";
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
        $con = new Mysql();
        $sql = "SELECT * FROM usuarios WHERE cc_usu = '$cedula'";
        $request = $con->select($sql);
        return $request;
    }
    function getNombreTercero(string $data){
        $con = new Mysql();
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
        $con = new Mysql();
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
        $con = new Mysql();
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
        $con = new Mysql();
        $sql_terceros = "SELECT *,CASE WHEN razonsocial IS NULL OR razonsocial = ''
        THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
        ELSE razonsocial END AS nombre
        FROM terceros WHERE cedulanit LIKE '$txt_search%'
        OR CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial) LIKE '%$txt_search%'";
        $row_terceros = $con->select_all($sql_terceros);
        return $row_terceros;
    }
    function getNombreIngreso(string $id){
        $con = new Mysql();
        $sql = "SELECT * FROM tesoingresos WHERE codigo='$id' AND estado = 'S'";
        $request = $con->select($sql);
        $strNombre ="";
        if(!empty($request)){
            $strNombre = $request['nombre'];
        }
        return $strNombre;
    }
    function getNombreRetencion(string $id){
        $con = new Mysql();
        $sql = "SELECT * FROM tesoretenciones WHERE id='$id' AND estado = 'S'";
        $request = $con->select($sql);
        $strNombre ="";
        if(!empty($request)){
            $strNombre = $request['nombre'];
        }
        return $strNombre;
    }
    function checkBlock (string $cedula, string $fecha) {
        $con = new Mysql();
        $sql_bloqueo = "SELECT COUNT(*) AS valor FROM dominios dom WHERE dom.nombre_dominio = 'PERMISO_MODIFICA_DOC' AND dom.valor_final <= '$fecha' AND dom.valor_inicial = '$cedula'";
        $request = $con->select($sql_bloqueo);
        if ($request["valor"] >= 1) {$resp = true;} else {$resp = false;}
        return $resp;
    }
    function searchConsec(string $tabla, string $campo) {
        $con = new Mysql();
        $sql_consecutivo = "SELECT MAX(CONVERT($campo, INT)) AS consecutivo FROM $tabla";
        $request = $con->select($sql_consecutivo);
        $consecutivo = $request["consecutivo"] + 1;
        return $consecutivo;
    }
    /* function searchConsecVps(string $tabla, string $campo) {
        $intIdUser = $_SESSION['idusuario'] ?? null; // Verificamos que la sesión esté definida

        if (!$intIdUser) {
            throw new \Exception("Usuario no autenticado.");
        }

        $tenant_db = DB::connectWithDomain(Route::currentDomain());

        if (!$tenant_db) {
            throw new \Exception("Error de conexión con la base de datos.");
        }

        $sql_consecutivo = $tenant_db->prepare('SELECT MAX(CONVERT(?, INT)) AS consecutivo FROM ?');

        if (!$sql_consecutivo) {
            throw new \Exception("Error en la preparación de la consulta SELECT.");
        }

        $sql_consecutivo->bind_param('ss', $campo, $tabla);

        if (!$sql_consecutivo->execute()) {
            $sql_consecutivo->close();
            $tenant_db->close();
            return false;
        }

        $request = $sql_consecutivo->get_result();
        $consecutivo = $request["consecutivo"] + 1;
        $sql_consecutivo->close();
        $tenant_db->close();
        return $consecutivo;
    } */
    /**
     * Busca el siguiente número consecutivo para un campo específico en una tabla
     *
     * @param string $tabla Nombre de la tabla
     * @param string $campo Nombre del campo
     * @return int Siguiente número consecutivo
     * @throws \Exception Si hay errores de autenticación o base de datos
     */
    function searchConsecVps(string $tabla, string $campo): int
    {
        // Validar nombres de tabla y campo permitidos
        //$tablasPermitidas = ['tabla1', 'tabla2']; // Definir tablas permitidas
        //$camposPermitidos = ['campo1', 'campo2']; // Definir campos permitidos

        /* if (!in_array($tabla, $tablasPermitidas) || !in_array($campo, $camposPermitidos)) {
            throw new \Exception("Tabla o campo no válidos");
        } */

        $intIdUser = $_SESSION['idusuario'] ?? null;

        if (!$intIdUser) {
            throw new \Exception("Usuario no autenticado.");
        }

        $tenant_db = null;
        $sql_consecutivo = null;

        try {
            $tenant_db = DB::connectWithDomain(Route::currentDomain());

            if (!$tenant_db) {
                throw new \Exception("Error de conexión con la base de datos.");
            }

            // Usar consulta más segura con nombre de tabla y campo como identificadores
            $query = sprintf(
                'SELECT MAX(CONVERT(%s, INT)) AS consecutivo FROM %s',
                $tenant_db->real_escape_string($campo),
                $tenant_db->real_escape_string($tabla)
            );

            $sql_consecutivo = $tenant_db->prepare($query);

            if (!$sql_consecutivo) {
                throw new \Exception("Error en la preparación de la consulta SELECT.");
            }

            if (!$sql_consecutivo->execute()) {
                throw new \Exception("Error al ejecutar la consulta.");
            }

            $result = $sql_consecutivo->get_result();

            if (!$result) {
                throw new \Exception("Error al obtener el resultado.");
            }

            $row = $result->fetch_assoc();

            if (!$row) {
                return 1; // Si no hay registros, comenzar en 1
            }

            return (int)$row['consecutivo'] + 1;

        } finally {
            // Cerrar recursos
            if ($sql_consecutivo) {
                $sql_consecutivo->close();
            }
            if ($tenant_db) {
                $tenant_db->close();
            }
        }
    }
    function searchConsecVigencia(string $tabla, string $campo,string $campoVigencia) {
        $con = new Mysql();
        $vigencia = date_format(date_create("now"),"Y");
        $sql_consecutivo = "SELECT MAX(CONVERT($campo, INT)) AS consecutivo FROM $tabla WHERE $campoVigencia = $vigencia";
        $request = $con->select($sql_consecutivo);
        $consecutivo = $request["consecutivo"] + 1;
        return $consecutivo;
    }
    function getConsecutivos(string $tabla, string $campo,string $campoMov="",string $mov = ""){
        $mov= $campoMov !="" && $mov !="" ? " WHERE $campoMov = '$mov'" : "";
        $con = new Mysql();
        $sql = "SELECT $campo AS id FROM $tabla $mov";
        $request = $con->select_all($sql);
        sort($request);
        return $request;
    }
    function validRoutePermits(string $shortcut,int $idUser,bool $flag = false){
        $strShortcut = !$flag ? strtoupper(strClean(replaceChar($shortcut))) : strClean($shortcut);
        $condition = !$flag ? "comando = '$strShortcut'" : "ruta_opcion = '$strShortcut'";
        $con = new Mysql();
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
        $con = new Mysql();
        $sql = "SELECT libre FROM modulos";
        $request = $con->select_all($sql);
        $request = array_column($request,"libre");
        array_push($request,"principal.php");
        return $request;
    }
    function getRouteOptions(){
        $con = new Mysql();
        $sql = "SELECT ruta_opcion FROM opciones";
        $request = $con->select_all($sql);
        $request = array_column($request,"ruta_opcion");
        return $request;
    }
    function getIngresosDet($code,$tabla="tesoingresos_det"){
        $con = new Mysql();
        $sql="SELECT * FROM $tabla where codigo='$code'AND estado='S'";
        $request = $con->select_all($sql);
        return $request;
    }

    function getCentroCosto($code){
        $con = new Mysql();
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
        $con = new Mysql();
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
        $con = new Mysql();
        $sql = "SELECT TB2.razonsocial as nombre,TB1.cuenta,TB1.ncuentaban as cuenta_banco,TB1.tipo, TB1.tercero
        FROM tesobancosctas TB1
        INNER JOIN terceros TB2
        ON TB1.tercero = TB2.cedulanit
        INNER JOIN cuentasnicsp TB3
        ON TB1.cuenta=TB3.cuenta
        WHERE TB1.estado='S'";
        $request = $con->select_all($sql);
        return $request;
    }

    function getCuentasCaja(){
        $con = new Mysql();
        $sql = "SELECT TB2.nombre as nombre,TB1.cuentacaja as cuenta_caja
        FROM tesoparametros TB1
        INNER JOIN cuentasnicsp TB2
        ON TB1.cuentacaja = TB2.cuenta
        WHERE TB2.estado='S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getNombreBanco($busqueda=""){
        $con = new Mysql();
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
        $con = new Mysql();
        $sql = "SELECT nombre, cuentacontable as cuenta, tercero as cuenta_banco, id as medio_pago FROM tesomediodepago WHERE estado='S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getTesoParametros(){
        $con = new Mysql();
        $sql = "SELECT * FROM tesoparametros";
        $request = $con->select($sql);
        return $request;
    }
    function getSeccionPresupuestoCentro($id){
        $con = new Mysql();
        $sql = "SELECT id_sp FROM centrocostos_seccionpresupuestal WHERE id_cc = $id";
        $request = $con->select($sql);
        if(empty($request)){
            $request['id_sp'] = 16;
        }
        return $request;
    }
    function getSeccionesPresupuestales(){
        $con = new Mysql();
        $sql = "SELECT id_seccion_presupuestal as codigo, nombre,id_unidad_ejecutora as unidad FROM pptoseccion_presupuestal WHERE estado='S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getTiposGastosCcpet(){
        $con = new Mysql();
        $sql = "SELECT nombre,inicio_cuenta as codigo FROM ccpettipo_gasto WHERE estado = 'S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getAreasPlaneacion(){
        $con = new Mysql();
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
            $con = new Mysql();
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
        $con = new Mysql();
        $sql = "SELECT codigo,base, usuario,nombre FROM redglobal WHERE cuipo = 'S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getNombreCuentaNicsp($cuenta){
        $con = new Mysql();
        $sql = "SELECT nombre FROM cuentasnicsp WHERE cuenta='$cuenta'";
        $request = $con->select($sql);
        return $request;
    }
    function getNombresCuentaNicsp(){
        $con = new Mysql();
        $sql = "SELECT nombre,cuenta FROM cuentasnicsp";
        $request = $con->select_all($sql);
        return $request;
    }
    function getVigenciaUsuario($cedula) {
        $con = new Mysql();
        $sql = "SELECT dom.tipo AS vigencia FROM dominios dom WHERE dom.nombre_dominio = 'PERMISO_MODIFICA_DOC' AND dom.valor_inicial = '$cedula' ORDER BY dom.valor_final DESC";
        $request = $con->select($sql);
        return $request["vigencia"];
    }
    function getVersionGastosCcpet() {
        $con = new Mysql();
        $sql = "SELECT MAX(version) AS version FROM cuentasccpet";
        $request = $con->select($sql);
        return $request["version"];
    }
    function getNombreCuentaGastosCcpet($cuenta,$version="") {
        $con = new Mysql();
        $sql = "SELECT nombre  FROM cuentasccpet WHERE codigo = '$cuenta' AND version = $version";
        $request = $con->select($sql);
        return $request["nombre"];
    }
    function getCuentasGastosCcpet(){
        $version = getVersionGastosCcpet();
        $con = new Mysql();
        $sql = "SELECT codigo,nombre,nivel,tipo FROM cuentasccpet WHERE version = $version";
        $request = $con->select_all($sql);
        usort($request, function($a, $b) {
            return version_compare($a['codigo'], $b['codigo']);
        });
        return $request;
    }
    function getCuentasGastosInversion(){
        $con = new Mysql();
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
            $arrCuentas[]= ["codigo"=>$sector['codigo'],"nombre"=>$sector['nombre'],"tipo_inversion"=>"sector","tipo"=>"A"];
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
                    $codProducto = formatCodigo($producto['codigo'],[2,2,3]);
                    $arrCuentas[] = ["codigo"=>$producto['codigo'],"cuenta"=>$codProducto,"nombre"=>$producto['nombre'],"tipo_inversion"=>"producto","tipo"=>"A"];
                    $totalProducto = strlen($producto['codigo']);
                    $programaticos = array_filter($arrProgramatico,function($e) use($producto,$totalProducto){return $producto['codigo'] == substr($e['codigo'],0,$totalProducto);});
                    foreach ($programaticos as $programatico) {
                        $codProgramatico = formatCodigo($programatico['codigo'],[2,2,3,3]);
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
    function getVersionIngresosCcpet(){
        $con = new Mysql();
        $sql = "SELECT MAX(version) AS version FROM cuentasingresosccpet";
        $request = $con->select($sql);
        return $request["version"];
    }
    function getVersionFuentesCcpet() {
        $con = new Mysql();
        $sql = "SELECT MAX(version) AS version FROM ccpet_fuentes_cuipo";
        $request = $con->select($sql);
        return $request["version"];
    }
    function getFuentesCcpet(){
        $version = getVersionFuentesCcpet();
        $con = new Mysql();
        $sql = "SELECT codigo_fuente as codigo, nombre FROM ccpet_fuentes_cuipo WHERE version = $version";
        $request = $con->select_all($sql);
        return $request;
    }
    function search_id_bpin($bpin, $vigencia) {
        $con = new Mysql();
        $sql = "SELECT id FROM ccpproyectospresupuesto WHERE codigo = '$bpin' AND vigencia = '$vigencia'";
        $request = $con->select($sql);
        return $request["id"];
    }

    function toogleArea(){
        $con = new Mysql();
        $sqlr = "SELECT area FROM configbasica WHERE estado = 'S'";
        $request = $con->select($sqlr);
        return $request["area"];
    }
    function getConceptoContable($modulo, $tipo) {
        $con = new Mysql();
        $sql = "SELECT codigo, nombre FROM conceptoscontables WHERE modulo = $modulo AND tipo = '$tipo' ORDER BY codigo ASC";
        $row = $con->select_all($sql);
        return $row;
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
        */

        $con = new Mysql();
        $inicial = 0;
        $adicion = 0;
        $reduccion = 0;
        $credito = 0;
        $contracredito = 0;
        $saldoCdp = 0;
        $saldoFinal = 0;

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
            $sql_proyectos = "SELECT SUM(TB2.valorcsf) AS valorCSF, SUM(TB2.valorssf) AS valorSSF FROM ccpproyectospresupuesto AS TB1, ccpproyectospresupuesto_presupuesto AS TB2 WHERE TB1.codigo = '$parametros[bpin]' AND TB2.id_fuente = '$parametros[fuente]' AND TB2.indicador_producto = '$parametros[indicador]' AND TB1.id = TB2.codproyecto AND TB1.vigencia = '$parametros[vigencia]' AND TB2.vigencia_gasto = '$parametros[vig_gasto]' AND TB1.idunidadej = '$parametros[dependencia]'";
            $data_proyectos = $con->select($sql_proyectos);

            if ($parametros['medio_pago'] == 'CSF') {
                $inicial += $data_proyectos["valorCSF"];
            } else {
                $inicial += $data_proyectos["valorSSF"];
            }

            /* saldo del cdp de inversion */
            $sql_cdp = "SELECT SUM(valor) AS valor_total_cdp FROM ccpetcdp_detalle WHERE bpim = '$parametros[bpin]' AND fuente = '$parametros[fuente]' AND indicador_producto = '$parametros[indicador]' AND vigencia = '$parametros[vigencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND tipo_mov = '201' AND seccion_presupuestal = '$parametros[dependencia]'";

            $sql_cdp_rev = "SELECT SUM(valor) AS valor_total_cdp_rev FROM ccpetcdp_detalle WHERE bpim = '$parametros[bpin]' AND fuente = '$parametros[fuente]' AND indicador_producto = '$parametros[indicador]' AND vigencia = '$parametros[vigencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND tipo_mov LIKE '4%' AND seccion_presupuestal = '$parametros[dependencia]'";

            $sql_solicitud_cdp = "SELECT SUM(valor) AS valor_total_solicitud FROM plan_solicitud_cdp_det AS det INNER JOIN plan_solicitud_cdp AS cab ON det.id_solicitud_cdp = cab.id WHERE det.id_bpin = $bpinId AND det.fuente = '$parametros[fuente]' AND det.indicador = '$parametros[indicador]' AND cab.vigencia = '$parametros[vigencia]' AND det.id_vig_gasto = '$parametros[vig_gasto]' AND det.medio_pago = '$parametros[medio_pago]' AND det.dependencia = '$parametros[dependencia]' AND cab.id_area_solicitante = '$parametros[area]' AND cab.estado = 'S'";

            $data_cdp = $con->select($sql_cdp);
            $data_cdp_rev = $con->select($sql_cdp_rev);
            $data_solicitud_cdp = $con->select($sql_solicitud_cdp);
            $saldoCdp = $data_cdp["valor_total_cdp"] - $data_cdp_rev["valor_total_cdp_rev"] + $data_solicitud_cdp["valor_total_solicitud"];
        }
        else {
            $sql_inicial = "SELECT SUM(valor) AS valor_total_inicial FROM ccpetinicialgastosfun WHERE cuenta = '$parametros[cuenta]' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND medio_pago = '$parametros[medio_pago]' AND vigencia_gasto = '$parametros[vig_gasto]' $critCpc";
            $data_inicial = $con->select($sql_inicial);

            $inicial += $data_inicial["valor_total_inicial"];

            $sql_cdp = "SELECT SUM(valor) AS valor_total_cdp FROM ccpetcdp_detalle WHERE cuenta = '$parametros[cuenta]' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND medio_pago = '$parametros[medio_pago]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND tipo_mov = '201' $critCpc_cdp";

            $sql_cdp_rev = "SELECT SUM(valor) AS valor_total_cdp_rev FROM ccpetcdp_detalle WHERE cuenta = '$parametros[cuenta]' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND medio_pago = '$parametros[medio_pago]' AND codigo_vigenciag = '$parametros[vig_gasto]' $critCpc_cdp AND tipo_mov LIKE '4%'";

            $sql_solicitud_cdp = "SELECT SUM(valor) AS valor_total_solicitud FROM plan_solicitud_cdp_det AS det INNER JOIN plan_solicitud_cdp AS cab ON det.id_solicitud_cdp = cab.id WHERE det.cuenta = '$parametros[cuenta]' AND det.fuente = '$parametros[fuente]' AND cab.vigencia = '$parametros[vigencia]' AND det.dependencia = '$parametros[dependencia]' AND det.medio_pago = '$parametros[medio_pago]' AND det.id_vig_gasto = '$parametros[vig_gasto]' AND cab.id_area_solicitante = '$parametros[area]' $critCpc_sol_cdp AND cab.estado = 'S'";
            $data_cdp = $con->select($sql_cdp);
            $data_cdp_rev = $con->select($sql_cdp_rev);
            $data_solicitud_cdp = $con->select($sql_solicitud_cdp);
            $saldoCdp = $data_cdp["valor_total_cdp"] - $data_cdp_rev["valor_total_cdp_rev"] + $data_solicitud_cdp["valor_total_solicitud"];
        }

        /* adición a presupuesto */
        $sql_adicion = "SELECT SUM(valor) AS valot_total_adicion FROM ccpet_adiciones WHERE cuenta = '$parametros[cuenta]' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND programatico = '$parametros[indicador]' AND bpim = '$parametros[bpin]' $critCpc_ad";
        $data_adicion = $con->select($sql_adicion);
        $adicion = $data_adicion["valot_total_adicion"];

        /* reduccion a presupuesto */
        $sql_reduccion = "SELECT SUM(valor) AS valor_total_reduccion FROM ccpet_reducciones WHERE cuenta = '$parametros[cuenta]' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND programatico = '$parametros[indicador]' AND bpim = '$parametros[bpin]' $critCpc";
        $data_reduccion = $con->select($sql_reduccion);
        $reduccion = $data_reduccion["valor_total_reduccion"];

        /* traslado credito */
        $sql_credito = "SELECT SUM(valor) AS valor_total_credito FROM ccpet_traslados WHERE cuenta = '$parametros[cuenta]' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND programatico = '$parametros[indicador]' AND bpim = '$parametros[bpin]' AND tipo = 'C' $critCpc";
        $data_credito = $con->select($sql_credito);
        $credito = $data_credito["valor_total_credito"];

        /* traslado contracredito */
        $sql_contracredito = "SELECT SUM(valor) AS valor_total_contracredito FROM ccpet_traslados WHERE cuenta = '$parametros[cuenta]' AND fuente = '$parametros[fuente]' AND vigencia = '$parametros[vigencia]' AND seccion_presupuestal = '$parametros[dependencia]' AND codigo_vigenciag = '$parametros[vig_gasto]' AND medio_pago = '$parametros[medio_pago]' AND programatico = '$parametros[indicador]' AND bpim = '$parametros[bpin]' AND tipo = 'R' $critCpc ";
        $data_contracredito = $con->select($sql_contracredito);
        $contracredito = $data_contracredito["valor_total_contracredito"];

        /* Calculo del saldo final sumando y restando la progrmacion presupuestal menos saldo del cdp. */
        $saldoFinal = round($inicial, 2) +  round($adicion, 2) - round($reduccion, 2) + round($credito, 2) - round($contracredito, 2) - round($saldoCdp, 2);
        return round($saldoFinal, 2);
    }

    function getFechaBlock (string $cedula) {
        $con = new Mysql();
        $sql_bloqueo = "SELECT valor_final AS fecha_bloqueo FROM dominios WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC' AND valor_inicial = '$cedula'";
        $request = $con->select($sql_bloqueo);
        return $request["fecha_bloqueo"];
    }

    function selectNotas_all($cuenta, $fechai = '', $fechaf = ''){
        $con = new Mysql();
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
        $con = new Mysql();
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
    function menuOpciones($modulo=""){
        $arrModulo = [
            "plan"=>["link"=>"linksetpl","modulo"=>9],
            "adm"=>["link"=>"linksetad","modulo"=>0],
            "acti"=>["link"=>"linksetac","modulo"=>6],
            "cont"=>["link"=>"linksetco","modulo"=>1],
            "teso"=>["link"=>"linksette","modulo"=>4],
            "contra"=>["link"=>"linksetct","modulo"=>8],
            "presu"=>["link"=>"linksetpr","modulo"=>3],
            "serv"=>["link"=>"linksetser","modulo"=>10],
            "hum"=>["link"=>"linksethu","modulo"=>2],
            "trans"=>["link"=>"linksettrans","modulo"=>14],
            "meci"=>["link"=>"linkset","modulo"=>7],
            "inve"=>["link"=>"linksetin","modulo"=>5],
            "ccpet"=>["link"=>"linksetccp","modulo"=>11],
            "info"=>["link"=>"linksetinfo","modulo"=>12],
            "para"=>["link"=>"linksetpara","modulo"=>13],
            "ayuda"=>["link"=>"linksetayuda","modulo"=>""]
        ];
        $htmlNav =  '<td colspan="3"> <nav class="d-flex pt-1 pb-1 pe-3 ps-3 justify-between bg-blue-light">
        <div class="d-flex h-100"><button type="button" onClick="location.href=\''.URL.'/inicio\'" class="btn btn-dropdown">Inicio</button>';
        $arrModuloSel=[];
        if($modulo !=""){
            $arrModuloSel = $arrModulo[$modulo];
            $arrInfoModulo = array_values(array_filter($_SESSION['modulos'],function($e) use($arrModuloSel){
                return $arrModuloSel['modulo'] == $e['id'];
            }))[0];
            $_SESSION['modulo'] = $arrInfoModulo;
            $_SESSION[$arrModuloSel['link']] = [];

            $con = new Mysql();
            $sql="SELECT DISTINCT (T2.nom_opcion),T2.ruta_opcion,T2.niv_opcion,T2.comando
            FROM rol_priv AS T1
            INNER JOIN opciones AS T2
            ON T2.id_opcion = T1.id_opcion
            WHERE T1.id_rol=$_SESSION[nivel] AND T2.modulo=$arrModuloSel[modulo]
            GROUP BY T2.nom_opcion,T2.ruta_opcion,T2.niv_opcion,T2.comando
            ORDER BY T2.orden";
            $request = $con->select_all($sql);
            $total = count($request);
            for($i=0; $i < $total; $i++){
                $data = $request[$i];
                $intNivel = $data['niv_opcion'];
                $strNombre = $data['nom_opcion'];
                $strRuta = $data['ruta_opcion'];
                $strComando = $data['comando'];
                $strUrl = URL."/".$strRuta;
                $_SESSION[$arrModuloSel['link']][$intNivel].='<li> <a href="'.$strUrl.'" style="cursor:pointer;">'.$strNombre.' <span style="float:right">'.$strComando.'</span></a></li>';
            }
            switch ($modulo){
                case "plan":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpl'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Procesos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpl'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpl'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpl'][4].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "adm":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Sistema</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetad'][0].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Parametros</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetad'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetad'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetad'][3].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "acti":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetac'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Procesos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetac'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetac'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetac'][4].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "cont":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetco'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Procesos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetco'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetco'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetco'][4].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "teso":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.@$_SESSION['linksette'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Ingresos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksette'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Pago</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksette'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Traslados</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksette'][4].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Predial</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksette'][7].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Industria y comercio</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksette'][8].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksette'][5].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksette'][6].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "contra":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetct'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Procesos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetct'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetct'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetct'][4].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "presu":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpr'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Proceso</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpr'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Proceso gastos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpr'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpr'][4].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpr'][5].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "serv":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetser'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Procesos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetser'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetser'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetser'][4].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">PQRs</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetser'][5].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "hum":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksethu'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Procesos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksethu'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksethu'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksethu'][4].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "trans":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksettrans'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Registro automotor</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksettrans'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Transporte público</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksettrans'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Trámites</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksettrans'][4].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Infracciones</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksettrans'][5].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksettrans'][6].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksettrans'][7].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "meci":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linkset'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Procesos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linkset'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linkset'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linkset'][4].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "inve":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetin'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Movimientos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetin'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetin'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetin'][4].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "ccpet":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Recursos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetccp'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Proceso</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetccp'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Modificaciones</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetccp'][6].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Proceso gasto</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetccp'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Reportes</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetccp'][4].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Herramientas</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetccp'][5].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "info":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Contabilidad</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetinfo'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Contratación</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetinfo'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Gestión Humana</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetinfo'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Presupuesto</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetinfo'][4].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Tesoreria</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetinfo'][5].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Activos Fijos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetinfo'][6].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Almacen</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetinfo'][7].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "para":{
                    $htmlNav.= '
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Contabilidad</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpara'][1].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Contratación</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpara'][2].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Nomina</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpara'][3].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Presupuesto</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpara'][4].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Tesoreria</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpara'][5].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Activos</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpara'][6].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Almacen</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpara'][7].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Planeación</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpara'][8].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">MIPG</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpara'][9].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">Predial</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpara'][10].'</ul>
                            </div>
                        </div>
                        <div class="dropdown-container">
                            <button type="button" onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center">
                                <span class="group-hover:text-white">ICA</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368"><path d="M480-360 280-560h400L480-360Z"/></svg>
                            </button>
                            <div class="dropdown-content d-none">
                                <ul>'.$_SESSION['linksetpara'][11].'</ul>
                            </div>
                        </div>
                    ';
                }break;
                case "ayuda":{
                    $htmlNav.= '
                        <button type="button" onClick="location.href=\' \'" class="btn btn-dropdown">Manuales</button>
                        <button type="button" onClick="location.href=\' \'" class="btn btn-dropdown">Procesos</button>
                    ';
                }break;
            }
        }
        $htmlNav.='<button type="button" onClick="location.href='.URL."/ayuda.php".'" class="btn btn-dropdown">Ayuda</button>
		</div>
        <div class="d-flex">
            <div class="form-control m-0">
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
		$con = new Mysql();
		$sql="SELECT razonsocial FROM configbasica";
		$row = $con->select($sql);
		$ttentidad=$row['razonsocial'];
        $infoUser = '
        <p class="text-white fw-normal m-0">
            Usuario: '.substr(ucwords((strtolower($_SESSION['usuario']))),0,14).' |
            Perfil: '.substr(ucwords((strtolower($_SESSION["perfil"]))),0,14).'
        </p>';
        $htmlBtn = '
            <button type="button" onclick="showDropdown(this)" class="btn btn-white d-flex justify-between align-items-center">
                <span class="group-hover:text-white">Perfil</span>
                <svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M480-480q-66 0-113-47t-47-113q0-66 47-113t113-47q66 0 113 47t47 113q0 66-47 113t-113 47ZM160-160v-112q0-34 17.5-62.5T224-378q62-31 126-46.5T480-440q66 0 130 15.5T736-378q29 15 46.5 43.5T800-272v112H160Zm80-80h480v-32q0-11-5.5-20T700-306q-54-27-109-40.5T480-360q-56 0-111 13.5T260-306q-9 5-14.5 14t-5.5 20v32Zm240-320q33 0 56.5-23.5T560-640q0-33-23.5-56.5T480-720q-33 0-56.5 23.5T400-640q0 33 23.5 56.5T480-560Zm0-80Zm0 400Z"/></svg>
            </button>
            <div class="d-none dropdown-content border border-radius bg-white">
                <ul>
                    <li>Usuario: '.substr(ucwords((strtolower($_SESSION['usuario']))),0,14).'</li>
                    <li>Perfil: '.substr(ucwords((strtolower($_SESSION["perfil"]))),0,14).'</li>
                    <li>Fecha ingreso: '.' '.$fec=date("d/m/Y").'</li>
                    <li>Hora ingreso: '.' '.date ( "h:i:s" , $hora ).'</li>
                    <hr>
                    <li class="d-flex align-items-center">
                        <a href="'.URL.'/logout"> Cerrar sesion</a>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M200-120q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h280v80H200v560h280v80H200Zm440-160-55-58 102-102H360v-80h327L585-622l55-58 200 200-200 200Z"/></svg>
                    </li>
                </ul>
            </div>
        ';
        if(empty($_SESSION)){

            $infoUser ='<p class="text-danger m-0 fw-normal">Se ha cerrado la sesion</p>';
            $htmlBtn = '
            <button type="button" onclick="window.location.href='.URL."'/login'".'" class="btn btn-white d-flex justify-between align-items-center">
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
                            '.$infoUser.'
                        </div>
                        <div class="dropdown-container">'.$htmlBtn.'</div>
                    </div>
                </div>
            </td>
        ';
		echo $html;
	}
    function setComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$intTotal,$intIdComp,$estado = 1,$reflejar=false){
        $con = new Mysql();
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
    function setComprobanteDet($intIdConcepto,$strCentroCosto,$intIdComp,$intConsecutivo,$intValor,$strTercero,$strConcepto,$strVigencia,$intModulo,$strTipo,$intEstado = 1,$arrConcepto=[]){
        $con = new Mysql();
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
        $con = new Mysql();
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
		$con = new Mysql();
		$sql="SELECT funcionario as nombre, nomcargo as cargo, documento FROM firmaspdf_det WHERE idfirmas = '$intTipo,' AND estado = 'S' AND fecha < '$strFecha' ORDER BY orden";
		$request = $con->select_all($sql);
		return $request;
	}
    function firmaCargo($cargo){
        $con = new Mysql();
        $sql="SELECT cedulanit as documento,(SELECT nombrecargo FROM planaccargos WHERE codcargo='$cargo') as cargo
        FROM planestructura_terceros WHERE codcargo='$cargo' AND estado='S'";
        $request = $con->select($sql);
        $request['nombre'] = getNombreTercero($request['documento']);
        return $request;
    }
    function getError($codigo){
        throw new Exception(ERRORES[$codigo]);
    }
    function getVariablesParafiscales(){
        $con = new Mysql();
        $sql = "SELECT codigo,funcionamiento,inversion,gastoscomerc as comercial,sector
        FROM humparafiscalesccpet_det WHERE estado = 'S'";
        $request = $con->select_all($sql);
        return $request;
    }
    function getParametrosNomina(){
        $con = new Mysql();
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
    function validator(){
        return new Validator();
    }

    function getAllTipoComprobantes($modulo = '', $fijo = '') {
        $con = new Mysql();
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
        $con = new Mysql();
        $sql = "SELECT id_cc, nombre FROM centrocosto WHERE estado = 'S'";
        $row = $con->select_all($sql);
        return $row;
    }
    function getContratoLaboral($documento="",$contrato=""){
        /* if($documento !=""){
            $documento =" t.cedulanit = '$documento'";
        } */
        $con = new Mysql();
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
    function getUnidadesPresupuestales(){
        $con = new Mysql();
        $sql = "SELECT id_cc as codigo, nombre FROM pptouniejecu WHERE estado = 'S' ORDER BY id_cc ASC";
        $request = $con->select_all($sql);
        return $request;
    }
    function getVigenciasGasto(){
        $con = new Mysql();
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
        $con = new Mysql();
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
                        $sql = "SHOW COLUMNS FROM $nomtabla LIKE '$nomcampo'";
                        $request = $con->select($sql);
                        if($instruccion != '' && empty($request)){
                            $sql = $instruccion;
                            $con->select($sql);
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
                }break;
                //******modificar el tipo de campo en una tabla
                case "4":{
                    if($nomtabla != '' && $nomcampo != ''){
                        $sql = "SELECT COLUMN_TYPE FROM information_schema.columns where TABLE_SCHEMA='$datin[0]' and TABLE_NAME='$nomtabla' AND COLUMN_NAME='$nomcampo'";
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
                        $sql= "UPDATE opciones SET ruta_opcion = '$instruccion' WHERE nom_opcion = '$nomtabla' AND modulo = '$nomcampo'";
                        $con->select($sql);
                    }
                }break;
                //******modificar el archivo del vinculo en opciones buscando nombre de Link
                case "9":{
                    if($nomtabla != '' && $nomcampo != ''){
                        $sql= "UPDATE opciones SET ruta_opcion = '$nomcampo' WHERE ruta_opcion = '$nomtabla' ";
                        $con->select($sql);;
                    }
                }break;
                case "10":{
                    if($nomtabla != '' && $instruccion != '' && empty($request)){
                        $sql= "DELETE FROM $nomtabla WHERE $instruccion";
                        $con->select($sql);
                    }
                }break;
            }
        }
        
    }
?>
