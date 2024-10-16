<?php
    define("BASE_URL",dirname(__DIR__,2));

    require_once BASE_URL."/Librerias/core/Mysql.php";
    require_once BASE_URL."/zxy.inc.php";
    require_once BASE_URL."/conversor.php";
    session_start();
    $flagSession = !empty($_SESSION);
    if($flagSession){
        if($_POST['shortcut']){
            $request = getShortcut($_POST['shortcut'],$_SESSION['idusuario']);
            if(!empty($request)){
                $arrResponse = array("login"=>$flagSession,"status"=>true,"route"=>$request);
            }else{
                $arrResponse = array("login"=>$flagSession,"status"=>false,"msg"=>"Ruta no encontrada");
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }else{
        echo json_encode(array("login"=>$flagSession,"status"=>false,"msg"=>"no ha iniciado sesion"),JSON_UNESCAPED_UNICODE);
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
    function uploadFile(array $data, string $name){
        $url_temp = $data['tmp_name'];
        $destino = BASE_URL.'/informacion/proyectos/temp/'.$name;
        move_uploaded_file($url_temp, $destino);
    }
    function deleteFile(string $name){
        unlink(BASE_URL.'/informacion/proyectos/temp/'.$name);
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
        array('Ñ', 'ñ', 'Ç', 'ç',',','.',';',':'),
        array('N', 'n', 'C', 'c','','','',''),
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
    function insertAuditoria(string $tabla,string $nombreIdFuncion,int $intFuncion,string $strAccion,string $strConsecutivo){
        $con = new Mysql();
        $strAccion = strClean(ucwords(strtolower($strAccion)));
        $strUsuario = $_SESSION['usuario'];
        $strCedula = $_SESSION['cedulausu'];
        $strIp = getRealIP();
        $sql = "INSERT INTO $tabla($nombreIdFuncion,accion,cedula,usuario,ip,consecutivo)VALUES(?,?,?,?,?,?)";
        $arrData = array($intFuncion,$strAccion,$strCedula,$strUsuario,$strIp,$strConsecutivo);
        $con->insert($sql,$arrData);
    }
    function formatNum(int $num,$decimales=0,$separador_decimal=",",$separador_millar=".",$divisa=false){
        $num = "$".number_format($num,$decimales,$separador_decimal,$separador_millar);
        return $num;
    }
    function configBasica(){
        $con = new Mysql();
        $sql = "SELECT * FROM configbasica WHERE estado='S'";
        $request = $con->select($sql);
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
            $strNombre = $request['nombre'];
        }
        return $strNombre;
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
    function getShortcut(string $shortcut,int $idUser){
        $strShortcut = strtoupper(strClean(replaceChar($shortcut)));
        $con = new Mysql();
        $sql = "SELECT ruta_opcion FROM opciones WHERE comando = '$strShortcut'";
        $route = $con->select($sql)['ruta_opcion'];

        $sqlRoutes = "SELECT op.ruta_opcion
        FROM usuarios usu
        INNER JOIN rol_priv rol ON usu.id_rol = rol.id_rol
        INNER JOIN opciones op ON rol.id_opcion = op.id_opcion
        WHERE usu.id_usu = $idUser";
        $arrRoutes = $con->select_all($sqlRoutes);
        if(!empty($arrRoutes) && $route != ""){
            $arrRoutes = array_column($arrRoutes,"ruta_opcion");
            if(!in_array($route,$arrRoutes)){
                $route ="";
            }
        }else{
            $route ="";
        }
        return $route;
    }
?>
