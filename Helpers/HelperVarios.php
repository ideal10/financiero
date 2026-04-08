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

    }
?>