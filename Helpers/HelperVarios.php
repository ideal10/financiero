<?php
    class HelperVarios{
        public static function getCuentasBancoTercero($documento){
            $con = new Mysql();
            $sql = "SELECT ban.codigo, ban.nombre,cue.numero_cuenta as cuenta
            FROM teso_cuentas_terceros cue
            INNER JOIN terceros te ON te.id_tercero = cue.id_tercero
            LEFT JOIN hum_bancosfun ban ON ban.codigo = cue.codigo_banco
            WHERE te.cedulanit = '$documento'";
            $request = $con->select_all($sql);
            return $request;
        }

        public static function getFile($url){
            $file = BASE_URL.$url.".php";
            if(file_exists($file)){
                require_once $file;
            }else{
                echo "Archivo no encontrado: $url <br>";
            }
        }

        public static function auditoria($consecutivo,$accion,$nombre=""){
            $con = new Mysql();
            $usuario = $_SESSION['info']['id'];
            $modulo = $_SESSION['permisos']['modulo'];
            $opcion = $_SESSION['permisos']['id_opcion'];
            $accion = strtolower($accion);
            $nombre = $nombre != "" ? $nombre : $_SESSION['permisos']['nombre'];
            $nombre = ucfirst(strtolower($nombre));
            $ip = getRealIP();
            $fecha = self::setFecha(["formato"=>"Y-m-d H:i:s"]);
            
            if($modulo != ""){
                $sql = "INSERT INTO auditoria ( 
                    modulo_id, 
                    opcion_id, 
                    usuario_id, 
                    accion, 
                    ip, 
                    nombre_funcion, 
                    fecha, 
                    consecutivo
                ) 
                VALUES(?,?,?,?,?,?,?,?)";
    
                $data = [
                    $modulo,
                    $opcion,
                    $usuario,
                    $accion,
                    $ip,
                    $nombre,
                    $fecha,
                    $consecutivo
                ];
    
                $con->insert($sql,$data);
            }
        }

        public static function setFecha($data){
            $formato = $data['formato'];
            $fecha   = $data['fecha'] != "" ? $data['fecha'] : "now";
            $zona    = new DateTimeZone("America/Bogota");

            // Creamos el objeto con la fecha recibida
            $nuevaFecha = date_create($fecha, $zona);

            // Si la cadena venía solo con Y-m-d, agregamos la hora actual
            if ($fecha !== "now" && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
                $horaActual = date("H:i:s");
                $nuevaFecha = date_create($fecha . " " . $horaActual, $zona);
            }

            $formatoFecha = date_format($nuevaFecha, $formato);
            return $formatoFecha;
        }

    }
?>